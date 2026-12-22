<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/AtelierEcoModel.php';
require_once __DIR__ . '/../models/SessionAtelierModel.php';

class AtelierController
{
    private const DELAI_ORGANISATION_JOURS = 3;
    private const HORIZON_MOIS = 6;
    private const HEURE_OUVERTURE = '08:00';
    private const HEURE_FERMETURE = '20:00';
    private const PLACES_MIN = 5;

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnexion();
    }

    public function ateliers(string $theme = '', bool $actifsSeulement = false): array
    {
        $sql = "SELECT a.*, (SELECT COUNT(*) FROM sessions_atelier s
                             WHERE s.atelier_id = a.id AND s.statut <> 'annulee' AND s.date_session >= CURDATE()) AS nb_sessions
                FROM ateliers a WHERE 1 = 1";
        $parametres = [];
        if ($theme !== '') {
            $sql .= ' AND a.theme = :theme';
            $parametres['theme'] = $theme;
        }
        if ($actifsSeulement) {
            $sql .= ' AND a.actif = 1';
        }
        $sql .= ' ORDER BY a.actif DESC, a.titre';

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);
        return array_map([AtelierEcoModel::class, 'hydrate'], $requete->fetchAll());
    }

    public function atelier(int $id): ?AtelierEcoModel
    {
        $requete = $this->pdo->prepare('SELECT * FROM ateliers WHERE id = :id');
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();
        return $ligne ? AtelierEcoModel::hydrate($ligne) : null;
    }

    public function ajouterAtelier(array $post): array
    {
        $erreurs = $this->controlerAtelier($post);
        if ($erreurs) {
            return $erreurs;
        }
        $requete = $this->pdo->prepare(
            'INSERT INTO ateliers (titre, theme, description, duree_heures, capacite_max, niveau, actif)
             VALUES (:titre, :theme, :description, :duree_heures, :capacite_max, :niveau, :actif)'
        );
        $requete->execute($this->valeursAtelier($post));
        return [];
    }

    public function modifierAtelier(int $id, array $post): array
    {
        $atelier = $this->atelier($id);
        if ($atelier === null) {
            return ['Atelier introuvable.'];
        }
        $erreurs = $this->controlerAtelier($post);

        $placesMax = $this->pdo->prepare(
            "SELECT COALESCE(MAX(places), 0) FROM sessions_atelier
             WHERE atelier_id = :id AND statut <> 'annulee' AND date_session >= CURDATE()"
        );
        $placesMax->execute(['id' => $id]);
        $plusGrandeSession = (int) $placesMax->fetchColumn();
        if (is_numeric($post['capacite_max'] ?? '') && (int) $post['capacite_max'] < $plusGrandeSession) {
            $erreurs[] = "Impossible de réduire la capacité à moins de $plusGrandeSession : une session à venir a déjà ce nombre de places.";
        }
        if ($erreurs) {
            return $erreurs;
        }

        $valeurs = $this->valeursAtelier($post);
        $valeurs['id'] = $id;
        $requete = $this->pdo->prepare(
            'UPDATE ateliers SET titre = :titre, theme = :theme, description = :description, duree_heures = :duree_heures,
                    capacite_max = :capacite_max, niveau = :niveau, actif = :actif
             WHERE id = :id'
        );
        $requete->execute($valeurs);
        return [];
    }

    public function supprimerAtelier(int $id): array
    {
        $requete = $this->pdo->prepare("SELECT COUNT(*) FROM sessions_atelier WHERE atelier_id = :id AND statut <> 'annulee'");
        $requete->execute(['id' => $id]);
        if ((int) $requete->fetchColumn() > 0) {
            return ['Cet atelier a des sessions : désactivez-le plutôt que de le supprimer.'];
        }
        $this->pdo->prepare('DELETE FROM sessions_atelier WHERE atelier_id = :id')->execute(['id' => $id]);
        $this->pdo->prepare('DELETE FROM ateliers WHERE id = :id')->execute(['id' => $id]);
        return [];
    }

    public function sessions(array $filtres = []): array
    {
        $sql = "SELECT s.*, a.titre AS atelier_titre, a.theme AS atelier_theme, CONCAT(u.prenom, ' ', u.nom) AS animateur_nom
                FROM sessions_atelier s
                JOIN ateliers a ON a.id = s.atelier_id
                JOIN users u ON u.id = s.animateur_id
                WHERE 1 = 1";
        $parametres = [];
        if (!empty($filtres['atelier'])) {
            $sql .= ' AND s.atelier_id = :atelier';
            $parametres['atelier'] = (int) $filtres['atelier'];
        }
        if (!empty($filtres['statut'])) {
            $sql .= ' AND s.statut = :statut';
            $parametres['statut'] = $filtres['statut'];
        }
        if (!empty($filtres['animateur'])) {
            $sql .= ' AND s.animateur_id = :animateur';
            $parametres['animateur'] = (int) $filtres['animateur'];
        }
        if (!empty($filtres['a_venir'])) {
            $sql .= ' AND s.date_session >= CURDATE()';
        }
        $sql .= ' ORDER BY s.date_session, s.heure_debut';

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);
        return array_map([SessionAtelierModel::class, 'hydrate'], $requete->fetchAll());
    }

    public function session(int $id): ?SessionAtelierModel
    {
        $requete = $this->pdo->prepare(
            "SELECT s.*, a.titre AS atelier_titre, a.theme AS atelier_theme, CONCAT(u.prenom, ' ', u.nom) AS animateur_nom
             FROM sessions_atelier s
             JOIN ateliers a ON a.id = s.atelier_id
             JOIN users u ON u.id = s.animateur_id
             WHERE s.id = :id"
        );
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();
        return $ligne ? SessionAtelierModel::hydrate($ligne) : null;
    }

    public function sessionPublique(int $id): ?SessionAtelierModel
    {
        $session = $this->session($id);
        return ($session !== null && $session->getStatut() === 'confirmee') ? $session : null;
    }

    public function genererIcsSession(SessionAtelierModel $session): string
    {
        $echapper = static fn(string $texte): string => str_replace(["\\", ';', ',', "\n"], ["\\\\", '\\;', '\\,', '\\n'], $texte);
        $jour = str_replace('-', '', $session->getDateSession());
        $debut = $jour . 'T' . str_replace(':', '', $session->getHeureDebut()) . '00';
        $fin = $jour . 'T' . str_replace(':', '', $session->getHeureFin()) . '00';
        $lignes = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//AgriPulse//Ateliers ecologiques//FR',
            'CALSCALE:GREGORIAN',
            'BEGIN:VTIMEZONE',
            'TZID:Africa/Tunis',
            'BEGIN:STANDARD',
            'DTSTART:19700101T000000',
            'TZOFFSETFROM:+0100',
            'TZOFFSETTO:+0100',
            'TZNAME:CET',
            'END:STANDARD',
            'END:VTIMEZONE',
            'BEGIN:VEVENT',
            'UID:session-atelier-' . $session->getId() . '@agripulse',
            'DTSTAMP:' . gmdate('Ymd\THis\Z'),
            'DTSTART;TZID=Africa/Tunis:' . $debut,
            'DTEND;TZID=Africa/Tunis:' . $fin,
            'SUMMARY:' . $echapper('Atelier AgriPulse : ' . $session->getAtelierTitre()),
            'LOCATION:' . $echapper($session->getLieu()),
            'DESCRIPTION:' . $echapper('Animé par ' . $session->getAnimateurNom() . ' · ' . $session->getPlaces() . ' places · Billet n° ' . $this->numeroBillet($session)),
            'BEGIN:VALARM',
            'TRIGGER:-P1D',
            'ACTION:DISPLAY',
            'DESCRIPTION:' . $echapper('Demain : ' . $session->getAtelierTitre()),
            'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR',
        ];
        return implode("\r\n", $lignes) . "\r\n";
    }

    public function numeroBillet(SessionAtelierModel $session): string
    {
        return sprintf('AP-ATL-%s-%04d', str_replace('-', '', $session->getDateSession()), $session->getId());
    }

    public function animateurs(): array
    {
        return $this->pdo->query(
            "SELECT u.id, CONCAT(u.prenom, ' ', u.nom) AS nom
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE r.nom = 'agriculteur' AND u.statut = 'verifie'
             ORDER BY u.nom"
        )->fetchAll();
    }

    public function proposerSession(array $post, int $animateurId, string $statut = 'proposee'): array
    {
        [$erreurs, $heureFin] = $this->controlerSession($post, $animateurId, 0);
        if ($animateurId <= 0) {
            $erreurs[] = 'Veuillez choisir un animateur.';
        }
        if ($erreurs) {
            return $erreurs;
        }
        $requete = $this->pdo->prepare(
            'INSERT INTO sessions_atelier (atelier_id, animateur_id, date_session, heure_debut, heure_fin, lieu, places, statut)
             VALUES (:atelier_id, :animateur_id, :date_session, :heure_debut, :heure_fin, :lieu, :places, :statut)'
        );
        $requete->execute([
            'atelier_id'   => (int) $post['atelier_id'],
            'animateur_id' => $animateurId,
            'date_session' => $post['date_session'],
            'heure_debut'  => $post['heure_debut'],
            'heure_fin'    => $heureFin,
            'lieu'         => trim($post['lieu']),
            'places'       => (int) $post['places'],
            'statut'       => $statut,
        ]);
        return [];
    }

    public function modifierSession(int $id, array $post, ?int $animateurConnecte = null): array
    {
        $session = $this->session($id);
        if ($session === null) {
            return ['Session introuvable.'];
        }
        if ($animateurConnecte !== null && $session->getAnimateurId() !== $animateurConnecte) {
            return ['Vous ne pouvez modifier que les sessions que vous animez.'];
        }
        if ($animateurConnecte !== null && !$session->estModifiableParAnimateur()) {
            return ["Cette session a déjà été confirmée par l'administrateur : elle ne peut plus être modifiée."];
        }

        [$erreurs, $heureFin] = $this->controlerSession($post, $session->getAnimateurId(), $id);
        $statut = $animateurConnecte === null ? ($post['statut'] ?? '') : $session->getStatut();
        if (!array_key_exists($statut, SessionAtelierModel::STATUTS)) {
            $erreurs[] = 'Statut de session invalide.';
        }
        if ($erreurs) {
            return $erreurs;
        }

        $requete = $this->pdo->prepare(
            'UPDATE sessions_atelier
             SET atelier_id = :atelier_id, date_session = :date_session, heure_debut = :heure_debut, heure_fin = :heure_fin,
                 lieu = :lieu, places = :places, statut = :statut
             WHERE id = :id'
        );
        $requete->execute([
            'atelier_id'   => (int) $post['atelier_id'],
            'date_session' => $post['date_session'],
            'heure_debut'  => $post['heure_debut'],
            'heure_fin'    => $heureFin,
            'lieu'         => trim($post['lieu']),
            'places'       => (int) $post['places'],
            'statut'       => $statut,
            'id'           => $id,
        ]);
        return [];
    }

    public function annulerSession(int $id, int $animateurConnecte): array
    {
        $session = $this->session($id);
        if ($session === null || $session->getAnimateurId() !== $animateurConnecte) {
            return ['Session introuvable.'];
        }
        if (!$session->estModifiableParAnimateur()) {
            return ['Seule une session proposée et à venir peut être annulée.'];
        }
        $this->pdo->prepare("UPDATE sessions_atelier SET statut = 'annulee' WHERE id = :id")->execute(['id' => $id]);
        return [];
    }

    public function supprimerSession(int $id): array
    {
        if ($this->session($id) === null) {
            return ['Session introuvable.'];
        }
        $this->pdo->prepare('DELETE FROM sessions_atelier WHERE id = :id')->execute(['id' => $id]);
        return [];
    }

    private function controlerAtelier(array $post): array
    {
        $erreurs = [];
        $titre = trim($post['titre'] ?? '');
        $description = trim($post['description'] ?? '');
        $duree = $post['duree_heures'] ?? '';
        $capacite = $post['capacite_max'] ?? '';

        if (mb_strlen($titre) < 5 || mb_strlen($titre) > 100) {
            $erreurs[] = 'Le titre doit contenir entre 5 et 100 caractères.';
        }
        if (!array_key_exists($post['theme'] ?? '', AtelierEcoModel::THEMES)) {
            $erreurs[] = 'Veuillez choisir un thème.';
        }
        if (mb_strlen($description) < 20 || mb_strlen($description) > 500) {
            $erreurs[] = 'La description doit contenir entre 20 et 500 caractères.';
        }
        if (!ctype_digit((string) $duree) || (int) $duree < 1 || (int) $duree > 8) {
            $erreurs[] = 'La durée doit être un nombre entier entre 1 et 8 heures.';
        }
        if (!ctype_digit((string) $capacite) || (int) $capacite < self::PLACES_MIN || (int) $capacite > 50) {
            $erreurs[] = 'La capacité maximale doit être comprise entre ' . self::PLACES_MIN . ' et 50 participants.';
        }
        if (!array_key_exists($post['niveau'] ?? '', AtelierEcoModel::NIVEAUX)) {
            $erreurs[] = 'Veuillez choisir un niveau.';
        }
        return $erreurs;
    }

    private function valeursAtelier(array $post): array
    {
        return [
            'titre'        => trim($post['titre']),
            'theme'        => $post['theme'],
            'description'  => trim($post['description']),
            'duree_heures' => (int) $post['duree_heures'],
            'capacite_max' => (int) $post['capacite_max'],
            'niveau'       => $post['niveau'],
            'actif'        => isset($post['actif']) ? 1 : 0,
        ];
    }
   
    private function controlerSession(array $post, int $animateurId, int $idExclu): array
    {
        $erreurs = [];
        $heureFin = '';
        $atelier = $this->atelier((int) ($post['atelier_id'] ?? 0));
        $date = $post['date_session'] ?? '';
        $heureDebut = $post['heure_debut'] ?? '';
        $lieu = trim($post['lieu'] ?? '');
        $places = $post['places'] ?? '';

        if ($atelier === null) {
            $erreurs[] = 'Veuillez choisir un atelier.';
        } elseif (!$atelier->isActif()) {
            $erreurs[] = "L'atelier « " . $atelier->getTitre() . " » est désactivé : aucune nouvelle session n'est possible.";
        }

        $dateMin = date('Y-m-d', strtotime('+' . self::DELAI_ORGANISATION_JOURS . ' days'));
        $dateMax = date('Y-m-d', strtotime('+' . self::HORIZON_MOIS . ' months'));
        $dateInchangee = $idExclu > 0 && $this->session($idExclu)?->getDateSession() === $date;
        $objetDate = DateTime::createFromFormat('Y-m-d', $date);
        if ($objetDate === false || $objetDate->format('Y-m-d') !== $date) {
            $erreurs[] = 'La date de la session est obligatoire.';
        } elseif (!$dateInchangee && $date < $dateMin) {
            $erreurs[] = 'Une session doit être planifiée au moins ' . self::DELAI_ORGANISATION_JOURS . ' jours à l\'avance.';
        } elseif (!$dateInchangee && $date > $dateMax) {
            $erreurs[] = 'Une session ne peut pas être planifiée à plus de ' . self::HORIZON_MOIS . ' mois.';
        }

        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $heureDebut)) {
            $erreurs[] = "L'heure de début est obligatoire.";
        } elseif ($atelier !== null) {
            $heureFin = SessionAtelierModel::calculerHeureFin($heureDebut, $atelier->getDureeHeures());
            if ($heureDebut < self::HEURE_OUVERTURE || $heureFin > self::HEURE_FERMETURE || $heureFin < $heureDebut) {
                $erreurs[] = 'La session doit se dérouler entre ' . self::HEURE_OUVERTURE . ' et ' . self::HEURE_FERMETURE
                    . ' (fin calculée : ' . $heureFin . ').';
            }
        }

        if (!preg_match("/^[\p{L}0-9\s,'\-]{3,80}$/u", $lieu)) {
            $erreurs[] = 'Le lieu doit contenir entre 3 et 80 caractères (lettres, chiffres, virgules).';
        }

        if (!ctype_digit((string) $places)) {
            $erreurs[] = 'Le nombre de places est obligatoire.';
        } elseif ($atelier !== null && ((int) $places < self::PLACES_MIN || (int) $places > $atelier->getCapaciteMax())) {
            $erreurs[] = 'Le nombre de places doit être compris entre ' . self::PLACES_MIN . ' et ' . $atelier->getCapaciteMax()
                . ' (capacité de cet atelier).';
        }

        if (empty($erreurs) && $animateurId > 0) {
            $requete = $this->pdo->prepare(
                "SELECT COUNT(*) FROM sessions_atelier
                 WHERE animateur_id = :animateur AND date_session = :date_session AND statut <> 'annulee' AND id <> :id"
            );
            $requete->execute(['animateur' => $animateurId, 'date_session' => $date, 'id' => $idExclu]);
            if ((int) $requete->fetchColumn() > 0) {
                $erreurs[] = 'Cet animateur anime déjà une session ce jour-là.';
            }
        }

        return [$erreurs, $heureFin];
    }
}