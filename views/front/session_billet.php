<?php
$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
$jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
$moisNoms = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$horodatage = strtotime($session->getDateSession());
$dateLongue = $jours[(int) date('w', $horodatage)] . ' ' . date('j', $horodatage) . ' ' . $moisNoms[(int) date('n', $horodatage)] . ' ' . date('Y', $horodatage);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billet <?= $e($numeroBillet) ?> — AgriPulse</title>
    <link rel="icon" type="image/png" href="public/assets/images/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f1f5f0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
        .billet { max-width: 720px; margin: 3rem auto; background: #fff; border-radius: 18px; overflow: hidden; box-shadow: 0 12px 40px rgba(20, 83, 45, .12); }
        .billet-tete { background: #14532d; color: #fff; padding: 1.4rem 2rem; display: flex; justify-content: space-between; align-items: center; }
        .billet-corps { display: grid; grid-template-columns: 1fr 220px; }
        .billet-infos { padding: 2rem; }
        .billet-qr { border-left: 2px dashed #cbd5e1; padding: 2rem 1.2rem; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .8rem; }
        .etiquette { font-size: .75rem; text-transform: uppercase; letter-spacing: .08em; color: #64748b; }
        .valeur { font-weight: 600; color: #0f172a; margin-bottom: 1rem; }
        @media (max-width: 600px) { .billet-corps { grid-template-columns: 1fr; } .billet-qr { border-left: 0; border-top: 2px dashed #cbd5e1; } }
        @media print { body { background: #fff; } .billet { box-shadow: none; margin: 0 auto; border: 1px solid #cbd5e1; } .no-print { display: none !important; } }
    </style>
</head>
<body>
    <div class="billet">
        <div class="billet-tete">
            <div>
                <div class="small opacity-75">AgriPulse · Ateliers écologiques</div>
                <div class="h4 fw-bold mb-0"><?= $e($session->getAtelierTitre()) ?></div>
            </div>
            <span class="badge bg-warning text-dark fs-6">Confirmée</span>
        </div>
        <div class="billet-corps">
            <div class="billet-infos">
                <div class="etiquette">Date</div>
                <div class="valeur"><?= $e($dateLongue) ?></div>
                <div class="etiquette">Horaire</div>
                <div class="valeur"><?= $e($session->getHeureDebut()) ?> – <?= $e($session->getHeureFin()) ?></div>
                <div class="etiquette">Lieu</div>
                <div class="valeur"><i class="bi bi-geo-alt me-1 text-success"></i><?= $e($session->getLieu()) ?></div>
                <div class="etiquette">Animateur</div>
                <div class="valeur mb-0"><?= $e($session->getAnimateurNom()) ?></div>
            </div>
            <div class="billet-qr">
                <div id="qr-billet" data-contenu="<?= $e($lienBillet) ?>"></div>
                <div class="small fw-semibold font-monospace"><?= $e($numeroBillet) ?></div>
                <div class="small text-muted text-center">À présenter à l'entrée de l'atelier</div>
            </div>
        </div>
    </div>
    <div class="text-center mb-5 no-print d-flex justify-content-center gap-2">
        <button type="button" class="btn btn-success" onclick="window.print()"><i class="bi bi-printer me-1"></i>Imprimer / PDF</button>
        <a href="index.php?action=session_ics&id=<?= $session->getId() ?>" class="btn btn-outline-success"><i class="bi bi-calendar-plus me-1"></i>Ajouter à mon agenda</a>
        <a href="index.php?action=ateliers" class="btn btn-light">Retour aux ateliers</a>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var cible = document.getElementById('qr-billet');
            if (typeof QRCode === 'undefined' || !cible) {
                return;
            }
            new QRCode(cible, { text: cible.dataset.contenu, width: 170, height: 170, colorDark: '#14532d', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M });
        });
    </script>
</body>
</html>