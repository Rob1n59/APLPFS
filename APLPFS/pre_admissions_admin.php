<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: index.php'); exit(); }
include 'includes/auth_check.php';
include 'includes/header.php';
include 'includes/db.php';

/* ── Médecins pour la modale ── */
$medecins = [];
if ($pdo) {
    try {
        $medecins = $pdo->query(
            "SELECT id, nom, specialite FROM personnel
              WHERE role_personnel IN ('medecin','chef_service') AND statut='Actif'
              ORDER BY nom ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { $medecins = []; }
}

/* ── Changement de statut ── */
if (isset($_GET['statut']) && isset($_GET['id'])) {
    $allowed = ['en_cours','validee','annulee'];
    $newStatut = $_GET['statut'];
    $paId      = intval($_GET['id']);
    if (in_array($newStatut, $allowed) && $paId) {
        $pdo->prepare("UPDATE pre_admissions SET statut=:s WHERE id=:id")
            ->execute([':s'=>$newStatut,':id'=>$paId]);
    }
    header('Location: pre_admissions_admin.php'); exit();
}

/* ── Filtre statut ── */
$filtreStatut = $_GET['filtre'] ?? '';
$where = '';
$params = [];
if (in_array($filtreStatut, ['en_cours','validee','annulee'])) {
    $where = 'WHERE pa.statut = :statut';
    $params[':statut'] = $filtreStatut;
}

try {
    $liste = $pdo->prepare("
        SELECT pa.id, pa.type_admission, pa.date_hospitalisation, pa.heure_intervention,
               pa.statut, pa.date_creation,
               pt.prenom, pt.nom, pt.civilite, pt.telephone, pt.numero_secu,
               pe.nom AS medecin_nom,
               sv.nom AS service_nom
        FROM pre_admissions pa
        LEFT JOIN patients  pt ON pt.id = pa.patient_id
        LEFT JOIN personnel pe ON pe.id = pa.personnel_id
        LEFT JOIN services  sv ON sv.id = pe.service_id
        $where
        ORDER BY pa.date_creation DESC
    ");
    $liste->execute($params);
    $preadmissions = $liste->fetchAll(PDO::FETCH_ASSOC);

    $counts = $pdo->query("
        SELECT statut, COUNT(*) as nb FROM pre_admissions GROUP BY statut
    ")->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    $preadmissions = [];
    $counts = [];
}

$statutLabels = [
    'en_cours' => ['label'=>'En cours',  'color'=>'#f39c12', 'bg'=>'#fff8e1'],
    'validee'  => ['label'=>'Validée',   'color'=>'#27ae60', 'bg'=>'#eafaf1'],
    'annulee'  => ['label'=>'Annulée',   'color'=>'#e74c3c', 'bg'=>'#fdecea'],
];
?>

<!-- ══════════════════════════════════════════════
     STYLES MODALE PRÉ-ADMISSION
══════════════════════════════════════════════ -->
<style>
.pre-adm-ovl {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(10,30,50,.55);
    backdrop-filter: blur(3px);
    z-index: 9999;
    overflow-y: auto;
    padding: 24px 16px 40px;
}
.pre-adm-ovl.open { display: flex; align-items: flex-start; justify-content: center; }

.pre-adm-box {
    background: var(--white);
    border-radius: 14px;
    box-shadow: 0 20px 60px rgba(0,0,0,.25);
    width: 100%;
    max-width: 800px;
    overflow: hidden;
}

.pre-adm-mhdr {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-hover) 100%);
    color: #fff;
    padding: 18px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.pre-adm-mhdr h2 {
    font-size: 1.1rem; font-weight: 700; margin: 0;
    display: flex; align-items: center; gap: 10px;
}
.pre-adm-close {
    background: rgba(255,255,255,.2); border: none; color: #fff;
    width: 32px; height: 32px; border-radius: 50%;
    font-size: 1.1rem; cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    transition: background .2s; flex-shrink: 0;
}
.pre-adm-close:hover { background: rgba(255,255,255,.35); }

.pre-adm-mbody {
    padding: 28px 28px 20px;
    background: var(--light-bg);
}

/* Intro */
.pa-m-intro {
    background: var(--white); border-radius: 10px;
    padding: 16px 22px; text-align: center;
    margin-bottom: 22px;
    border-top: 4px solid var(--primary-color);
    box-shadow: var(--shadow);
}
.pa-m-intro p { font-size: .88rem; color: var(--text-light); line-height: 1.6; margin: 0; }

/* Stepper */
.pa-m-stepper {
    display: flex; align-items: flex-start;
    justify-content: center; gap: 0; margin-bottom: 22px;
}
.pa-m-si {
    display: flex; flex-direction: column;
    align-items: center; position: relative;
}
.pa-m-si:not(:last-child)::after {
    content: ''; position: absolute;
    top: 17px; left: calc(50% + 17px);
    width: 70px; height: 2px;
    background: var(--border-color); transition: background .3s;
}
.pa-m-si.done::after { background: var(--primary-color); }
.pa-m-snum {
    width: 34px; height: 34px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: .82rem;
    background: var(--border-color); color: var(--text-light);
    border: 2px solid var(--border-color); transition: all .3s;
}
.pa-m-si.active .pa-m-snum {
    background: var(--primary-color); color: #fff;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 4px rgba(44,122,123,.15);
}
.pa-m-si.done .pa-m-snum {
    background: var(--primary-color); color: #fff;
    border-color: var(--primary-color);
}
.pa-m-slbl {
    font-size: .62rem; font-weight: 600; margin-top: 7px;
    color: var(--text-light); text-align: center;
    text-transform: uppercase; letter-spacing: .5px; max-width: 68px;
}
.pa-m-si.active .pa-m-slbl,
.pa-m-si.done  .pa-m-slbl { color: var(--primary-color); }
.pa-m-conn { width: 70px; }

/* Card */
.pa-m-card {
    background: var(--white); border-radius: 12px;
    box-shadow: var(--shadow); overflow: hidden; margin-bottom: 8px;
}
.pa-m-chdr {
    background: var(--primary-color); color: #fff;
    padding: 14px 24px; font-size: .95rem; font-weight: 700;
    display: flex; align-items: center; gap: 10px;
}
.pa-m-chdr svg { opacity: .85; }
.pa-m-cbody { padding: 24px; }

/* Section title */
.pa-m-stitle {
    font-size: .72rem; font-weight: 700;
    text-transform: uppercase; letter-spacing: 1px;
    color: var(--primary-color);
    border-bottom: 2px solid var(--border-color);
    padding-bottom: 5px; margin: 20px 0 14px;
}

/* Form rows */
.pa-m-row { display: flex; gap: 14px; margin-bottom: 16px; }
.pa-m-row .form-group { flex: 1; margin-bottom: 0; }
.pa-m-sm { flex: 0 0 130px !important; }
.pa-m-md { flex: 0 0 200px !important; }

/* Footer */
.pa-m-ftr {
    display: flex; justify-content: space-between; align-items: center;
    padding: 14px 24px; border-top: 1px solid var(--border-color);
    background: var(--light-bg); gap: 12px;
}

/* Boutons */
.pa-m-btn-out {
    background: var(--white); color: var(--text-dark);
    border: 1.5px solid var(--border-color);
    padding: 9px 20px; border-radius: 8px;
    font-size: .88rem; font-weight: 600; cursor: pointer;
    display: inline-flex; align-items: center; gap: 6px; transition: all .2s;
}
.pa-m-btn-out:hover { border-color: var(--primary-color); color: var(--primary-color); }

.pa-m-btn-ok {
    background: var(--success-color); color: #fff;
    padding: 9px 24px; border-radius: 8px; border: none;
    font-size: .88rem; font-weight: 700; cursor: pointer;
    display: inline-flex; align-items: center; gap: 6px; transition: all .2s;
}
.pa-m-btn-ok:hover:not(:disabled) { background: #38a169; transform: translateY(-1px); }
.pa-m-btn-ok:disabled { opacity: .6; cursor: not-allowed; transform: none; }

/* Étapes */
.pa-m-step { display: none; }
.pa-m-step.active { display: block; }

/* Erreur */
.pa-m-err {
    background: #fed7d7; border: 1.5px solid var(--danger-color);
    color: #742a2a; border-radius: 8px;
    padding: 11px 14px; margin-bottom: 16px;
    font-size: .85rem; display: none; align-items: center; gap: 8px;
}

/* Info box */
.pa-m-ibox {
    background: rgba(44,122,123,.06);
    border: 1px solid rgba(44,122,123,.2);
    border-left: 4px solid var(--primary-color);
    border-radius: 8px; padding: 14px; margin-top: 8px;
}
.pa-m-ibox strong { color: var(--primary-color); font-size: .82rem; }
.pa-m-ibox ul { margin: 6px 0 0 16px; font-size: .82rem; color: var(--text-light); line-height: 1.8; }

/* Succès */
.pa-m-ok {
    background: var(--white); border: 2px solid var(--success-color);
    border-radius: 12px; padding: 44px 24px;
    text-align: center; display: none;
    box-shadow: var(--shadow); margin-bottom: 8px;
}
.pa-m-ok-icon {
    width: 68px; height: 68px; background: #c6f6d5; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 18px; color: #22543d;
}
.pa-m-ok h2 { color: var(--success-color); font-size: 1.4rem; margin-bottom: 8px; }
.pa-m-ok p  { color: var(--text-light); font-size: .92rem; line-height: 1.6; }

@keyframes spin { to { transform: rotate(360deg); } }

@media(max-width:580px) {
    .pa-m-row { flex-direction: column; }
    .pa-m-conn { width: 36px; }
    .pa-m-si:not(:last-child)::after { width: 36px; }
    .pa-m-cbody, .pre-adm-mbody { padding: 16px; }
}
</style>

<!-- ══════════════════════════════════════════════
     CONTENU DE LA PAGE
══════════════════════════════════════════════ -->
<div class="main-content">
    <div class="page-header">
        <h1>Pré-Admissions</h1>
        <button onclick="openPreAdmModal()" class="btn btn-primary"
                style="border:none;cursor:pointer;padding:9px 18px;border-radius:8px;font-size:.88rem;">
            + Nouvelle pré-admission
        </button>
    </div>

    <?php if (($_GET['success'] ?? '') === 'modif'): ?>
    <div style="margin-bottom:16px;padding:12px 18px;background:#eafaf1;border:1.5px solid #27ae60;border-radius:8px;color:#1a6635;font-weight:600;">
        ✅ Pré-admission modifiée avec succès.
    </div>
    <?php endif; ?>

    <!-- Compteurs -->
    <div style="display:flex;gap:16px;margin-bottom:24px;flex-wrap:wrap;">
        <?php
        $total = array_sum($counts);
        $cards = [
            '' => ['label'=>'Toutes', 'nb'=>$total, 'color'=>'#1a3c6e'],
            'en_cours' => ['label'=>'En cours', 'nb'=>$counts['en_cours']??0, 'color'=>'#f39c12'],
            'validee'  => ['label'=>'Validées',  'nb'=>$counts['validee']??0,  'color'=>'#27ae60'],
            'annulee'  => ['label'=>'Annulées',  'nb'=>$counts['annulee']??0,  'color'=>'#e74c3c'],
        ];
        foreach ($cards as $key => $c):
            $isActive = ($filtreStatut === $key);
        ?>
        <a href="?filtre=<?= $key ?>" style="text-decoration:none;flex:1;min-width:140px;">
            <div style="background:#fff;border-radius:10px;padding:16px 20px;
                        border:2px solid <?= $isActive ? $c['color'] : '#e0eaf5' ?>;
                        box-shadow:0 2px 6px rgba(0,0,0,.06);transition:.2s;">
                <div style="font-size:1.8rem;font-weight:800;color:<?= $c['color'] ?>"><?= $c['nb'] ?></div>
                <div style="font-size:.8rem;color:#666;margin-top:2px;font-weight:600"><?= $c['label'] ?></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="search-box">
                <input type="text" placeholder="Rechercher un patient, médecin..." id="searchInput">
            </div>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th><th>Patient</th><th>Médecin</th><th>Type</th>
                        <th>Date hospit.</th><th>Heure</th><th>Statut</th>
                        <th>Reçu le</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($preadmissions)): ?>
                    <tr><td colspan="9" style="text-align:center;color:#888;padding:32px">Aucune pré-admission trouvée.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($preadmissions as $pa):
                        $sl = $statutLabels[$pa['statut']] ?? ['label'=>$pa['statut'],'color'=>'#888','bg'=>'#f5f5f5'];
                    ?>
                    <tr>
                        <td>#<?= $pa['id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars(($pa['civilite']?$pa['civilite'].' ':'').$pa['prenom'].' '.$pa['nom']) ?></strong>
                            <div style="font-size:.78rem;color:#888"><?= htmlspecialchars($pa['telephone']??'') ?></div>
                        </td>
                        <td><?= htmlspecialchars($pa['medecin_nom'] ?? '—') ?></td>
                        <td style="font-size:.82rem"><?= htmlspecialchars($pa['type_admission']) ?></td>
                        <td><?= date('d/m/Y', strtotime($pa['date_hospitalisation'])) ?></td>
                        <td><?= substr($pa['heure_intervention'],0,5) ?></td>
                        <td>
                            <span style="background:<?= $sl['bg'] ?>;color:<?= $sl['color'] ?>;
                                padding:3px 10px;border-radius:12px;font-size:.78rem;font-weight:700;">
                                <?= $sl['label'] ?>
                            </span>
                        </td>
                        <td style="font-size:.82rem;color:#888"><?= date('d/m/Y H:i', strtotime($pa['date_creation'])) ?></td>
                        <td style="white-space:nowrap">
                            <a href="actions/generate_pdf_preadmission.php?id=<?= $pa['id'] ?>"
                               target="_blank" title="Voir la fiche PDF"
                               style="color:#1a3c6e;font-size:1.1rem;margin-right:6px;text-decoration:none">📄</a>
                            <button onclick="openEditModal(<?= $pa['id'] ?>)"
                                    title="Modifier" class="btn-icon"
                                    style="background:none;border:none;cursor:pointer;font-size:1.1rem;margin-right:4px;">✏️</button>
                            <form style="display:inline" method="POST" action="actions/delete_pre_admission.php"
                                  onsubmit="return confirm('Supprimer définitivement cette pré-admission ?');">
                                <input type="hidden" name="id" value="<?= $pa['id'] ?>">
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

<!-- ══════════════════════════════════════════════
     MODALE — NOUVELLE PRÉ-ADMISSION
══════════════════════════════════════════════ -->
<div id="preAdmModal" class="pre-adm-ovl" role="dialog" aria-modal="true" aria-labelledby="pamTitle">
    <div class="pre-adm-box">

        <div class="pre-adm-mhdr">
            <h2 id="pamTitle">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
                </svg>
                Nouvelle Pré-Admission
            </h2>
            <button class="pre-adm-close" onclick="closePreAdmModal()" title="Fermer">✕</button>
        </div>

        <div class="pre-adm-mbody">

            <div class="pa-m-intro">
                <p>Veuillez remplir avec attention les informations ci-dessous.<br>
                   Elles permettront de préparer l'admission du patient dans les meilleures conditions.</p>
            </div>

            <!-- Stepper -->
            <div class="pa-m-stepper" id="pamStepper">
                <div class="pa-m-si active" id="pam-si-1"><div class="pa-m-snum">1</div><div class="pa-m-slbl">Hospitalisation</div></div>
                <div class="pa-m-conn"></div>
                <div class="pa-m-si" id="pam-si-2"><div class="pa-m-snum">2</div><div class="pa-m-slbl">Patient</div></div>
                <div class="pa-m-conn"></div>
                <div class="pa-m-si" id="pam-si-3"><div class="pa-m-snum">3</div><div class="pa-m-slbl">Couverture Sociale</div></div>
                <div class="pa-m-conn"></div>
                <div class="pa-m-si" id="pam-si-4"><div class="pa-m-snum">4</div><div class="pa-m-slbl">Documents</div></div>
            </div>

            <form id="paModalForm" enctype="multipart/form-data">
                <input type="hidden" name="source" value="admin">

                <!-- ── ÉTAPE 1 ── -->
                <div class="pa-m-step active" id="pam-step-1">
                    <div class="pa-m-card">
                        <div class="pa-m-chdr">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="4" width="18" height="18" rx="2"/>
                                <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                            </svg>
                            Étape 1 — Hospitalisation
                        </div>
                        <div class="pa-m-cbody">
                            <div id="pam-err-1" class="pa-m-err"></div>
                            <div class="form-group">
                                <label>Pré-admission pour <span style="color:var(--danger-color)">*</span></label>
                                <select name="type_admission" id="pam_type_adm">
                                    <option value="">Choix</option>
                                    <option value="Ambulatoire chirurgie">Ambulatoire chirurgie</option>
                                    <option value="Hospitalisation (au moins une nuit)">Hospitalisation (au moins une nuit)</option>
                                </select>
                            </div>
                            <div class="pa-m-row">
                                <div class="form-group">
                                    <label>Date d'hospitalisation <span style="color:var(--danger-color)">*</span></label>
                                    <input type="date" name="date_hospitalisation" id="pam_date_h" min="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="form-group">
                                    <label>Heure de l'intervention <span style="color:var(--danger-color)">*</span></label>
                                    <input type="time" name="heure_intervention" id="pam_heure">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Nom du médecin <span style="color:var(--danger-color)">*</span></label>
                                <select name="personnel_id" id="pam_medecin">
                                    <option value="">Choix</option>
                                    <?php foreach ($medecins as $m): ?>
                                    <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nom']) ?><?= $m['specialite'] ? ' — '.htmlspecialchars($m['specialite']) : '' ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="pa-m-ftr">
                            <span></span>
                            <button type="button" class="btn btn-primary" onclick="pamGoStep(2)">
                                Suivant <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 18l6-6-6-6"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ── ÉTAPE 2 ── -->
                <div class="pa-m-step" id="pam-step-2">
                    <div class="pa-m-card">
                        <div class="pa-m-chdr">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                            </svg>
                            Étape 2 — Informations Patient
                        </div>
                        <div class="pa-m-cbody">
                            <div id="pam-err-2" class="pa-m-err"></div>

                            <div class="pa-m-stitle">Identité du patient</div>
                            <div class="pa-m-row">
                                <div class="form-group pa-m-sm">
                                    <label>Civ. <span style="color:var(--danger-color)">*</span></label>
                                    <select name="civilite" id="pam_civ">
                                        <option value="">Choix</option>
                                        <option value="M.">M.</option>
                                        <option value="Mme">Mme</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Nom de naissance <span style="color:var(--danger-color)">*</span></label>
                                    <input type="text" name="nom" id="pam_nom">
                                </div>
                                <div class="form-group">
                                    <label>Nom d'épouse</label>
                                    <input type="text" name="nom_epouse" placeholder="Si applicable">
                                </div>
                            </div>
                            <div class="pa-m-row">
                                <div class="form-group">
                                    <label>Prénom <span style="color:var(--danger-color)">*</span></label>
                                    <input type="text" name="prenom" id="pam_prenom">
                                </div>
                                <div class="form-group">
                                    <label>Date de naissance <span style="color:var(--danger-color)">*</span></label>
                                    <input type="date" name="date_naissance" id="pam_ddn">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Adresse <span style="color:var(--danger-color)">*</span></label>
                                <input type="text" name="adresse" placeholder="Numéro et rue">
                            </div>
                            <div class="pa-m-row">
                                <div class="form-group pa-m-md">
                                    <label>Code postal <span style="color:var(--danger-color)">*</span></label>
                                    <input type="text" name="code_postal" maxlength="10" placeholder="75001">
                                </div>
                                <div class="form-group">
                                    <label>Ville <span style="color:var(--danger-color)">*</span></label>
                                    <input type="text" name="ville" placeholder="Paris">
                                </div>
                            </div>
                            <div class="pa-m-row">
                                <div class="form-group">
                                    <label>Email <span style="color:var(--danger-color)">*</span></label>
                                    <input type="email" name="email" id="pam_email">
                                </div>
                                <div class="form-group">
                                    <label>Téléphone <span style="color:var(--danger-color)">*</span></label>
                                    <input type="tel" name="telephone" id="pam_tel"
                                           maxlength="10" pattern="[0-9]{10}" inputmode="numeric"
                                           placeholder="0612345678"
                                           oninput="this.value=this.value.replace(/[^0-9]/g,'').substring(0,10)">
                                </div>
                            </div>

                            <div class="pa-m-stitle">Personne à Prévenir</div>
                            <div class="pa-m-row">
                                <div class="form-group">
                                    <label>Nom <span style="color:var(--danger-color)">*</span></label>
                                    <input type="text" name="prev_nom" id="pam_prev_nom">
                                </div>
                                <div class="form-group">
                                    <label>Prénom <span style="color:var(--danger-color)">*</span></label>
                                    <input type="text" name="prev_prenom" id="pam_prev_prenom">
                                </div>
                                <div class="form-group">
                                    <label>Téléphone</label>
                                    <input type="tel" name="prev_telephone" maxlength="10" inputmode="numeric"
                                           oninput="this.value=this.value.replace(/[^0-9]/g,'').substring(0,10)">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Adresse</label>
                                <textarea name="prev_adresse" placeholder="Adresse complète" style="resize:vertical;min-height:60px"></textarea>
                            </div>

                            <div class="pa-m-stitle">Personne de Confiance</div>
                            <div class="pa-m-row">
                                <div class="form-group">
                                    <label>Nom <span style="color:var(--danger-color)">*</span></label>
                                    <input type="text" name="conf_nom" id="pam_conf_nom">
                                </div>
                                <div class="form-group">
                                    <label>Prénom <span style="color:var(--danger-color)">*</span></label>
                                    <input type="text" name="conf_prenom" id="pam_conf_prenom">
                                </div>
                                <div class="form-group">
                                    <label>Téléphone</label>
                                    <input type="tel" name="conf_telephone" maxlength="10" inputmode="numeric"
                                           oninput="this.value=this.value.replace(/[^0-9]/g,'').substring(0,10)">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Adresse</label>
                                <textarea name="conf_adresse" placeholder="Adresse complète" style="resize:vertical;min-height:60px"></textarea>
                            </div>
                        </div>
                        <div class="pa-m-ftr">
                            <button type="button" class="pa-m-btn-out" onclick="pamGoStep(1)">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 18l-6-6 6-6"/></svg> Précédent
                            </button>
                            <button type="button" class="btn btn-primary" onclick="pamGoStep(3)">
                                Suivant <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 18l6-6-6-6"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ── ÉTAPE 3 ── -->
                <div class="pa-m-step" id="pam-step-3">
                    <div class="pa-m-card">
                        <div class="pa-m-chdr">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            </svg>
                            Étape 3 — Couverture Sociale
                        </div>
                        <div class="pa-m-cbody">
                            <div id="pam-err-3" class="pa-m-err"></div>
                            <div class="form-group">
                                <label>Organisme de sécurité sociale / Caisse d'assurance maladie <span style="color:var(--danger-color)">*</span></label>
                                <input type="text" name="organisme_secu" id="pam_org_secu" placeholder="Ex : CPAM du Lot, RSI, MSA...">
                            </div>
                            <div class="form-group">
                                <label>Numéro de sécurité sociale <span style="color:var(--danger-color)">*</span></label>
                                <input type="text" name="cs_numero_secu" id="pam_num_secu" maxlength="15" placeholder="1 85 01 75 123 456 78">
                            </div>
                            <div class="pa-m-row">
                                <div class="form-group">
                                    <label>Le patient est-il l'assuré ? <span style="color:var(--danger-color)">*</span></label>
                                    <select name="est_assure" id="pam_est_assure">
                                        <option value="">Choix</option>
                                        <option value="1">Oui</option>
                                        <option value="0">Non</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Le patient est-il en ALD ? <span style="color:var(--danger-color)">*</span></label>
                                    <select name="est_ald" id="pam_est_ald">
                                        <option value="">Choix</option>
                                        <option value="1">Oui</option>
                                        <option value="0">Non</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Nom de la mutuelle ou de l'assurance <span style="color:var(--danger-color)">*</span></label>
                                <input type="text" name="nom_mutuelle" id="pam_nom_mut" placeholder="Ex : MGEN, Harmonie Mutuelle...">
                            </div>
                            <div class="form-group">
                                <label>Numéro d'adhérent <span style="color:var(--danger-color)">*</span></label>
                                <input type="text" name="numero_adherent" id="pam_num_adh">
                            </div>
                            <div class="form-group">
                                <label>Chambre particulière ? <span style="color:var(--danger-color)">*</span></label>
                                <select name="chambre_particuliere" id="pam_chambre">
                                    <option value="">Choix</option>
                                    <option value="1">Oui</option>
                                    <option value="0">Non</option>
                                </select>
                            </div>
                        </div>
                        <div class="pa-m-ftr">
                            <button type="button" class="pa-m-btn-out" onclick="pamGoStep(2)">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 18l-6-6 6-6"/></svg> Précédent
                            </button>
                            <button type="button" class="btn btn-primary" onclick="pamGoStep(4)">
                                Suivant <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 18l6-6-6-6"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ── ÉTAPE 4 ── -->
                <div class="pa-m-step" id="pam-step-4">
                    <div class="pa-m-card">
                        <div class="pa-m-chdr">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                            </svg>
                            Étape 4 — Pièces à Joindre
                        </div>
                        <div class="pa-m-cbody">
                            <div id="pam-err-4" class="pa-m-err"></div>
                            <p style="color:var(--text-light);font-size:.85rem;margin-bottom:18px;">
                                Formats acceptés : <strong style="color:var(--text-dark)">jpg, png ou pdf</strong>
                            </p>
                            <div class="pa-m-row">
                                <div class="form-group">
                                    <label>Carte d'identité (recto / verso)</label>
                                    <input type="file" name="doc_carte_identite" accept=".jpg,.jpeg,.png,.pdf">
                                </div>
                                <div class="form-group">
                                    <label>Carte vitale</label>
                                    <input type="file" name="doc_carte_vitale" accept=".jpg,.jpeg,.png,.pdf">
                                </div>
                            </div>
                            <div class="pa-m-row">
                                <div class="form-group">
                                    <label>Carte de mutuelle</label>
                                    <input type="file" name="doc_carte_mutuelle" accept=".jpg,.jpeg,.png,.pdf">
                                </div>
                                <div class="form-group">
                                    <label>Livret de famille <small style="color:var(--text-light)">(enfants mineurs)</small></label>
                                    <input type="file" name="doc_livret_famille" accept=".jpg,.jpeg,.png,.pdf">
                                </div>
                            </div>
                            <div class="pa-m-ibox">
                                <strong>Pour les enfants mineurs :</strong>
                                <ul>
                                    <li>Une autorisation de soin et d'opérer signée par les deux représentants légaux</li>
                                    <li>Le livret de famille</li>
                                    <li>Ou en cas de monoparentalité, la décision du juge</li>
                                </ul>
                            </div>
                        </div>
                        <div class="pa-m-ftr">
                            <button type="button" class="pa-m-btn-out" onclick="pamGoStep(3)">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 18l-6-6 6-6"/></svg> Précédent
                            </button>
                            <button type="submit" id="pam-submit" class="pa-m-btn-ok">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                Valider la pré-admission
                            </button>
                        </div>
                    </div>
                </div>

            </form>

            <!-- Succès -->
            <div class="pa-m-ok" id="pam-success">
                <div class="pa-m-ok-icon">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                </div>
                <h2>Pré-admission enregistrée !</h2>
                <p>Le dossier a bien été sauvegardé.<br>La liste va se rafraîchir automatiquement…</p>
            </div>

        </div><!-- .pre-adm-mbody -->
    </div><!-- .pre-adm-box -->
</div><!-- .pre-adm-ovl -->

<!-- ══════════════════════════════════════════════
     JAVASCRIPT
══════════════════════════════════════════════ -->
<script>
/* ── Recherche tableau ── */
document.getElementById('searchInput').addEventListener('keyup', function() {
    const t = this.value.toLowerCase();
    document.querySelectorAll('.data-table tbody tr').forEach(r => {
        r.style.display = r.textContent.toLowerCase().includes(t) ? '' : 'none';
    });
});

/* ────────────────────────────
   MODALE
──────────────────────────── */
let pamStep = 1;

function openPreAdmModal() {
    document.getElementById('preAdmModal').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closePreAdmModal() {
    document.getElementById('preAdmModal').classList.remove('open');
    document.body.style.overflow = '';
}
document.getElementById('preAdmModal').addEventListener('click', function(e) {
    if (e.target === this) closePreAdmModal();
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closePreAdmModal();
});

/* Erreurs */
function pamShowErr(s, msg) {
    const el = document.getElementById('pam-err-' + s);
    el.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg> ' + msg;
    el.style.display = 'flex';
}
function pamHideErr(s) {
    const el = document.getElementById('pam-err-' + s);
    if (el) { el.style.display = 'none'; el.innerHTML = ''; }
}

/* Validation */
function pamValidate(s) {
    pamHideErr(s);
    const v = id => document.getElementById(id).value;
    if (s === 1) {
        if (!v('pam_type_adm')) return pamShowErr(1,'Veuillez choisir le type de pré-admission.'), false;
        if (!v('pam_date_h'))   return pamShowErr(1,"Veuillez saisir la date d'hospitalisation."), false;
        if (!v('pam_heure'))    return pamShowErr(1,"Veuillez saisir l'heure de l'intervention."), false;
        if (!v('pam_medecin'))  return pamShowErr(1,'Veuillez choisir un médecin.'), false;
    }
    if (s === 2) {
        if (!v('pam_civ'))         return pamShowErr(2,'Veuillez choisir une civilité.'), false;
        if (!v('pam_nom'))         return pamShowErr(2,'Veuillez saisir le nom de naissance.'), false;
        if (!v('pam_prenom'))      return pamShowErr(2,'Veuillez saisir le prénom.'), false;
        if (!v('pam_ddn'))         return pamShowErr(2,'Veuillez saisir la date de naissance.'), false;
        if (!v('pam_email'))       return pamShowErr(2,"Veuillez saisir l'email."), false;
        if (!v('pam_tel'))         return pamShowErr(2,'Veuillez saisir le téléphone.'), false;
        if (!v('pam_prev_nom'))    return pamShowErr(2,'Veuillez saisir le nom de la personne à prévenir.'), false;
        if (!v('pam_prev_prenom')) return pamShowErr(2,'Veuillez saisir le prénom de la personne à prévenir.'), false;
        if (!v('pam_conf_nom'))    return pamShowErr(2,'Veuillez saisir le nom de la personne de confiance.'), false;
        if (!v('pam_conf_prenom')) return pamShowErr(2,'Veuillez saisir le prénom de la personne de confiance.'), false;
    }
    if (s === 3) {
        if (!v('pam_org_secu'))   return pamShowErr(3,"Veuillez saisir l'organisme de sécurité sociale."), false;
        if (!v('pam_num_secu'))   return pamShowErr(3,'Veuillez saisir le numéro de sécurité sociale.'), false;
        if (!v('pam_est_assure')) return pamShowErr(3,"Veuillez indiquer si le patient est l'assuré."), false;
        if (!v('pam_est_ald'))    return pamShowErr(3,'Veuillez indiquer si le patient est en ALD.'), false;
        if (!v('pam_nom_mut'))    return pamShowErr(3,'Veuillez saisir le nom de la mutuelle.'), false;
        if (!v('pam_num_adh'))    return pamShowErr(3,"Veuillez saisir le numéro d'adhérent."), false;
        if (!v('pam_chambre'))    return pamShowErr(3,'Veuillez choisir pour la chambre particulière.'), false;
    }
    return true;
}

/* Navigation */
function pamGoStep(target) {
    if (target > pamStep && !pamValidate(pamStep)) return;

    document.getElementById('pam-step-' + pamStep).classList.remove('active');
    document.getElementById('pam-si-'   + pamStep).classList.remove('active');
    if (target > pamStep)
        document.getElementById('pam-si-' + pamStep).classList.add('done');
    else
        document.getElementById('pam-si-' + pamStep).classList.remove('done');

    pamStep = target;
    document.getElementById('pam-step-' + pamStep).classList.add('active');
    document.getElementById('pam-si-'   + pamStep).classList.add('active');
    document.querySelector('.pre-adm-ovl').scrollTop = 0;
}

/* Soumission AJAX */
document.getElementById('paModalForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    if (!pamValidate(4)) return;

    const btn = document.getElementById('pam-submit');
    btn.disabled = true;
    btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="animation:spin .8s linear infinite"><polyline points="20 6 9 17 4 12"/></svg> Envoi en cours…';

    try {
        const resp = await fetch('actions/save_pre_admission.php', {
            method: 'POST',
            body: new FormData(this)
        });

        if (resp.url && resp.url.includes('success=1')) {
            /* ✅ Succès */
            document.getElementById('paModalForm').style.display = 'none';
            document.getElementById('pamStepper').style.display  = 'none';
            document.querySelector('.pa-m-intro').style.display   = 'none';
            document.getElementById('pam-success').style.display  = 'block';
            setTimeout(function() { closePreAdmModal(); window.location.reload(); }, 2500);
        } else {
            pamShowErr(4, "Une erreur est survenue lors de l'enregistrement. Veuillez réessayer.");
            btn.disabled = false;
            btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Valider la pré-admission';
        }
    } catch(err) {
        pamShowErr(4, 'Erreur réseau. Veuillez vérifier votre connexion et réessayer.');
        btn.disabled = false;
        btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Valider la pré-admission';
    }
});
</script>

<!-- ══════════════════════════════════════════════
     MODALE — MODIFIER UNE PRÉ-ADMISSION
══════════════════════════════════════════════ -->
<div id="editPreAdmModal" class="pre-adm-ovl" role="dialog" aria-modal="true" aria-labelledby="editPamTitle">
    <div class="pre-adm-box">

        <div class="pre-adm-mhdr">
            <h2 id="editPamTitle">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
                Modifier la Pré-Admission
            </h2>
            <button class="pre-adm-close" onclick="closeEditModal()" title="Fermer">✕</button>
        </div>

        <div class="pre-adm-mbody">

            <!-- Chargement -->
            <div id="editPam-loading" style="text-align:center;padding:40px;color:var(--text-light);">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                     style="animation:spin .8s linear infinite;margin-bottom:12px;display:block;margin-left:auto;margin-right:auto;">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
                Chargement des données…
            </div>

            <!-- Stepper -->
            <div class="pa-m-stepper" id="editPamStepper" style="display:none">
                <div class="pa-m-si active" id="edit-pam-si-1"><div class="pa-m-snum">1</div><div class="pa-m-slbl">Hospitalisation</div></div>
                <div class="pa-m-conn"></div>
                <div class="pa-m-si" id="edit-pam-si-2"><div class="pa-m-snum">2</div><div class="pa-m-slbl">Patient</div></div>
                <div class="pa-m-conn"></div>
                <div class="pa-m-si" id="edit-pam-si-3"><div class="pa-m-snum">3</div><div class="pa-m-slbl">Couverture Sociale</div></div>
            </div>

            <form id="editPaModalForm" action="actions/update_pre_admission.php" method="POST" style="display:none">
                <input type="hidden" name="pa_id" id="edit_pa_id">

                <!-- ── ÉTAPE 1 ── -->
                <div class="pa-m-step active" id="edit-pam-step-1">
                    <div class="pa-m-card">
                        <div class="pa-m-chdr">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="4" width="18" height="18" rx="2"/>
                                <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                            </svg>
                            Étape 1 — Hospitalisation
                        </div>
                        <div class="pa-m-cbody">
                            <div id="edit-pam-err-1" class="pa-m-err"></div>
                            <div class="form-group">
                                <label>Pré-admission pour <span style="color:var(--danger-color)">*</span></label>
                                <select name="type_admission" id="edit_pam_type_adm">
                                    <option value="">Choix</option>
                                    <option value="Ambulatoire chirurgie">Ambulatoire chirurgie</option>
                                    <option value="Hospitalisation (au moins une nuit)">Hospitalisation (au moins une nuit)</option>
                                </select>
                            </div>
                            <div class="pa-m-row">
                                <div class="form-group">
                                    <label>Date d'hospitalisation <span style="color:var(--danger-color)">*</span></label>
                                    <input type="date" name="date_hospitalisation" id="edit_pam_date_h">
                                </div>
                                <div class="form-group">
                                    <label>Heure de l'intervention <span style="color:var(--danger-color)">*</span></label>
                                    <input type="time" name="heure_intervention" id="edit_pam_heure">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Nom du médecin <span style="color:var(--danger-color)">*</span></label>
                                <select name="personnel_id" id="edit_pam_medecin">
                                    <option value="">Choix</option>
                                    <?php foreach ($medecins as $m): ?>
                                    <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nom']) ?><?= $m['specialite'] ? ' — '.htmlspecialchars($m['specialite']) : '' ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="pa-m-ftr">
                            <button type="button" class="pa-m-btn-out" onclick="closeEditModal()">Annuler</button>
                            <button type="button" class="btn btn-primary" onclick="editPamGoStep(2)">
                                Suivant <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 18l6-6-6-6"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ── ÉTAPE 2 ── -->
                <div class="pa-m-step" id="edit-pam-step-2">
                    <div class="pa-m-card">
                        <div class="pa-m-chdr">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                            </svg>
                            Étape 2 — Informations Patient
                        </div>
                        <div class="pa-m-cbody">
                            <div id="edit-pam-err-2" class="pa-m-err"></div>

                            <div class="pa-m-stitle">Identité du patient</div>
                            <div class="pa-m-row">
                                <div class="form-group pa-m-sm">
                                    <label>Civ. <span style="color:var(--danger-color)">*</span></label>
                                    <select name="civilite" id="edit_pam_civ">
                                        <option value="">Choix</option>
                                        <option value="M.">M.</option>
                                        <option value="Mme">Mme</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Nom de naissance <span style="color:var(--danger-color)">*</span></label>
                                    <input type="text" name="nom" id="edit_pam_nom">
                                </div>
                                <div class="form-group">
                                    <label>Nom d'épouse</label>
                                    <input type="text" name="nom_epouse" id="edit_pam_nom_epouse" placeholder="Si applicable">
                                </div>
                            </div>
                            <div class="pa-m-row">
                                <div class="form-group">
                                    <label>Prénom <span style="color:var(--danger-color)">*</span></label>
                                    <input type="text" name="prenom" id="edit_pam_prenom">
                                </div>
                                <div class="form-group">
                                    <label>Date de naissance <span style="color:var(--danger-color)">*</span></label>
                                    <input type="date" name="date_naissance" id="edit_pam_ddn">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Adresse</label>
                                <input type="text" name="adresse" id="edit_pam_adresse" placeholder="Numéro et rue">
                            </div>
                            <div class="pa-m-row">
                                <div class="form-group pa-m-md">
                                    <label>Code postal</label>
                                    <input type="text" name="code_postal" id="edit_pam_cp" maxlength="10">
                                </div>
                                <div class="form-group">
                                    <label>Ville</label>
                                    <input type="text" name="ville" id="edit_pam_ville">
                                </div>
                            </div>
                            <div class="pa-m-row">
                                <div class="form-group">
                                    <label>Email <span style="color:var(--danger-color)">*</span></label>
                                    <input type="email" name="email" id="edit_pam_email">
                                </div>
                                <div class="form-group">
                                    <label>Téléphone <span style="color:var(--danger-color)">*</span></label>
                                    <input type="tel" name="telephone" id="edit_pam_tel"
                                           maxlength="10" pattern="[0-9]{10}" inputmode="numeric"
                                           oninput="this.value=this.value.replace(/[^0-9]/g,'').substring(0,10)">
                                </div>
                            </div>

                            <div class="pa-m-stitle">Personne à Prévenir</div>
                            <div class="pa-m-row">
                                <div class="form-group">
                                    <label>Nom</label>
                                    <input type="text" name="prev_nom" id="edit_pam_prev_nom">
                                </div>
                                <div class="form-group">
                                    <label>Prénom</label>
                                    <input type="text" name="prev_prenom" id="edit_pam_prev_prenom">
                                </div>
                                <div class="form-group">
                                    <label>Téléphone</label>
                                    <input type="tel" name="prev_telephone" id="edit_pam_prev_tel" maxlength="10" inputmode="numeric"
                                           oninput="this.value=this.value.replace(/[^0-9]/g,'').substring(0,10)">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Adresse</label>
                                <textarea name="prev_adresse" id="edit_pam_prev_adr" style="resize:vertical;min-height:60px"></textarea>
                            </div>

                            <div class="pa-m-stitle">Personne de Confiance</div>
                            <div class="pa-m-row">
                                <div class="form-group">
                                    <label>Nom</label>
                                    <input type="text" name="conf_nom" id="edit_pam_conf_nom">
                                </div>
                                <div class="form-group">
                                    <label>Prénom</label>
                                    <input type="text" name="conf_prenom" id="edit_pam_conf_prenom">
                                </div>
                                <div class="form-group">
                                    <label>Téléphone</label>
                                    <input type="tel" name="conf_telephone" id="edit_pam_conf_tel" maxlength="10" inputmode="numeric"
                                           oninput="this.value=this.value.replace(/[^0-9]/g,'').substring(0,10)">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Adresse</label>
                                <textarea name="conf_adresse" id="edit_pam_conf_adr" style="resize:vertical;min-height:60px"></textarea>
                            </div>
                        </div>
                        <div class="pa-m-ftr">
                            <button type="button" class="pa-m-btn-out" onclick="editPamGoStep(1)">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 18l-6-6 6-6"/></svg> Précédent
                            </button>
                            <button type="button" class="btn btn-primary" onclick="editPamGoStep(3)">
                                Suivant <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 18l6-6-6-6"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ── ÉTAPE 3 ── -->
                <div class="pa-m-step" id="edit-pam-step-3">
                    <div class="pa-m-card">
                        <div class="pa-m-chdr">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            </svg>
                            Étape 3 — Couverture Sociale
                        </div>
                        <div class="pa-m-cbody">
                            <div id="edit-pam-err-3" class="pa-m-err"></div>
                            <div class="form-group">
                                <label>Organisme de sécurité sociale</label>
                                <input type="text" name="organisme_secu" id="edit_pam_org_secu" placeholder="Ex : CPAM du Lot, RSI, MSA...">
                            </div>
                            <div class="form-group">
                                <label>Numéro de sécurité sociale</label>
                                <input type="text" name="cs_numero_secu" id="edit_pam_num_secu" maxlength="15">
                            </div>
                            <div class="pa-m-row">
                                <div class="form-group">
                                    <label>Le patient est-il l'assuré ?</label>
                                    <select name="est_assure" id="edit_pam_est_assure">
                                        <option value="">Choix</option>
                                        <option value="1">Oui</option>
                                        <option value="0">Non</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Le patient est-il en ALD ?</label>
                                    <select name="est_ald" id="edit_pam_est_ald">
                                        <option value="">Choix</option>
                                        <option value="1">Oui</option>
                                        <option value="0">Non</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Nom de la mutuelle</label>
                                <input type="text" name="nom_mutuelle" id="edit_pam_nom_mut">
                            </div>
                            <div class="form-group">
                                <label>Numéro d'adhérent</label>
                                <input type="text" name="numero_adherent" id="edit_pam_num_adh">
                            </div>
                            <div class="form-group">
                                <label>Chambre particulière ?</label>
                                <select name="chambre_particuliere" id="edit_pam_chambre">
                                    <option value="">Choix</option>
                                    <option value="1">Oui</option>
                                    <option value="0">Non</option>
                                </select>
                            </div>
                        </div>
                        <div class="pa-m-ftr">
                            <button type="button" class="pa-m-btn-out" onclick="editPamGoStep(2)">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 18l-6-6 6-6"/></svg> Précédent
                            </button>
                            <button type="submit" id="edit-pam-submit" class="pa-m-btn-ok">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                Enregistrer les modifications
                            </button>
                        </div>
                    </div>
                </div>

            </form>
        </div>
    </div>
</div>

<script>
/* ────────────────────────────
   MODALE ÉDITION
──────────────────────────── */
let editPamStep = 1;

function openEditModal(id) {
    editPamStep = 1;

    /* Reset */
    document.getElementById('editPam-loading').style.display   = 'block';
    document.getElementById('editPaModalForm').style.display   = 'none';
    document.getElementById('editPamStepper').style.display    = 'none';
    for (let i = 1; i <= 3; i++) {
        const step = document.getElementById('edit-pam-step-' + i);
        const si   = document.getElementById('edit-pam-si-' + i);
        if (step) step.classList.toggle('active', i === 1);
        if (si) { si.classList.toggle('active', i === 1); si.classList.remove('done'); }
        const err = document.getElementById('edit-pam-err-' + i);
        if (err) { err.style.display = 'none'; err.innerHTML = ''; }
    }

    document.getElementById('editPreAdmModal').classList.add('open');
    document.body.style.overflow = 'hidden';

    fetch('actions/get_pre_admission.php?id=' + id)
        .then(r => r.json())
        .then(data => {
            if (data.error) { alert('Erreur : ' + data.error); closeEditModal(); return; }

            /* Remplissage des champs */
            document.getElementById('edit_pa_id').value            = data.id;
            setVal('edit_pam_type_adm', data.type_admission);
            setVal('edit_pam_date_h',   data.date_hospitalisation);
            setVal('edit_pam_heure',    data.heure_intervention ? data.heure_intervention.substring(0,5) : '');
            setVal('edit_pam_medecin',  data.personnel_id);

            setVal('edit_pam_civ',       data.civilite);
            setVal('edit_pam_nom',       data.nom);
            setVal('edit_pam_nom_epouse',data.nom_epouse);
            setVal('edit_pam_prenom',    data.prenom);
            setVal('edit_pam_ddn',       data.date_naissance);
            setVal('edit_pam_adresse',   data.adresse);
            setVal('edit_pam_cp',        data.code_postal);
            setVal('edit_pam_ville',     data.ville);
            setVal('edit_pam_email',     data.email);
            setVal('edit_pam_tel',       data.telephone);

            const prev = data.contacts && data.contacts['a_prevenir'] ? data.contacts['a_prevenir'] : {};
            setVal('edit_pam_prev_nom',    prev.nom    || '');
            setVal('edit_pam_prev_prenom', prev.prenom || '');
            setVal('edit_pam_prev_tel',    prev.telephone || '');
            setVal('edit_pam_prev_adr',    prev.adresse || '');

            const conf = data.contacts && data.contacts['de_confiance'] ? data.contacts['de_confiance'] : {};
            setVal('edit_pam_conf_nom',    conf.nom    || '');
            setVal('edit_pam_conf_prenom', conf.prenom || '');
            setVal('edit_pam_conf_tel',    conf.telephone || '');
            setVal('edit_pam_conf_adr',    conf.adresse || '');

            const cs = data.couverture || {};
            setVal('edit_pam_org_secu',     cs.organisme_secu || '');
            setVal('edit_pam_num_secu',     cs.numero_secu || '');
            setVal('edit_pam_est_assure',   cs.est_assure !== null && cs.est_assure !== undefined ? String(cs.est_assure) : '');
            setVal('edit_pam_est_ald',      cs.est_ald    !== null && cs.est_ald    !== undefined ? String(cs.est_ald)    : '');
            setVal('edit_pam_nom_mut',      cs.nom_mutuelle || '');
            setVal('edit_pam_num_adh',      cs.numero_adherent || '');
            setVal('edit_pam_chambre',      cs.chambre_particuliere !== null && cs.chambre_particuliere !== undefined ? String(cs.chambre_particuliere) : '');

            document.getElementById('editPam-loading').style.display  = 'none';
            document.getElementById('editPaModalForm').style.display  = 'block';
            document.getElementById('editPamStepper').style.display   = 'flex';
        })
        .catch(() => { alert('Erreur réseau lors du chargement.'); closeEditModal(); });
}

function setVal(id, val) {
    const el = document.getElementById(id);
    if (!el) return;
    el.value = val || '';
}

function closeEditModal() {
    document.getElementById('editPreAdmModal').classList.remove('open');
    document.body.style.overflow = '';
}

document.getElementById('editPreAdmModal').addEventListener('click', function(e) {
    if (e.target === this) closeEditModal();
});

/* Erreurs */
function editPamShowErr(s, msg) {
    const el = document.getElementById('edit-pam-err-' + s);
    el.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg> ' + msg;
    el.style.display = 'flex';
}
function editPamHideErr(s) {
    const el = document.getElementById('edit-pam-err-' + s);
    if (el) { el.style.display = 'none'; el.innerHTML = ''; }
}

/* Validation */
function editPamValidate(s) {
    editPamHideErr(s);
    const v = id => document.getElementById(id).value;
    if (s === 1) {
        if (!v('edit_pam_type_adm')) return editPamShowErr(1,'Veuillez choisir le type de pré-admission.'), false;
        if (!v('edit_pam_date_h'))   return editPamShowErr(1,"Veuillez saisir la date d'hospitalisation."), false;
        if (!v('edit_pam_heure'))    return editPamShowErr(1,"Veuillez saisir l'heure de l'intervention."), false;
        if (!v('edit_pam_medecin'))  return editPamShowErr(1,'Veuillez choisir un médecin.'), false;
    }
    if (s === 2) {
        if (!v('edit_pam_civ'))    return editPamShowErr(2,'Veuillez choisir une civilité.'), false;
        if (!v('edit_pam_nom'))    return editPamShowErr(2,'Veuillez saisir le nom.'), false;
        if (!v('edit_pam_prenom')) return editPamShowErr(2,'Veuillez saisir le prénom.'), false;
        if (!v('edit_pam_ddn'))    return editPamShowErr(2,'Veuillez saisir la date de naissance.'), false;
        if (!v('edit_pam_tel'))    return editPamShowErr(2,'Veuillez saisir le téléphone.'), false;
    }
    return true;
}

/* Navigation */
function editPamGoStep(target) {
    if (target > editPamStep && !editPamValidate(editPamStep)) return;

    document.getElementById('edit-pam-step-' + editPamStep).classList.remove('active');
    document.getElementById('edit-pam-si-'   + editPamStep).classList.remove('active');
    if (target > editPamStep)
        document.getElementById('edit-pam-si-' + editPamStep).classList.add('done');
    else
        document.getElementById('edit-pam-si-' + editPamStep).classList.remove('done');

    editPamStep = target;
    document.getElementById('edit-pam-step-' + editPamStep).classList.add('active');
    document.getElementById('edit-pam-si-'   + editPamStep).classList.add('active');
    document.querySelector('#editPreAdmModal .pre-adm-ovl') && (document.querySelector('#editPreAdmModal').scrollTop = 0);
}
</script>

<?php include 'includes/footer.php'; ?>
