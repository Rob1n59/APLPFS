<?php
session_start();
if (!isset($_SESSION['admin_id'])) { http_response_code(403); echo json_encode(['error'=>'Non autorisé']); exit(); }
define('BASE_URL', '../');
include '../includes/db.php';
header('Content-Type: application/json');

$id = intval($_GET['id'] ?? 0);
if (!$id || !$pdo) { echo json_encode(['error'=>'Paramètre manquant']); exit(); }

try {
    /* Pré-admission + patient */
    $stmt = $pdo->prepare("
        SELECT pa.id, pa.type_admission, pa.date_hospitalisation, pa.heure_intervention,
               pa.statut, pa.personnel_id,
               pt.id AS patient_id,
               pt.civilite, pt.prenom, pt.nom, pt.nom_epouse,
               pt.date_naissance, pt.adresse, pt.code_postal, pt.ville,
               pt.email, pt.telephone
        FROM pre_admissions pa
        LEFT JOIN patients pt ON pt.id = pa.patient_id
        WHERE pa.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$data) { echo json_encode(['error'=>'Introuvable']); exit(); }

    /* Personnes contact */
    $stmtPC = $pdo->prepare("
        SELECT type_contact, nom, prenom, telephone, adresse
        FROM personnes_contact
        WHERE pre_admission_id = :id
    ");
    $stmtPC->execute([':id' => $id]);
    $contacts = $stmtPC->fetchAll(PDO::FETCH_ASSOC);
    $data['contacts'] = [];
    foreach ($contacts as $c) {
        $data['contacts'][$c['type_contact']] = $c;
    }

    /* Couverture sociale */
    $stmtCS = $pdo->prepare("
        SELECT organisme_secu, numero_secu, est_assure, est_ald,
               nom_mutuelle, numero_adherent, chambre_particuliere, chambre_id
        FROM couverture_sociale
        WHERE pre_admission_id = :id
        LIMIT 1
    ");
    $stmtCS->execute([':id' => $id]);
    $data['couverture'] = $stmtCS->fetch(PDO::FETCH_ASSOC) ?: [];

    echo json_encode($data);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Erreur base de données']);
}
