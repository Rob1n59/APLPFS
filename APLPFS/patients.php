<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: index.php'); exit(); }

include 'includes/auth_check.php';
include 'includes/header.php';
include 'includes/db.php';

try {
    $stmt = $pdo->query("SELECT * FROM patients ORDER BY id DESC");
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $patients = [];
}
try {
    $chambresListP = $pdo->query("SELECT id, numero, type, prix_nuit FROM chambres WHERE actif=1 ORDER BY numero ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $chambresListP = [];
}
?>

<div class="main-content">
    <div class="page-header">
        <h1>Gestion des Patients</h1>
        <button class="btn btn-primary" onclick="openAddModal()">+ Nouveau Patient</button>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">Patient ajouté avec succès.</div>
    <?php elseif (isset($_GET['success_edit'])): ?>
        <div class="alert alert-success">Patient modifié avec succès.</div>
    <?php elseif (isset($_GET['error'])): ?>
        <div class="alert alert-error">Erreur lors de l'opération (code <?= htmlspecialchars($_GET['error']) ?>).</div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <div class="search-box">
                <input type="text" placeholder="Rechercher un patient..." id="searchInput">
            </div>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Civilité</th>
                        <th>Nom Complet</th>
                        <th>Ville</th>
                        <th>Téléphone</th>
                        <th>Date Naissance</th>
                        <th>N° Sécu</th>
                        <th>Mutuelle</th>
                        <th>Chambre</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patients as $p): ?>
                    <?php
                        // Trouver le libellé de la chambre si chambre_id est défini
                        $chambreLabel = '—';
                        if (!empty($p['chambre_id'])) {
                            foreach ($chambresListP as $ch) {
                                if ($ch['id'] == $p['chambre_id']) {
                                    $chambreLabel = 'Ch. ' . htmlspecialchars($ch['numero']);
                                    break;
                                }
                            }
                        }
                    ?>
                    <tr>
                        <td>#<?= $p['id'] ?></td>
                        <td><?= htmlspecialchars($p['civilite'] ?? '') ?></td>
                        <td>
                            <?= htmlspecialchars($p['prenom'].' '.$p['nom']) ?>
                            <?php if (!empty($p['nom_epouse'])): ?>
                                <small style="color:#888">(<?= htmlspecialchars($p['nom_epouse']) ?>)</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                                $loc = array_filter([$p['ville'] ?? '', $p['code_postal'] ?? '']);
                                echo htmlspecialchars(implode(' ', $loc));
                            ?>
                        </td>
                        <td><?= htmlspecialchars($p['telephone']) ?></td>
                        <td><?= date('d/m/Y', strtotime($p['date_naissance'])) ?></td>
                        <td><?= htmlspecialchars($p['numero_secu'] ?? '') ?></td>
                        <td><?= htmlspecialchars($p['mutuelle'] ?? '') ?></td>
                        <td><?= $chambreLabel ?></td>
                        <td>
                            <button class="btn-icon" title="Modifier"
                                onclick="openEditModal(
                                    <?= $p['id'] ?>,
                                    <?= htmlspecialchars(json_encode($p['civilite'] ?? ''), ENT_QUOTES) ?>,
                                    <?= htmlspecialchars(json_encode($p['prenom']), ENT_QUOTES) ?>,
                                    <?= htmlspecialchars(json_encode($p['nom']), ENT_QUOTES) ?>,
                                    <?= htmlspecialchars(json_encode($p['nom_epouse'] ?? ''), ENT_QUOTES) ?>,
                                    <?= htmlspecialchars(json_encode($p['date_naissance']), ENT_QUOTES) ?>,
                                    <?= htmlspecialchars(json_encode($p['sexe']), ENT_QUOTES) ?>,
                                    <?= htmlspecialchars(json_encode($p['telephone']), ENT_QUOTES) ?>,
                                    <?= htmlspecialchars(json_encode($p['email'] ?? ''), ENT_QUOTES) ?>,
                                    <?= htmlspecialchars(json_encode($p['adresse'] ?? ''), ENT_QUOTES) ?>,
                                    <?= htmlspecialchars(json_encode($p['code_postal'] ?? ''), ENT_QUOTES) ?>,
                                    <?= htmlspecialchars(json_encode($p['ville'] ?? ''), ENT_QUOTES) ?>,
                                    <?= htmlspecialchars(json_encode($p['numero_secu'] ?? ''), ENT_QUOTES) ?>,
                                    <?= htmlspecialchars(json_encode($p['mutuelle'] ?? ''), ENT_QUOTES) ?>,
                                    <?= intval($p['chambre_id'] ?? 0) ?>
                                )">✏️</button>

                            <form style="display:inline" method="POST" action="actions/delete_patient.php"
                                  onsubmit="return confirm('Supprimer ce patient ?');">
                                <input type="hidden" name="id" value="<?= $p['id'] ?>">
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

<!-- ============================================================ -->
<!-- Modal Nouveau Patient                                         -->
<!-- ============================================================ -->
<div id="addPatientModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Nouveau Patient</h2>
            <button class="close-btn" onclick="closeAddModal()">&times;</button>
        </div>
        <form method="POST" action="actions/save_patient.php">
            <div class="modal-body">

                <!-- Civilité + Prénom + Nom -->
                <div class="form-row">
                    <div class="form-group" style="flex:0 0 120px">
                        <label>Civilité</label>
                        <select name="civilite">
                            <option value="">—</option>
                            <option value="M.">M.</option>
                            <option value="Mme">Mme</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Prénom</label>
                        <input type="text" name="prenom" required>
                    </div>
                    <div class="form-group">
                        <label>Nom de naissance</label>
                        <input type="text" name="nom" required>
                    </div>
                </div>

                <!-- Nom d'épouse -->
                <div class="form-group">
                    <label>Nom d'épouse <small style="color:#888">(facultatif)</small></label>
                    <input type="text" name="nom_epouse" placeholder="Si applicable">
                </div>

                <!-- Date naissance + Sexe -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Date de Naissance</label>
                        <input type="date" name="date_naissance" required>
                    </div>
                    <div class="form-group">
                        <label>Sexe</label>
                        <select name="sexe" required>
                            <option value="">Sélectionner</option>
                            <option value="M">Masculin</option>
                            <option value="F">Féminin</option>
                        </select>
                    </div>
                </div>

                <!-- Téléphone + Email -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Téléphone <small style="color:#888">(10 chiffres)</small></label>
                        <input type="tel" name="telephone" required
                               maxlength="10" pattern="[0-9]{10}"
                               inputmode="numeric" placeholder="0612345678"
                               oninput="this.value=this.value.replace(/[^0-9]/g,'').substring(0,10)">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email">
                    </div>
                </div>

                <!-- Adresse -->
                <div class="form-group">
                    <label>Adresse</label>
                    <input type="text" name="adresse" placeholder="Numéro et rue">
                </div>

                <!-- Code postal + Ville -->
                <div class="form-row">
                    <div class="form-group" style="flex:0 0 160px">
                        <label>Code postal</label>
                        <input type="text" name="code_postal" maxlength="10" placeholder="75001">
                    </div>
                    <div class="form-group">
                        <label>Ville</label>
                        <input type="text" name="ville" placeholder="Paris">
                    </div>
                </div>

                <!-- Sécu + Mutuelle -->
                <div class="form-row">
                    <div class="form-group">
                        <label>N° de Sécurité Sociale</label>
                        <input type="text" name="numero_secu" maxlength="15" placeholder="1 85 01 75 123 456 78">
                    </div>
                    <div class="form-group">
                        <label>Mutuelle</label>
                        <input type="text" name="mutuelle" placeholder="ex: MGEN, Harmonie Mutuelle...">
                    </div>
                </div>

                <!-- Chambre -->
                <div class="form-group">
                    <label>Chambre attribuée <small style="color:#888">(facultatif)</small></label>
                    <select name="chambre_id">
                        <option value="">— Aucune —</option>
                        <?php foreach ($chambresListP as $ch): ?>
                            <option value="<?= $ch['id'] ?>">
                                Chambre <?= htmlspecialchars($ch['numero']) ?> – <?= htmlspecialchars($ch['type']) ?> (<?= number_format($ch['prix_nuit'],2,',',' ') ?> €/nuit)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div><!-- /.modal-body -->
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeAddModal()">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================ -->
<!-- Modal Modifier Patient                                        -->
<!-- ============================================================ -->
<div id="editPatientModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Modifier Patient</h2>
            <button class="close-btn" onclick="closeEditModal()">&times;</button>
        </div>
        <form method="POST" action="actions/edit_patient.php">
            <input type="hidden" id="edit_id" name="id">
            <div class="modal-body">

                <!-- Civilité + Prénom + Nom -->
                <div class="form-row">
                    <div class="form-group" style="flex:0 0 120px">
                        <label>Civilité</label>
                        <select id="edit_civilite" name="civilite">
                            <option value="">—</option>
                            <option value="M.">M.</option>
                            <option value="Mme">Mme</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Prénom</label>
                        <input type="text" id="edit_prenom" name="prenom" required>
                    </div>
                    <div class="form-group">
                        <label>Nom de naissance</label>
                        <input type="text" id="edit_nom" name="nom" required>
                    </div>
                </div>

                <!-- Nom d'épouse -->
                <div class="form-group">
                    <label>Nom d'épouse <small style="color:#888">(facultatif)</small></label>
                    <input type="text" id="edit_nom_epouse" name="nom_epouse">
                </div>

                <!-- Date naissance + Sexe -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Date de Naissance</label>
                        <input type="date" id="edit_date_naissance" name="date_naissance" required>
                    </div>
                    <div class="form-group">
                        <label>Sexe</label>
                        <select id="edit_sexe" name="sexe" required>
                            <option value="">Sélectionner</option>
                            <option value="M">Masculin</option>
                            <option value="F">Féminin</option>
                        </select>
                    </div>
                </div>

                <!-- Téléphone + Email -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Téléphone <small style="color:#888">(10 chiffres)</small></label>
                        <input type="tel" id="edit_telephone" name="telephone" required
                               maxlength="10" pattern="[0-9]{10}"
                               inputmode="numeric" placeholder="0612345678"
                               oninput="this.value=this.value.replace(/[^0-9]/g,'').substring(0,10)">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" id="edit_email" name="email">
                    </div>
                </div>

                <!-- Adresse -->
                <div class="form-group">
                    <label>Adresse</label>
                    <input type="text" id="edit_adresse" name="adresse">
                </div>

                <!-- Code postal + Ville -->
                <div class="form-row">
                    <div class="form-group" style="flex:0 0 160px">
                        <label>Code postal</label>
                        <input type="text" id="edit_code_postal" name="code_postal" maxlength="10">
                    </div>
                    <div class="form-group">
                        <label>Ville</label>
                        <input type="text" id="edit_ville" name="ville">
                    </div>
                </div>

                <!-- Sécu + Mutuelle -->
                <div class="form-row">
                    <div class="form-group">
                        <label>N° de Sécurité Sociale</label>
                        <input type="text" id="edit_numero_secu" name="numero_secu" maxlength="15">
                    </div>
                    <div class="form-group">
                        <label>Mutuelle</label>
                        <input type="text" id="edit_mutuelle" name="mutuelle">
                    </div>
                </div>

                <!-- Chambre -->
                <div class="form-group">
                    <label>Chambre attribuée <small style="color:#888">(facultatif)</small></label>
                    <select id="edit_chambre_id" name="chambre_id">
                        <option value="">— Aucune —</option>
                        <?php foreach ($chambresListP as $ch): ?>
                            <option value="<?= $ch['id'] ?>">
                                Chambre <?= htmlspecialchars($ch['numero']) ?> – <?= htmlspecialchars($ch['type']) ?> (<?= number_format($ch['prix_nuit'],2,',',' ') ?> €/nuit)
                            </option>
                        <?php endforeach; ?>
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
function openAddModal()  { document.getElementById('addPatientModal').style.display='flex'; }
function closeAddModal() { document.getElementById('addPatientModal').style.display='none'; }

function openEditModal(id, civilite, prenom, nom, nom_epouse, ddn, sexe, tel, email, adresse, code_postal, ville, secu, mutuelle, chambre_id) {
    document.getElementById('edit_id').value             = id;
    document.getElementById('edit_civilite').value       = civilite;
    document.getElementById('edit_prenom').value         = prenom;
    document.getElementById('edit_nom').value            = nom;
    document.getElementById('edit_nom_epouse').value     = nom_epouse;
    document.getElementById('edit_date_naissance').value = ddn;
    document.getElementById('edit_sexe').value           = sexe;
    document.getElementById('edit_telephone').value      = tel;
    document.getElementById('edit_email').value          = email;
    document.getElementById('edit_adresse').value        = adresse;
    document.getElementById('edit_code_postal').value    = code_postal;
    document.getElementById('edit_ville').value          = ville;
    document.getElementById('edit_numero_secu').value    = secu;
    document.getElementById('edit_mutuelle').value       = mutuelle;
    document.getElementById('edit_chambre_id').value     = chambre_id || '';
    document.getElementById('editPatientModal').style.display='flex';
}
function closeEditModal() { document.getElementById('editPatientModal').style.display='none'; }

document.getElementById('searchInput').addEventListener('keyup', function() {
    const t = this.value.toLowerCase();
    document.querySelectorAll('.data-table tbody tr').forEach(r => {
        r.style.display = r.textContent.toLowerCase().includes(t) ? '' : 'none';
    });
});
</script>

<?php include 'includes/footer.php'; ?>
