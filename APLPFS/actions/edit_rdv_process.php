<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../index.php'); exit(); }
if (!in_array($_SESSION['role']??'', ['admin','secretaire'])) { header('Location: ../dashboard.php?denied=1'); exit(); }

if ($_SERVER['REQUEST_METHOD']==='POST') {
    include '../includes/db.php';
    $id         = intval($_POST['id']??0);
    $patient    = intval($_POST['patient']??0);
    $medecin    = intval($_POST['medecin']??0);
    $service_id = !empty($_POST['service_id']) ? intval($_POST['service_id']) : null;
    $date_rdv   = $_POST['date_rdv']??null;
    $heure_rdv  = $_POST['heure_rdv']??null;
    $type_rdv   = $_POST['type_rdv']??'';
    $statut     = $_POST['statut']??'';
    $notes      = $_POST['notes']??'';

    if ($id && $patient && $medecin && $date_rdv && $heure_rdv && $type_rdv && $statut) {
        try {
            $pdo->prepare("UPDATE rendez_vous SET patient_id=?,personnel_id=?,service_id=?,date_rdv=?,heure_rdv=?,type_consultation=?,statut=?,notes=? WHERE id=?")
                ->execute([$patient,$medecin,$service_id,$date_rdv,$heure_rdv,$type_rdv,$statut,$notes,$id]);
            header('Location: ../rendez-vous.php?success=1'); exit();
        } catch(PDOException $e) { header('Location: ../rendez-vous.php?error=1'); exit(); }
    } else { header('Location: ../rendez-vous.php?error=2'); exit(); }
}
header('Location: ../rendez-vous.php'); exit();
