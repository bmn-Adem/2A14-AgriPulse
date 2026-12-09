<?php
declare(strict_types=1);

class ReservationModel
{
    public const STATUTS = [
        'en_attente' => 'En attente',
        'confirmee'  => 'Confirmée',
        'annulee'    => 'Annulée',
    ];

    private ?int $id = null;
    private int $materielId = 0;
    private int $userId = 0;
    private string $dateDebut = '';
    private string $dateFin = '';
    private int $nbJours = 0;
    private float $prixTotal = 0;
    private string $statut = 'en_attente';
    private ?string $commentaire = null;

    private string $materielNom = '';
    private string $clientNom = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getMaterielId(): int
    {
        return $this->materielId;
    }

    public function setMaterielId(int $materielId): void
    {
        $this->materielId = $materielId;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function setUserId(int $userId): void
    {
        $this->userId = $userId;
    }

    public function getDateDebut(): string
    {
        return $this->dateDebut;
    }

    public function setDateDebut(string $dateDebut): void
    {
        $this->dateDebut = $dateDebut;
    }

    public function getDateFin(): string
    {
        return $this->dateFin;
    }

    public function setDateFin(string $dateFin): void
    {
        $this->dateFin = $dateFin;
    }

    public function getNbJours(): int
    {
        return $this->nbJours;
    }

    public function setNbJours(int $nbJours): void
    {
        $this->nbJours = $nbJours;
    }

    public function getPrixTotal(): float
    {
        return $this->prixTotal;
    }

    public function setPrixTotal(float $prixTotal): void
    {
        $this->prixTotal = $prixTotal;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): void
    {
        $this->statut = $statut;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function setCommentaire(?string $commentaire): void
    {
        $this->commentaire = $commentaire;
    }

    public function getMaterielNom(): string
    {
        return $this->materielNom;
    }

    public function setMaterielNom(string $materielNom): void
    {
        $this->materielNom = $materielNom;
    }

    public function getClientNom(): string
    {
        return $this->clientNom;
    }

    public function setClientNom(string $clientNom): void
    {
        $this->clientNom = $clientNom;
    }

    public function getStatutLibelle(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    public function estModifiable(): bool
    {
        return $this->statut === 'en_attente';
    }

    public function estEnCours(): bool
    {
        $aujourdhui = date('Y-m-d');
        return $this->statut === 'confirmee' && $this->dateDebut <= $aujourdhui && $this->dateFin >= $aujourdhui;
    }

    public function getJoursAvantDebut(): int
    {
        $aujourdhui = new DateTime('today');
        $debut = new DateTime($this->dateDebut);
        return (int) $aujourdhui->diff($debut)->format('%r%a');
    }

    public static function calculerNbJours(string $dateDebut, string $dateFin): int
    {
        $debut = new DateTime($dateDebut);
        $fin = new DateTime($dateFin);
        return (int) $debut->diff($fin)->days + 1;
    }

    public static function fromArray(array $ligne): ReservationModel
    {
        $reservation = new ReservationModel();
        $reservation->setId((int) $ligne['id']);
        $reservation->setMaterielId((int) $ligne['materiel_id']);
        $reservation->setUserId((int) $ligne['user_id']);
        $reservation->setDateDebut($ligne['date_debut']);
        $reservation->setDateFin($ligne['date_fin']);
        $reservation->setNbJours((int) $ligne['nb_jours']);
        $reservation->setPrixTotal((float) $ligne['prix_total']);
        $reservation->setStatut($ligne['statut']);
        $reservation->setCommentaire($ligne['commentaire']);
        $reservation->setMaterielNom($ligne['materiel_nom'] ?? '');
        $reservation->setClientNom($ligne['client_nom'] ?? '');
        return $reservation;
    }
}