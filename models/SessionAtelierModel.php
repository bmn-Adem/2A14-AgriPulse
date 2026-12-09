<?php
declare(strict_types=1);

class SessionAtelierModel
{
    public const STATUTS = [
        'proposee'  => 'Proposée',
        'confirmee' => 'Confirmée',
        'annulee'   => 'Annulée',
    ];

    private ?int $id = null;
    private int $atelierId = 0;
    private int $animateurId = 0;
    private string $dateSession = '';
    private string $heureDebut = '';
    private string $heureFin = '';
    private string $lieu = '';
    private int $places = 0;
    private string $statut = 'proposee';

    private string $atelierTitre = '';
    private string $atelierTheme = '';
    private string $animateurNom = '';

    public static function hydrate(array $ligne): self
    {
        return (new self())
            ->setId((int) $ligne['id'])
            ->setAtelierId((int) $ligne['atelier_id'])
            ->setAnimateurId((int) $ligne['animateur_id'])
            ->setDateSession($ligne['date_session'])
            ->setHeureDebut(substr($ligne['heure_debut'], 0, 5))
            ->setHeureFin(substr($ligne['heure_fin'], 0, 5))
            ->setLieu($ligne['lieu'])
            ->setPlaces((int) $ligne['places'])
            ->setStatut($ligne['statut'])
            ->setAtelierTitre($ligne['atelier_titre'] ?? '')
            ->setAtelierTheme($ligne['atelier_theme'] ?? '')
            ->setAnimateurNom($ligne['animateur_nom'] ?? '');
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

    public function getAtelierId(): int
    {
        return $this->atelierId;
    }

    public function setAtelierId(int $atelierId): self
    {
        $this->atelierId = $atelierId;
        return $this;
    }

    public function getAnimateurId(): int
    {
        return $this->animateurId;
    }

    public function setAnimateurId(int $animateurId): self
    {
        $this->animateurId = $animateurId;
        return $this;
    }

    public function getDateSession(): string
    {
        return $this->dateSession;
    }

    public function setDateSession(string $dateSession): self
    {
        $this->dateSession = $dateSession;
        return $this;
    }

    public function getHeureDebut(): string
    {
        return $this->heureDebut;
    }

    public function setHeureDebut(string $heureDebut): self
    {
        $this->heureDebut = $heureDebut;
        return $this;
    }

    public function getHeureFin(): string
    {
        return $this->heureFin;
    }

    public function setHeureFin(string $heureFin): self
    {
        $this->heureFin = $heureFin;
        return $this;
    }

    public function getLieu(): string
    {
        return $this->lieu;
    }

    public function setLieu(string $lieu): self
    {
        $this->lieu = $lieu;
        return $this;
    }

    public function getPlaces(): int
    {
        return $this->places;
    }

    public function setPlaces(int $places): self
    {
        $this->places = $places;
        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): self
    {
        $this->statut = $statut;
        return $this;
    }

    public function getAtelierTitre(): string
    {
        return $this->atelierTitre;
    }

    public function setAtelierTitre(string $atelierTitre): self
    {
        $this->atelierTitre = $atelierTitre;
        return $this;
    }

    public function getAtelierTheme(): string
    {
        return $this->atelierTheme;
    }

    public function setAtelierTheme(string $atelierTheme): self
    {
        $this->atelierTheme = $atelierTheme;
        return $this;
    }

    public function getAnimateurNom(): string
    {
        return $this->animateurNom;
    }

    public function setAnimateurNom(string $animateurNom): self
    {
        $this->animateurNom = $animateurNom;
        return $this;
    }

    public function getStatutLibelle(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    public function estPassee(): bool
    {
        return $this->dateSession < date('Y-m-d');
    }

    public function getJoursAvant(): ?int
    {
        if ($this->estPassee()) {
            return null;
        }
        $aujourdhui = new DateTime('today');
        $session = new DateTime($this->dateSession);
        return (int) $aujourdhui->diff($session)->days;
    }

    public function getCompteARebours(): string
    {
        $jours = $this->getJoursAvant();
        if ($jours === null) {
            return 'Passée';
        }
        if ($jours === 0) {
            return "Aujourd'hui";
        }
        if ($jours === 1) {
            return 'Demain';
        }
        return 'Dans ' . $jours . ' jours';
    }

    public function estModifiableParAnimateur(): bool
    {
        return $this->statut === 'proposee' && !$this->estPassee();
    }

    public static function calculerHeureFin(string $heureDebut, int $dureeHeures): string
    {
        $debut = DateTime::createFromFormat('H:i', $heureDebut);
        return $debut->modify('+' . $dureeHeures . ' hours')->format('H:i');
    }
}