<?php
session_start();
if (!isset($_SESSION['admin_id']) || ($_SESSION['role']??'')!=='admin') { header('Location: ../index.php'); exit(); }
if ($_SERVER['REQUEST_METHOD']==='POST') {
    include '../includes/db.php';
    $nom  = trim($_POST['nom'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    if ($nom) {
        try {
            $pdo->prepare("INSERT INTO services (nom, description) VALUES (?,?)")->execute([$nom,$desc]);
            header('Location: ../services.php?success=1'); exit();
        } catch(PDOException $e) { header('Location: ../services.php?error=1'); exit(); }
    } else { header('Location: ../services.php?error=2'); exit(); }
}
header('Location: ../services.php'); exit();
