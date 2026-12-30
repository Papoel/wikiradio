<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Observation;
use App\Entity\User;
use App\Repository\ObservationRepository;
use App\Services\AuditLogger;
use App\Services\SiteScope;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Boite;

#[Route('/observations', name: 'app_observation_')]
class ObservationController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AuditLogger $audit,
        private readonly SiteScope $scope,
    ) {
    }

    /**
     * Signalements déposés sur les boîtes du périmètre, en lecture pour tous ;
     * le traitement est réservé aux admins de site.
     */
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, ObservationRepository $repository): Response
    {
        $filtre = $request->query->getString('statut');
        $filtre = \in_array($filtre, [Observation::STATUT_EN_ATTENTE, Observation::STATUT_TRAITEE], true) ? $filtre : null;

        return $this->render('observation/index.html.twig', [
            'observations' => $repository->findForSites($this->scope->sites(), $filtre),
            'filtre' => $filtre,
        ]);
    }

    /**
     * Dépôt d'un signalement sur une boîte : tous les rôles du site.
     */
    #[IsCsrfTokenValid('observation_new', tokenKey: '_csrf_token')]
    #[Route('/boites/{id}/nouvelle', name: 'new', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function new(Boite $boite, Request $request): Response
    {
        // Périmètre de sites, ou responsable du lot qui détient la boîte.
        $emprunt = $boite->getEmpruntEnCours();
        $user = $this->getUser();
        if (
            !$this->scope->autorise($boite->getSite())
            && !($emprunt?->getLot() !== null && $user instanceof User && $user->gereLot($emprunt->getLot()))
        ) {
            $this->scope->verifier($boite->getSite());
        }

        $texte = trim($request->request->getString('texte'));
        if ($texte === '') {
            $this->addFlash('error', 'Le signalement est vide.');

            return $this->redirectToRoute('app_boite_show', ['id' => $boite->getId()]);
        }

        $this->entityManager->persist((new Observation())
            ->setBoite($boite)
            ->setAuteur($user instanceof User ? $user : null)
            ->setTexte($texte));
        $this->audit->log('observation_creee', "Observation déposée sur la boîte {$boite->getNumero()}", $boite);
        $this->entityManager->flush();

        $this->addFlash('success', 'Observation transmise aux administrateurs du site.');

        return $this->redirectToRoute('app_boite_show', ['id' => $boite->getId()]);
    }

    /**
     * Marque le signalement traité (les données de la boîte ont été corrigées).
     */
    #[IsCsrfTokenValid('observation_traiter', tokenKey: '_csrf_token')]
    #[Route('/{id}/traiter', name: 'traiter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function traiter(Observation $observation, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($observation->getBoite()->getSite());

        if ($observation->isEnAttente()) {
            $user = $this->getUser();
            $observation->marquerTraitee($user instanceof User ? $user : new User(), $request->request->getString('reponse'));
            $this->audit->log('observation_traitee', "Observation traitée sur la boîte {$observation->getBoite()->getNumero()}", $observation->getBoite());
            $this->entityManager->flush();
            $this->addFlash('success', 'Observation marquée comme traitée.');
        }

        return $this->back($request);
    }

    /**
     * Annule le traitement d'un signalement marqué traité par erreur.
     */
    #[IsCsrfTokenValid('observation_traiter', tokenKey: '_csrf_token')]
    #[Route('/{id}/en-attente', name: 'en_attente', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function enAttente(Observation $observation, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($observation->getBoite()->getSite());

        if (!$observation->isEnAttente()) {
            $observation->remettreEnAttente();
            $this->audit->log('observation_en_attente', "Observation remise en attente sur la boîte {$observation->getBoite()->getNumero()}", $observation->getBoite());
            $this->entityManager->flush();
            $this->addFlash('success', 'Observation remise en attente.');
        }

        return $this->back($request);
    }

    /**
     * Retour à la page d'origine ; un referer externe est ignoré (CWE-601).
     *
     * @psalm-suppress TaintedInput l'hôte du referer est vérifié identique à la requête (CWE-601)
     */
    private function back(Request $request): Response
    {
        $referer = $request->headers->get('referer');
        if ($referer !== null && str_starts_with($referer, $request->getSchemeAndHttpHost())) {
            return $this->redirect($referer);
        }

        return $this->redirectToRoute('app_observation_index');
    }
}
