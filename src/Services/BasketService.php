<?php

declare(strict_types=1);

namespace App\Services;

use App\Entity\Radiogramme;
use App\Repository\RadiogrammeRepository;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Panier de soudures en session : l'utilisateur cumule des radiogrammes
 * au fil de ses recherches avant de les affecter à une campagne.
 */
class BasketService
{
    private const string SESSION_KEY = 'wikiradio.basket';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly RadiogrammeRepository $radiogrammeRepository,
        private readonly SiteScope $scope,
    ) {
    }

    /**
     * @param int[] $ids
     * @return int nombre d'éléments réellement ajoutés
     */
    public function add(array $ids): int
    {
        $basket = $this->ids();
        $before = count($basket);
        $sites = $this->scope->sites();
        if ($sites !== null && $ids !== []) {
            if ($sites === []) {
                $ids = [];
            } else {
                $autorises = $this->radiogrammeRepository->createQueryBuilder('r')
                    ->select('r.id')
                    ->where('r.id IN (:ids)')->andWhere('r.site IN (:sites)')
                    ->setParameter('ids', $ids)->setParameter('sites', $sites)
                    ->getQuery()->getSingleColumnResult();
                $ids = array_map('intval', $autorises);
            }
        }
        $basket = array_values(array_unique(array_merge($basket, array_map('intval', $ids))));
        $this->save($basket);

        return count($basket) - $before;
    }

    public function remove(int $id): void
    {
        $this->save(array_values(array_diff($this->ids(), [$id])));
    }

    public function clear(): void
    {
        $this->save([]);
    }

    /**
     * @return int[] ids des radiogrammes dans le panier
     */
    public function ids(): array
    {
        $session = $this->requestStack->getSession();
        $ids = $session->get(self::SESSION_KEY, []);

        return is_array($ids) ? array_map('intval', $ids) : [];
    }

    public function count(): int
    {
        return count($this->ids());
    }

    /**
     * @return Radiogramme[] dans l'ordre d'ajout
     */
    public function items(): array
    {
        $ids = $this->ids();
        if ($ids === []) {
            return [];
        }

        $qb = $this->radiogrammeRepository->createQueryBuilder('r')
            ->where('r.id IN (:ids)')
            ->setParameter('ids', $ids);
        $sites = $this->scope->sites();
        if ($sites !== null) {
            if ($sites === []) {
                return [];
            }
            $qb->andWhere('r.site IN (:sites)')->setParameter('sites', $sites);
        }

        $entities = $qb->getQuery()->getResult();

        $byId = [];
        foreach ($entities as $entity) {
            $byId[$entity->getId()] = $entity;
        }

        // Préserve l'ordre du panier et écarte les ids supprimés entre-temps
        return array_values(array_filter(array_map(
            static fn (int $id): ?Radiogramme => $byId[$id] ?? null,
            $ids
        )));
    }

    /**
     * @param int[] $ids
     */
    private function save(array $ids): void
    {
        $this->requestStack->getSession()->set(self::SESSION_KEY, array_values($ids));
    }
}
