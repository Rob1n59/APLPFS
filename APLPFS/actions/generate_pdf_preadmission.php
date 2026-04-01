<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../index.php'); exit(); }

include '../includes/db.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) die('ID manquant.');

try {
    $stmt = $pdo->prepare("
        SELECT pa.id, pa.date_hospitalisation, pa.statut, pa.date_creation,
               pt.civilite, pt.prenom, pt.nom, pt.numero_secu,
               pe.nom AS medecin_nom, pe.specialite,
               sv.nom AS service_nom
        FROM pre_admissions pa
        LEFT JOIN patients  pt ON pt.id = pa.patient_id
        LEFT JOIN personnel pe ON pe.id = pa.personnel_id
        LEFT JOIN services  sv ON sv.id = pe.service_id
        WHERE pa.id = ?
    ");
    $stmt->execute([$id]);
    $pa = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pa) die('Pré-admission introuvable.');
} catch (PDOException $e) { die('Erreur base de données.'); }

$statutLabels = [
    'en_cours' => ['label' => 'En cours',  'color' => '#f39c12'],
    'validee'  => ['label' => 'Validée',   'color' => '#27ae60'],
    'annulee'  => ['label' => 'Annulée',   'color' => '#e74c3c'],
];
$sl = $statutLabels[$pa['statut']] ?? ['label' => $pa['statut'], 'color' => '#888'];

$nomComplet = trim(($pa['civilite'] ? $pa['civilite'].' ' : '') . strtoupper($pa['nom']) . ' ' . $pa['prenom']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Fiche Pré-admission #<?= str_pad($pa['id'], 5, '0', STR_PAD_LEFT) ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f0f4ff; color: #1a1a2e; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .page { box-shadow: none; margin: 0; border-radius: 0; max-width: 100%; }
        }
        .actions { max-width: 620px; margin: 28px auto 14px; display: flex; gap: 10px; justify-content: flex-end; }
        .btn { padding: 9px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: .88rem; font-weight: 600; text-decoration: none; display: inline-block; }
        .btn-p { background: #2c7a7b; color: #fff; }
        .btn-s { background: #e0e7ef; color: #1a1a2e; }
        .page { max-width: 620px; margin: 0 auto 40px; background: #fff; box-shadow: 0 6px 28px rgba(0,0,0,.13); border-radius: 12px; overflow: hidden; }
        .hdr { background: linear-gradient(135deg, #1a3c6e 0%, #2c7a7b 100%); color: #fff; padding: 26px 32px; display: flex; justify-content: space-between; align-items: flex-start; }
        .hdr-left h1 { font-size: 1.45rem; font-weight: 800; letter-spacing: 2px; }
        .hdr-left p  { font-size: .78rem; opacity: .7; margin-top: 4px; }
        .hdr-right   { text-align: right; }
        .hdr-right .title { font-size: .95rem; font-weight: 700; margin-bottom: 10px; letter-spacing: .5px; }
        .badge { display: inline-block; padding: 5px 16px; border-radius: 20px; font-size: .8rem; font-weight: 700; color: #fff; }
        .ref-bar { background: #f7f9fc; border-bottom: 1px solid #e0e7ef; padding: 10px 32px; display: flex; justify-content: space-between; font-size: .78rem; color: #999; }
        .body { padding: 32px; }
        .field-list { display: flex; flex-direction: column; gap: 14px; }
        .field-item { display: flex; align-items: stretch; border: 1px solid #e0e7ef; border-radius: 8px; overflow: hidden; }
        .field-label { background: #f0f4ff; border-right: 1px solid #e0e7ef; padding: 12px 16px; font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .8px; color: #2c7a7b; min-width: 180px; display: flex; align-items: center; }
        .field-value { padding: 12px 18px; font-size: .95rem; font-weight: 600; color: #1a1a2e; display: flex; align-items: center; }
        .sign-section { display: flex; justify-content: space-between; gap: 24px; margin-top: 36px; padding-top: 24px; border-top: 1px dashed #e0e7ef; }
        .sign-box { text-align: center; flex: 1; }
        .sign-box p { font-size: .75rem; color: #aaa; margin-bottom: 40px; }
        .sign-line { border-top: 1px solid #bbb; }
        .ftr { background: #f7f9fc; border-top: 1px solid #e0e7ef; padding: 12px 32px; display: flex; justify-content: space-between; font-size: .74rem; color: #aaa; }
    </style>
</head>
<body>

<div class="actions no-print">
    <a href="../pre_admissions_admin.php" class="btn btn-s">← Retour</a>
    <button class="btn btn-p" onclick="window.print()">🖨️ Imprimer / Sauvegarder PDF</button>
</div>

<div class="page">
    <div class="hdr">
        <div class="hdr-left">
            <h1>APLPFS</h1>
            <p>Clinique — Système de Gestion</p>
            <p style="margin-top:6px;font-size:.7rem;opacity:.5">Généré le <?= date('d/m/Y à H:i') ?></p>
        </div>
        <div class="hdr-right">
            <div class="title">FICHE DE PRÉ-ADMISSION</div>
            <span class="badge" style="background:<?= $sl['color'] ?>"><?= $sl['label'] ?></span>
        </div>
    </div>

    <div class="ref-bar">
        <span>Dossier n° <strong><?= str_pad($pa['id'], 5, '0', STR_PAD_LEFT) ?></strong></span>
        <span>Reçu le <?= date('d/m/Y', strtotime($pa['date_creation'])) ?></span>
    </div>

    <div class="body">
        <div class="field-list">

            <div class="field-item">
                <div class="field-label">👤 Nom / Prénom</div>
                <div class="field-value"><?= htmlspecialchars($nomComplet) ?></div>
            </div>

            <div class="field-item">
                <div class="field-label">🔢 N° Sécurité Sociale</div>
                <div class="field-value"><?= htmlspecialchars($pa['numero_secu'] ?: '—') ?></div>
            </div>

            <div class="field-item">
                <div class="field-label">📅 Date de pré-admission</div>
                <div class="field-value"><?= date('d/m/Y', strtotime($pa['date_hospitalisation'])) ?></div>
            </div>

            <div class="field-item">
                <div class="field-label">🏥 Service</div>
                <div class="field-value"><?= htmlspecialchars($pa['service_nom'] ?: '—') ?></div>
            </div>

            <div class="field-item">
                <div class="field-label">👨‍⚕️ Médecin</div>
                <div class="field-value">
                    Dr. <?= htmlspecialchars($pa['medecin_nom'] ?? '—') ?>
                    <?php if (!empty($pa['specialite'])): ?>
                        <span style="font-size:.82rem;color:#888;margin-left:6px;font-weight:400">— <?= htmlspecialchars($pa['specialite']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <div class="sign-section">
            <div class="sign-box">
                <p>Signature de la secrétaire</p>
                <div class="sign-line"></div>
            </div>
            <div class="sign-box">
                <p>Signature du patient / représentant légal</p>
                <div class="sign-line"></div>
            </div>
        </div>
    </div>

    <div class="ftr">
        <span>APLPFS Clinique — Document confidentiel</span>
        <span>Fiche n° <?= str_pad($pa['id'], 5, '0', STR_PAD_LEFT) ?> — <?= date('d/m/Y') ?></span>
    </div>
</div>
</body>
</html>
