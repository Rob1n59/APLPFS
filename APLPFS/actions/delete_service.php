<?php
session_start();
if (!isset($_SESSION['admin_id']) || ($_SESSION['role']??'')!=='admin') { header('Location: ../index.php'); exit(); }
if ($_SERVER['REQUEST_METHOD']==='POST') {
    include '../includes/db.php';
    $id = intval($_POST['id'] ?? 0);
    if ($id) {
        try {
            $pdo->prepare("DELETE FROM services WHERE id=?")->execute([$id]);
            header('Location: ../services.php?deleted=1'); exit();
        } catch(PDOException $e) { header('Location: ../services.php?error=1'); exit(); }
    }
}
header('Location: ../services.php'); exit();
