<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/../models/SaisonAgricoleModel.php';
require_once __DIR__ . '/../models/RecolteModel.php';

/**
 * controllers/RecolteController.php
 * Module 1 — Gestion des Récoltes & Rendements (Adem Ben Mimoun).
 *
 * CRUD des deux entités liées par jointure :
 *   SaisonAgricole (1) ──< (N) Recolte   via recoltes.saison_id
 *
 * Règles métiers implémentées :
 *   R1. Une récolte ne peut être ajoutée / modifiée / supprimée que dans une saison "en cours".
 *   R2. La date de récolte doit être comprise dans la période de la saison et ne peut pas être future.
 *   R3. Le rendement (t/ha) est calculé automatiquement et doit rester plausible (≤ 100 t/ha).
 *   R4. Une saison dure au plus 12 mois et sa date de fin est postérieure à sa date de début.
 *   R5. Une saison contenant des récoltes ne peut pas être supprimée, et sa période ne peut
 *       pas être réduite au point d'exclure des récoltes déjà enregistrées.
 *   R6. Un agriculteur ne gère (modifier / supprimer) que ses propres récoltes.
 */
class RecolteController
{
    private const RENDEMENT_MAX = 100.0; // t/ha

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnexion();
    }

    /* =====================================================================
     *  SAISONS AGRICOLES
     * ===================================================================== */

    /** @return SaisonAgricoleModel[] */
    public function getAllSaisons(string $statut = ''): array
    {
        $sql = 'SELECT s.*, COALESCE(SUM(r.quantite_kg), 0) AS total_kg, COUNT(r.id) AS nb_recoltes
                FROM saisons_agricoles s
                LEFT JOIN recoltes r ON r.saison_id = s.id';
        $params = [];
        if ($statut !== '') {
            $sql .= ' WHERE s.statut = :statut';
            $params[':statut'] = $statut;
        }
        $sql .= ' GROUP BY s.id ORDER BY s.date_debut DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return array_map([SaisonAgricoleModel::class, 'fromArray'], $stmt->fetchAll());
    }

    public function getSaisonById(int $id): ?SaisonAgricoleModel
    {
        $stmt = $this->pdo->prepare(
            'SELECT s.*, COALESCE(SUM(r.quantite_kg), 0) AS total_kg, COUNT(r.id) AS nb_recoltes
             FROM saisons_agricoles s
             LEFT JOIN recoltes r ON r.saison_id = s.id
             WHERE s.id = :id
             GROUP BY s.id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? SaisonAgricoleModel::fromArray($row) : null;
    }

    public function createSaison(array $post): array
    {
        if (!AuthController::verifyCsrf($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité CSRF invalide. Veuillez recharger la page.'];
        }
        [$data, $errors] = $this->validerSaison($post, null);
        if (!empty($errors)) {
            return $errors;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO saisons_agricoles (nom, culture, date_debut, date_fin, objectif_tonnes, statut, description)
             VALUES (:nom, :culture, :date_debut, :date_fin, :objectif, :statut, :description)'
        );
        $stmt->execute($data);
        return [];
    }

    public function updateSaison(array $post): array
    {
        if (!AuthController::verifyCsrf($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité CSRF invalide. Veuillez recharger la page.'];
        }
        $id = (int) ($post['id'] ?? 0);
        if ($this->getSaisonById($id) === null) {
            return ['Saison introuvable.'];
        }

        [$data, $errors] = $this->validerSaison($post, $id);
        if (!empty($errors)) {
            return $errors;
        }

        // R5 : la nouvelle période doit toujours contenir les récoltes existantes
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM recoltes
             WHERE saison_id = :id AND (date_recolte < :debut OR date_recolte > :fin)'
        );
        $stmt->execute([':id' => $id, ':debut' => $data[':date_debut'], ':fin' => $data[':date_fin']]);
        $horsPeriode = (int) $stmt->fetchColumn();
        if ($horsPeriode > 0) {
            return ["Impossible de réduire la période : {$horsPeriode} récolte(s) déjà enregistrée(s) se trouveraient hors de la saison."];
        }

        $data[':id'] = $id;
        $stmt = $this->pdo->prepare(
            'UPDATE saisons_agricoles
             SET nom = :nom, culture = :culture, date_debut = :date_debut, date_fin = :date_fin,
                 objectif_tonnes = :objectif, statut = :statut, description = :description
             WHERE id = :id'
        );
        $stmt->execute($data);
        return [];
    }

    public function deleteSaison(int $id, ?string $csrfToken): array
    {
        if (!AuthController::verifyCsrf($csrfToken)) {
            return ['Jeton de sécurité CSRF invalide. Veuillez recharger la page.'];
        }
        $saison = $this->getSaisonById($id);
        if ($saison === null) {
            return ['Saison introuvable.'];
        }
        // R5 : pas de suppression d'une saison qui contient des récoltes
        if ($saison->getNbRecoltes() > 0) {
            return ["La saison « {$saison->getNom()} » contient {$saison->getNbRecoltes()} récolte(s) : supprimez-les ou clôturez la saison au lieu de la supprimer."];
        }

        $stmt = $this->pdo->prepare('DELETE FROM saisons_agricoles WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return [];
    }

    /**
     * Contrôle de saisie serveur d'une saison.
     * @return array{0: array<string, mixed>, 1: string[]}
     */
    private function validerSaison(array $post, ?int $id): array
    {
        $errors = [];
        $nom         = trim($post['nom'] ?? '');
        $culture     = trim($post['culture'] ?? '');
        $dateDebut   = trim($post['date_debut'] ?? '');
        $dateFin     = trim($post['date_fin'] ?? '');
        $objectifRaw = str_replace(',', '.', trim($post['objectif_tonnes'] ?? ''));
        $statut      = trim($post['statut'] ?? '');
        $description = trim($post['description'] ?? '');

        if (mb_strlen($nom) < 3 || mb_strlen($nom) > 100) {
            $errors[] = 'Le nom de la saison doit contenir entre 3 et 100 caractères.';
        } else {
            $sql = 'SELECT id FROM saisons_agricoles WHERE nom = :nom' . ($id !== null ? ' AND id <> :id' : '');
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($id !== null ? [':nom' => $nom, ':id' => $id] : [':nom' => $nom]);
            if ($stmt->fetch()) {
                $errors[] = 'Une saison porte déjà ce nom.';
            }
        }
        if (!preg_match('/^[a-zA-ZÀ-ÿ\s\'\-]{2,60}$/u', $culture)) {
            $errors[] = 'La culture doit contenir uniquement des lettres (2 à 60 caractères).';
        }

        $debutOk = $this->estDateValide($dateDebut);
        $finOk = $this->estDateValide($dateFin);
        if (!$debutOk) {
            $errors[] = 'La date de début est invalide.';
        }
        if (!$finOk) {
            $errors[] = 'La date de fin est invalide.';
        }
        if ($debutOk && $finOk) {
            // R4 : fin > début et durée maximale de 12 mois
            if ($dateFin <= $dateDebut) {
                $errors[] = 'La date de fin doit être postérieure à la date de début.';
            } elseif ((new DateTime($dateDebut))->modify('+12 months') < new DateTime($dateFin)) {
                $errors[] = 'Une saison agricole ne peut pas dépasser 12 mois.';
            }
        }

        if (!is_numeric($objectifRaw) || (float) $objectifRaw <= 0 || (float) $objectifRaw > 100000) {
            $errors[] = "L'objectif de production doit être un nombre positif (en tonnes, max 100 000).";
        }
        if (!array_key_exists($statut, SaisonAgricoleModel::STATUTS)) {
            $errors[] = 'Le statut de la saison est invalide.';
        }
        if (mb_strlen($description) > 255) {
            $errors[] = 'La description ne doit pas dépasser 255 caractères.';
        }

        $data = [
            ':nom'         => $nom,
            ':culture'     => $culture,
            ':date_debut'  => $dateDebut,
            ':date_fin'    => $dateFin,
            ':objectif'    => is_numeric($objectifRaw) ? round((float) $objectifRaw, 2) : 0,
            ':statut'      => $statut,
            ':description' => $description !== '' ? $description : null,
        ];
        return [$data, $errors];
    }

    /* =====================================================================
     *  RÉCOLTES
     * ===================================================================== */

    /** @return RecolteModel[] */
    public function getAllRecoltes(int $saisonId = 0, string $qualite = '', string $search = '', int $agriculteurId = 0): array
    {
        $sql = "SELECT r.*, s.nom AS saison_nom, s.statut AS saison_statut,
                       CONCAT(u.prenom, ' ', u.nom) AS agriculteur_nom
                FROM recoltes r
                INNER JOIN saisons_agricoles s ON r.saison_id = s.id
                INNER JOIN users u ON r.agriculteur_id = u.id
                WHERE 1 = 1";
        $params = [];

        if ($saisonId > 0) {
            $sql .= ' AND r.saison_id = :saison';
            $params[':saison'] = $saisonId;
        }
        if ($qualite !== '' && array_key_exists($qualite, RecolteModel::QUALITES)) {
            $sql .= ' AND r.qualite = :qualite';
            $params[':qualite'] = $qualite;
        }
        if ($search !== '') {
            $sql .= ' AND (r.produit LIKE :s1 OR r.parcelle LIKE :s2 OR u.nom LIKE :s3 OR u.prenom LIKE :s4)';
            $like = '%' . $search . '%';
            $params[':s1'] = $like;
            $params[':s2'] = $like;
            $params[':s3'] = $like;
            $params[':s4'] = $like;
        }
        if ($agriculteurId > 0) {
            $sql .= ' AND r.agriculteur_id = :agri';
            $params[':agri'] = $agriculteurId;
        }
        $sql .= ' ORDER BY r.date_recolte DESC, r.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return array_map([RecolteModel::class, 'fromArray'], $stmt->fetchAll());
    }

    public function getRecolteById(int $id): ?RecolteModel
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.*, s.nom AS saison_nom, s.statut AS saison_statut,
                    CONCAT(u.prenom, ' ', u.nom) AS agriculteur_nom
             FROM recoltes r
             INNER JOIN saisons_agricoles s ON r.saison_id = s.id
             INNER JOIN users u ON r.agriculteur_id = u.id
             WHERE r.id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? RecolteModel::fromArray($row) : null;
    }

    /** Agriculteurs vérifiés (liste déroulante du Back-Office). */
    public function getAgriculteurs(): array
    {
        $stmt = $this->pdo->query(
            "SELECT u.id, CONCAT(u.prenom, ' ', u.nom) AS nom_complet
             FROM users u INNER JOIN roles ro ON u.role_id = ro.id
             WHERE ro.nom = 'agriculteur' AND u.statut = 'verifie'
             ORDER BY u.nom, u.prenom"
        );
        return $stmt->fetchAll();
    }

    /**
     * Ajout d'une récolte.
     * @param int|null $agriculteurForce Front-Office : l'agriculteur connecté (il ne peut pas choisir un autre agriculteur).
     */
    public function createRecolte(array $post, ?int $agriculteurForce = null): array
    {
        if (!AuthController::verifyCsrf($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité CSRF invalide. Veuillez recharger la page.'];
        }
        [$data, $errors] = $this->validerRecolte($post, $agriculteurForce);
        if (!empty($errors)) {
            return $errors;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO recoltes (saison_id, agriculteur_id, produit, parcelle, date_recolte, quantite_kg, superficie_ha, qualite, observations)
             VALUES (:saison_id, :agriculteur_id, :produit, :parcelle, :date_recolte, :quantite_kg, :superficie_ha, :qualite, :observations)'
        );
        $stmt->execute($data);
        return [];
    }

    /**
     * Modification d'une récolte.
     * @param int|null $proprietaireId Front-Office : seul le propriétaire peut modifier (R6).
     */
    public function updateRecolte(array $post, ?int $proprietaireId = null): array
    {
        if (!AuthController::verifyCsrf($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité CSRF invalide. Veuillez recharger la page.'];
        }
        $id = (int) ($post['id'] ?? 0);
        $recolte = $this->getRecolteById($id);
        if ($recolte === null) {
            return ['Récolte introuvable.'];
        }
        if ($proprietaireId !== null && $recolte->getAgriculteurId() !== $proprietaireId) {
            return ["Vous ne pouvez modifier que vos propres récoltes."];
        }
        // R1 : la récolte d'une saison clôturée est verrouillée
        if (!$recolte->estModifiable()) {
            return ['Cette récolte appartient à une saison qui n\'est plus en cours : elle ne peut plus être modifiée.'];
        }

        [$data, $errors] = $this->validerRecolte($post, $proprietaireId ?? null);
        if (!empty($errors)) {
            return $errors;
        }

        $data[':id'] = $id;
        $stmt = $this->pdo->prepare(
            'UPDATE recoltes
             SET saison_id = :saison_id, agriculteur_id = :agriculteur_id, produit = :produit, parcelle = :parcelle,
                 date_recolte = :date_recolte, quantite_kg = :quantite_kg, superficie_ha = :superficie_ha,
                 qualite = :qualite, observations = :observations
             WHERE id = :id'
        );
        $stmt->execute($data);
        return [];
    }

    public function deleteRecolte(int $id, ?string $csrfToken, ?int $proprietaireId = null): array
    {
        if (!AuthController::verifyCsrf($csrfToken)) {
            return ['Jeton de sécurité CSRF invalide. Veuillez recharger la page.'];
        }
        $recolte = $this->getRecolteById($id);
        if ($recolte === null) {
            return ['Récolte introuvable.'];
        }
        if ($proprietaireId !== null && $recolte->getAgriculteurId() !== $proprietaireId) {
            return ['Vous ne pouvez supprimer que vos propres récoltes.'];
        }
        if (!$recolte->estModifiable()) {
            return ['Cette récolte appartient à une saison clôturée : elle est archivée et ne peut plus être supprimée.'];
        }

        $stmt = $this->pdo->prepare('DELETE FROM recoltes WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return [];
    }

    /**
     * Contrôle de saisie serveur + règles métiers d'une récolte.
     * @return array{0: array<string, mixed>, 1: string[]}
     */
    private function validerRecolte(array $post, ?int $agriculteurForce): array
    {
        $errors = [];
        $saisonId      = (int) ($post['saison_id'] ?? 0);
        $agriculteurId = $agriculteurForce ?? (int) ($post['agriculteur_id'] ?? 0);
        $produit       = trim($post['produit'] ?? '');
        $parcelle      = trim($post['parcelle'] ?? '');
        $dateRecolte   = trim($post['date_recolte'] ?? '');
        $quantiteRaw   = str_replace(',', '.', trim($post['quantite_kg'] ?? ''));
        $superficieRaw = str_replace(',', '.', trim($post['superficie_ha'] ?? ''));
        $qualite       = trim($post['qualite'] ?? '');
        $observations  = trim($post['observations'] ?? '');

        // Saison (jointure) + R1
        $saison = $saisonId > 0 ? $this->getSaisonById($saisonId) : null;
        if ($saison === null) {
            $errors[] = 'Veuillez sélectionner une saison agricole valide.';
        } elseif (!$saison->estOuverte()) {
            $errors[] = "La saison « {$saison->getNom()} » est {$saison->getStatutLibelle()} : seules les saisons en cours acceptent des récoltes.";
        }

        // Agriculteur : doit être un agriculteur vérifié
        $stmt = $this->pdo->prepare(
            "SELECT u.id FROM users u INNER JOIN roles ro ON u.role_id = ro.id
             WHERE u.id = :id AND ro.nom = 'agriculteur' AND u.statut = 'verifie'"
        );
        $stmt->execute([':id' => $agriculteurId]);
        if (!$stmt->fetch()) {
            $errors[] = 'La récolte doit être rattachée à un agriculteur vérifié.';
        }

        if (!preg_match('/^[a-zA-ZÀ-ÿ0-9\s\'\-]{2,80}$/u', $produit)) {
            $errors[] = 'Le produit doit contenir 2 à 80 caractères (lettres, chiffres, espaces, tirets).';
        }
        if (!preg_match('/^[a-zA-ZÀ-ÿ0-9\s\'\-]{2,80}$/u', $parcelle)) {
            $errors[] = 'La parcelle doit contenir 2 à 80 caractères (lettres, chiffres, espaces, tirets).';
        }

        // R2 : date dans la saison et non future
        if (!$this->estDateValide($dateRecolte)) {
            $errors[] = 'La date de récolte est invalide.';
        } else {
            if ($dateRecolte > date('Y-m-d')) {
                $errors[] = 'La date de récolte ne peut pas être dans le futur.';
            }
            if ($saison !== null && !$saison->contientDate($dateRecolte)) {
                $errors[] = sprintf(
                    'La date de récolte doit être comprise dans la saison (du %s au %s).',
                    date('d/m/Y', strtotime($saison->getDateDebut())),
                    date('d/m/Y', strtotime($saison->getDateFin()))
                );
            }
        }

        $quantiteOk = is_numeric($quantiteRaw) && (float) $quantiteRaw > 0 && (float) $quantiteRaw <= 1000000;
        $superficieOk = is_numeric($superficieRaw) && (float) $superficieRaw > 0 && (float) $superficieRaw <= 1000;
        if (!$quantiteOk) {
            $errors[] = 'La quantité doit être un nombre positif (en kg, max 1 000 000).';
        }
        if (!$superficieOk) {
            $errors[] = 'La superficie doit être un nombre positif (en hectares, max 1 000).';
        }
        // R3 : rendement plausible
        if ($quantiteOk && $superficieOk) {
            $rendement = ((float) $quantiteRaw / 1000) / (float) $superficieRaw;
            if ($rendement > self::RENDEMENT_MAX) {
                $errors[] = sprintf('Rendement calculé de %.1f t/ha : valeur irréaliste (max %d t/ha). Vérifiez la quantité ou la superficie.', $rendement, (int) self::RENDEMENT_MAX);
            }
        }

        if (!array_key_exists($qualite, RecolteModel::QUALITES)) {
            $errors[] = 'La qualité sélectionnée est invalide.';
        }
        if (mb_strlen($observations) > 255) {
            $errors[] = 'Les observations ne doivent pas dépasser 255 caractères.';
        }

        $data = [
            ':saison_id'      => $saisonId,
            ':agriculteur_id' => $agriculteurId,
            ':produit'        => $produit,
            ':parcelle'       => $parcelle,
            ':date_recolte'   => $dateRecolte,
            ':quantite_kg'    => $quantiteOk ? round((float) $quantiteRaw, 2) : 0,
            ':superficie_ha'  => $superficieOk ? round((float) $superficieRaw, 2) : 0,
            ':qualite'        => $qualite,
            ':observations'   => $observations !== '' ? $observations : null,
        ];
        return [$data, $errors];
    }

    /* =====================================================================
     *  STATISTIQUES
     * ===================================================================== */

    public function getStatistiques(int $agriculteurId = 0): array
    {
        $where = $agriculteurId > 0 ? ' WHERE agriculteur_id = :agri' : '';
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS nb, COALESCE(SUM(quantite_kg), 0) AS total_kg,
                    COALESCE(SUM(quantite_kg) / 1000 / NULLIF(SUM(superficie_ha), 0), 0) AS rendement_moyen,
                    COALESCE(SUM(qualite = \'premium\'), 0) AS nb_premium
             FROM recoltes' . $where
        );
        $stmt->execute($agriculteurId > 0 ? [':agri' => $agriculteurId] : []);
        $row = $stmt->fetch();

        $nbSaisonsEnCours = (int) $this->pdo->query("SELECT COUNT(*) FROM saisons_agricoles WHERE statut = 'en_cours'")->fetchColumn();

        return [
            'nb_recoltes'      => (int) $row['nb'],
            'total_tonnes'     => round((float) $row['total_kg'] / 1000, 2),
            'rendement_moyen'  => round((float) $row['rendement_moyen'], 2),
            'nb_premium'       => (int) $row['nb_premium'],
            'saisons_en_cours' => $nbSaisonsEnCours,
        ];
    }

    public function getProductionParSaison(): array
    {
        $stmt = $this->pdo->query(
            'SELECT s.nom, s.objectif_tonnes, COALESCE(SUM(r.quantite_kg), 0) / 1000 AS production
             FROM saisons_agricoles s
             LEFT JOIN recoltes r ON r.saison_id = s.id
             GROUP BY s.id, s.nom, s.objectif_tonnes, s.date_debut
             ORDER BY s.date_debut'
        );
        return $stmt->fetchAll();
    }

    public function getRepartitionQualite(): array
    {
        $stmt = $this->pdo->query(
            'SELECT qualite, COUNT(*) AS nb, SUM(quantite_kg) / 1000 AS tonnes
             FROM recoltes
             GROUP BY qualite'
        );
        return $stmt->fetchAll();
    }

    public function getRendementParProduit(): array
    {
        $stmt = $this->pdo->query(
            'SELECT produit, COUNT(*) AS nb, SUM(quantite_kg) / 1000 / NULLIF(SUM(superficie_ha), 0) AS rendement
             FROM recoltes
             GROUP BY produit
             ORDER BY rendement DESC
             LIMIT 8'
        );
        return $stmt->fetchAll();
    }

    public function getProductionMensuelle(): array
    {
        $stmt = $this->pdo->query(
            "SELECT DATE_FORMAT(date_recolte, '%Y-%m') AS mois, SUM(quantite_kg) / 1000 AS tonnes
             FROM recoltes
             WHERE date_recolte >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY mois
             ORDER BY mois"
        );
        return $stmt->fetchAll();
    }

    public function exporterCsv(int $saisonId = 0, string $qualite = '', string $search = ''): void
    {
        $recoltes = $this->getAllRecoltes($saisonId, $qualite, $search);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="recoltes_' . date('Y-m-d') . '.csv"');
        $sortie = fopen('php://output', 'w');
        fwrite($sortie, "\xEF\xBB\xBF");
        fputcsv($sortie, ['ID', 'Saison', 'Agriculteur', 'Produit', 'Parcelle', 'Date', 'Quantité (kg)', 'Superficie (ha)', 'Rendement (t/ha)', 'Qualité'], ';', '"', '');
        foreach ($recoltes as $r) {
            fputcsv($sortie, [
                $r->getId(),
                $r->getSaisonNom(),
                $r->getAgriculteurNom(),
                $r->getProduit(),
                $r->getParcelle(),
                date('d/m/Y', strtotime($r->getDateRecolte())),
                number_format($r->getQuantiteKg(), 2, ',', ''),
                number_format($r->getSuperficieHa(), 2, ',', ''),
                number_format($r->getRendement(), 2, ',', ''),
                $r->getQualiteLibelle(),
            ], ';', '"', '');
        }
        fclose($sortie);
    }

    private function estDateValide(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }
}
