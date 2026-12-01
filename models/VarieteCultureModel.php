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
            (int) ($row['mois_semis_fin']
