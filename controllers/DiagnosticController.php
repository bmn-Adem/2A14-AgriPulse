<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/DiagnosticModel.php';
require_once __DIR__ . '/../models/RecommandationModel.php';

class DiagnosticController
{
    private const DELAI_ENTRE_ANALYSES = 30;

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnexion();
    }

    public function listerDiagnostics(array $filtres = [], bool $avecRecommandations = false): array
    {
        $sql = "SELECT d.*, CONCAT(u.prenom, ' ', u.nom) AS agriculteur_nom,
                       (SELECT COUNT(*) FROM recommandations r WHERE r.diagnostic_id = d.id) AS nb_recommandations
                FROM diagnostics d
                JOIN users u ON u.id = d.user_id
                WHERE 1 = 1";
        $parametres = [];

        if (!empty($filtres['user_id'])) {
            $sql .= ' AND d.user_id = :user_id';
            $parametres['user_id'] = (int) $filtres['user_id'];
        }
        if (!empty($filtres['statut'])) {
            $sql .= ' AND d.statut = :statut';
            $parametres['statut'] = $filtres['statut'];
        }
        if (!empty($filtres['recherche'])) {
            $sql .= " AND (d.parcelle LIKE :recherche OR CONCAT(u.prenom, ' ', u.nom) LIKE :recherche2)";
            $parametres['recherche'] = '%' . $filtres['recherche'] . '%';
            $parametres['recherche2'] = '%' . $filtres['recherche'] . '%';
        }
        $sql .= ' ORDER BY d.date_analyse DESC, d.id DESC';

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        $diagnostics = [];
        foreach ($requete->fetchAll() as $ligne) {
            $diagnostic = new DiagnosticModel($ligne);
            if ($avecRecommandations) {
                $diagnostic->setRecommandations($this->listerRecommandations($diagnostic->getId()));
            }
            $diagnostics[] = $diagnostic;
        }
        return $diagnostics;
    }

    public function trouverDiagnostic(int $id): ?DiagnosticModel
    {
        $requete = $this->pdo->prepare(
            "SELECT d.*, CONCAT(u.prenom, ' ', u.nom) AS agriculteur_nom
             FROM diagnostics d
             JOIN users u ON u.id = d.user_id
             WHERE d.id = :id"
        );
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();
        if (!$ligne) {
            return null;
        }
        $diagnostic = new DiagnosticModel($ligne);
        $diagnostic->setRecommandations($this->listerRecommandations($id));
        return $diagnostic;
    }

    public function compterParStatut(): array
    {
        $compteurs = ['total' => 0, 'en_attente' => 0, 'valide' => 0];
        foreach ($this->pdo->query('SELECT statut, COUNT(*) AS nb FROM diagnostics GROUP BY statut') as $ligne) {
            $compteurs[$ligne['statut']] = (int) $ligne['nb'];
            $compteurs['total'] += (int) $ligne['nb'];
        }
        return $compteurs;
    }

    public function listerAgriculteurs(): array
    {
        return $this->pdo->query(
            "SELECT u.id, CONCAT(u.prenom, ' ', u.nom) AS nom
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE r.nom = 'agriculteur' AND u.statut = 'verifie'
             ORDER BY u.nom"
        )->fetchAll();
    }

    public function creerDiagnostic(array $donnees, int $userId): array
    {
        $erreurs = $this->validerDiagnostic($donnees, $userId, 0);
        if ($userId <= 0) {
            $erreurs['user_id'] = 'Veuillez choisir un agriculteur.';
        }
        if (!empty($erreurs)) {
            return $erreurs;
        }

        $valeurs = $this->preparerDiagnostic($donnees);
        $valeurs['user_id'] = $userId;
        $requete = $this->pdo->prepare(
            'INSERT INTO diagnostics (user_id, parcelle, date_analyse, ph, humidite, azote, phosphore, potassium)
             VALUES (:user_id, :parcelle, :date_analyse, :ph, :humidite, :azote, :phosphore, :potassium)'
        );
        $requete->execute($valeurs);

        $this->genererRecommandations((int) $this->pdo->lastInsertId());
        return [];
    }

    public function modifierDiagnostic(int $id, array $donnees, ?int $proprietaireId = null): array
    {
        $diagnostic = $this->trouverDiagnostic($id);
        if ($diagnostic === null) {
            return ['_global' => 'Diagnostic introuvable.'];
        }
        if ($proprietaireId !== null && $diagnostic->getUserId() !== $proprietaireId) {
            return ['_global' => 'Ce diagnostic ne vous appartient pas.'];
        }
        if ($proprietaireId !== null && $diagnostic->estValide()) {
            return ['_global' => "Ce diagnostic a été validé par l'expert : il ne peut plus être modifié."];
        }

        $erreurs = $this->validerDiagnostic($donnees, $diagnostic->getUserId(), $id);
        $statut = $proprietaireId === null ? ($donnees['statut'] ?? '') : $diagnostic->getStatut();
        if (!array_key_exists($statut, DiagnosticModel::STATUTS)) {
            $erreurs['statut'] = 'Statut invalide.';
        } elseif ($statut === 'valide' && $diagnostic->getNbRecommandations() === 0) {
            $erreurs['statut'] = 'Un diagnostic sans recommandation ne peut pas être validé.';
        }
        if (!empty($erreurs)) {
            return $erreurs;
        }

        $valeurs = $this->preparerDiagnostic($donnees);
        $valeurs['statut'] = $statut;
        $valeurs['id'] = $id;
        $requete = $this->pdo->prepare(
            'UPDATE diagnostics
             SET parcelle = :parcelle, date_analyse = :date_analyse, ph = :ph, humidite = :humidite,
                 azote = :azote, phosphore = :phosphore, potassium = :potassium, statut = :statut
             WHERE id = :id'
        );
        $requete->execute($valeurs);

        $this->genererRecommandations($id);
        return [];
    }

    public function supprimerDiagnostic(int $id, ?int $proprietaireId = null): array
    {
        $diagnostic = $this->trouverDiagnostic($id);
        if ($diagnostic === null) {
            return ['_global' => 'Diagnostic introuvable.'];
        }
        if ($proprietaireId !== null && $diagnostic->getUserId() !== $proprietaireId) {
            return ['_global' => 'Ce diagnostic ne vous appartient pas.'];
        }
        if ($proprietaireId !== null && $diagnostic->estValide()) {
            return ['_global' => "Ce diagnostic a été validé par l'expert : il ne peut plus être supprimé."];
        }
        $this->pdo->prepare('DELETE FROM diagnostics WHERE id = :id')->execute(['id' => $id]);
        return [];
    }

    public function listerRecommandations(int $diagnosticId): array
    {
        $requete = $this->pdo->prepare(
            "SELECT * FROM recommandations WHERE diagnostic_id = :id
             ORDER BY FIELD(priorite, 'haute', 'moyenne', 'basse'), type"
        );
        $requete->execute(['id' => $diagnosticId]);

        $recommandations = [];
        foreach ($requete->fetchAll() as $ligne) {
            $recommandations[] = new RecommandationModel($ligne);
        }
        return $recommandations;
    }

    public function trouverRecommandation(int $id): ?RecommandationModel
    {
        $requete = $this->pdo->prepare('SELECT * FROM recommandations WHERE id = :id');
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();
        return $ligne ? new RecommandationModel($ligne) : null;
    }

    public function creerRecommandation(int $diagnosticId, array $donnees): array
    {
        if ($this->trouverDiagnostic($diagnosticId) === null) {
            return ['_global' => 'Diagnostic introuvable.'];
        }
        $erreurs = $this->validerRecommandation($diagnosticId, $donnees, 0);
        if (!empty($erreurs)) {
            return $erreurs;
        }

        $valeurs = $this->preparerRecommandation($donnees);
        $valeurs['diagnostic_id'] = $diagnosticId;
        $requete = $this->pdo->prepare(
            "INSERT INTO recommandations (diagnostic_id, type, titre, description, priorite, origine)
             VALUES (:diagnostic_id, :type, :titre, :description, :priorite, 'expert')"
        );
        $requete->execute($valeurs);
        return [];
    }

    public function modifierRecommandation(int $id, array $donnees): array
    {
        $recommandation = $this->trouverRecommandation($id);
        if ($recommandation === null) {
            return ['_global' => 'Recommandation introuvable.'];
        }
        $erreurs = $this->validerRecommandation($recommandation->getDiagnosticId(), $donnees, $id);
        if (!empty($erreurs)) {
            return $erreurs;
        }

        $valeurs = $this->preparerRecommandation($donnees);
        $valeurs['id'] = $id;
        $requete = $this->pdo->prepare(
            "UPDATE recommandations
             SET type = :type, titre = :titre, description = :description, priorite = :priorite, origine = 'expert'
             WHERE id = :id"
        );
        $requete->execute($valeurs);
        return [];
    }

    public function supprimerRecommandation(int $id): array
    {
        $recommandation = $this->trouverRecommandation($id);
        if ($recommandation === null) {
            return ['_global' => 'Recommandation introuvable.'];
        }
        $diagnostic = $this->trouverDiagnostic($recommandation->getDiagnosticId());
        if ($diagnostic->estValide() && $diagnostic->getNbRecommandations() === 1) {
            return ['_global' => 'Un diagnostic validé doit garder au moins une recommandation.'];
        }
        $this->pdo->prepare('DELETE FROM recommandations WHERE id = :id')->execute(['id' => $id]);
        return [];
    }

    private function validerDiagnostic(array $donnees, int $userId, int $idExclu): array
    {
        $erreurs = [];
        $parcelle = trim($donnees['parcelle'] ?? '');
        $date = $donnees['date_analyse'] ?? '';

        if (!preg_match("/^[\p{L}0-9\s\-']{2,60}$/u", $parcelle)) {
            $erreurs['parcelle'] = 'Nom de parcelle invalide (2 à 60 lettres ou chiffres).';
        }

        $objetDate = DateTime::createFromFormat('Y-m-d', $date);
        if ($objetDate === false || $objetDate->format('Y-m-d') !== $date) {
            $erreurs['date_analyse'] = "La date d'analyse est obligatoire.";
        } elseif ($date > date('Y-m-d')) {
            $erreurs['date_analyse'] = "La date d'analyse ne peut pas être dans le futur.";
        } elseif ($date < date('Y-m-d', strtotime('-1 year'))) {
            $erreurs['date_analyse'] = "L'analyse date de plus d'un an : elle n'est plus fiable.";
        }

        $limites = [
            'ph'        => [0, 14, 'Le pH doit être compris entre 0 et 14.'],
            'humidite'  => [0, 100, "L'humidité doit être comprise entre 0 et 100 %."],
            'azote'     => [0, 1000, "L'azote (N) doit être compris entre 0 et 1000 mg/kg."],
            'phosphore' => [0, 1000, 'Le phosphore (P) doit être compris entre 0 et 1000 mg/kg.'],
            'potassium' => [0, 1000, 'Le potassium (K) doit être compris entre 0 et 1000 mg/kg.'],
        ];
        foreach ($limites as $champ => [$min, $max, $message]) {
            $valeur = $donnees[$champ] ?? '';
            if (!is_numeric($valeur) || (float) $valeur < $min || (float) $valeur > $max) {
                $erreurs[$champ] = $message;
            }
        }

        if (!isset($erreurs['parcelle']) && !isset($erreurs['date_analyse']) && $userId > 0) {
            $requete = $this->pdo->prepare(
                'SELECT COUNT(*) FROM diagnostics
                 WHERE user_id = :user_id AND parcelle = :parcelle AND id <> :id
                   AND ABS(DATEDIFF(date_analyse, :date_analyse)) < :delai'
            );
            $requete->execute([
                'user_id'      => $userId,
                'parcelle'     => $parcelle,
                'id'           => $idExclu,
                'date_analyse' => $date,
                'delai'        => self::DELAI_ENTRE_ANALYSES,
            ]);
            if ((int) $requete->fetchColumn() > 0) {
                $erreurs['date_analyse'] = 'Cette parcelle a déjà été analysée il y a moins de ' . self::DELAI_ENTRE_ANALYSES . ' jours.';
            }
        }

        return $erreurs;
    }

    private function preparerDiagnostic(array $donnees): array
    {
        return [
            'parcelle'     => trim($donnees['parcelle']),
            'date_analyse' => $donnees['date_analyse'],
            'ph'           => round((float) $donnees['ph'], 1),
            'humidite'     => round((float) $donnees['humidite'], 1),
            'azote'        => (int) $donnees['azote'],
            'phosphore'    => (int) $donnees['phosphore'],
            'potassium'    => (int) $donnees['potassium'],
        ];
    }

    private function validerRecommandation(int $diagnosticId, array $donnees, int $idExclu): array
    {
        $erreurs = [];
        $type = $donnees['type'] ?? '';
        $titre = trim($donnees['titre'] ?? '');
        $description = trim($donnees['description'] ?? '');

        if (!array_key_exists($type, RecommandationModel::TYPES)) {
            $erreurs['type'] = 'Veuillez choisir un type.';
        } else {
            $requete = $this->pdo->prepare(
                'SELECT COUNT(*) FROM recommandations WHERE diagnostic_id = :diagnostic_id AND type = :type AND id <> :id'
            );
            $requete->execute(['diagnostic_id' => $diagnosticId, 'type' => $type, 'id' => $idExclu]);
            if ((int) $requete->fetchColumn() > 0) {
                $erreurs['type'] = 'Ce diagnostic a déjà une recommandation de ce type : modifiez-la.';
            }
        }
        if (mb_strlen($titre) < 3 || mb_strlen($titre) > 120) {
            $erreurs['titre'] = 'Le titre doit contenir entre 3 et 120 caractères.';
        }
        if (mb_strlen($description) < 10 || mb_strlen($description) > 500) {
            $erreurs['description'] = 'La description doit contenir entre 10 et 500 caractères.';
        }
        if (!array_key_exists($donnees['priorite'] ?? '', RecommandationModel::PRIORITES)) {
            $erreurs['priorite'] = 'Veuillez choisir une priorité.';
        }
        return $erreurs;
    }

    private function preparerRecommandation(array $donnees): array
    {
        return [
            'type'        => $donnees['type'],
            'titre'       => trim($donnees['titre']),
            'description' => trim($donnees['description']),
            'priorite'    => $donnees['priorite'],
        ];
    }

    private function genererRecommandations(int $diagnosticId): void
    {
        $diagnostic = $this->trouverDiagnostic($diagnosticId);
        $this->pdo->prepare("DELETE FROM recommandations WHERE diagnostic_id = :id AND origine = 'auto'")
            ->execute(['id' => $diagnosticId]);

        $propositions = [];
        $ph = $diagnostic->getPh();
        $humidite = $diagnostic->getHumidite();

        if ($ph < 6) {
            $propositions['amendement'] = ['Chaulage du sol', "Sol acide (pH $ph) : apporter de la chaux agricole pour remonter le pH vers 6.5.", $ph < 5.5 ? 'haute' : 'moyenne'];
        } elseif ($ph > 8) {
            $propositions['amendement'] = ['Correction du pH basique', "Sol basique (pH $ph) : apporter du soufre ou de la matière organique (compost).", 'moyenne'];
        }

        if ($humidite < 20) {
            $propositions['irrigation'] = ['Irrigation goutte-à-goutte', "Humidité faible ($humidite %) : installer un goutte-à-goutte et arroser tôt le matin.", 'haute'];
        } elseif ($humidite > 80) {
            $propositions['irrigation'] = ['Drainage de la parcelle', "Sol trop humide ($humidite %) : réduire l'arrosage et améliorer le drainage.", 'moyenne'];
        }

        $carences = $diagnostic->getCarences();
        if (!empty($carences)) {
            $texte = count($carences) > 1 ? 'Carences détectées : ' : 'Carence détectée : ';
            $propositions['fertilisation'] = ['Fertilisation ciblée', $texte . implode(', ', $carences) . '. Apporter un engrais adapté en plusieurs fois.', count($carences) > 1 ? 'haute' : 'moyenne'];
        }

        if (empty($propositions)) {
            $propositions['culture'] = ['Sol équilibré', "Les valeurs sont bonnes : continuer la rotation des cultures et l'apport de compost.", 'basse'];
        }

        $typesExistants = [];
        foreach ($this->listerRecommandations($diagnosticId) as $recommandation) {
            $typesExistants[] = $recommandation->getType();
        }

        $requete = $this->pdo->prepare(
            "INSERT INTO recommandations (diagnostic_id, type, titre, description, priorite, origine)
             VALUES (:diagnostic_id, :type, :titre, :description, :priorite, 'auto')"
        );
        foreach ($propositions as $type => [$titre, $description, $priorite]) {
            if (in_array($type, $typesExistants, true)) {
                continue;
            }
            $requete->execute([
                'diagnostic_id' => $diagnosticId,
                'type'          => $type,
                'titre'         => $titre,
                'description'   => $description,
                'priorite'      => $priorite,
            ]);
        }
    }
}