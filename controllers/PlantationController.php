<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/../models/VarieteCultureModel.php';
require_once __DIR__ . '/../models/PlantationModel.php';

class PlantationController
{
    private const AVANCEMENT_MIN_RECOLTE = 80;
    private const JOURS_MAX_ANTICIPATION = 60;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function listerVarietes(string $famille = ''): array
    {
        $sql = 'SELECT v.*, COUNT(p.id) AS nb_plantations
                FROM varietes_cultures v
                LEFT JOIN plantations p ON p.variete_id = v.id';
        $params = [];
        if ($famille !== '' && isset(VarieteCultureModel::FAMILLES[$famille])) {
            $sql .= ' WHERE v.famille = ?';
            $params[] = $famille;
        }
        $sql .= ' GROUP BY v.id ORDER BY v.famille, v.nom';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $varietes = [];
        foreach ($stmt->fetchAll() as $row) {
            $varietes[] = VarieteCultureModel::fromArray($row);
        }
        return $varietes;
    }

    public function trouverVariete(int $id): ?VarieteCultureModel
    {
        $stmt = $this->db->prepare(
            'SELECT v.*, (SELECT COUNT(*) FROM plantations p WHERE p.variete_id = v.id) AS nb_plantations
             FROM varietes_cultures v WHERE v.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? VarieteCultureModel::fromArray($row) : null;
    }

    public function ajouterVariete(array $post): array
    {
        if (!AuthController::verifyCsrf($post['csrf_token'] ?? null)) {
            return ['_global' => 'Session expirée (jeton CSRF invalide). Rechargez la page.'];
        }
        [$variete, $erreurs] = $this->construireVariete($post, null);
        if ($erreurs) {
            return $erreurs;
        }
        $stmt = $this->db->prepare(
            'INSERT INTO varietes_cultures (nom, famille, duree_cycle_jours, mois_semis_debut, mois_semis_fin, besoin_eau, description)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $variete->getNom(), $variete->getFamille(), $variete->getDureeCycleJours(),
            $variete->getMoisSemisDebut(), $variete->getMoisSemisFin(), $variete->getBesoinEau(), $variete->getDescription(),
        ]);
        return [];
    }

    public function modifierVariete(array $post): array
    {
        if (!AuthController::verifyCsrf($post['csrf_token'] ?? null)) {
            return ['_global' => 'Session expirée (jeton CSRF invalide). Rechargez la page.'];
        }
        $id = (int) ($post['id'] ?? 0);
        $ancienne = $this->trouverVariete($id);
        if ($ancienne === null) {
            return ['_global' => 'Variété introuvable.'];
        }
        [$variete, $erreurs] = $this->construireVariete($post, $id);
        if ($erreurs) {
            return $erreurs;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE varietes_cultures
                 SET nom = ?, famille = ?, duree_cycle_jours = ?, mois_semis_debut = ?, mois_semis_fin = ?, besoin_eau = ?, description = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $variete->getNom(), $variete->getFamille(), $variete->getDureeCycleJours(),
                $variete->getMoisSemisDebut(), $variete->getMoisSemisFin(), $variete->getBesoinEau(), $variete->getDescription(), $id,
            ]);

            if ($ancienne->getDureeCycleJours() !== $variete->getDureeCycleJours()) {
                $stmt = $this->db->prepare(
                    "UPDATE plantations
                     SET date_recolte_prevue = DATE_ADD(date_semis, INTERVAL ? DAY)
                     WHERE variete_id = ? AND statut IN ('semee', 'en_croissance', 'prete')"
                );
                $stmt->execute([$variete->getDureeCycleJours(), $id]);
            }
            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollBack();
            return ['_global' => 'Erreur lors de la mise à jour de la variété.'];
        }
        return [];
    }

    public function supprimerVariete(int $id, ?string $csrf): array
    {
        if (!AuthController::verifyCsrf($csrf)) {
            return ['_global' => 'Session expirée (jeton CSRF invalide). Rechargez la page.'];
        }
        $variete = $this->trouverVariete($id);
        if ($variete === null) {
            return ['_global' => 'Variété introuvable.'];
        }
        if ($variete->getNbPlantations() > 0) {
            return ['_global' => sprintf('Impossible de supprimer « %s » : elle est utilisée par %d plantation(s).', $variete->getNom(), $variete->getNbPlantations())];
        }
        $this->db->prepare('DELETE FROM varietes_cultures WHERE id = ?')->execute([$id]);
        return [];
    }

    private function construireVariete(array $post, ?int $id): array
    {
        $e = [];
        $nom = trim($post['nom'] ?? '');
        $famille = $post['famille'] ?? '';
        $duree = filter_var($post['duree_cycle_jours'] ?? '', FILTER_VALIDATE_INT);
        $debut = filter_var($post['mois_semis_debut'] ?? '', FILTER_VALIDATE_INT);
        $fin = filter_var($post['mois_semis_fin'] ?? '', FILTER_VALIDATE_INT);
        $eau = $post['besoin_eau'] ?? '';
        $description = trim($post['description'] ?? '');

        if (!preg_match('/^[\p{L}0-9 \'\-]{2,80}$/u', $nom)) {
            $e['nom'] = 'Nom requis : 2 à 80 caractères (lettres, chiffres, espaces, apostrophes, tirets).';
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM varietes_cultures WHERE nom = ? AND id <> ?');
            $stmt->execute([$nom, $id ?? 0]);
            if ((int) $stmt->fetchColumn() > 0) {
                $e['nom'] = 'Cette variété existe déjà dans le catalogue.';
            }
        }
        if (!isset(VarieteCultureModel::FAMILLES[$famille])) {
            $e['famille'] = 'Choisissez une famille de culture.';
        }
        if ($duree === false || $duree < 20 || $duree > 400) {
            $e['duree_cycle_jours'] = 'La durée du cycle doit être un nombre entier entre 20 et 400 jours.';
        }
        if ($debut === false || $debut < 1 || $debut > 12) {
            $e['mois_semis_debut'] = 'Mois de début de semis invalide.';
        }
        if ($fin === false || $fin < 1 || $fin > 12) {
            $e['mois_semis_fin'] = 'Mois de fin de semis invalide.';
        }
        if (!isset(VarieteCultureModel::BESOINS_EAU[$eau])) {
            $e['besoin_eau'] = 'Indiquez le besoin en eau.';
        }
        if (mb_strlen($description) > 255) {
            $e['description'] = '255 caractères maximum.';
        }

        $variete = new VarieteCultureModel(
            $id, $nom, (string) $famille, (int) $duree, (int) $debut, (int) $fin, (string) $eau,
            $description !== '' ? $description : null
        );
        return [$variete, $e];
    }

    public function listerPlantations(array $filtres = []): array
    {
        $sql = "SELECT p.*, v.nom AS variete_nom, v.famille AS variete_famille, v.duree_cycle_jours,
                       CONCAT(u.prenom, ' ', u.nom) AS agriculteur_nom
                FROM plantations p
                JOIN varietes_cultures v ON v.id = p.variete_id
                JOIN users u ON u.id = p.agriculteur_id
                WHERE 1 = 1";
        $params = [];
        if (!empty($filtres['statut']) && isset(PlantationModel::STATUTS[$filtres['statut']])) {
            $sql .= ' AND p.statut = ?';
            $params[] = $filtres['statut'];
        }
        if (!empty($filtres['variete'])) {
            $sql .= ' AND p.variete_id = ?';
            $params[] = (int) $filtres['variete'];
        }
        if (!empty($filtres['agriculteur'])) {
            $sql .= ' AND p.agriculteur_id = ?';
            $params[] = (int) $filtres['agriculteur'];
        }
        if (!empty($filtres['parcelle'])) {
            $sql .= ' AND p.parcelle LIKE ?';
            $params[] = '%' . $filtres['parcelle'] . '%';
        }
        $sql .= " ORDER BY FIELD(p.statut, 'prete', 'en_croissance', 'semee', 'recoltee', 'echec'), p.date_recolte_prevue";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $liste = [];
        foreach ($stmt->fetchAll() as $row) {
            $liste[] = PlantationModel::fromArray($row);
        }
        return $liste;
    }

    public function superficieParFamille(): array
    {
        $stmt = $this->db->query(
            "SELECT v.famille, COUNT(p.id) AS nb, COALESCE(SUM(p.superficie_ha), 0) AS hectares
             FROM plantations p
             JOIN varietes_cultures v ON v.id = p.variete_id
             WHERE p.statut IN ('semee', 'en_croissance', 'prete')
             GROUP BY v.famille
             ORDER BY hectares DESC"
        );
        return $stmt->fetchAll();
    }

    public function recoltesPrevuesParMois(): array
    {
        $stmt = $this->db->query(
            "SELECT DATE_FORMAT(date_recolte_prevue, '%Y-%m') AS mois, COUNT(*) AS nb, SUM(superficie_ha) AS hectares
             FROM plantations
             WHERE statut IN ('semee', 'en_croissance', 'prete')
               AND date_recolte_prevue BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 6 MONTH)
             GROUP BY mois
             ORDER BY mois"
        );
        return $stmt->fetchAll();
    }

    public function genererCalendrierIcs(int $agriculteurId): string
    {
        $echapper = static fn(string $texte): string => str_replace(["\\", ';', ',', "\n"], ["\\\\", '\\;', '\\,', '\\n'], $texte);
        $lignes = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//AgriPulse//Calendrier des cultures//FR',
            'CALSCALE:GREGORIAN',
            'X-WR-CALNAME:AgriPulse - Mes récoltes prévues',
        ];
        foreach ($this->listerPlantations(['agriculteur' => $agriculteurId]) as $p) {
            if (!$p->estActive()) {
                continue;
            }
            $jour = date('Ymd', strtotime($p->getDateRecoltePrevue()));
            $lendemain = date('Ymd', strtotime($p->getDateRecoltePrevue() . ' +1 day'));
            $lignes[] = 'BEGIN:VEVENT';
            $lignes[] = 'UID:plantation-' . $p->getId() . '@agripulse';
            $lignes[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
            $lignes[] = 'DTSTART;VALUE=DATE:' . $jour;
            $lignes[] = 'DTEND;VALUE=DATE:' . $lendemain;
            $lignes[] = 'SUMMARY:' . $echapper('Récolte : ' . $p->getVarieteNom() . ' (' . $p->getParcelle() . ')');
            $lignes[] = 'DESCRIPTION:' . $echapper('Semis le ' . date('d/m/Y', strtotime($p->getDateSemis())) . ' · ' . number_format($p->getSuperficieHa(), 2, ',', ' ') . ' ha · ' . $p->getAvancement() . ' % du cycle');
            $lignes[] = 'BEGIN:VALARM';
            $lignes[] = 'TRIGGER:-P3D';
            $lignes[] = 'ACTION:DISPLAY';
            $lignes[] = 'DESCRIPTION:' . $echapper('Récolte dans 3 jours : ' . $p->getVarieteNom());
            $lignes[] = 'END:VALARM';
            $lignes[] = 'END:VEVENT';
        }
        $lignes[] = 'END:VCALENDAR';
        return implode("\r\n", $lignes) . "\r\n";
    }

    public function trouverPlantation(int $id): ?PlantationModel
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, v.nom AS variete_nom, v.famille AS variete_famille, v.duree_cycle_jours,
                    CONCAT(u.prenom, ' ', u.nom) AS agriculteur_nom
             FROM plantations p
             JOIN varietes_cultures v ON v.id = p.variete_id
             JOIN users u ON u.id = p.agriculteur_id
             WHERE p.id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? PlantationModel::fromArray($row) : null;
    }

    public function listerAgriculteurs(): array
    {
        return $this->db->query(
            "SELECT u.id, CONCAT(u.prenom, ' ', u.nom) AS nom
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE r.nom = 'agriculteur' AND u.statut = 'verifie'
             ORDER BY u.nom"
        )->fetchAll();
    }

    public function compterParStatut(int $agriculteurId = 0): array
    {
        $sql = 'SELECT statut, COUNT(*) AS nb, COALESCE(SUM(superficie_ha), 0) AS ha FROM plantations';
        $params = [];
        if ($agriculteurId > 0) {
            $sql .= ' WHERE agriculteur_id = ?';
            $params[] = $agriculteurId;
        }
        $stmt = $this->db->prepare($sql . ' GROUP BY statut');
        $stmt->execute($params);
        $res = array_fill_keys(array_keys(PlantationModel::STATUTS), ['nb' => 0, 'ha' => 0.0]);
        foreach ($stmt->fetchAll() as $row) {
            $res[$row['statut']] = ['nb' => (int) $row['nb'], 'ha' => (float) $row['ha']];
        }
        return $res;
    }

    public function ajouterPlantation(array $post, ?int $agriculteurConnecte = null): array
    {
        if (!AuthController::verifyCsrf($post['csrf_token'] ?? null)) {
            return ['_global' => 'Session expirée (jeton CSRF invalide). Rechargez la page.'];
        }
        [$p, $erreurs] = $this->construirePlantation($post, null, $agriculteurConnecte);
        if ($erreurs) {
            return $erreurs;
        }
        $stmt = $this->db->prepare(
            'INSERT INTO plantations (variete_id, agriculteur_id, parcelle, superficie_ha, date_semis, date_recolte_prevue, mode_culture, statut, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $p->getVarieteId(), $p->getAgriculteurId(), $p->getParcelle(), $p->getSuperficieHa(), $p->getDateSemis(),
            $p->getDateRecoltePrevue(), $p->getModeCulture(), $p->getStatut(), $p->getNotes(),
        ]);
        return [];
    }

    public function modifierPlantation(array $post, ?int $agriculteurConnecte = null): array
    {
        if (!AuthController::verifyCsrf($post['csrf_token'] ?? null)) {
            return ['_global' => 'Session expirée (jeton CSRF invalide). Rechargez la page.'];
        }
        $id = (int) ($post['id'] ?? 0);
        $actuelle = $this->trouverPlantation($id);
        if ($actuelle === null) {
            return ['_global' => 'Plantation introuvable.'];
        }
        if ($agriculteurConnecte !== null && $actuelle->getAgriculteurId() !== $agriculteurConnecte) {
            return ['_global' => 'Accès refusé : cette plantation ne vous appartient pas.'];
        }
        [$p, $erreurs] = $this->construirePlantation($post, $actuelle, $agriculteurConnecte);
        if ($erreurs) {
            return $erreurs;
        }
        $stmt = $this->db->prepare(
            'UPDATE plantations
             SET variete_id = ?, agriculteur_id = ?, parcelle = ?, superficie_ha = ?, date_semis = ?,
                 date_recolte_prevue = ?, mode_culture = ?, statut = ?, notes = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $p->getVarieteId(), $p->getAgriculteurId(), $p->getParcelle(), $p->getSuperficieHa(), $p->getDateSemis(),
            $p->getDateRecoltePrevue(), $p->getModeCulture(), $p->getStatut(), $p->getNotes(), $id,
        ]);
        return [];
    }

    public function supprimerPlantation(int $id, ?string $csrf, ?int $agriculteurConnecte = null): array
    {
        if (!AuthController::verifyCsrf($csrf)) {
            return ['_global' => 'Session expirée (jeton CSRF invalide). Rechargez la page.'];
        }
        $p = $this->trouverPlantation($id);
        if ($p === null) {
            return ['_global' => 'Plantation introuvable.'];
        }
        if ($agriculteurConnecte !== null && $p->getAgriculteurId() !== $agriculteurConnecte) {
            return ['_global' => 'Accès refusé : cette plantation ne vous appartient pas.'];
        }
        if ($p->getStatut() === 'recoltee') {
            return ['_global' => 'Une plantation récoltée fait partie de l\'historique de rotation de la parcelle : elle ne peut pas être supprimée.'];
        }
        $this->db->prepare('DELETE FROM plantations WHERE id = ?')->execute([$id]);
        return [];
    }

    private function construirePlantation(array $post, ?PlantationModel $actuelle, ?int $agriculteurConnecte): array
    {
        $e = [];
        $varieteId = (int) ($post['variete_id'] ?? 0);
        $agriculteurId = $agriculteurConnecte ?? (int) ($post['agriculteur_id'] ?? 0);
        $parcelle = trim($post['parcelle'] ?? '');
        $superficie = filter_var(str_replace(',', '.', $post['superficie_ha'] ?? ''), FILTER_VALIDATE_FLOAT);
        $dateSemis = $post['date_semis'] ?? '';
        $mode = $post['mode_culture'] ?? '';
        $statut = $post['statut'] ?? 'semee';
        $notes = trim($post['notes'] ?? '');

        $variete = $varieteId > 0 ? $this->trouverVariete($varieteId) : null;
        if ($variete === null) {
            $e['variete_id'] = 'Choisissez une variété du catalogue.';
        }

        if ($agriculteurConnecte === null) {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id
                 WHERE u.id = ? AND r.nom = 'agriculteur' AND u.statut = 'verifie'"
            );
            $stmt->execute([$agriculteurId]);
            if ((int) $stmt->fetchColumn() === 0) {
                $e['agriculteur_id'] = 'Choisissez un agriculteur vérifié.';
            }
        }

        if (!preg_match('/^[\p{L}0-9 \'\-]{2,80}$/u', $parcelle)) {
            $e['parcelle'] = 'Nom de parcelle requis : 2 à 80 caractères (lettres, chiffres, espaces, tirets).';
        }
        if ($superficie === false || $superficie <= 0 || $superficie > 500) {
            $e['superficie_ha'] = 'Superficie entre 0,01 et 500 hectares.';
        }
        if (!isset(PlantationModel::MODES[$mode])) {
            $e['mode_culture'] = 'Choisissez un mode de culture.';
        }
        if (mb_strlen($notes) > 255) {
            $e['notes'] = '255 caractères maximum.';
        }

        $date = DateTime::createFromFormat('!Y-m-d', $dateSemis);
        $dateOk = $date !== false && $date->format('Y-m-d') === $dateSemis;
        if (!$dateOk) {
            $e['date_semis'] = 'Date de semis invalide.';
        } else {
            $limiteFutur = (new DateTime('today'))->modify('+' . self::JOURS_MAX_ANTICIPATION . ' days');
            $limitePasse = (new DateTime('today'))->modify('-2 years');
            if ($date > $limiteFutur) {
                $e['date_semis'] = 'Un semis ne peut pas être planifié plus de ' . self::JOURS_MAX_ANTICIPATION . ' jours à l\'avance.';
            } elseif ($date < $limitePasse) {
                $e['date_semis'] = 'La date de semis ne peut pas remonter à plus de 2 ans.';
            } elseif ($variete !== null && !$variete->accepteSemisEnMois((int) $date->format('n'))) {
                $e['date_semis'] = sprintf('Hors calendrier : « %s » se sème de %s à %s.', $variete->getNom(),
                    mb_strtolower(VarieteCultureModel::MOIS[$variete->getMoisSemisDebut()]), mb_strtolower(VarieteCultureModel::MOIS[$variete->getMoisSemisFin()]));
            }
        }

        $dateRecolte = ($dateOk && $variete !== null) ? $variete->calculerDateRecolte($dateSemis) : '';

        $plantation = new PlantationModel(
            $actuelle?->getId(), $varieteId, $agriculteurId, $parcelle, $superficie !== false ? round((float) $superficie, 2) : 0.0,
            $dateSemis, $dateRecolte, (string) $mode, (string) $statut, $notes !== '' ? $notes : null
        );

        if (!isset(PlantationModel::STATUTS[$statut])) {
            $e['statut'] = 'Statut invalide.';
        } elseif ($actuelle === null && !in_array($statut, ['semee', 'en_croissance'], true)) {
            $e['statut'] = 'Une nouvelle plantation commence au statut « Semée » ou « En croissance ».';
        } elseif ($actuelle !== null && !PlantationModel::transitionAutorisee($actuelle->getStatut(), $statut)) {
            $e['statut'] = sprintf('Transition impossible : « %s » → « %s ». Le statut ne peut qu\'avancer, et une plantation terminée est figée.',
                $actuelle->getStatutLibelle(), PlantationModel::STATUTS[$statut]);
        } elseif (in_array($statut, ['prete', 'recoltee'], true) && $dateRecolte !== '' && $plantation->getAvancement() < self::AVANCEMENT_MIN_RECOLTE) {
            $e['statut'] = sprintf('Trop tôt : la culture n\'est qu\'à %d %% de son cycle (minimum %d %% pour « %s »).',
                $plantation->getAvancement(), self::AVANCEMENT_MIN_RECOLTE, PlantationModel::STATUTS[$statut]);
        }

        if (!isset($e['parcelle']) && !isset($e['date_semis']) && $dateRecolte !== '' && in_array($statut, PlantationModel::STATUTS_ACTIFS, true)) {
            $stmt = $this->db->prepare(
                "SELECT p.date_semis, p.date_recolte_prevue, v.nom
                 FROM plantations p JOIN varietes_cultures v ON v.id = p.variete_id
                 WHERE p.agriculteur_id = ? AND LOWER(p.parcelle) = LOWER(?) AND p.id <> ?
                   AND p.statut IN ('semee', 'en_croissance', 'prete')
                   AND p.date_semis <= ? AND p.date_recolte_prevue >= ?
                 LIMIT 1"
            );
            $stmt->execute([$agriculteurId, $parcelle, $actuelle?->getId() ?? 0, $dateRecolte, $dateSemis]);
            if ($conflit = $stmt->fetch()) {
                $e['parcelle'] = sprintf('Parcelle déjà occupée par « %s » jusqu\'au %s : une seule culture active par parcelle (rotation).',
                    $conflit['nom'], date('d/m/Y', strtotime($conflit['date_recolte_prevue'])));
            }
        }

        return [$plantation, $e];
    }
}
