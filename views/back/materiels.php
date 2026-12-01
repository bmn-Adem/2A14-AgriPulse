<link rel="stylesheet" href="public/assets/css/materiels.css">
<?php
$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
$m = $materielEdite;
$valeur = fn($champ, $defaut) => $e($_POST[$champ] ?? $defaut);
?>
<div class="container-fluid px-4">
    <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= $e($_SESSION['flash_success']) ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger"><?= $e($_SESSION['flash_error']) ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <ul class="nav nav-tabs mb-4">
        <li class="nav-item"><a class="nav-link active" href="index.php?action=admin_materiels"><i class="bi bi-tools me-1"></i>Matériels</a></li>
        <li class="nav-item"><a class="nav-link" href="index.php?action=admin_reservations"><i class="bi bi-calendar-check me-1"></i>Réservations</a></li>
    </ul>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card card-agri p-4">
                <h2 class="h5 fw-bold mb-3"><?= $m ? 'Modifier le matériel' : 'Ajouter un matériel' ?></h2>

                <div class="erreurs-js alert alert-danger d-none"></div>
                <?php if (!empty($erreurs)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($erreurs as $erreur): ?><li><?= $e($erreur) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="index.php?action=admin_materiels<?= $m ? '&edit=' . $m->getId() : '' ?>" onsubmit="return validerMateriel(this)" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nom du matériel</label>
                        <input type="text" name="nom" class="form-control" value="<?= $valeur('nom', $m ? $m->getNom() : '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Catégorie</label>
                        <?php $categorieChoisie = $_POST['categorie'] ?? ($m ? $m->getCategorie() : ''); ?>
                        <select name="categorie" class="form-select">
                            <option value="">-- Choisir --</option>
                            <?php foreach (MaterielModel::CATEGORIES as $cle => $libelle): ?>
                                <option value="<?= $cle ?>" <?= $categorieChoisie === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Prix / jour (DT)</label>
                            <input type="number" step="0.01" name="prix_jour" class="form-control" value="<?= $valeur('prix_jour', $m ? $m->getPrixJour() : '') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Localisation</label>
                            <input type="text" name="localisation" class="form-control" value="<?= $valeur('localisation', $m ? $m->getLocalisation() : '') ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">État</label>
                        <?php $etatChoisi = $_POST['etat'] ?? ($m ? $m->getEtat() : 'disponible'); ?>
                        <select name="etat" class="form-select">
                            <?php foreach (MaterielModel::ETATS as $cle => $libelle): ?>
                                <option value="<?= $cle ?>" <?= $etatChoisi === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="3"><?= $valeur('description', $m ? $m->getDescription() : '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-agri w-100"><?= $m ? 'Enregistrer les modifications' : 'Ajouter' ?></button>
                    <?php if ($m): ?>
                        <a href="index.php?action=admin_materiels" class="btn btn-light w-100 mt-2">Annuler</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card card-agri p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 fw-bold mb-0">Liste des matériels (<?= count($materiels) ?>)</h2>
                    <form method="GET" class="d-flex gap-2">
                        <input type="hidden" name="action" value="admin_materiels">
                        <select name="categorie" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Toutes les catégories</option>
                            <?php foreach (MaterielModel::CATEGORIES as $cle => $libelle): ?>
                                <option value="<?= $cle ?>" <?= ($_GET['categorie'] ?? '') === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Nom</th><th>Catégorie</th><th>Prix / jour</th><th>Lieu</th><th>État</th><th class="text-end">Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($materiels as $materiel): ?>
                                <tr>
                                    <td class="fw-semibold"><?= $e($materiel->getNom()) ?></td>
                                    <td><?= $e($materiel->getCategorieLibelle()) ?></td>
                                    <td><?= number_format($materiel->getPrixJour(), 2, ',', ' ') ?> DT</td>
                                    <td><?= $e($materiel->getLocalisation()) ?></td>
                                    <td>
                                        <?php if ($materiel->estDisponible()): ?>
                                            <span class="badge bg-success">Disponible</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Maintenance</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="index.php?action=admin_materiels&edit=<?= $materiel->getId() ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                        <form method="POST" action="index.php?action=admin_materiel_supprimer" class="d-inline" onsubmit="return confirm('Supprimer ce matériel ?')">
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= $materiel->getId() ?>">
                                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($materiels)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">Aucun matériel.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="public/assets/js/materiels.js"></script>



