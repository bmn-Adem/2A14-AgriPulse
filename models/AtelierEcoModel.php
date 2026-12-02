<?php
declare(strict_types=1);

class AtelierEcoModel
{
    public const THEMES = [
        'compostage'   => ['libelle' => 'Compostage', 'icone' => 'bi-recycle'],
        'agroecologie' => ['libelle' => 'Agroécologie', 'icone' => 'bi-globe-europe-africa'],
        'eau'          => ['libelle' => 'Gestion de l\'eau', 'icone' => 'bi-droplet'],
        'semences'     => ['libelle' => 'Semences', 'icone' => 'bi-flower1'],
        'energie'      => ['libelle' => 'Énergie verte', 'icone' => 'bi-sun'],
    ];

    public const NIVEAUX = [
        'debutant'      => 'Débutant',
        'intermediaire' => 'Intermédiaire',
        'avance'        => 'Avancé',
    ];

    private ?int $id = null;
    private string $titre = '';
    private string $theme = '';
    private string $description = '';
    private int $dureeHeures = 1;
    private int $capaciteMax = 10;
    private string $niveau = 'debutant';
    private bool $actif = true;
    private int $nbSessions = 0;

    public static function hydrate(array $ligne): self
    {
        return (new self())
            ->setId((int) $ligne['id'])
            ->setTitre($ligne['titre'])
            ->setTheme($ligne['theme'])
            ->setDescription($ligne['description'])
            ->setDureeHeures((int) $ligne['duree_heures'])
            ->setCapaciteMax((int) $ligne['capacite_max'])
            ->setNiveau($ligne['niveau'])
            ->setActif((bool) $ligne['actif'])
            ->setNbSessions((int) ($ligne['nb_sessions'] ?? 0));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): self
    {
        $this->titre = $titre;
        return $this;
    }

    public function getTheme(): string
    {
        return $this->theme;
    }

    public function setTheme(string $theme): self
    {
        $this->theme = $theme;
        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function getDureeHeures(): int
    {
        return $this->dureeHeures;
    }

    public function setDureeHeures(int $dureeHeures): self
    {
        $this->dureeHeures = $dureeHeures;
        return $this;
    }

    public function getCapaciteMax(): int
    {
        return $this->capaciteMax;
    }

    public function setCapaciteMax(int $capaciteMax): self
    {
        $this->capaciteMax = $capaciteMax;
        return $this;
    }

    public function getNiveau(): string
    {
        return $this->niveau;
    }

    public function setNiveau(string $niveau): self
    {
        $this->niveau = $niveau;
        return $this;
    }

    public function isActif(): bool
    {
        return $this->actif;
    }

    public function setActif(bool $actif): self
    {
        $this->actif = $actif;
        return $this;
    }

    public function getNbSessions(): int
    {
        return $this->nbSessions;
    }

    public function setNbSessions(int $nbSessions): self
    {
        $this->nbSessions = $nbSessions;
        return $this;
    }

    public function getThemeLibelle(): string
    {
        return self::THEMES[$this->theme]['libelle'] ?? $this->theme;
    }

    public function getThemeIcone(): string
    {
        return self::THEMES[$this->theme]['icone'] ?? 'bi-easel';
    }

    public function getNiveauLibelle(): string
    {
        return self::NIVEAUX[$this->niveau] ?? $this->niveau;
    }
}