<?php
// Action publique — pas de session requise
define('BASE_URL', '../');
include '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$pdo) {
    header('Location: ../pre_admission.php'); exit();
}

/* ────────────────────────────────────────────
   ÉTAPE 1 — Hospitalisation
──────────────────────────────────────────── */
$type_admission       = trim($_POST['type_admission']       ?? '');
$date_hospitalisation = trim($_POST['date_hospitalisation']  ?? '');
$heure_intervention   = trim($_POST['heure_intervention']    ?? '');
$personnel_id         = intval($_POST['personnel_id']        ?? 0);

/* ────────────────────────────────────────────
   ÉTAPE 2 — Patient
──────────────────────────────────────────── */
$civilite       = in_array($_POST['civilite'] ?? '', ['M.','Mme']) ? $_POST['civilite'] : null;
$prenom         = trim($_POST['prenom']        ?? '');
$nom            = trim($_POST['nom']           ?? '');
$nom_epouse     = trim($_POST['nom_epouse']    ?? '') ?: null;
$date_naissance = trim($_POST['date_naissance'] ?? '');
$adresse        = trim($_POST['adresse']       ?? '') ?: null;
$code_postal    = trim($_POST['code_postal']   ?? '') ?: null;
$ville          = trim($_POST['ville']         ?? '') ?: null;
$email          = trim($_POST['email']         ?? '') ?: null;
$telephone      = trim($_POST['telephone']     ?? '');

/* Personnes contact */
$prev_nom      = trim($_POST['prev_nom']      ?? '');
$prev_prenom   = trim($_POST['prev_prenom']   ?? '');
$prev_tel      = trim($_POST['prev_telephone'] ?? '') ?: null;
$prev_adresse  = trim($_POST['prev_adresse']  ?? '') ?: null;

$conf_nom      = trim($_POST['conf_nom']      ?? '');
$conf_prenom   = trim($_POST['conf_prenom']   ?? '');
$conf_tel      = trim($_POST['conf_telephone'] ?? '') ?: null;
$conf_adresse  = trim($_POST['conf_adresse']  ?? '') ?: null;

/* ────────────────────────────────────────────
   ÉTAPE 3 — Couverture sociale
──────────────────────────────────────────── */
$organisme_secu       = trim($_POST['organisme_secu']      ?? '') ?: null;
$cs_numero_secu       = trim($_POST['cs_numero_secu']      ?? '') ?: null;
$est_assure           = isset($_POST['est_assure']) && $_POST['est_assure'] !== '' ? intval($_POST['est_assure']) : null;
$est_ald              = isset($_POST['est_ald'])    && $_POST['est_ald']    !== '' ? intval($_POST['est_ald'])    : null;
$nom_mutuelle         = trim($_POST['nom_mutuelle']        ?? '') ?: null;
$numero_adherent      = trim($_POST['numero_adherent']     ?? '') ?: null;
$chambre_particuliere = isset($_POST['chambre_particuliere']) && $_POST['chambre_particuliere'] !== '' ? intval($_POST['chambre_particuliere']) : null;
$chambre_id           = ($chambre_particuliere === 1 && !empty($_POST['chambre_id'])) ? intval($_POST['chambre_id']) : null;

/* ────────────────────────────────────────────
   Validation minimale
──────────────────────────────────────────── */
if (!$type_admission || !$date_hospitalisation || !$heure_intervention || !$personnel_id
    || !$prenom || !$nom || !$date_naissance || !$telephone) {
    header('Location: ../pre_admission.php?error=champs_manquants'); exit();
}

try {
    $pdo->beginTransaction();

    /* 1. Créer ou retrouver le patient */
    $stmtP = $pdo->prepare(
        "SELECT id FROM patients
          WHERE nom=:nom AND prenom=:prenom AND date_naissance=:ddn
          LIMIT 1"
    );
    $stmtP->execute([':nom'=>$nom, ':prenom'=>$prenom, ':ddn'=>$date_naissance]);
    $existingPatient = $stmtP->fetch(PDO::FETCH_ASSOC);

    if ($existingPatient) {
        $patient_id = $existingPatient['id'];
        // Mise à jour des champs éventuellement manquants
        $pdo->prepare(
            "UPDATE patients
             SET civilite=:civilite, nom_epouse=:nom_epouse,
                 adresse=:adresse, code_postal=:code_postal, ville=:ville,
                 email=:email, telephone=:telephone
             WHERE id=:id"
        )->execute([
            ':civilite'   => $civilite,
            ':nom_epouse' => $nom_epouse,
            ':adresse'    => $adresse,
            ':code_postal'=> $code_postal,
            ':ville'      => $ville,
            ':email'      => $email,
            ':telephone'  => $telephone,
            ':id'         => $patient_id,
        ]);
    } else {
        $pdo->prepare(
            "INSERT INTO patients
                (civilite, prenom, nom, nom_epouse, date_naissance, sexe,
                 telephone, email, adresse, code_postal, ville, date_creation)
             VALUES
                (:civilite, :prenom, :nom, :nom_epouse, :ddn, '',
                 :telephone, :email, :adresse, :code_postal, :ville, NOW())"
        )->execute([
            ':civilite'   => $civilite,
            ':prenom'     => $prenom,
            ':nom'        => $nom,
            ':nom_epouse' => $nom_epouse,
            ':ddn'        => $date_naissance,
            ':telephone'  => $telephone,
            ':email'      => $email,
            ':adresse'    => $adresse,
            ':code_postal'=> $code_postal,
            ':ville'      => $ville,
        ]);
        $patient_id = $pdo->lastInsertId();
    }

    /* 2. Créer la pré-admission
       Si la demande vient de l'interface admin (secrétaire), on valide directement */
    $statut_initial = (($_POST['source'] ?? '') === 'admin') ? 'validee' : 'en_cours';

    $pdo->prepare(
        "INSERT INTO pre_admissions
            (patient_id, personnel_id, type_admission, date_hospitalisation, heure_intervention, statut)
         VALUES
            (:pid, :med, :type, :date, :heure, :statut)"
    )->execute([
        ':pid'    => $patient_id,
        ':med'    => $personnel_id,
        ':type'   => $type_admission,
        ':date'   => $date_hospitalisation,
        ':heure'  => $heure_intervention,
        ':statut' => $statut_initial,
    ]);
    $pa_id = $pdo->lastInsertId();

    /* 3. Personnes contact */
    $stmtPC = $pdo->prepare(
        "INSERT INTO personnes_contact
            (pre_admission_id, type_contact, nom, prenom, telephone, adresse)
         VALUES (:pa, :type, :nom, :prenom, :tel, :adr)"
    );
    $stmtPC->execute([':pa'=>$pa_id, ':type'=>'a_prevenir',  ':nom'=>$prev_nom, ':prenom'=>$prev_prenom, ':tel'=>$prev_tel, ':adr'=>$prev_adresse]);
    $stmtPC->execute([':pa'=>$pa_id, ':type'=>'de_confiance', ':nom'=>$conf_nom, ':prenom'=>$conf_prenom, ':tel'=>$conf_tel, ':adr'=>$conf_adresse]);

    /* 4. Couverture sociale */
    $pdo->prepare(
        "INSERT INTO couverture_sociale
            (pre_admission_id, organisme_secu, numero_secu, est_assure, est_ald,
             nom_mutuelle, numero_adherent, chambre_particuliere, chambre_id)
         VALUES (:pa, :org, :secu, :ass, :ald, :mut, :adh, :chb, :chbid)"
    )->execute([
        ':pa'    => $pa_id,
        ':org'   => $organisme_secu,
        ':secu'  => $cs_numero_secu,
        ':ass'   => $est_assure,
        ':ald'   => $est_ald,
        ':mut'   => $nom_mutuelle,
        ':adh'   => $numero_adherent,
        ':chb'   => $chambre_particuliere,
        ':chbid' => $chambre_id,
    ]);

    /* 5. Documents uploadés — commit AVANT pour ne pas bloquer en cas d'erreur fichier */
    $pdo->commit();

    // Upload des documents après commit — les erreurs fichiers n'annulent plus l'admission
    $uploadDir = dirname(__DIR__) . '/uploads/documents/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $docFields = [
        'doc_carte_identite' => 'carte_identite',
        'doc_carte_vitale'   => 'carte_vitale',
        'doc_carte_mutuelle' => 'carte_mutuelle',
        'doc_livret_famille' => 'livret_famille',
    ];

    $stmtDoc = $pdo->prepare(
        "INSERT INTO documents_admission (pre_admission_id, type_document, nom_fichier)
         VALUES (:pa, :type, :fichier)"
    );
    $allowedExt = ['jpg','jpeg','png','pdf'];

    foreach ($docFields as $field => $typeDoc) {
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowedExt)) {
                $newName = $pa_id . '_' . $typeDoc . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES[$field]['tmp_name'], $uploadDir . $newName)) {
                    try {
                        $stmtDoc->execute([':pa'=>$pa_id, ':type'=>$typeDoc, ':fichier'=>$newName]);
                    } catch (PDOException $e) { /* ignore */ }
                }
            }
        }
    }

    header('Location: ../pre_admission.php?success=1'); exit();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    header('Location: ../pre_admission.php?error=db'); exit();
}
