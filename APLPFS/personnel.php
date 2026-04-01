<?php
session_start();
define('BASE_URL', '');
if (!isset($_SESSION['admin_id'])) { header('Location: index.php'); exit(); }
if (($_SESSION['role']??'')!=='admin') { header('Location: dashboard.php?denied=1'); exit(); }

include 'includes/auth_check.php';
include 'includes/header.php';
include 'includes/db.php';

try {
    $personnel = $pdo->query("
        SELECT p.*, s.nom AS service_nom
        FROM personnel p
        LEFT JOIN services s ON p.service_id = s.id
        ORDER BY p.id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    $servicesList = $pdo->query("SELECT id, nom FROM services WHERE actif=1 ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) { $personnel = []; $servicesList = []; }
?>

<div class="main-content">
    <div class="page-header">
        <h1>Médecins &amp; Personnel</h1>
        <button class="btn btn-primary" onclick="openAddModal()">+ Nouveau Membre</button>
    </div>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-error">Erreur (code <?= intval($_GET['error']) ?>)<?= isset($_GET['msg']) ? ' : '.htmlspecialchars($_GET['msg']) : '' ?>.</div>
    <?php endif; ?>
    <?php if (isset($_GET['success']) && isset($_GET['compte_cree'])): ?>
        <?php $mailOk = ($_GET['mail_sent'] ?? '') === 'ok'; ?>
        <div id="credentialBanner" style="background:#fff;border:2px solid <?= $mailOk ? '#0f9b58' : '#e67e22' ?>;border-radius:12px;padding:20px 24px;margin-bottom:20px;position:relative;box-shadow:0 4px 16px <?= $mailOk ? 'rgba(15,155,88,.12)' : 'rgba(230,126,34,.12)' ?>">
            <button onclick="document.getElementById('credentialBanner').style.display='none'"
                    style="position:absolute;top:12px;right:14px;background:none;border:none;font-size:1.3rem;cursor:pointer;color:#aaa">×</button>
            <div style="display:flex;align-items:flex-start;gap:16px">
                <div style="font-size:2rem;flex-shrink:0"><?= $mailOk ? '✅' : '⚠️' ?></div>
                <div style="flex:1">
                    <h3 style="margin-bottom:8px;color:<?= $mailOk ? '#0f9b58' : '#e67e22' ?>">
                        Compte créé — Dr. <?= htmlspecialchars($_GET['medecin'] ?? '') ?>
                    </h3>
                    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:12px">
                        <div style="background:#f0f4ff;border:1px solid #dce3f0;border-radius:8px;padding:10px 16px">
                            <div style="font-size:.72rem;text-transform:uppercase;letter-spacing:.5px;color:#888;margin-bottom:3px">Identifiant généré</div>
                            <div style="font-family:monospace;font-size:1.05rem;font-weight:700;color:#0f3460"><?= htmlspecialchars($_GET['username'] ?? '') ?></div>
                        </div>
                        <div style="background:#f0f4ff;border:1px solid #dce3f0;border-radius:8px;padding:10px 16px">
                            <div style="font-size:.72rem;text-transform:uppercase;letter-spacing:.5px;color:#888;margin-bottom:3px">Mot de passe temporaire</div>
                            <div style="font-family:monospace;font-size:1.05rem;font-weight:700;color:#e94560">Clinique</div>
                        </div>
                    </div>
                    <?php if ($mailOk): ?>
                        <p style="color:#555;font-size:.88rem;margin:0">
                            ✉️ Email envoyé à <strong><?= htmlspecialchars($_GET['email'] ?? '') ?></strong> avec les identifiants.<br>
                            Le médecin devra changer son mot de passe à la première connexion.
                        </p>
                    <?php else: ?>
                        <p style="color:#c0392b;font-size:.88rem;margin:0 0 6px">
                            ❌ L'email n'a pas pu être envoyé à <strong><?= htmlspecialchars($_GET['email'] ?? '') ?></strong>.<br>
                            Communiquez les identifiants ci-dessus manuellement au médecin.
                        </p>
                        <?php if (!empty($_GET['mail_error'])): ?>
                            <code style="font-size:.75rem;background:#fff0f0;border:1px solid #fcc;border-radius:4px;padding:4px 8px;color:#c0392b;display:block;word-break:break-all;margin-top:4px"><?= htmlspecialchars($_GET['mail_error']) ?></code>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php elseif (isset($_GET['success'])): ?>
        <div class="alert alert-success">Opération réussie.</div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <div class="search-box">
                <input type="text" placeholder="Rechercher..." id="searchInput">
            </div>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th><th>Nom</th><th>Spécialité</th><th>Service</th>
                        <th>Rôle</th><th>Téléphone</th><th>Compte</th><th>Statut</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($personnel as $m): ?>
                    <?php
                        // Vérifier si un compte utilisateur existe
                        $hasAccount = false; $accountUsername = '';
                        try {
                            $ua = $pdo->prepare("SELECT username FROM utilisateurs WHERE personnel_id=?");
                            $ua->execute([$m['id']]);
                            $urow = $ua->fetch(PDO::FETCH_ASSOC);
                            if ($urow) { $hasAccount = true; $accountUsername = $urow['username']; }
                        } catch(PDOException $e) {}
                    ?>
                    <tr>
                        <td>#<?= $m['id'] ?></td>
                        <td><?= htmlspecialchars($m['nom']) ?></td>
                        <td><?= htmlspecialchars($m['specialite']??'') ?></td>
                        <td><?= htmlspecialchars($m['service_nom']??'—') ?></td>
                        <td>
                            <?php
                            $rp = $m['role_personnel']??'autre';
                            $rc = $rp==='chef_service'?'badge-warning':($rp==='medecin'?'badge-success':'');
                            ?>
                            <span class="badge <?= $rc ?>"><?= htmlspecialchars($rp) ?></span>
                        </td>
                        <td><?= htmlspecialchars($m['telephone']??'') ?></td>
                        <td>
                            <?php if ($hasAccount): ?>
                                <span style="font-family:monospace;font-size:.82rem;color:#0f3460"><?= htmlspecialchars($accountUsername) ?></span>
                            <?php else: ?>
                                <span style="color:#aaa;font-size:.8rem">—</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-success"><?= htmlspecialchars($m['statut']??'Actif') ?></span></td>
                        <td>
                            <button class="btn-icon" title="Modifier"
                                onclick="openEditModal(<?= $m['id'] ?>,'<?= addslashes($m['nom']) ?>','<?= addslashes($m['specialite']??'') ?>','<?= addslashes($m['telephone']??'') ?>','<?= addslashes($m['email']??'') ?>','<?= addslashes($m['adresse']??'') ?>','<?= $m['date_embauche']??'' ?>','<?= $m['service_id']??'' ?>','<?= $m['role_personnel']??'autre' ?>')">✏️</button>

                            <form style="display:inline" method="POST" action="actions/delete_personnel.php"
                                  onsubmit="return confirm('Supprimer ce membre ?');">
                                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                <button type="submit" class="btn-icon btn-danger">🗑️</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Ajout -->
<div id="addPersonnelModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Nouveau Membre du Personnel</h2>
            <button class="close-btn" onclick="closeAddModal()">&times;</button>
        </div>
        <form method="POST" action="actions/save_personnel.php">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label>Prénom *</label><input type="text" name="prenom" required placeholder="Jean"></div>
                    <div class="form-group"><label>Nom *</label><input type="text" name="nom" required placeholder="Dupont"></div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Rôle</label>
                        <select name="role_personnel">
                            <option value="autre">Autre Personnel</option>
                            <option value="medecin">Médecin</option>
                            <option value="chef_service">Chef de Service</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Service rattaché</label>
                        <select name="service_id">
                            <option value="">— Aucun —</option>
                            <?php foreach($servicesList as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label>Spécialité / Poste *</label><input type="text" name="specialite" required></div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Téléphone * <small style="color:#888">(10 chiffres)</small></label>
                        <input type="tel" name="telephone" required
                               maxlength="10" pattern="[0-9]{10}"
                               inputmode="numeric" placeholder="0612345678"
                               oninput="this.value=this.value.replace(/[^0-9]/g,'').substring(0,10)"
                               title="10 chiffres sans espace ni tiret">
                    </div>
                    <div class="form-group"><label>Email *</label><input type="email" name="email" required></div>
                </div>
                <div class="form-group"><label>Adresse</label><textarea name="adresse" rows="2"></textarea></div>
                <div class="form-group">
                    <label>Date d'embauche * <small style="color:#888">(≤ aujourd'hui)</small></label>
                    <input type="date" name="date_embauche" required max="<?= date('Y-m-d') ?>">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeAddModal()">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Modifier -->
<div id="editPersonnelModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Modifier Membre du Personnel</h2>
            <button class="close-btn" onclick="closeEditModal()">&times;</button>
        </div>
        <form method="POST" action="actions/edit_personnel.php">
            <input type="hidden" id="ep_id" name="id">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label>Prénom *</label><input type="text" id="ep_prenom" name="prenom" required></div>
                    <div class="form-group"><label>Nom *</label><input type="text" id="ep_nom" name="nom" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Rôle</label>
                        <select id="ep_role" name="role_personnel">
                            <option value="autre">Autre Personnel</option>
                            <option value="medecin">Médecin</option>
                            <option value="chef_service">Chef de Service</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Service rattaché</label>
                        <select id="ep_service" name="service_id">
                            <option value="">— Aucun —</option>
                            <?php foreach($servicesList as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label>Spécialité / Poste *</label><input type="text" id="ep_specialite" name="specialite" required></div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Téléphone * <small style="color:#888">(10 chiffres)</small></label>
                        <input type="tel" id="ep_telephone" name="telephone" required
                               maxlength="10" pattern="[0-9]{10}"
                               inputmode="numeric" placeholder="0612345678"
                               oninput="this.value=this.value.replace(/[^0-9]/g,'').substring(0,10)"
                               title="10 chiffres sans espace ni tiret">
                    </div>
                    <div class="form-group"><label>Email *</label><input type="email" id="ep_email" name="email" required></div>
                </div>
                <div class="form-group"><label>Adresse</label><textarea id="ep_adresse" name="adresse" rows="2"></textarea></div>
                <div class="form-group">
                    <label>Date d'embauche * <small style="color:#888">(≤ aujourd'hui)</small></label>
                    <input type="date" id="ep_date_embauche" name="date_embauche" required max="<?= date('Y-m-d') ?>">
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
function openAddModal()  { document.getElementById('addPersonnelModal').style.display='flex'; }
function closeAddModal() { document.getElementById('addPersonnelModal').style.display='none'; }
function closeEditModal(){ document.getElementById('editPersonnelModal').style.display='none'; }
function openEditModal(id,nomComplet,spec,tel,email,adr,dembauche,svcId,rolePers){
    // Séparer "Prénom NomFamille" sur le premier espace
    const spaceIdx = nomComplet.indexOf(' ');
    const prenom   = spaceIdx >= 0 ? nomComplet.substring(0, spaceIdx) : nomComplet;
    const nomFam   = spaceIdx >= 0 ? nomComplet.substring(spaceIdx + 1) : '';
    document.getElementById('ep_id').value           = id;
    document.getElementById('ep_prenom').value       = prenom;
    document.getElementById('ep_nom').value          = nomFam;
    document.getElementById('ep_specialite').value   = spec;
    document.getElementById('ep_telephone').value    = tel;
    document.getElementById('ep_email').value        = email;
    document.getElementById('ep_adresse').value      = adr;
    document.getElementById('ep_date_embauche').value= dembauche;
    document.getElementById('ep_service').value      = svcId;
    document.getElementById('ep_role').value         = rolePers;
    document.getElementById('editPersonnelModal').style.display='flex';
}
document.getElementById('searchInput').addEventListener('keyup', function(){
    const t=this.value.toLowerCase();
    document.querySelectorAll('.data-table tbody tr').forEach(r=>r.style.display=r.textContent.toLowerCase().includes(t)?'':'none');
});
</script>

<?php include 'includes/footer.php'; ?>
