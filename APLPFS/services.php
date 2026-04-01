<?php
session_start();
define('BASE_URL', '');
if (!isset($_SESSION['admin_id'])) { header('Location: index.php'); exit(); }
if (($_SESSION['role'] ?? '') !== 'admin') { header('Location: dashboard.php?denied=1'); exit(); }

include 'includes/auth_check.php';
include 'includes/header.php';
include 'includes/db.php';

try {
    $services = $pdo->query("SELECT * FROM services ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) { $services = []; }
?>

<div class="main-content">
    <div class="page-header">
        <h1>Gestion des Services</h1>
        <button class="btn btn-primary" onclick="openAddModal()">+ Nouveau Service</button>
    </div>

    <?php if (isset($_GET['success'])): ?><div class="alert alert-success">Service enregistré avec succès.</div><?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">Service supprimé.</div><?php endif; ?>
    <?php if (isset($_GET['error'])): ?><div class="alert alert-error">Erreur (code <?= intval($_GET['error']) ?>).</div><?php endif; ?>

    <div class="card">
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom du Service</th>
                        <th>Description</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($services as $s): ?>
                    <tr>
                        <td>#<?= $s['id'] ?></td>
                        <td><strong><?= htmlspecialchars($s['nom']) ?></strong></td>
                        <td><?= htmlspecialchars($s['description'] ?? '') ?></td>
                        <td>
                            <span class="badge <?= $s['actif'] ? 'badge-success' : 'badge-danger' ?>">
                                <?= $s['actif'] ? 'Actif' : 'Inactif' ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn-icon" title="Modifier"
                                onclick="openEditModal(<?= $s['id'] ?>,'<?= addslashes($s['nom']) ?>','<?= addslashes($s['description']??'') ?>',<?= $s['actif'] ?>)">✏️</button>

                            <form style="display:inline" method="POST" action="actions/delete_service.php"
                                  onsubmit="return confirm('Supprimer ce service ? Les pré-admissions liées seront désassociées.');">
                                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                <button type="submit" class="btn-icon btn-danger" title="Supprimer">🗑️</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($services)): ?>
                        <tr><td colspan="5" style="text-align:center;color:#888;padding:32px">Aucun service enregistré.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Ajout Service -->
<div id="addServiceModal" class="modal">
    <div class="modal-content" style="max-width:500px">
        <div class="modal-header">
            <h2>Nouveau Service</h2>
            <button class="close-btn" onclick="closeAddModal()">&times;</button>
        </div>
        <form method="POST" action="actions/save_service.php">
            <div class="modal-body">
                <div class="form-group">
                    <label>Nom du Service *</label>
                    <input type="text" name="nom" required placeholder="ex: Cardiologie">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3" placeholder="Description du service..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeAddModal()">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Modifier Service -->
<div id="editServiceModal" class="modal">
    <div class="modal-content" style="max-width:500px">
        <div class="modal-header">
            <h2>Modifier le Service</h2>
            <button class="close-btn" onclick="closeEditModal()">&times;</button>
        </div>
        <form method="POST" action="actions/edit_service.php">
            <input type="hidden" id="edit_svc_id" name="id">
            <div class="modal-body">
                <div class="form-group">
                    <label>Nom du Service *</label>
                    <input type="text" id="edit_svc_nom" name="nom" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea id="edit_svc_desc" name="description" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Statut</label>
                    <select id="edit_svc_actif" name="actif">
                        <option value="1">Actif</option>
                        <option value="0">Inactif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Annuler</button>
                <button type="submit" class="btn btn-primary">Modifier</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddModal()  { document.getElementById('addServiceModal').style.display='flex'; }
function closeAddModal() { document.getElementById('addServiceModal').style.display='none'; }
function closeEditModal(){ document.getElementById('editServiceModal').style.display='none'; }
function openEditModal(id, nom, desc, actif) {
    document.getElementById('edit_svc_id').value    = id;
    document.getElementById('edit_svc_nom').value   = nom;
    document.getElementById('edit_svc_desc').value  = desc;
    document.getElementById('edit_svc_actif').value = actif;
    document.getElementById('editServiceModal').style.display='flex';
}
</script>

<?php include 'includes/footer.php'; ?>
