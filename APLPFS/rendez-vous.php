<?php
session_start();
define('BASE_URL', '');
if (!isset($_SESSION['admin_id'])) { header('Location: index.php'); exit(); }
$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['admin','secretaire'])) { header('Location: dashboard.php?denied=1'); exit(); }

include 'includes/auth_check.php';
include 'includes/header.php';
include 'includes/db.php';

try {
    $rdvList = $pdo->query("
        SELECT rdv.id, rdv.patient_id, rdv.personnel_id, rdv.service_id,
               p.prenom, p.nom, p.numero_secu,
               p.telephone, p.adresse AS patient_adresse, p.date_naissance,
               rdv.date_rdv, rdv.heure_rdv, rdv.type_consultation AS type,
               rdv.statut, rdv.notes,
               m.nom AS medecin_nom, m.specialite AS medecin_specialite,
               s.nom AS service_nom
        FROM rendez_vous rdv
        JOIN patients  p ON rdv.patient_id  = p.id
        JOIN personnel m ON rdv.personnel_id = m.id
        LEFT JOIN services s ON rdv.service_id = s.id
        ORDER BY rdv.date_rdv DESC, rdv.heure_rdv DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $patientsList = $pdo->query("SELECT id, prenom, nom FROM patients ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);
    $medecinsList = $pdo->query("SELECT id, nom, specialite, service_id FROM personnel WHERE role_personnel IN ('medecin','chef_service') ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);
    $servicesList = $pdo->query("SELECT id, nom FROM services WHERE actif=1 ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $rdvList = $patientsList = $medecinsList = $servicesList = [];
}
?>

<div class="main-content">
    <div class="page-header">
        <h1>Gestion des Rendez-Vous</h1>
        <button class="btn btn-primary" onclick="openModal()">+ Nouveau Rendez-vous</button>
    </div>

    <?php if (isset($_GET['success'])): ?><div class="alert alert-success">Rendez-vous enregistré avec succès.</div><?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">Rendez-vous supprimé.</div><?php endif; ?>
    <?php if (isset($_GET['error'])): ?><div class="alert alert-error">Erreur (code <?= intval($_GET['error']) ?>).</div><?php endif; ?>

    <div class="card">
        <div class="card-header">
            <div class="filter-group">
                <select id="filterStatut" class="filter-select">
                    <option value="">Tous les statuts</option>
                    <option value="Confirmé">Confirmé</option>
                    <option value="En attente">En attente</option>
                    <option value="Annulé">Annulé</option>
                </select>
                <select id="filterService" class="filter-select">
                    <option value="">Tous les services</option>
                    <?php foreach($servicesList as $sv): ?>
                        <option value="<?= htmlspecialchars($sv['nom']) ?>"><?= htmlspecialchars($sv['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="date" id="filterDate" class="filter-input">
            </div>
        </div>
        <div class="card-body">
            <table class="data-table" id="rdvTable">
                <thead>
                    <tr>
                        <th>ID</th><th>Patient</th><th>Médecin</th><th>Service</th>
                        <th>Date</th><th>Heure</th><th>Type</th><th>Statut</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($rdvList as $rdv): ?>
                    <tr data-statut="<?= htmlspecialchars($rdv['statut']) ?>"
                        data-date="<?= $rdv['date_rdv'] ?>"
                        data-service="<?= htmlspecialchars($rdv['service_nom']??'') ?>">
                        <td>#<?= $rdv['id'] ?></td>
                        <td><?= htmlspecialchars($rdv['prenom'].' '.$rdv['nom']) ?></td>
                        <td>Dr. <?= htmlspecialchars($rdv['medecin_nom']) ?></td>
                        <td><?= htmlspecialchars($rdv['service_nom']??'—') ?></td>
                        <td><?= date('d/m/Y', strtotime($rdv['date_rdv'])) ?></td>
                        <td><?= substr($rdv['heure_rdv'],0,5) ?></td>
                        <td><?= htmlspecialchars($rdv['type']) ?></td>
                        <td>
                            <?php $bc=$rdv['statut']==='Confirmé'?'badge-success':($rdv['statut']==='En attente'?'badge-warning':'badge-danger'); ?>
                            <span class="badge <?= $bc ?>"><?= $rdv['statut'] ?></span>
                        </td>
                        <td>
                            <button class="btn-icon" title="Modifier" onclick='openEditModal(<?= json_encode($rdv) ?>)'>✏️</button>
                            <form style="display:inline" method="POST" action="actions/delete_rdv.php"
                                  onsubmit="return confirm('Supprimer cette pré-admission ?');">
                                <input type="hidden" name="id" value="<?= $rdv['id'] ?>">
                                <button type="submit" class="btn-icon btn-danger" title="Supprimer">🗑️</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ===== Modal Nouveau Rendez-vous ===== -->
<div id="rdvModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Nouveau Rendez-vous</h2>
            <button class="close-btn" onclick="closeModal()">&times;</button>
        </div>
        <form method="POST" action="actions/save_rdv.php">
            <div class="modal-body">
                <div class="form-group">
                    <label>Patient *</label>
                    <select name="patient" required>
                        <option value="">— Sélectionner un patient —</option>
                        <?php foreach($patientsList as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['prenom'].' '.$p['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Service *</label>
                        <select id="addService" name="service_id" required onchange="filterMedecins('addService','addMedecin')">
                            <option value="">— Service —</option>
                            <?php foreach($servicesList as $sv): ?>
                                <option value="<?= $sv['id'] ?>"><?= htmlspecialchars($sv['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Médecin *</label>
                        <select id="addMedecin" name="medecin" required>
                            <option value="">— Choisir un service d'abord —</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Date *</label><input type="date" name="date_rdv" required></div>
                    <div class="form-group"><label>Heure *</label><input type="time" name="heure_rdv" required></div>
                </div>
                <div class="form-group">
                    <label>Type de consultation *</label>
                    <select name="type_rdv" required>
                        <option value="Consultation">Consultation</option>
                        <option value="Suivi">Suivi</option>
                        <option value="Contrôle">Contrôle</option>
                        <option value="Urgence">Urgence</option>
                    </select>
                </div>
                <div class="form-group"><label>Notes</label><textarea name="notes" rows="3"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- ===== Modal Modifier Rendez-vous ===== -->
<div id="editRdvModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Modifier le Rendez-vous</h2>
            <button class="close-btn" onclick="closeEditModal()">&times;</button>
        </div>
        <form method="POST" action="actions/edit_rdv_process.php">
            <input type="hidden" name="id" id="eRdvId">
            <div class="modal-body">
                <div class="form-group">
                    <label>Patient</label>
                    <select id="ePatient" name="patient" required>
                        <?php foreach($patientsList as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['prenom'].' '.$p['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Service</label>
                        <select id="eService" name="service_id" onchange="filterMedecins('eService','eMedecin')">
                            <option value="">— Service —</option>
                            <?php foreach($servicesList as $sv): ?>
                                <option value="<?= $sv['id'] ?>"><?= htmlspecialchars($sv['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Médecin</label>
                        <select id="eMedecin" name="medecin" required>
                            <?php foreach($medecinsList as $m): ?>
                                <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Date</label><input type="date" id="eDateRdv" name="date_rdv" required></div>
                    <div class="form-group"><label>Heure</label><input type="time" id="eHeureRdv" name="heure_rdv" required></div>
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select id="eTypeRdv" name="type_rdv" required>
                        <option value="Consultation">Consultation</option>
                        <option value="Suivi">Suivi</option>
                        <option value="Contrôle">Contrôle</option>
                        <option value="Urgence">Urgence</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Statut</label>
                    <select id="eStatut" name="statut" required>
                        <option value="En attente">En attente</option>
                        <option value="Confirmé">Confirmé</option>
                        <option value="Annulé">Annulé</option>
                    </select>
                </div>
                <div class="form-group"><label>Notes</label><textarea id="eNotes" name="notes" rows="3"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
// Données médecins injectées depuis PHP
const ALL_MEDECINS = <?= json_encode(array_values($medecinsList)) ?>;

/**
 * Filtre le select médecin selon le service choisi.
 * serviceSelectId : id du <select> service
 * medecinSelectId : id du <select> médecin
 * selectedMedecinId : (optionnel) pré-sélectionner un médecin après remplissage
 */
function filterMedecins(serviceSelectId, medecinSelectId, selectedMedecinId = null) {
    const serviceId  = document.getElementById(serviceSelectId).value;
    const medSel     = document.getElementById(medecinSelectId);
    const currentVal = selectedMedecinId ?? medSel.value;

    // Filtrer : si service choisi → seulement les médecins de ce service
    const filtered = serviceId
        ? ALL_MEDECINS.filter(m => String(m.service_id) === String(serviceId))
        : ALL_MEDECINS;

    medSel.innerHTML = '';

    if (filtered.length === 0) {
        medSel.innerHTML = '<option value="">— Aucun médecin dans ce service —</option>';
        return;
    }

    // Option vide par défaut
    const blank = document.createElement('option');
    blank.value = '';
    blank.textContent = '— Sélectionner —';
    medSel.appendChild(blank);

    filtered.forEach(m => {
        const opt = document.createElement('option');
        opt.value = m.id;
        opt.textContent = m.nom + (m.specialite ? ' — ' + m.specialite : '');
        if (String(m.id) === String(currentVal)) opt.selected = true;
        medSel.appendChild(opt);
    });
}

function openModal() {
    // Réinitialiser les selects du modal ajout
    document.getElementById('addService').value = '';
    document.getElementById('addMedecin').innerHTML = '<option value="">— Choisir un service d\'abord —</option>';
    document.getElementById('rdvModal').style.display='flex';
}
function closeModal()     { document.getElementById('rdvModal').style.display='none'; }
function closeEditModal() { document.getElementById('editRdvModal').style.display='none'; }

function openEditModal(r) {
    document.getElementById('eRdvId').value    = r.id;
    document.getElementById('ePatient').value  = r.patient_id;
    document.getElementById('eService').value  = r.service_id || '';
    // Remplir les médecins filtrés puis sélectionner le bon
    filterMedecins('eService', 'eMedecin', r.personnel_id);
    document.getElementById('eDateRdv').value  = r.date_rdv;
    document.getElementById('eHeureRdv').value = r.heure_rdv ? r.heure_rdv.substring(0,5) : '';
    document.getElementById('eTypeRdv').value  = r.type;
    document.getElementById('eStatut').value   = r.statut;
    document.getElementById('eNotes').value    = r.notes || '';
    document.getElementById('editRdvModal').style.display='flex';
}

document.getElementById('filterStatut').addEventListener('change', applyFilters);
document.getElementById('filterService').addEventListener('change', applyFilters);
document.getElementById('filterDate').addEventListener('change', applyFilters);

function applyFilters() {
    const st  = document.getElementById('filterStatut').value;
    const sv  = document.getElementById('filterService').value;
    const dt  = document.getElementById('filterDate').value;
    document.querySelectorAll('#rdvTable tbody tr').forEach(r => {
        const ok = (!st || r.dataset.statut===st)
                && (!sv || r.dataset.service===sv)
                && (!dt || r.dataset.date===dt);
        r.style.display = ok ? '' : 'none';
    });
}
</script>

<?php include 'includes/footer.php'; ?>
