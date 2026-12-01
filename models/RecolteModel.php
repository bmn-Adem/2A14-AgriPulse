<?php
declare(strict_types=1);

/**
 * models/RecolteModel.php
 * Entité "Récolte" rattachée à une SaisonAgricole (jointure saison_id)
 * et à un agriculteur (users.id). Aucune requête SQL ici (MVC).
 */
class RecolteModel
{
    public const QUALITES = [
        'premium'   => 'Premium',
        'standard'  => 'Standard',
        'declassee' => 'Déclassée',
    ];

    private ?int $id = null;
    private int $saisonId = 0;
    private int $agriculteurId = 0;
    private string $produit = '';
    private string $parcelle = '';
    private string $dateRecolte = '';
    private float $quantiteKg = 0.0;
    private float $superficieHa = 0.0;
    private string $qualite = 'standard';
    private ?string $observations = null;

    // Champs issus des jointures (saisons_agricoles, users)
    private ?string $saisonNom = null;
    private ?string $saisonStatut = null;
    private ?string $agriculteurNom = null;

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): self { $this->id = $id; return $this; }

    public function getSaisonId(): int { return $this->saisonId; }
    public function setSaisonId(int $saisonId): self { $this->saisonId = $saisonId; return $this; }

    public function getAgriculteurId(): int { return $this->agriculteurId; }
    public function setAgriculteurId(int $agriculteurId): self { $this->agriculteurId = $agriculteurId; return $this; }

    public function getProduit(): string { return $this->produit; }
    public function setProduit(string $produit): self { $this->produit = $produit; return $this; }

    public function getParcelle(): string { return $this->parcelle; }
    public function setParcelle(string $parcelle): self { $this->parcelle = $parcelle; return $this; }

    public function getDateRecolte(): string { return $this->dateRecolte; }
    public function setDateRecolte(string $dateRecolte): self { $this->dateRecolte = $dateRecolte; return $this; }

    public function getQuantiteKg(): float { return $this->quantiteKg; }
    public function setQuantiteKg(float $quantiteKg): self { $this->quantiteKg = $quantiteKg; return $this; }

    public function getSuperficieHa(): float { return $this->superficieHa; }
    public function setSuperficieHa(float $superficieHa): self { $this->superficieHa = $superficieHa; return $this; }

    public function getQualite(): string { return $this->qualite; }
    public function setQualite(string $qualite): self { $this->qualite = $qualite; return $this; }

    public function getObservations(): ?string { return $this->observations; }
    public function setObservations(?string $observations): self { $this->observations = $observations; return $this; }

    public function getSaisonNom(): ?string { return $this->saisonNom; }
    public function setSaisonNom(?string $saisonNom): self { $this->saisonNom = $saisonNom; return $this; }

    public function getSaisonStatut(): ?string { return $this->saisonStatut; }
    public function setSaisonStatut(?string $saisonStatut): self { $this->saisonStatut = $saisonStatut; return $this; }

    public function getAgriculteurNom(): ?string { return $this->agriculteurNom; }
    public function setAgriculteurNom(?string $agriculteurNom): self { $this->agriculteurNom = $agriculteurNom; return $this; }

    public function getQualiteLibelle(): string
    {
        return self::QUALITES[$this->qualite] ?? $this->qualite;
    }

    /** Règle métier : rendement = quantité (t) / superficie (ha). */
    public function getRendement(): float
    {
        if ($this->superficieHa <= 0) {
            return 0.0;
        }
        return round(($this->quantiteKg / 1000) / $this->superficieHa, 2);
    }

    /** Une récolte n'est modifiable que si sa saison est encore en cours. */
    public function estModifiable(): bool
    {
        return $this->saisonStatut === 'en_cours';
    }

    public static function fromArray(array $data): self
    {
        $recolte = new self();
        return $recolte
            ->setId(isset($data['id']) ? (int) $data['id'] : null)
            ->setSaisonId((int) ($data['saison_id'] ?? 0))
            ->setAgriculteurId((int) ($data['agriculteur_id'] ?? 0))
            ->setProduit((string) ($data['produit'] ?? ''))
            ->setParcelle((string) ($data['parcelle'] ?? ''))
            ->setDateRecolte((string) ($data['date_recolte'] ?? ''))
            ->setQuantiteKg((float) ($data['quantite_kg'] ?? 0))
            ->setSuperficieHa((float) ($data['superficie_ha'] ?? 0))
            ->setQualite((string) ($data['qualite'] ?? 'standard'))
            ->setObservations($data['observations'] ?? null)
            ->setSaisonNom($data['saison_nom'] ?? null)
            ->setSaisonStatut($data['saison_statut'] ?? null)
            ->setAgriculteurNom($data['agriculteur_nom'] ?? null);
    }
}
