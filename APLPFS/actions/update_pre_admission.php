<?php
session_start();
if (!isset($_SESSION['admin_id'])) { http_response_code(403); exit('Non autorisé'); }
define('BASE_URL', '../');
include '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$pdo) {
    header('Location: ../pre_admissions_admin.php'); exit();
}

$pa_id = intval($_POST['pa_id'] ?? 0);
if (!$pa_id) { header('Location: ../pre_admissions_admin.php?error=id_manquant'); exit(); }

/* ── Étape 1 — Hospitalisation ── */
$type_admission       = trim($_POST['type_admission']      ?? '');
$date_hospitalisation = trim($_POST['date_hospitalisation'] ?? '');
$heure_intervention   = trim($_POST['heure_intervention']   ?? '');
$personnel_id         = intval($_POST['personnel_id']       ?? 0);

/* ── Étape 2 — Patient ── */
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
$prev_nom      = trim($_POST['prev_nom']       ?? '');
$prev_prenom   = trim($_POST['prev_prenom']    ?? '');
$prev_tel      = trim($_POST['prev_telephone'] ?? '') ?: null;
$prev_adresse  = trim($_POST['prev_adresse']   ?? '') ?: null;

$conf_nom      = trim($_POST['conf_nom']       ?? '');
$conf_prenom   = trim($_POST['conf_prenom']    ?? '');
$conf_tel      = trim($_POST['conf_telephone'] ?? '') ?: null;
$conf_adresse  = trim($_POST['conf_adresse']   ?? '') ?: null;

/* ── Étape 3 — Couverture sociale ── */
$organisme_secu       = trim($_POST['organisme_secu']      ?? '') ?: null;
$cs_numero_secu       = trim($_POST['cs_numero_secu']      ?? '') ?: null;
$est_assure           = isset($_POST['est_assure']) && $_POST['est_assure'] !== '' ? intval($_POST['est_assure']) : null;
$est_ald              = isset($_POST['est_ald'])    && $_POST['est_ald']    !== '' ? intval($_POST['est_ald'])    : null;
$nom_mutuelle         = trim($_POST['nom_mutuelle']        ?? '') ?: null;
$numero_adherent      = trim($_POST['numero_adherent']     ?? '') ?: null;
$chambre_particuliere = isset($_POST['chambre_particuliere']) && $_POST['chambre_particuliere'] !== '' ? intval($_POST['chambre_particuliere']) : null;

/* Validation minimale */
if (!$type_admission || !$date_hospitalisation || !$heure_intervention || !$personnel_id
    || !$prenom || !$nom || !$date_naissance || !$telephone) {
    header('Location: ../pre_admissions_admin.php?error=champs_manquants'); exit();
}

try {
    $pdo->beginTransaction();

    /* 1. Récupérer le patient_id lié à cette pré-admission */
    $stmtPA = $pdo->prepare("SELECT patient_id FROM pre_admissions WHERE id = :id LIMIT 1");
    $stmtPA->execute([':id' => $pa_id]);
    $pa = $stmtPA->fetch(PDO::FETCH_ASSOC);
    if (!$pa) { $pdo->rollBack(); header('Location: ../pre_admissions_admin.php?error=introuvable'); exit(); }
    $patient_id = $pa['patient_id'];

    /* 2. Mettre à jour le patient */
    $pdo->prepare("
        UPDATE patients
        SET civilite=:civilite, prenom=:prenom, nom=:nom, nom_epouse=:nom_epouse,
            date_naissance=:ddn, adresse=:adresse, code_postal=:code_postal,
            ville=:ville, email=:email, telephone=:telephone
        WHERE id=:id
    ")->execute([
        ':civilite'    => $civilite,
        ':prenom'      => $prenom,
        ':nom'         => $nom,
        ':nom_epouse'  => $nom_epouse,
        ':ddn'         => $date_naissance,
        ':adresse'     => $adresse,
        ':code_postal' => $code_postal,
        ':ville'       => $ville,
        ':email'       => $email,
        ':telephone'   => $telephone,
        ':id'          => $patient_id,
    ]);

    /* 3. Mettre à jour la pré-admission */
    $pdo->prepare("
        UPDATE pre_admissions
        SET type_admission=:type, date_hospitalisation=:date,
            heure_intervention=:heure, personnel_id=:med
        WHERE id=:id
    ")->execute([
        ':type'  => $type_admission,
        ':date'  => $date_hospitalisation,
        ':heure' => $heure_intervention,
        ':med'   => $personnel_id,
        ':id'    => $pa_id,
    ]);

    /* 4. Mettre à jour les personnes contact */
    $stmtPC = $pdo->prepare("
        UPDATE personnes_contact
        SET nom=:nom, prenom=:prenom, telephone=:tel, adresse=:adr
        WHERE pre_admission_id=:pa AND type_contact=:type
    ");
    $updated = $stmtPC->execute([':nom'=>$prev_nom,':prenom'=>$prev_prenom,':tel'=>$prev_tel,':adr'=>$prev_adresse,':pa'=>$pa_id,':type'=>'a_prevenir']);
    if ($stmtPC->rowCount() === 0) {
        $pdo->prepare("INSERT INTO personnes_contact (pre_admission_id,type_contact,nom,prenom,telephone,adresse) VALUES (:pa,:type,:nom,:prenom,:tel,:adr)")
            ->execute([':pa'=>$pa_id,':type'=>'a_prevenir',':nom'=>$prev_nom,':prenom'=>$prev_prenom,':tel'=>$prev_tel,':adr'=>$prev_adresse]);
    }
    $stmtPC->execute([':nom'=>$conf_nom,':prenom'=>$conf_prenom,':tel'=>$conf_tel,':adr'=>$conf_adresse,':pa'=>$pa_id,':type'=>'de_confiance']);
    if ($stmtPC->rowCount() === 0) {
        $pdo->prepare("INSERT INTO personnes_contact (pre_admission_id,type_contact,nom,prenom,telephone,adresse) VALUES (:pa,:type,:nom,:prenom,:tel,:adr)")
            ->execute([':pa'=>$pa_id,':type'=>'de_confiance',':nom'=>$conf_nom,':prenom'=>$conf_prenom,':tel'=>$conf_tel,':adr'=>$conf_adresse]);
    }

    /* 5. Mettre à jour la couverture sociale */
    $stmtCS = $pdo->prepare("
        UPDATE couverture_sociale
        SET organisme_secu=:org, numero_secu=:secu, est_assure=:ass, est_ald=:ald,
            nom_mutuelle=:mut, numero_adherent=:adh, chambre_particuliere=:chb
        WHERE pre_admission_id=:pa
    ");
    $stmtCS->execute([
        ':org'  => $organisme_secu,
        ':secu' => $cs_numero_secu,
        ':ass'  => $est_assure,
        ':ald'  => $est_ald,
        ':mut'  => $nom_mutuelle,
        ':adh'  => $numero_adherent,
        ':chb'  => $chambre_particuliere,
        ':pa'   => $pa_id,
    ]);
    if ($stmtCS->rowCount() === 0) {
        $pdo->prepare("
            INSERT INTO couverture_sociale
                (pre_admission_id, organisme_secu, numero_secu, est_assure, est_ald, nom_mutuelle, numero_adherent, chambre_particuliere)
            VALUES (:pa, :org, :secu, :ass, :ald, :mut, :adh, :chb)
        ")->execute([
            ':pa'  => $pa_id, ':org' => $organisme_secu, ':secu' => $cs_numero_secu,
            ':ass' => $est_assure, ':ald' => $est_ald, ':mut' => $nom_mutuelle,
            ':adh' => $numero_adherent, ':chb' => $chambre_particuliere,
        ]);
    }

    $pdo->commit();
    header('Location: ../pre_admissions_admin.php?success=modif'); exit();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    header('Location: ../pre_admissions_admin.php?error=db'); exit();
}
