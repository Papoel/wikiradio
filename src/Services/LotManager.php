<?php

declare(strict_types=1);

namespace App\Services;

use App\Dto\LotInput;
use App\Entity\Lot;
use App\Entity\User;
use App\Repository\UserRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Enregistrement des lots : résolution du responsable vers un compte,
 * validation métier et report de la date limite sur les emprunts en cours.
 */
final class LotManager
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $users,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * Applique la saisie au lot puis l'enregistre.
     * Renvoie le message d'erreur métier, ou null si le lot est enregistré.
     */
    public function enregistrer(Lot $lot, LotInput $input): ?string
    {
        $ancienneDate = $lot->getDateRetourPrevue();

        // Un compte choisi dans la liste fait foi pour le nom et l'e-mail ;
        // sinon l'e-mail saisi est résolu vers un compte existant.
        $responsable = $this->resoudreResponsable($input);
        $lot->setResponsable($responsable)
            ->setResponsableNom($responsable?->getDisplayName() ?? $input->responsableNom)
            ->setResponsableEmail($responsable?->getEmail() ?? $input->responsableEmail)
            ->setEntreprise($input->entreprise)
            ->setDateRetourPrevue($input->dateRetourPrevue);
        // Le responsable hérite du site de la campagne dans son périmètre
        // de lecture : il consulte les radiogrammes du site de son lot.
        if ($responsable !== null && $responsable->isResponsable()) {
            $responsable->addSite($lot->getCampagne()->getSite());
        }

        $erreur = $this->valider($lot);
        if ($erreur !== null) {
            return $erreur;
        }

        $creation = $lot->getId() === null;
        $lot->getCampagne()->addLot($lot);
        $this->entityManager->persist($lot);
        $this->reporterDateSurEmprunts($lot, $ancienneDate);
        $this->entityManager->flush();
        $this->audit->log(
            $creation ? 'lot_cree' : 'lot_modifie',
            sprintf('Lot %s %s (campagne « %s »)', $lot->getEntreprise(), $creation ? 'créé' : 'modifié', $lot->getCampagne()->getNom()),
            $lot
        );
        $this->entityManager->flush();

        return null;
    }

    /**
     * L'identifiant choisi fait foi s'il désigne un compte ROLE_RESPONSABLE ;
     * un identifiant bidon est ignoré et l'e-mail saisi reprend la main.
     */
    private function resoudreResponsable(LotInput $input): ?User
    {
        $compte = $input->responsableCompte !== null ? $this->users->find($input->responsableCompte) : null;
        $responsable = $compte !== null && $compte->isResponsable() ? $compte : null;
        $email = $responsable?->getEmail() ?? $input->responsableEmail;

        return $responsable ?? ($email !== null ? $this->users->findOneByEmail(mb_strtolower($email)) : null);
    }

    private function valider(Lot $lot): ?string
    {
        $date = $lot->getDateRetourPrevue();
        $debut = $lot->getCampagne()->getDateDebut();
        $fin = $lot->getCampagne()->getDateFin();

        return match (true) {
            $lot->getEntreprise() === '' => 'Le nom de l\'entreprise est obligatoire.',
            $date === null => 'La date limite de retour est obligatoire.',
            $lot->getResponsableEmail() !== null && filter_var($lot->getResponsableEmail(), FILTER_VALIDATE_EMAIL) === false => 'L\'email du responsable est invalide.',
            $debut !== null && $date < $debut => sprintf('La date limite précède le début de la campagne (%s).', $debut->format('d/m/Y')),
            $fin !== null && $date > $fin => sprintf('La date limite dépasse la fin de la campagne (%s).', $fin->format('d/m/Y')),
            default => null,
        };
    }

    /**
     * Les emprunts en cours suivent la nouvelle date limite, sauf ceux à qui
     * une date plus proche a été donnée à la sortie.
     */
    private function reporterDateSurEmprunts(Lot $lot, ?DateTimeImmutable $ancienneDate): void
    {
        $nouvelle = $lot->getDateRetourPrevue();
        foreach ($lot->getEmpruntsEnCours() as $emprunt) {
            if ($nouvelle !== null && ($emprunt->getDateRetourPrevue() == $ancienneDate || $emprunt->getDateRetourPrevue() > $nouvelle)) {
                $emprunt->setDateRetourPrevue($nouvelle);
            }
            $emprunt->setEntreprise($lot->getEntreprise())
                ->setEmprunteur($lot->getResponsableNom() ?? $lot->getEntreprise())
                ->setEmprunteurEmail($lot->getResponsableEmail());
        }
    }
}
