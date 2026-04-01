<?php
session_start();
define('BASE_URL', '');
if (!isset($_SESSION['admin_id'])) { header('Location: index.php'); exit(); }
if (!in_array($_SESSION['role']??'', ['medecin','chef_service'])) { header('Location: dashboard.php?denied=1'); exit(); }

include 'includes/auth_check.php';
include 'includes/header.php';
include 'includes/db.php';

$personnel_id = $_SESSION['personnel_id'] ?? null;
$role = $_SESSION['role'];

// Récupérer le service du médecin connecté
$myService = null;
$myPersonnel = null;
if ($personnel_id && $pdo) {
    try {
        $stmt = $pdo->prepare("SELECT p.*, s.nom AS service_nom, s.id AS sid FROM personnel p LEFT JOIN services s ON p.service_id=s.id WHERE p.id=?");
        $stmt->execute([$personnel_id]);
        $myPersonnel = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($myPersonnel) {
            $myService = ['id' => $myPersonnel['sid'], 'nom' => $myPersonnel['service_nom']];
        }
    } catch(PDOException $e) {}
}

// Pour la démo : si pas de personnel_id en session, on prend le premier service en BDD
if (!$myService && $pdo) {
    try {
        $myService = $pdo->query("SELECT id, nom FROM services LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        // Simuler un médecin sur ce service
        $myPersonnel = $pdo->query("SELECT p.*, s.nom AS service_nom FROM personnel p LEFT JOIN services s ON p.service_id=s.id WHERE p.service_id=".$myService['id']." LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {}
}

// Filtre mois sélectionné (défaut = mois courant)
$selectedMonth = $_GET['mois'] ?? date('Y-m');
[$selYear, $selMois] = explode('-', $selectedMonth);

// Liste des mois disponibles : 12 mois passés + mois courant + 12 mois futurs
$monthOptions = [];
for ($i = -12; $i <= 12; $i++) {
    $ts  = mktime(0,0,0, date('n')+$i, 1, date('Y'));
    $val = date('Y-m', $ts);
    $monthOptions[] = ['val' => $val, 'label' => ucfirst(strftime('%B %Y', $ts) ?: date('m/Y', $ts))];
}

// Requête RDV filtrée par service ET mois
$rdvList = [];
$serviceId = $myService['id'] ?? null;
if ($pdo && $serviceId) {
    try {
        $stmt = $pdo->prepare("
            SELECT rdv.id, rdv.date_rdv, rdv.heure_rdv, rdv.type_consultation AS type, rdv.statut, rdv.notes,
                   p.prenom, p.nom, p.numero_secu, p.telephone,
                   m.nom AS medecin_nom, m.specialite,
                   s.nom AS service_nom
            FROM rendez_vous rdv
            JOIN patients  p ON rdv.patient_id  = p.id
            JOIN personnel m ON rdv.personnel_id = m.id
            LEFT JOIN services s ON rdv.service_id = s.id
            WHERE rdv.service_id = ?
              AND YEAR(rdv.date_rdv)  = ?
              AND MONTH(rdv.date_rdv) = ?
            ORDER BY rdv.date_rdv ASC, rdv.heure_rdv ASC
        ");
        $stmt->execute([$serviceId, $selYear, $selMois]);
        $rdvList = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {}
}

// Stats du mois
$nbTotal      = count($rdvList);
$nbConfirmes  = count(array_filter($rdvList, fn($r) => $r['statut']==='Confirmé'));
$nbAttente    = count(array_filter($rdvList, fn($r) => $r['statut']==='En attente'));
$nbAnnules    = count(array_filter($rdvList, fn($r) => $r['statut']==='Annulé'));

// Nom du mois affiché
$monthLabel = date('F Y', mktime(0,0,0,(int)$selMois,1,(int)$selYear));
?>

<div class="main-content">
    <div class="page-header">
        <div>
            <h1>Mes Rendez-vous</h1>
            <p style="margin-top:4px;color:#888;font-size:.9rem">
                <?php if ($myService): ?>
                    Service : <strong><?= htmlspecialchars($myService['nom']) ?></strong>
                    <?php if ($myPersonnel): ?> — Dr. <strong><?= htmlspecialchars($myPersonnel['nom']) ?></strong><?php endif; ?>
                <?php else: ?>
                    <span style="color:#e94560">⚠ Aucun service associé à votre compte.</span>
                <?php endif; ?>
            </p>
        </div>
    </div>

    <!-- Sélecteur de mois -->
    <div class="card" style="margin-bottom:20px">
        <div class="card-body" style="padding:16px 20px">
            <form method="GET" style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
                <label style="font-weight:600;font-size:.9rem"> Filtrer par mois :</label>
                <select name="mois" onchange="this.form.submit()" style="padding:8px 14px;border:1px solid #dce3f0;border-radius:6px;font-size:.9rem;min-width:180px">
                    <?php foreach($monthOptions as $mo): ?>
                        <option value="<?= $mo['val'] ?>" <?= $mo['val']===$selectedMonth?'selected':'' ?>>
                            <?= htmlspecialchars($mo['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span style="color:#888;font-size:.85rem">
                    <?= $nbTotal ?> rendez-vous trouvé<?= $nbTotal>1?'s':'' ?> pour <strong><?= $monthLabel ?></strong>
                </span>
            </form>
        </div>
    </div>

    <!-- Statistiques rapides du mois -->
    <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:20px">
        <div class="stat-card">
            <div class="stat-icon" style="background:#0f3460">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/>
                    <line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
            </div>
            <div class="stat-content"><h3><?= $nbTotal ?></h3><p>Total RDV</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#0f9b58">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
            </div>
            <div class="stat-content"><h3><?= $nbConfirmes ?></h3><p>Confirmés</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#e67e22">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
            </div>
            <div class="stat-content"><h3><?= $nbAttente ?></h3><p>En attente</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#e94560">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </div>
            <div class="stat-content"><h3><?= $nbAnnules ?></h3><p>Annulés</p></div>
        </div>
    </div>

    <!-- Liste des RDV -->
    <div class="card">
        <div class="card-header" style="justify-content:space-between;align-items:center">
            <h2 style="margin:0">Rendez-vous — <?= htmlspecialchars($monthLabel) ?></h2>
            <?php if ($myService): ?>
                <span class="badge badge-success"><?= htmlspecialchars($myService['nom']) ?></span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($rdvList)): ?>
                <div style="text-align:center;padding:48px;color:#aaa">
                    <div style="font-size:2.5rem;margin-bottom:12px"></div>
                    <p>Aucun rendez-vous enregistré pour <strong><?= htmlspecialchars($monthLabel) ?></strong>.</p>
                </div>
            <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Heure</th>
                        <th>Patient</th>
                        <th>N° Sécu</th>
                        <th>Téléphone</th>
                        <th>Médecin</th>
                        <th>Type</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($rdvList as $rdv): ?>
                    <tr>
                        <td><strong><?= date('d/m/Y', strtotime($rdv['date_rdv'])) ?></strong></td>
                        <td><?= substr($rdv['heure_rdv'],0,5) ?></td>
                        <td><?= htmlspecialchars($rdv['prenom'].' '.$rdv['nom']) ?></td>
                        <td style="font-family:monospace;font-size:.85rem"><?= htmlspecialchars($rdv['numero_secu']??'—') ?></td>
                        <td><?= htmlspecialchars($rdv['telephone']??'—') ?></td>
                        <td>Dr. <?= htmlspecialchars($rdv['medecin_nom']) ?></td>
                        <td><?= htmlspecialchars($rdv['type']) ?></td>
                        <td>
                            <?php $bc=$rdv['statut']==='Confirmé'?'badge-success':($rdv['statut']==='En attente'?'badge-warning':'badge-danger'); ?>
                            <span class="badge <?= $bc ?>"><?= htmlspecialchars($rdv['statut']) ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
