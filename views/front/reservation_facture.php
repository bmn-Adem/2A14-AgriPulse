<?php
$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
$r = $reservation;
$prixJour = $r->getNbJours() > 0 ? $r->getPrixTotal() / $r->getNbJours() : 0;
$montant = fn(float $valeur): string => number_format($valeur, 3, ',', ' ') . ' DT';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facture <?= $e($numeroFacture) ?> — AgriPulse</title>
    <link rel="icon" type="image/png" href="public/assets/images/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { -webkit-print-color-adjust: exact; print-color-adjust: exact; background: #f1f5f0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #0f172a; }
        .facture { max-width: 820px; margin: 2rem auto; background: #fff; border-radius: 14px; padding: 2.4rem 2.6rem; box-shadow: 0 12px 40px rgba(20, 83, 45, .1); }
        .marque { font-weight: 800; font-size: 1.6rem; color: #14532d; }
        .marque span { color: #16A34A; }
        .bloc { background: #f8faf8; border-radius: 10px; padding: 1rem 1.2rem; height: 100%; }
        .etiquette { font-size: .72rem; text-transform: uppercase; letter-spacing: .08em; color: #64748b; }
        .table-facture thead th { background: #14532d; color: #fff; font-weight: 600; }
        .total { background: #14532d; color: #fff; border-radius: 10px; padding: .9rem 1.2rem; }
        .tampon { border: 3px solid #16A34A; color: #16A34A; border-radius: 10px; padding: .3rem .9rem; font-weight: 800; letter-spacing: .1em; transform: rotate(-6deg); display: inline-block; }
        .pied { border-top: 1px solid #e2e8f0; margin-top: 2rem; padding-top: .8rem; font-size: .8rem; color: #64748b; text-align: center; }
        @media print {
            @page { size: A4; margin: 14mm; }
            body { background: #fff; }
            .facture { box-shadow: none; margin: 0; padding: 0; max-width: none; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="text-center mt-4 no-print d-flex justify-content-center gap-2">
        <button type="button" class="btn btn-success" onclick="window.print()"><i class="bi bi-file-earmark-pdf me-1"></i>Télécharger en PDF</button>
        <a href="<?= ($_SESSION['role'] ?? '') === 'admin' ? 'index.php?action=admin_reservations' : 'index.php?action=materiels#mes-reservations' ?>" class="btn btn-light">Retour</a>
    </div>
    <div class="facture">
        <div class="d-flex justify-content-between align-items-start mb-4">
            <div>
                <div class="marque">Agri<span>Pulse</span></div>
                <div class="small text-muted">Location de matériel agricole</div>
            </div>
            <div class="text-end">
                <div class="h3 fw-bold mb-1">FACTURE</div>
                <div class="small">N° <strong><?= $e($numeroFacture) ?></strong></div>
                <div class="small text-muted">Émise le <?= date('d/m/Y') ?></div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-6">
                <div class="bloc">
                    <div class="etiquette mb-1">Facturé à</div>
                    <div class="fw-semibold"><?= $e($r->getClientNom()) ?></div>
                    <div class="small text-muted">Agriculteur · client n° <?= $r->getUserId() ?></div>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="bloc">
                    <div class="etiquette mb-1">Réservation</div>
                    <div class="fw-semibold">n° <?= $r->getId() ?> · <?= $e($r->getStatutLibelle()) ?></div>
                    <div class="small text-muted">Du <?= date('d/m/Y', strtotime($r->getDateDebut())) ?> au <?= date('d/m/Y', strtotime($r->getDateFin())) ?></div>
                </div>
            </div>
        </div>

        <table class="table table-facture align-middle">
            <thead>
                <tr><th>Désignation</th><th class="text-center">Durée</th><th class="text-end">Prix / jour</th><th class="text-end">Montant</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="fw-semibold"><?= $e($r->getMaterielNom()) ?></div>
                        <?php if ($materielFacture !== null): ?>
                            <div class="small text-muted"><?= $e($materielFacture->getCategorieLibelle()) ?> · <?= $e($materielFacture->getLocalisation()) ?></div>
                        <?php endif; ?>
                        <?php if ($r->getCommentaire()): ?>
                            <div class="small text-muted fst-italic"><?= $e($r->getCommentaire()) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-center"><?= $r->getNbJours() ?> jour<?= $r->getNbJours() > 1 ? 's' : '' ?></td>
                    <td class="text-end"><?= $montant($prixJour) ?></td>
                    <td class="text-end fw-semibold"><?= $montant($r->getPrixTotal()) ?></td>
                </tr>
            </tbody>
        </table>

        <div class="d-flex justify-content-between align-items-center mt-4">
            <span class="tampon">CONFIRMÉE</span>
            <div class="total text-end">
                <div class="small opacity-75">Montant total</div>
                <div class="h4 fw-bold mb-0"><?= $montant($r->getPrixTotal()) ?></div>
            </div>
        </div>

        <div class="pied">AgriPulse · Plateforme agricole intelligente · Facture générée automatiquement à partir de la réservation n° <?= $r->getId() ?></div>
    </div>
</body>
</html>
