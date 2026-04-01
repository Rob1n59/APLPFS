<?php
session_start();
if (!isset($_SESSION['admin_id']) || ($_SESSION['role']??'')!=='admin') { header('Location: ../index.php'); exit(); }
if ($_SERVER['REQUEST_METHOD']==='POST') {
    include '../includes/db.php';
    $id   = intval($_POST['id'] ?? 0);
    $nom  = trim($_POST['nom'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $actif= intval($_POST['actif'] ?? 1);
    if ($id && $nom) {
        try {
            $pdo->prepare("UPDATE services SET nom=?,description=?,actif=? WHERE id=?")->execute([$nom,$desc,$actif,$id]);
            header('Location: ../services.php?success=1'); exit();
        } catch(PDOException $e) { header('Location: ../services.php?error=1'); exit(); }
    } else { header('Location: ../services.php?error=2'); exit(); }
}
header('Location: ../services.php'); exit();
