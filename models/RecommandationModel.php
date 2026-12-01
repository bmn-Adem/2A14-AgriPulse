<?php
declare(strict_types=1);

class RecommandationModel
{
    public const TYPES = [
        'amendement'    => 'Amendement',
        'fertilisation' => 'Fertilisation',
        'irrigation'    => 'Irrigation',
        'culture'       => 'Conduite de culture',
    ];

    public const PRIORITES = [
        'haute'   => 'Haute',
        'moyenne' => 'Moyenne',
        'basse'   => 'Basse',
    ];

    private ?int $id = null;
    private int $diagnosticId = 0;
    private string $type = '';
    private string $titre = '';
    private string $description = '';
    private string $priorite = 'moyenne';
    private string $origine = 'expert';

    public function __construct(array $donnees = [])
    {
        if (isset($donnees['id'])) {
            $this->setId((int) $donnees['id']);
        }
        $this->setDiagnosticId((int) ($donnees['diagnostic_id'] ?? 0));
        $this->setType((string) ($donnees['type'] ?? ''));
        $this->setTitre((string) ($donnees['titre'] ?? ''));
        $this->setDescription((string) ($donnees['description'] ?? ''));
        $this->setPriorite((string) ($donnees['priorite'] ?? 'moyenne'));
        $this->setOrigine((string) ($donnees['origine'] ?? 'expert'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getDiagnosticId(): int
    {
        return $this->diagnosticId;
    }

    public function setDiagnosticId(int $diagnosticId): void
    {
        $this->diagnosticId = $diagnosticId;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): void
    {
        $this->type = $type;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): void
    {
        $this->titre = $titre;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getPriorite(): string
    {
        return $this->priorite;
    }

    public function setPriorite(string $priorite): void
    {
        $this->priorite = $priorite;
    }

    public function getOrigine(): string
    {
        return $this->origine;
    }

    public function setOrigine(string $origine): void
    {
        $this->origine = $origine;
    }

    public function getTypeLibelle(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function getPrioriteLibelle(): string
    {
        return self::PRIORITES[$this->priorite] ?? $this->priorite;
    }

    public function estAutomatique(): bool
    {
        return $this->origine === 'auto';
    }
}