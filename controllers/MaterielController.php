<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/MaterielModel.php';
require_once __DIR__ . '/../models/ReservationModel.php';

class MaterielController
{
    private const DUREE_MAX_JOURS = 30;

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnexion();
    }

    public function listerMateriels(string $categorie = ''): array
    {
        if ($categorie !== '') {
            $requete = $this->pdo->prepare('SELECT * FROM materiels WHERE categorie = :categorie ORDER BY nom');
            $requete->execute(['categorie' => $categorie]);
        } else {
            $requete = $this->pdo->query('SELECT * FROM materiels ORDER BY nom');
        }

        $materiels = [];
        foreach ($requete->fetchAll() as $ligne) {
            $materiels[] = MaterielModel::fromArray($ligne);
        }
        return $materiels;
    }

    public function getMateriel(int $id): ?MaterielModel
    {
        $requete = $this->pdo->prepare('SELECT * FROM materiels WHERE id = :id');
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();
        return $ligne ? MaterielModel::fromArray($ligne) : null;
    }

    public function ajouterMateriel(array $donnees): array
    {
        $erreurs = $this->validerMateriel($donnees);
        if (!empty($erreurs)) {
            return $erreurs;
        }

        $requete = $this->pdo->prepare(
            'INSERT INTO materiels (nom, categorie, description, prix_jour, localisation, etat)
             VALUES (:nom, :categorie, :description, :prix_jour, :localisation, :etat)'
        );
        $requete->execute($this->preparerMateriel($donnees));
        return [];
    }

    public function modifierMateriel(int $id, array $donnees): array
    {
        if ($this->getMateriel($id) === null) {
            return ['Matériel introuvable.'];
        }

        $erreurs = $this->validerMateriel($donnees);
        if (!empty($erreurs)) {
            return $erreurs;
        }

        $valeurs = $this->preparerMateriel($donnees);
        $valeurs['id'] = $id;
        $requete = $this->pdo->prepare(
            'UPDATE materiels
             SET nom = :nom, categorie = :categorie, description = :description,
                 prix_jour = :prix_jour, localisation = :localisation, etat = :etat
             WHERE id = :id'
        );
        $requete->execute($valeurs);
        return [];
    }

    public function supprimerMateriel(int $id): array
    {
        $requete = $this->pdo->prepare(
            "SELECT COUNT(*) FROM reservations WHERE materiel_id = :id AND statut <> 'annulee'"
        );
        $requete->execute(['id' => $id]);
        if ((int) $requete->fetchColumn() > 0) {
            return ['Ce matériel a des réservations en cours : annulez-les avant de le supprimer.'];
        }

        $this->pdo->prepare('DELETE FROM reservations WHERE materiel_id = :id')->execute(['id' => $id]);
        $this->pdo->prepare('DELETE FROM materiels WHERE id = :id')->execute(['id' => $id]);
        return [];
    }

    private function validerMateriel(array $donnees): array
    {
        $erreurs = [];
        $nom = trim($donnees['nom'] ?? '');
        $prix = $donnees['prix_jour'] ?? '';
        $localisation = trim($donnees['localisation'] ?? '');
        $description = trim($donnees['description'] ?? '');

        if (strlen($nom) < 3 || strlen($nom) > 100) {
            $erreurs[] = 'Le nom du matériel doit contenir entre 3 et 100 caractères.';
        }
        if (!array_key_exists($donnees['categorie'] ?? '', MaterielModel::CATEGORIES)) {
            $erreurs[] = 'Veuillez choisir une catégorie.';
        }
        if (!is_numeric($prix) || (float) $prix <= 0 || (float) $prix > 10000) {
            $erreurs[] = 'Le prix par jour doit être un nombre entre 1 et 10 000 DT.';
        }
        if (!preg_match('/^[a-zA-ZÀ-ÿ\s\-]{2,80}$/u', $localisation)) {
            $erreurs[] = 'La localisation doit contenir uniquement des lettres (ex : Béja).';
        }
        if (!array_key_exists($donnees['etat'] ?? '', MaterielModel::ETATS)) {
            $erreurs[] = "Veuillez choisir l'état du matériel.";
        }
        if (strlen($description) > 255) {
            $erreurs[] = 'La description ne doit pas dépasser 255 caractères.';
        }
        return $erreurs;
    }

    private function preparerMateriel(array $donnees): array
    {
        $description = trim($donnees['description'] ?? '');
        return [
            'nom'          => trim($donnees['nom']),
            'categorie'    => $donnees['categorie'],
            'description'  => $description !== '' ? $description : null,
            'prix_jour'    => round((float) $donnees['prix_jour'], 2),
            'localisation' => trim($donnees['localisation']),
            'etat'         => $donnees['etat'],
        ];
    }

    public function listerReservations(string $statut = '', int $userId = 0): array
    {
        $sql = "SELECT r.*, m.nom AS materiel_nom, CONCAT(u.prenom, ' ', u.nom) AS client_nom
                FROM reservations r
                JOIN materiels m ON m.id = r.materiel_id
                JOIN users u ON u.id = r.user_id
                WHERE 1 = 1";
        $parametres = [];

        if ($statut !== '') {
            $sql .= ' AND r.statut = :statut';
            $parametres['statut'] = $statut;
        }
        if ($userId > 0) {
            $sql .= ' AND r.user_id = :user_id';
            $parametres['user_id'] = $userId;
        }
        $sql .= ' ORDER BY r.date_debut DESC';

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        $reservations = [];
        foreach ($requete->fetchAll() as $ligne) {
            $reservations[] = ReservationModel::fromArray($ligne);
        }
        return $reservations;
    }

    public function getReservation(int $id): ?ReservationModel
    {
        $requete = $this->pdo->prepare(
            "SELECT r.*, m.nom AS materiel_nom, CONCAT(u.prenom, ' ', u.nom) AS client_nom
             FROM reservations r
             JOIN materiels m ON m.id = r.materiel_id
             JOIN users u ON u.id = r.user_id
             WHERE r.id = :id"
        );
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();
        return $ligne ? ReservationModel::fromArray($ligne) : null;
    }
     public function periodesReservees(int $reservationExclue = 0): array
    {
        $requete = $this->pdo->prepare(
            "SELECT materiel_id, date_debut, date_fin FROM reservations
             WHERE statut <> 'annulee' AND date_fin >= CURDATE() AND id <> :id
             ORDER BY date_debut"
        );
        $requete->execute(['id' => $reservationExclue]);
        $periodes = [];
        foreach ($requete->fetchAll() as $ligne) {
            $periodes[(int) $ligne['materiel_id']][] = [$ligne['date_debut'], $ligne['date_fin']];
        }
        return $periodes;
    }

    public function numeroFacture(ReservationModel $reservation): string
    {
        return sprintf('FAC-%s-%05d', date('Y', strtotime($reservation->getDateDebut())), $reservation->getId());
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

    public function ajouterReservation(array $donnees, int $userId): array
    {
        [$erreurs, $nbJours, $prixTotal] = $this->verifierReservation($donnees, 0);
        if ($userId <= 0) {
            $erreurs[] = 'Veuillez choisir un agriculteur.';
        }
        if (!empty($erreurs)) {
            return $erreurs;
        }

        $requete = $this->pdo->prepare(
            'INSERT INTO reservations (materiel_id, user_id, date_debut, date_fin, nb_jours, prix_total, statut, commentaire)
             VALUES (:materiel_id, :user_id, :date_debut, :date_fin, :nb_jours, :prix_total, :statut, :commentaire)'
        );
        $requete->execute([
            'materiel_id' => (int) $donnees['materiel_id'],
            'user_id'     => $userId,
            'date_debut'  => $donnees['date_debut'],
            'date_fin'    => $donnees['date_fin'],
            'nb_jours'    => $nbJours,
            'prix_total'  => $prixTotal,
            'statut'      => 'en_attente',
            'commentaire' => $this->nettoyerCommentaire($donnees),
        ]);
        return [];
    }

    public function modifierReservation(int $id, array $donnees, ?int $proprietaireId = null): array
    {
        $reservation = $this->getReservation($id);
        if ($reservation === null) {
            return ['Réservation introuvable.'];
        }
        if ($proprietaireId !== null && $reservation->getUserId() !== $proprietaireId) {
            return ['Vous ne pouvez modifier que vos propres réservations.'];
        }
        if ($proprietaireId !== null && !$reservation->estModifiable()) {
            return ['Cette réservation a déjà été traitée : elle ne peut plus être modifiée.'];
        }

        [$erreurs, $nbJours, $prixTotal] = $this->verifierReservation($donnees, $id);
        $statut = $proprietaireId === null ? ($donnees['statut'] ?? '') : $reservation->getStatut();
        if (!array_key_exists($statut, ReservationModel::STATUTS)) {
            $erreurs[] = 'Statut de réservation invalide.';
        }
        if (!empty($erreurs)) {
            return $erreurs;
        }

        $requete = $this->pdo->prepare(
            'UPDATE reservations
             SET materiel_id = :materiel_id, date_debut = :date_debut, date_fin = :date_fin,
                 nb_jours = :nb_jours, prix_total = :prix_total, statut = :statut, commentaire = :commentaire
             WHERE id = :id'
        );
        $requete->execute([
            'materiel_id' => (int) $donnees['materiel_id'],
            'date_debut'  => $donnees['date_debut'],
            'date_fin'    => $donnees['date_fin'],
            'nb_jours'    => $nbJours,
            'prix_total'  => $prixTotal,
            'statut'      => $statut,
            'commentaire' => $this->nettoyerCommentaire($donnees),
            'id'          => $id,
        ]);
        return [];
    }

    public function annulerReservation(int $id, int $proprietaireId): array
    {
        $reservation = $this->getReservation($id);
        if ($reservation === null || $reservation->getUserId() !== $proprietaireId) {
            return ['Réservation introuvable.'];
        }
        if (!$reservation->estModifiable()) {
            return ['Seule une réservation en attente peut être annulée.'];
        }
        $this->pdo->prepare("UPDATE reservations SET statut = 'annulee' WHERE id = :id")->execute(['id' => $id]);
        return [];
    }

    public function supprimerReservation(int $id): array
    {
        if ($this->getReservation($id) === null) {
            return ['Réservation introuvable.'];
        }
        $this->pdo->prepare('DELETE FROM reservations WHERE id = :id')->execute(['id' => $id]);
        return [];
    }

    private function verifierReservation(array $donnees, int $idExclu): array
    {
        $erreurs = [];
        $nbJours = 0;
        $prixTotal = 0.0;

        $materiel = $this->getMateriel((int) ($donnees['materiel_id'] ?? 0));
        $dateDebut = $donnees['date_debut'] ?? '';
        $dateFin = $donnees['date_fin'] ?? '';

        if ($materiel === null) {
            $erreurs[] = 'Veuillez choisir un matériel.';
        } elseif (!$materiel->estDisponible()) {
            $erreurs[] = 'Ce matériel est en maintenance : il ne peut pas être réservé pour le moment.';
        }

        if (!$this->dateValide($dateDebut) || !$this->dateValide($dateFin)) {
            $erreurs[] = 'Les dates de début et de fin sont obligatoires.';
            return [$erreurs, $nbJours, $prixTotal];
        }
        if ($idExclu === 0 && $dateDebut < date('Y-m-d')) {
            $erreurs[] = 'La date de début ne peut pas être dans le passé.';
        }
        if ($dateFin < $dateDebut) {
            $erreurs[] = 'La date de fin doit être après la date de début.';
            return [$erreurs, $nbJours, $prixTotal];
        }

        $nbJours = ReservationModel::calculerNbJours($dateDebut, $dateFin);
        if ($nbJours > self::DUREE_MAX_JOURS) {
            $erreurs[] = 'Une réservation ne peut pas dépasser ' . self::DUREE_MAX_JOURS . ' jours.';
        }

        if ($materiel !== null) {
            $prixTotal = $nbJours * $materiel->getPrixJour();

            $requete = $this->pdo->prepare(
                "SELECT COUNT(*) FROM reservations
                 WHERE materiel_id = :materiel_id AND id <> :id AND statut <> 'annulee'
                   AND date_debut <= :date_fin AND date_fin >= :date_debut"
            );
            $requete->execute([
                'materiel_id' => $materiel->getId(),
                'id'          => $idExclu,
                'date_fin'    => $dateFin,
                'date_debut'  => $dateDebut,
            ]);
            if ((int) $requete->fetchColumn() > 0) {
                $erreurs[] = 'Ce matériel est déjà réservé sur cette période : choisissez d\'autres dates.';
            }
        }

        $commentaire = trim($donnees['commentaire'] ?? '');
        if (strlen($commentaire) > 255) {
            $erreurs[] = 'Le commentaire ne doit pas dépasser 255 caractères.';
        }

        return [$erreurs, $nbJours, $prixTotal];
    }

    private function nettoyerCommentaire(array $donnees): ?string
    {
        $commentaire = trim($donnees['commentaire'] ?? '');
        return $commentaire !== '' ? $commentaire : null;
    }

    private function dateValide(string $date): bool
    {
        $objet = DateTime::createFromFormat('Y-m-d', $date);
        return $objet !== false && $objet->format('Y-m-d') === $date;
    }
}
