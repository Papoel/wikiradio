<?php

declare(strict_types=1);

namespace App\Services;

use App\Entity\Emprunt;
use App\Entity\Lot;
use App\Entity\Relance;
use App\Repository\EmpruntRepository;
use App\Repository\RelanceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use DateTimeImmutable;

/**
 * Calendrier : demande de restitution à J-7, rappel à J, puis chaque semaine de retard.
 */
class RelanceService
{
    private const JOURS_AVANT = 7;
    private const MAIL_FROM = 'wikiradio@wikiradio.fr';

    public function __construct(
        private readonly EmpruntRepository $emprunts,
        private readonly RelanceRepository $relances,
        private readonly EntityManagerInterface $entityManager,
        private readonly MailerInterface $mailer,
    ) {
    }

    /**
     * Envoie les relances dues et pas encore envoyées.
     *
     * @return list<string> une ligne par relance, pour le compte rendu
     *
     * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
     */
    public function envoyerDues(DateTimeImmutable $jour, bool $simulation = false): array
    {
        $lignes = [];
        foreach ($this->groupes() as $emprunts) {
            $lot = $emprunts[0]->getLot();
            $echeance = $this->echeance($emprunts);
            $etape = $this->etape($echeance, $jour);
            if ($etape === null || $this->dejaEnvoyee($emprunts, $echeance, $etape)) {
                continue;
            }

            $cible = $lot?->getEntreprise() ?? $emprunts[0]->getEmprunteur();
            if ($this->destinataires($emprunts) === []) {
                $lignes[] = "{$cible} : aucun destinataire, relance non envoyée.";
                continue;
            }
            if ($simulation) {
                $lignes[] = "{$cible} : étape {$etape} à envoyer.";
                continue;
            }

            // Un envoi en échec ne doit pas bloquer les suivants ; il sera retenté au prochain passage.
            try {
                $this->envoyer($emprunts, $jour, $etape, true);
                $lignes[] = "{$cible} : étape {$etape} envoyée.";
            } catch (TransportExceptionInterface $e) {
                $lignes[] = "{$cible} : échec de l'envoi ({$e->getMessage()}).";
            }
        }

        return $lignes;
    }

    /**
     * Tout ce qui est sorti : une ligne par lot, une par emprunt hors lot, la plus urgente d'abord.
     *
     * @param list<string>|null $sites
     *
     * @return list<array{lot: ?Lot, emprunts: non-empty-list<Emprunt>, echeance: DateTimeImmutable, ecart: int, derniere: ?Relance, prochaine: DateTimeImmutable, destinataires: list<string>}>
     */
    public function suivi(DateTimeImmutable $jour, ?array $sites = null): array
    {
        $lignes = [];
        foreach ($this->groupes($sites) as $emprunts) {
            $lot = $emprunts[0]->getLot();
            $echeance = $this->echeance($emprunts);
            $lignes[] = [
                'lot' => $lot,
                'emprunts' => $emprunts,
                'echeance' => $echeance,
                'ecart' => $this->ecart($echeance, $jour),
                'derniere' => $this->relances->findOneBy($this->critere($emprunts), ['sentAt' => 'DESC']),
                'prochaine' => $this->prochaine($emprunts, $jour),
                'destinataires' => $this->destinataires($emprunts),
            ];
        }
        usort($lignes, static fn (array $ligneA, array $ligneB): int => $ligneA["echeance"] <=> $ligneB["echeance"]);

        return $lignes;
    }

    public function relancerLot(Lot $lot, DateTimeImmutable $jour): ?Relance
    {
        return $this->relancer($lot->getEmpruntsEnCours(), $jour);
    }

    public function relancerEmprunt(Emprunt $emprunt, DateTimeImmutable $jour): ?Relance
    {
        return $this->relancer($emprunt->isRetourne() ? [] : [$emprunt], $jour);
    }

    /**
     * @param list<Emprunt> $emprunts
     */
    private function relancer(array $emprunts, DateTimeImmutable $jour): ?Relance
    {
        if ($emprunts === [] || $this->destinataires($emprunts) === []) {
            return null;
        }

        // Une relance manuelle vaut pour l'étape du moment : l'automate ne la renverra pas.
        return $this->envoyer($emprunts, $jour, $this->etape($this->echeance($emprunts), $jour) ?? 'manuelle', false);
    }

    /**
     * Date du prochain envoi automatique d'un lot, null sans boîte sortie.
     */
    public function prochaineRelance(Lot $lot, DateTimeImmutable $jour): ?DateTimeImmutable
    {
        $emprunts = $lot->getEmpruntsEnCours();

        return $emprunts === [] ? null : $this->prochaine($emprunts, $jour);
    }

    /**
     * @param non-empty-array<Emprunt> $emprunts
     */
    private function prochaine(array $emprunts, DateTimeImmutable $jour): DateTimeImmutable
    {
        $echeance = $this->echeance($emprunts);
        $etape = $this->etape($echeance, $jour);
        if ($etape === null) {
            return $echeance->modify('-' . self::JOURS_AVANT . ' days');
        }
        if (!$this->dejaEnvoyee($emprunts, $echeance, $etape)) {
            return $jour;
        }

        $ecart = $this->ecart($echeance, $jour);

        return $ecart < 0 ? $echeance : $echeance->modify('+' . (7 * (intdiv($ecart, 7) + 1)) . ' days');
    }

    /**
     * @param list<string>|null $sites sites autorisés, null = tous
     *
     * @return list<non-empty-list<Emprunt>>
     */
    private function groupes(?array $sites = null): array
    {
        $groupes = [];
        foreach ($this->emprunts->findEnCours($sites) as $emprunt) {
            $lot = $emprunt->getLot();
            $groupes[$lot === null ? 'e' . $emprunt->getId() : 'l' . $lot->getId()][] = $emprunt;
        }

        return array_values($groupes);
    }

    /**
     * @param non-empty-array<Emprunt> $emprunts
     *
     * @return array<string, Lot|Emprunt>
     */
    private function critere(array $emprunts): array
    {
        $lot = $emprunts[0]->getLot();

        return $lot === null ? ['emprunt' => $emprunts[0]] : ['lot' => $lot];
    }

    /**
     * @param non-empty-array<Emprunt> $emprunts
     */
    private function dejaEnvoyee(array $emprunts, DateTimeImmutable $echeance, string $etape): bool
    {
        return $this->relances->findOneBy($this->critere($emprunts) + ['echeance' => $echeance, 'etape' => $etape]) !== null;
    }

    private function etape(DateTimeImmutable $echeance, DateTimeImmutable $jour): ?string
    {
        $ecart = $this->ecart($echeance, $jour);

        return match (true) {
            $ecart < -self::JOURS_AVANT => null,
            $ecart < 0 => 'J-' . self::JOURS_AVANT,
            $ecart < 7 => 'J',
            default => 'J+' . (7 * intdiv($ecart, 7)),
        };
    }

    private function ecart(DateTimeImmutable $echeance, DateTimeImmutable $jour): int
    {
        return (int) $echeance->setTime(0, 0)->diff($jour->setTime(0, 0))->format('%r%a');
    }

    /**
     * @param non-empty-array<Emprunt> $emprunts
     */
    private function echeance(array $emprunts): DateTimeImmutable
    {
        return min(array_map(static fn (Emprunt $e): DateTimeImmutable => $e->getDateRetourPrevue(), $emprunts));
    }

    /**
     * Le responsable société, puis le chargé d'affaires (créateur de la campagne).
     *
     * @param non-empty-array<Emprunt> $emprunts
     *
     * @return list<string>
     */
    private function destinataires(array $emprunts): array
    {
        $emprunt = $emprunts[0];
        $responsable = $emprunt->getLot()?->getResponsableEmail() ?? $emprunt->getEmprunteurEmail();
        $charge = ($emprunt->getCampagne()?->getCreatedBy() ?? $emprunt->getCreatedBy())?->getEmail();

        return array_values(array_unique(array_filter([$responsable, $charge])));
    }

    /**
     * @param non-empty-array<Emprunt> $emprunts
     */
    private function envoyer(array $emprunts, DateTimeImmutable $jour, string $etape, bool $automatique): Relance
    {
        $lot = $emprunts[0]->getLot();
        $campagne = $emprunts[0]->getCampagne();
        $echeance = $this->echeance($emprunts);
        $ecart = $this->ecart($echeance, $jour);
        $titre = match (true) {
            $ecart < 0 => 'Demande de restitution',
            $ecart === 0 => 'Retour attendu aujourd\'hui',
            default => "Retour en retard de {$ecart} jour(s)",
        };
        $sujet = sprintf(
            '[WikiRadio] %s : %s',
            $titre,
            $lot === null || $campagne === null
                ? $emprunts[0]->getEmprunteur()
                : "{$lot->getEntreprise()}, campagne « {$campagne->getSite()}-{$campagne->getNom()} »"
        );
        $destinataires = $this->destinataires($emprunts);

        $this->mailer->send((new TemplatedEmail())
            ->from(self::MAIL_FROM)
            ->to($destinataires[0])
            ->cc(...\array_slice($destinataires, 1))
            ->subject($sujet)
            ->htmlTemplate('emails/demande_restitution.html.twig')
            ->context([
                'titre' => $titre,
                'echeance' => $echeance,
                'lot' => $lot,
                'campagne' => $campagne,
                'emprunts' => $emprunts,
            ]));

        $relance = (new Relance($echeance, $etape, $sujet, implode(', ', $destinataires), $automatique))
            ->setLot($lot)
            ->setEmprunt($lot === null ? $emprunts[0] : null);
        $lot?->getRelances()->add($relance);
        $this->entityManager->persist($relance);
        $this->entityManager->flush();

        return $relance;
    }
}
