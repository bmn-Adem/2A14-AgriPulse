<?php
declare(strict_types=1);

class PlantationModel
{
    public const STATUTS = [
        'semee'         => 'Semée',
        'en_croissance' => 'En croissance',
        'prete'         => 'Prête à récolter',
        'recoltee'      => 'Récoltée',
        'echec'         => 'Échec',
    ];
    public const MODES = [
        'bio'           => 'Agriculture biologique',
        'conventionnel' => 'Conventionnel',
    ];
    public const STATUTS_ACTIFS = ['semee', 'en_croissance', 'prete'];

    private ?int $id;
    private int $varieteId;
    private int $agriculteurId;
    private string $parcelle;
    private float $superficieHa;
    private string $dateSemis;
    private string $dateRecoltePrevue;
    private string $modeCulture;
    private string $statut;
    private ?string $notes;

    private ?string $varieteNom = null;
    private ?string $varieteFamille = null;
    private ?int $dureeCycle = null;
    private ?string $agriculteurNom = null;

    public function __construct(
        ?int $id = null,
        int $varieteId = 0,
        int $agriculteurId = 0,
        string $parcelle = '',
        float $superficieHa = 0.0,
        string $dateSemis = '',
        string $dateRecoltePrevue = '',
        string $modeCulture = 'bio',
        string $statut = 'semee',
        ?string $notes = null
    ) {
        $this->id = $id;
        $this->varieteId = $varieteId;
        $this->agriculteurId = $agriculteurId;
        $this->parcelle = $parcelle;
        $this->superficieHa = $superficieHa;
        $this->dateSemis = $dateSemis;
        $this->dateRecoltePrevue = $dateRecoltePrevue;
        $this->modeCulture = $modeCulture;
        $this->statut = $statut;
        $this->notes = $notes;
    }

    public static function fromArray(array $row): self
    {
        $p = new self(
            isset($row['id']) ? (int) $row['id'] : null,
            (int) ($row['variete_id'] ?? 0),
            (int) ($row['agriculteur_id'] ?? 0),
            (string) ($row['parcelle'] ?? ''),
            (float) ($row['superficie_ha'] ?? 0),
            (string) ($row['date_semis'] ?? ''),
            (string) ($row['date_recolte_prevue'] ?? ''),
            (string) ($row['mode_culture'] ?? 'bio'),
            (string) ($row['statut'] ?? 'semee'),
            $row['notes'] ?? null
        );
        $p->varieteNom = $row['variete_nom'] ?? null;
        $p->varieteFamille = $row['variete_famille'] ?? null;
        $p->dureeCycle = isset($row['duree_cycle_jours']) ? (int) $row['duree_cycle_jours'] : null;
        $p->agriculteurNom = $row['agriculteur_nom'] ?? null;
        return $p;
    }

    public function getId(): ?int { return $this->id; }
    public function getVarieteId(): int { return $this->varieteId; }
    public function setVarieteId(int $id): void { $this->varieteId = $id; }
    public function getAgriculteurId(): int { return $this->agriculteurId; }
    public function setAgriculteurId(int $id): void { $this->agriculteurId = $id; }
    public function getParcelle(): string { return $this->parcelle; }
    public function setParcelle(string $parcelle): void { $this->parcelle = $parcelle; }
    public function getSuperficieHa(): float { return $this->superficieHa; }
    public function setSuperficieHa(float $ha): void { $this->superficieHa = $ha; }
    public function getDateSemis(): string { return $this->dateSemis; }
    public function setDateSemis(string $date): void { $this->dateSemis = $date; }
    public function getDateRecoltePrevue(): string { return $this->dateRecoltePrevue; }
    public function setDateRecoltePrevue(string $date): void { $this->dateRecoltePrevue = $date; }
    public function getModeCulture(): string { return $this->modeCulture; }
    public function setModeCulture(string $mode): void { $this->modeCulture = $mode; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $notes): void { $this->notes = $notes; }

    public function getVarieteNom(): ?string { return $this->varieteNom; }
    public function getVarieteFamille(): ?string { return $this->varieteFamille; }
    public function getAgriculteurNom(): ?string { return $this->agriculteurNom; }

    public function getStatutLibelle(): string { return self::STATUTS[$this->statut] ?? $this->statut; }
    public function getModeLibelle(): string { return self::MODES[$this->modeCulture] ?? $this->modeCulture; }

    public function estActive(): bool
    {
        return in_array($this->statut, self::STATUTS_ACTIFS, true);
    }

    public function getAvancement(): int
    {
        if ($this->statut === 'recoltee') {
            return 100;
        }
        $debut = strtotime($this->dateSemis);
        $fin = strtotime($this->dateRecoltePrevue);
        if ($fin <= $debut) {
            return 0;
        }
        $pct = (time() - $debut) * 100 / ($fin - $debut);
        return (int) max(0, min(100, round($pct)));
    }

    public function getJoursRestants(): int
    {
        $aujourdhui = new DateTime('today');
        $recolte = new DateTime($this->dateRecoltePrevue);
        return (int) $aujourdhui->diff($recolte)->format('%r%a');
    }

    public function estEnRetard(): bool
    {
        return $this->estActive() && $this->getJoursRestants() < 0;
    }

    public function getJoursRetard(): int
    {
        return $this->estEnRetard() ? abs($this->getJoursRestants()) : 0;
    }

    public static function transitionAutorisee(string $ancien, string $nouveau): bool
    {
        if ($ancien === $nouveau) {
            return true;
        }
        if (!in_array($ancien, self::STATUTS_ACTIFS, true)) {
            return false;
        }
        if ($nouveau === 'echec') {
            return true;
        }
        $ordre = array_keys(self::STATUTS);
        return array_search($nouveau, $ordre, true) > array_search($ancien, $ordre, true);
    }
}
