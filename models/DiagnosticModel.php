<?php
declare(strict_types=1);

class DiagnosticModel
{
    public const STATUTS = [
        'en_attente' => 'En attente',
        'valide'     => 'Validé',
    ];

    private ?int $id = null;
    private int $userId = 0;
    private string $parcelle = '';
    private string $dateAnalyse = '';
    private float $ph = 7.0;
    private float $humidite = 0;
    private int $azote = 0;
    private int $phosphore = 0;
    private int $potassium = 0;
    private string $statut = 'en_attente';

    private string $agriculteurNom = '';
    private int $nbRecommandations = 0;
    private array $recommandations = [];

    public function __construct(array $donnees = [])
    {
        if (isset($donnees['id'])) {
            $this->setId((int) $donnees['id']);
        }
        $this->setUserId((int) ($donnees['user_id'] ?? 0));
        $this->setParcelle((string) ($donnees['parcelle'] ?? ''));
        $this->setDateAnalyse((string) ($donnees['date_analyse'] ?? ''));
        $this->setPh((float) ($donnees['ph'] ?? 7));
        $this->setHumidite((float) ($donnees['humidite'] ?? 0));
        $this->setAzote((int) ($donnees['azote'] ?? 0));
        $this->setPhosphore((int) ($donnees['phosphore'] ?? 0));
        $this->setPotassium((int) ($donnees['potassium'] ?? 0));
        $this->setStatut((string) ($donnees['statut'] ?? 'en_attente'));
        $this->setAgriculteurNom((string) ($donnees['agriculteur_nom'] ?? ''));
        $this->setNbRecommandations((int) ($donnees['nb_recommandations'] ?? 0));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function setUserId(int $userId): void
    {
        $this->userId = $userId;
    }

    public function getParcelle(): string
    {
        return $this->parcelle;
    }

    public function setParcelle(string $parcelle): void
    {
        $this->parcelle = $parcelle;
    }

    public function getDateAnalyse(): string
    {
        return $this->dateAnalyse;
    }

    public function setDateAnalyse(string $dateAnalyse): void
    {
        $this->dateAnalyse = $dateAnalyse;
    }

    public function getPh(): float
    {
        return $this->ph;
    }

    public function setPh(float $ph): void
    {
        $this->ph = $ph;
    }

    public function getHumidite(): float
    {
        return $this->humidite;
    }

    public function setHumidite(float $humidite): void
    {
        $this->humidite = $humidite;
    }

    public function getAzote(): int
    {
        return $this->azote;
    }

    public function setAzote(int $azote): void
    {
        $this->azote = $azote;
    }

    public function getPhosphore(): int
    {
        return $this->phosphore;
    }

    public function setPhosphore(int $phosphore): void
    {
        $this->phosphore = $phosphore;
    }

    public function getPotassium(): int
    {
        return $this->potassium;
    }

    public function setPotassium(int $potassium): void
    {
        $this->potassium = $potassium;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): void
    {
        $this->statut = $statut;
    }

    public function getAgriculteurNom(): string
    {
        return $this->agriculteurNom;
    }

    public function setAgriculteurNom(string $agriculteurNom): void
    {
        $this->agriculteurNom = $agriculteurNom;
    }

    public function getNbRecommandations(): int
    {
        return $this->nbRecommandations;
    }

    public function setNbRecommandations(int $nbRecommandations): void
    {
        $this->nbRecommandations = $nbRecommandations;
    }

    public function getRecommandations(): array
    {
        return $this->recommandations;
    }

    public function setRecommandations(array $recommandations): void
    {
        $this->recommandations = $recommandations;
        $this->nbRecommandations = count($recommandations);
    }

    public function estValide(): bool
    {
        return $this->statut === 'valide';
    }

    public function getStatutLibelle(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    public function getEtatPh(): string
    {
        if ($this->ph < 6.5) {
            return 'Acide';
        }
        if ($this->ph > 7.5) {
            return 'Basique';
        }
        return 'Neutre';
    }

    public function getEtatHumidite(): string
    {
        if ($this->humidite < 20) {
            return 'Sec';
        }
        if ($this->humidite > 80) {
            return 'Saturé';
        }
        return 'Correct';
    }

    public function getScoreFertilite(): int
    {
        $score = 0;
        if ($this->ph >= 6 && $this->ph <= 7.5) {
            $score += 40;
        } elseif ($this->ph >= 5.5 && $this->ph <= 8) {
            $score += 20;
        }
        if ($this->humidite >= 20 && $this->humidite <= 80) {
            $score += 30;
        } elseif ($this->humidite >= 10 && $this->humidite <= 90) {
            $score += 15;
        }
        $score += 30 - 10 * count($this->getCarences());
        return max(0, min(100, $score));
    }

    public function getNiveauFertilite(): string
    {
        $score = $this->getScoreFertilite();
        if ($score >= 75) {
            return 'Bonne';
        }
        if ($score >= 45) {
            return 'Moyenne';
        }
        return 'Faible';
    }

    public function getIndicesRadar(): array
    {
        $indiceIntervalle = static function (float $valeur, float $min, float $max, float $penalite): int {
            if ($valeur >= $min && $valeur <= $max) {
                return 100;
            }
            $ecart = $valeur < $min ? $min - $valeur : $valeur - $max;
            return (int) max(0, round(100 - $ecart * $penalite));
        };
        $indiceSeuil = static fn(int $valeur, int $seuil): int => (int) min(100, round(($valeur / $seuil) ** 2 * 100));

        return [
            'pH'            => $indiceIntervalle($this->ph, 6.0, 7.5, 60),
            'Humidité'      => $indiceIntervalle($this->humidite, 20.0, 80.0, 5),
            'Azote (N)'     => $indiceSeuil($this->azote, 20),
            'Phosphore (P)' => $indiceSeuil($this->phosphore, 15),
            'Potassium (K)' => $indiceSeuil($this->potassium, 100),
        ];
    }

    public function getCarences(): array
    {
        $carences = [];
        if ($this->azote < 20) {
            $carences[] = 'azote';
        }
        if ($this->phosphore < 15) {
            $carences[] = 'phosphore';
        }
        if ($this->potassium < 100) {
            $carences[] = 'potassium';
        }
        return $carences;
    }
}