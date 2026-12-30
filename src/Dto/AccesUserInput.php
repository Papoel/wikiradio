<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\HttpFoundation\Request;

/**
 * Données du formulaire de gestion des accès (création et édition).
 * `sites` fusionne les cases cochées et le champ libre « autre site ».
 * `rolePoste` distingue « pas de champ role » (admin de site) d'un rôle vide.
 *
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag) reflète une case à cocher du formulaire
 */
final readonly class AccesUserInput
{
    /**
     * @param list<string> $sites
     */
    public function __construct(
        public string $email = '',
        public ?string $nom = null,
        public string $password = '',
        public ?string $role = null,
        public bool $rolePoste = false,
        public array $sites = [],
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $sites = array_map(static fn (mixed $valeur): string => is_scalar($valeur) ? (string) $valeur : '', $request->request->all('sites'));
        // Champ libre « autre site » : un ou plusieurs codes séparés par , ; ou espaces.
        $libres = preg_split('/[\s,;]+/', trim($request->request->getString('sites_libres')), -1, \PREG_SPLIT_NO_EMPTY) ?: [];

        return new self(
            email: mb_strtolower(trim($request->request->getString('email'))),
            nom: $request->request->getString('nom') ?: null,
            password: (string) $request->request->get('password'),
            role: $request->request->getString('role'),
            rolePoste: $request->request->has('role'),
            sites: array_values([...$sites, ...$libres]),
        );
    }
}
