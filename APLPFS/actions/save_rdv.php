<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../index.php'); exit(); }
if (!in_array($_SESSION['role']??'', ['admin','secretaire'])) { header('Location: ../dashboard.php?denied=1'); exit(); }

if ($_SERVER['REQUEST_METHOD']==='POST') {
    include '../includes/db.php';
    $patient_id = intval($_POST['patient']??0);
    $medecin_id = intval($_POST['medecin']??0);
    $service_id = !empty($_POST['service_id']) ? intval($_POST['service_id']) : null;
    $date_rdv   = $_POST['date_rdv']??null;
    $heure_rdv  = $_POST['heure_rdv']??null;
    $type_rdv   = trim($_POST['type_rdv']??'');
    $notes      = trim($_POST['notes']??'');

    if ($patient_id && $medecin_id && $date_rdv && $heure_rdv && $type_rdv) {
        try {
            $pdo->prepare("INSERT INTO rendez_vous (patient_id,personnel_id,service_id,date_rdv,heure_rdv,type_consultation,statut,notes)
                           VALUES (?,?,?,?,?,?,'En attente',?)")
                ->execute([$patient_id,$medecin_id,$service_id,$date_rdv,$heure_rdv,$type_rdv,$notes]);
            header('Location: ../rendez-vous.php?success=1'); exit();
        } catch(PDOException $e) {
            header('Location: ../rendez-vous.php?error=1&msg='.urlencode($e->getMessage())); exit();
        }
    } else { header('Location: ../rendez-vous.php?error=2'); exit(); }
}
header('Location: ../rendez-vous.php'); exit();
