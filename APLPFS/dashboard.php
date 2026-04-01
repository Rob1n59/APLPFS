<?php
session_start();
define('BASE_URL', '');
if (!isset($_SESSION['admin_id'])) { header('Location: index.php'); exit(); }
// Rediriger le rôle administration vers sa page dédiée
if (($_SESSION['role'] ?? '') === 'administration') {
    header('Location: statistiques.php'); exit();
}

include 'includes/auth_check.php';
include 'includes/header.php';
include 'includes/db.php';

$role = $_SESSION['role'] ?? 'secretaire';

// Médecin / chef_service -> redirige vers mes_rdv
if (in_array($role, ['medecin','chef_service'])) {
    // Affiche quand même le dashboard avec message d'accueil
}

$stats = ['patients'=>0,'rdv_today'=>0,'personnel'=>0,'services'=>0];
if ($pdo) {
    try {
        $stats['patients']   = $pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();
        $stats['rdv_today']  = $pdo->query("SELECT COUNT(*) FROM rendez_vous WHERE date_rdv=CURDATE()")->fetchColumn();
        $stats['personnel']  = $pdo->query("SELECT COUNT(*) FROM personnel")->fetchColumn();
        $stats['services']   = $pdo->query("SELECT COUNT(*) FROM services WHERE actif=1")->fetchColumn();
    } catch(PDOException $e){}
}

$recentRdv = [];
if ($pdo && in_array($role, ['admin','secretaire','administration'])) {
    try {
        $recentRdv = $pdo->query("
            SELECT rdv.id, p.prenom, p.nom, rdv.date_rdv, rdv.heure_rdv,
                   m.nom AS medecin, s.nom AS service_nom, rdv.statut
            FROM rendez_vous rdv
            JOIN patients p ON rdv.patient_id=p.id
            JOIN personnel m ON rdv.personnel_id=m.id
            LEFT JOIN services s ON rdv.service_id=s.id
            ORDER BY rdv.date_rdv DESC LIMIT 8
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e){}
}
?>

<div class="main-content">
    <?php if (isset($_GET['denied'])): ?>
        <div class="alert alert-error">⛔ Accès refusé — vous n'avez pas les droits pour cette page.</div>
    <?php endif; ?>

    <div class="page-header">
        <div>
            <h1>Tableau de Bord</h1>
            <p style="color:#888;font-size:.9rem">Bienvenue dans le système APLPFS Clinique</p>
        </div>
    </div>

    <?php if (in_array($role, ['admin','secretaire','administration'])): ?>
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background:#4CAF50">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
            </div>
            <div class="stat-content"><h3><?= $stats['patients'] ?></h3><p>Patients enregistrés</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#2196F3">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2"/>
                    <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
                    <line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
            </div>
            <div class="stat-content"><h3><?= $stats['rdv_today'] ?></h3><p>RDV Aujourd'hui</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#FF9800">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
            </div>
            <div class="stat-content"><h3><?= $stats['personnel'] ?></h3><p>Membres du personnel</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#9C27B0">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    <polyline points="9 22 9 12 15 12 15 22"/>
                </svg>
            </div>
            <div class="stat-content"><h3><?= $stats['services'] ?></h3><p>Services actifs</p></div>
        </div>
    </div>

    <?php if (!empty($recentRdv)): ?>
    <div class="card" style="margin-top:24px">
        <div class="card-header">
            <h2>Liste des rendez-vous récents</h2>
            <?php if (in_array($role,['admin','secretaire'])): ?>
                <a href="rendez-vous.php" class="btn btn-primary" style="font-size:.85rem;padding:6px 14px">Voir tout →</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr><th>Patient</th><th>Date</th><th>Heure</th><th>Service</th><th>Médecin</th><th>Statut</th></tr>
                </thead>
                <tbody>
                    <?php foreach($recentRdv as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['prenom'].' '.$r['nom']) ?></td>
                        <td><?= date('d/m/Y', strtotime($r['date_rdv'])) ?></td>
                        <td><?= substr($r['heure_rdv'],0,5) ?></td>
                        <td><?= htmlspecialchars($r['service_nom']??'—') ?></td>
                        <td>Dr. <?= htmlspecialchars($r['medecin']) ?></td>
                        <td>
                            <?php $bc=$r['statut']==='Confirmé'?'badge-success':($r['statut']==='En attente'?'badge-warning':'badge-danger'); ?>
                            <span class="badge <?= $bc ?>"><?= $r['statut'] ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <?php if (in_array($role, ['medecin','chef_service'])): ?>
    <div style="text-align:center;padding:60px 20px">
        <div style="font-size:3rem;margin-bottom:16px"></div>
        <h2 style="margin-bottom:12px">Bienvenue, <?= htmlspecialchars($_SESSION['admin_name']) ?></h2>
        <p style="color:#888;margin-bottom:28px">Consultez les rendez-vous de votre service par mois.</p>
        <a href="mes_rdv.php" class="btn btn-primary" style="padding:12px 28px;font-size:1rem">
            Voir mes rendez-vous
        </a>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
