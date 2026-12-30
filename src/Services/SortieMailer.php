<?php

declare(strict_types=1);

namespace App\Services;

use App\Entity\Boite;
use App\Entity\Emprunt;
use App\Entity\Lot;
use App\Repository\BoiteRepository;
use Dompdf\Dompdf;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Twig\Environment;
use App\Repository\UserRepository;
use DateTimeImmutable;
use App\Entity\User;

/**
 * Mail de sortie de boîtes adressé au responsable du lot : les boîtes
 * sorties avec leur date, celles qui restent aux archives, et le PDF du
 * lot en pièce jointe.
 */
class SortieMailer
{
    private const MAIL_FROM = 'wikiradio@wikiradio.fr';

    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly Environment $twig,
        private readonly BoiteRepository $boiteRepository,
        private readonly UserRepository $userRepository,
    ) {
    }

    /**
     * @param Emprunt[] $sorties emprunts créés pour ce lot (post-flush)
     */
    public function envoyer(Lot $lot, array $sorties, DateTimeImmutable $retour): void
    {
        $destinataire = $lot->getResponsableEmail();
        if ($destinataire === null || $sorties === []) {
            return;
        }

        $boitesDuLot = $this->boiteRepository->findForLot($lot);
        $restantes = array_values(array_filter(
            $boitesDuLot,
            static fn (Boite $boite): bool => $boite->getStatut() !== Boite::STATUT_SORTIE
        ));

        // En copie : les admins du site de la campagne, plus celui qui a
        // déclaré la sortie — hors destinataire principal.
        $campagne = $lot->getCampagne();
        $copies = array_map(
            static fn (User $user): string => $user->getEmail(),
            $this->userRepository->findAdminsDuSite($campagne->getSite())
        );
        $copies[] = $sorties[0]->getCreatedBy()?->getEmail();
        $copies = array_values(array_unique(array_filter(
            array_filter($copies),
            static fn (string $e): bool => strcasecmp($e, $destinataire) !== 0
        )));
        $email = (new Email())
            ->from(self::MAIL_FROM)
            ->to($destinataire)
            ->subject(sprintf(
                '[WikiRadio] Sortie de %d boîte(s) : %s, campagne « %s »',
                \count($sorties),
                $lot->getEntreprise(),
                $campagne->getSite() . '-' . $campagne->getNom()
            ))
            ->html($this->twig->render('emails/sortie_boites.html.twig', [
                'lot' => $lot,
                'campagne' => $campagne,
                'sorties' => $sorties,
                'restantes' => $restantes,
                'total' => \count($boitesDuLot),
                'retourPrevue' => $retour,
            ]))
            ->attach($this->genererPdf($lot), sprintf('lot-%d-%s.pdf', $lot->getId(), date('Ymd')), 'application/pdf');

        if ($copies !== []) {
            $email->cc(...$copies);
        }

        $this->mailer->send($email);
    }

    /**
     * Le PDF « liste des soudures à tirer » du lot, en binaire.
     */
    public function genererPdf(Lot $lot): string
    {
        $dompdf = new Dompdf();
        $dompdf->getOptions()->setIsPhpEnabled(true);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->loadHtml($this->twig->render('lot/pdf.html.twig', [
            'lot' => $lot,
            'campagne' => $lot->getCampagne(),
            'boites' => $this->boiteRepository->findForSoudures($lot->getCampagne()->getSite(), $lot->getSoudures()),
        ]), 'UTF-8');
        $dompdf->render();

        return $dompdf->output();
    }
}
