<?php
declare(strict_types=1);

class VarieteCultureModel
{
    public const FAMILLES = [
        'cereale'       => 'Céréale',
        'legume'        => 'Légume',
        'arboriculture' => 'Arboriculture',
        'legumineuse'   => 'Légumineuse',
        'fourrage'      => 'Fourrage',
    ];
    public const BESOINS_EAU = [
        'faible' => 'Faible',
        'moyen'  => 'Moyen',
        'eleve'  => 'Élevé',
    ];
    public const MOIS = [
        1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril', 5 => 'Mai', 6 => 'Juin',
        7 => 'Juillet', 8 => 'Août', 9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
    ];

    private ?int $id;
    private string $nom;
    private string $famille;
    private int $dureeCycleJours;
    private int $moisSemisDebut;
    private int $moisSemisFin;
    private string $besoinEau;
    private ?string $description;
    private int $nbPlantations;

    public function __construct(
        ?int $id = null,
        string $nom = '',
        string $famille = 'cereale',
        int $dureeCycleJours = 0,
        int $moisSemisDebut = 1,
        int $moisSemisFin = 1,
        string $besoinEau = 'moyen',
        ?string $description = null,
        int $nbPlantations = 0
    ) {
        $this->id = $id;
        $this->nom = $nom;
        $this->famille = $famille;
        $this->dureeCycleJours = $dureeCycleJours;
        $this->moisSemisDebut = $moisSemisDebut;
        $this->moisSemisFin = $moisSemisFin;
        $this->besoinEau = $besoinEau;
        $this->description = $description;
        $this->nbPlantations = $nbPlantations;
    }

    public static function fromArray(array $row): self
    {
        return new self(
            isset($row['id']) ? (int) $row['id'] : null,
            (string) ($row['nom'] ?? ''),
            (string) ($row['famille'] ?? 'cereale'),
            (int) ($row['duree_cycle_jours'] ?? 0),
            (int) ($row['mois_semis_debut'] ?? 1),
            (int) ($row['mois_semis_fin'] ?? 1),
            (string) ($row['besoin_eau'] ?? 'moyen'),
            $row['description'] ?? null,
            (int) ($row['nb_plantations'] ?? 0)
        );
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): void { $this->nom = $nom; }

    public function getFamille(): string { return $this->famille; }
    public function setFamille(string $famille): void { $this->famille = $famille; }

    public function getDureeCycleJours(): int { return $this->dureeCycleJours; }
    public function setDureeCycleJours(int $jours): void { $this->dureeCycleJours = $jours; }

    public function getMoisSemisDebut(): int { return $this->moisSemisDebut; }
    public function setMoisSemisDebut(int $mois): void { $this->moisSemisDebut = $mois; }

    public function getMoisSemisFin(): int { return $this->moisSemisFin; }
    public function setMoisSemisFin(int $mois): void { $this->moisSemisFin = $mois; }

    public function getBesoinEau(): string { return $this->besoinEau; }
    public function setBesoinEau(string $besoin): void { $this->besoinEau = $besoin; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): void { $this->description = $description; }

    public function getNbPlantations(): int { return $this->nbPlantations; }

    public function getFamilleLibelle(): string { return self::FAMILLES[$this->famille] ?? $this->famille; }
    public function getBesoinEauLibelle(): string { return self::BESOINS_EAU[$this->besoinEau] ?? $this->besoinEau; }

    public function getPeriodeSemis(): string
    {
        return self::MOIS[$this->moisSemisDebut] . ' → ' . self::MOIS[$this->moisSemisFin];
    }

    public function accepteSemisEnMois(int $mois): bool
    {
        if ($this->moisSemisDebut <= $this->moisSemisFin) {
            return $mois >= $this->moisSemisDebut && $mois <= $this->moisSemisFin;
        }
        return $mois >= $this->moisSemisDebut || $mois <= $this->moisSemisFin;
    }

    public function calculerDateRecolte(string $dateSemis): string
    {
        return (new DateTime($dateSemis))->modify('+' . $this->dureeCycleJours . ' days')->format('Y-m-d');
    }
}
