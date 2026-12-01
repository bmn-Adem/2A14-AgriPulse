<?php
declare(strict_types=1);

class MaterielModel
{
    public const CATEGORIES = [
        'tracteur'   => 'Tracteur',
        'irrigation' => 'Irrigation',
        'recolte'    => 'Récolte',
        'outillage'  => 'Outillage',
        'transport'  => 'Transport',
    ];

    public const ETATS = [
        'disponible'  => 'Disponible',
        'maintenance' => 'En maintenance',
    ];

    private ?int $id = null;
    private string $nom = '';
    private string $categorie = '';
    private ?string $description = null;
    private float $prixJour = 0;
    private string $localisation = '';
    private string $etat = 'disponible';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): void
    {
        $this->nom = $nom;
    }

    public function getCategorie(): string
    {
        return $this->categorie;
    }

    public function setCategorie(string $categorie): void
    {
        $this->categorie = $categorie;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getPrixJour(): float
    {
        return $this->prixJour;
    }

    public function setPrixJour(float $prixJour): void
    {
        $this->prixJour = $prixJour;
    }

    public function getLocalisation(): string
    {
        return $this->localisation;
    }

    public function setLocalisation(string $localisation): void
    {
        $this->localisation = $localisation;
    }

    public function getEtat(): string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): void
    {
        $this->etat = $etat;
    }

    public function estDisponible(): bool
    {
        return $this->etat === 'disponible';
    }

    public function getCategorieLibelle(): string
    {
        return self::CATEGORIES[$this->categorie] ?? $this->categorie;
    }

    public static function fromArray(array $ligne): MaterielModel
    {
        $materiel = new MaterielModel();
        $materiel->setId((int) $ligne['id']);
        $materiel->setNom($ligne['nom']);
        $materiel->setCategorie($ligne['categorie']);
        $materiel->setDescription($ligne['description']);
        $materiel->setPrixJour((float) $ligne['prix_jour']);
        $materiel->setLocalisation($ligne['localisation']);
        $materiel->setEtat($ligne['etat']);
        return $materiel;
    }
}