<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\Radiogramme;
use DateTime;
use Symfony\Component\HttpFoundation\Request;

/**
 * Données du formulaire de soudure (création et correction dans une boîte).
 *
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag) reflète les cases à cocher du formulaire
 * @SuppressWarnings(PHPMD.ExcessiveParameterList) un paramètre nommé par champ du formulaire
 */
final readonly class SoudureInput
{
    public function __construct(
        public string $tranche = '',
        public ?string $systeme = null,
        public ?string $ligne = null,
        public ?string $bigramme = null,
        public ?string $pp = null,
        public ?string $iso = null,
        public ?string $repere = null,
        public ?string $visite = null,
        public ?string $traversee = null,
        public ?string $armoire = null,
        public ?string $etagere = null,
        public ?string $boite = null,
        public ?string $oi = null,
        public ?DateTime $date = null,
        public ?string $rf = null,
        public ?string $cpp = null,
        public ?string $csp = null,
        public ?string $commande = null,
        public ?string $titulaire = null,
        public ?string $observation = null,
        public bool $isIps = false,
        public bool $isQs = false,
        public bool $dateInvalide = false,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $texte = static function (string $cle, int $max) use ($request): ?string {
            $valeur = trim($request->request->getString($cle));

            return $valeur === '' ? null : mb_substr($valeur, 0, $max);
        };

        $saisieDate = trim($request->request->getString('date'));
        $date = $saisieDate !== '' ? DateTime::createFromFormat('!Y-m', $saisieDate) : false;

        return new self(
            tranche: trim($request->request->getString('tranche')),
            systeme: $texte('systeme', 12),
            ligne: $texte('ligne', 255),
            bigramme: $texte('bigramme', 2),
            pp: $texte('pp', 3),
            iso: $texte('iso', 32),
            repere: $texte('repere', 64),
            visite: $texte('visite', 16),
            traversee: $texte('traversee', 20),
            armoire: $texte('armoire', 5),
            etagere: $texte('etagere', 5),
            boite: $texte('boite', 20),
            oi: $texte('oi', 20),
            date: $date === false ? null : $date,
            rf: $texte('rf', 255),
            cpp: $texte('cpp', 255),
            csp: $texte('csp', 255),
            commande: $texte('commande', 255),
            titulaire: $texte('titulaire', 255),
            observation: $texte('observation', 2000),
            isIps: $request->request->getBoolean('is_ips'),
            isQs: $request->request->getBoolean('is_qs'),
            dateInvalide: $saisieDate !== '' && $date === false,
        );
    }

    /**
     * Message d'erreur si la saisie est incomplète ou la date mal formée,
     * null sinon.
     */
    public function erreur(): ?string
    {
        if (
            !ctype_digit($this->tranche) || $this->systeme === null || $this->repere === null
            || $this->traversee === null || $this->boite === null || $this->titulaire === null
        ) {
            return 'Tranche, système, repère, travée, boîte et titulaire sont obligatoires.';
        }
        if ($this->dateInvalide) {
            return 'La date doit être au format AAAA-MM.';
        }

        return null;
    }

    public function appliquer(Radiogramme $radiogramme): void
    {
        assert($this->systeme !== null && $this->repere !== null && $this->titulaire !== null);

        $radiogramme
            ->setTranche((int) $this->tranche)
            ->setSysteme($this->systeme)
            ->setLigne($this->ligne)
            ->setBigramme($this->bigramme)
            ->setPp($this->pp)
            ->setIso($this->iso)
            ->setRepere($this->repere)
            ->setVisite($this->visite)
            ->setTraversee($this->traversee)
            ->setArmoire($this->armoire)
            ->setEtagere($this->etagere)
            ->setBoite($this->boite)
            ->setOi($this->oi)
            ->setDate($this->date)
            ->setRf($this->rf)
            ->setCpp($this->cpp)
            ->setCsp($this->csp)
            ->setCommande($this->commande)
            ->setTitulaire($this->titulaire)
            ->setObservation($this->observation)
            ->setIsIps($this->isIps)
            ->setIsQs($this->isQs);
    }
}
