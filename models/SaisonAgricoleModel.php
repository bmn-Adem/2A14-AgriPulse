<?php
declare(strict_types=1);

/**
 * models/SaisonAgricoleModel.php
 * Entité "Saison agricole" (campagne de récolte). Aucune requête SQL ici :
 * les accès à la base sont réalisés dans RecolteController (architecture MVC).
 */
class SaisonAgricoleModel
{
    public const STATUTS = [
        'planifiee' => 'Planifiée',
        'en_cours'  => 'En cours',
        'cloturee'  => 'Clôturée',
    ];

    private ?int $id = null;
    private string $nom = '';
    private string $culture = '';
    private string $dateDebut = '';
    private string $dateFin = '';
    private float $objectifTonnes = 0.0;
    private string $statut = 'planifiee';
    private ?string $description = null;

    // Valeurs calculées par jointure (SUM / COUNT sur les récoltes)
    private float $totalKg = 0.0;
    private int $nbRecoltes = 0;

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): self { $this->id = $id; return $this; }

    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): self { $this->nom = $nom; return $this; }

    public function getCulture(): string { return $this->culture; }
    public function setCulture(string $culture): self { $this->culture = $culture; return $this; }

    public function getDateDebut(): string { return $this->dateDebut; }
    public function setDateDebut(string $dateDebut): self { $this->dateDebut = $dateDebut; return $this; }

    public function getDateFin(): string { return $this->dateFin; }
    public function setDateFin(string $dateFin): self { $this->dateFin = $dateFin; return $this; }

    public function getObjectifTonnes(): float { return $this->objectifTonnes; }
    public function setObjectifTonnes(float $objectifTonnes): self { $this->objectifTonnes = $objectifTonnes; return $this; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): self { $this->statut = $statut; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }

    public function getTotalKg(): float { return $this->totalKg; }
    public function setTotalKg(float $totalKg): self { $this->totalKg = $totalKg; return $this; }

    public function getNbRecoltes(): int { return $this->nbRecoltes; }
    public function setNbRecoltes(int $nbRecoltes): self { $this->nbRecoltes = $nbRecoltes; return $this; }

    /** Libellé lisible du statut. */
    public function getStatutLibelle(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    /** Règle métier : seule une saison "en cours" accepte de nouvelles récoltes. */
    public function estOuverte(): bool
    {
        return $this->statut === 'en_cours';
    }

    /** Règle métier : une date de récolte doit être comprise dans la période de la saison. */
    public function contientDate(string $date): bool
    {
        return $date >= $this->dateDebut && $date <= $this->dateFin;
    }

    /** Quantité totale récoltée, en tonnes. */
    public function getTotalTonnes(): float
    {
        return round($this->totalKg / 1000, 2);
    }

    /** Taux de réalisation de l'objectif de production (en %). */
    public function getTauxRealisation(): int
    {
        if ($this->objectifTonnes <= 0) {
            return 0;
        }
        return (int) round($this->getTotalTonnes() * 100 / $this->objectifTonnes);
    }

    public function estObjectifAtteint(): bool
    {
        return $this->objectifTonnes > 0 && $this->getTauxRealisation() >= 100;
    }

    public function getJoursRestants(): ?int
    {
        if (!$this->estOuverte()) {
            return null;
        }
        $aujourdhui = new DateTime('today');
        $fin = new DateTime($this->dateFin);
        if ($fin < $aujourdhui) {
            return 0;
        }
        return (int) $aujourdhui->diff($fin)->days;
    }

    public static function fromArray(array $data): self
    {
        $saison = new self();
        return $saison
            ->setId(isset($data['id']) ? (int) $data['id'] : null)
            ->setNom((string) ($data['nom'] ?? ''))
            ->setCulture((string) ($data['culture'] ?? ''))
            ->setDateDebut((string) ($data['date_debut'] ?? ''))
            ->setDateFin((string) ($data['date_fin'] ?? ''))
            ->setObjectifTonnes((float) ($data['objectif_tonnes'] ?? 0))
            ->setStatut((string) ($data['statut'] ?? 'planifiee'))
            ->setDescription($data['description'] ?? null)
            ->setTotalKg((float) ($data['total_kg'] ?? 0))
            ->setNbRecoltes((int) ($data['nb_recoltes'] ?? 0));
    }
}
