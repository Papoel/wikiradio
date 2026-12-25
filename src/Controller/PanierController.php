<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\BasketService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

#[Route('/panier', name: 'app_panier_')]
class PanierController extends AbstractController
{
    public function __construct(
        private readonly BasketService $basket,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('panier/index.html.twig', [
            'items' => $this->basket->items(),
        ]);
    }

    #[Route('/ajouter', name: 'add', methods: ['POST'])]
    public function add(Request $request, CsrfTokenManagerInterface $csrf): Response
    {
        $this->checkCsrf($request, $csrf, 'panier_add');

        $ids = array_map('intval', (array) $request->request->all('radiogrammes'));
        $added = $ids !== [] ? $this->basket->add($ids) : 0;

        if ($added > 0) {
            $this->addFlash('success', "{$added} radiogramme(s) ajouté(s) au panier.");
        } else {
            $this->addFlash('info', 'Aucun nouveau radiogramme ajouté (déjà dans le panier ou aucune sélection).');
        }

        return $this->redirectToRefererOr($request, 'app_radiogramme_index');
    }

    #[Route('/retirer/{id}', name: 'remove', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function remove(int $id, Request $request, CsrfTokenManagerInterface $csrf): Response
    {
        $this->checkCsrf($request, $csrf, 'panier_remove');
        $this->basket->remove($id);

        return $this->redirectToRefererOr($request, 'app_panier_index');
    }

    #[Route('/vider', name: 'clear', methods: ['POST'])]
    public function clear(Request $request, CsrfTokenManagerInterface $csrf): Response
    {
        $this->checkCsrf($request, $csrf, 'panier_clear');
        $this->basket->clear();
        $this->addFlash('success', 'Panier vidé.');

        return $this->redirectToRoute('app_panier_index');
    }

    private function checkCsrf(Request $request, CsrfTokenManagerInterface $csrf, string $id): void
    {
        if (!$csrf->isTokenValid(new \Symfony\Component\Security\Csrf\CsrfToken($id, (string) $request->request->get('_csrf_token')))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }

    private function redirectToRefererOr(Request $request, string $route): Response
    {
        $referer = $request->headers->get('referer');
        if ($referer !== null && str_starts_with($referer, $request->getSchemeAndHttpHost())) {
            return $this->redirect($referer);
        }

        return $this->redirectToRoute($route);
    }
}
