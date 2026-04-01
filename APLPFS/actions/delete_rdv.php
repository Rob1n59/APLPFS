<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../index.php'); exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    include '../includes/db.php';
    $id = $_POST['id'] ?? null;
    if ($id) {
        try {
            $stmt = $pdo->prepare("DELETE FROM rendez_vous WHERE id=:id");
            $stmt->execute([':id' => $id]);
            header('Location: ../rendez-vous.php?deleted=1'); exit();
        } catch (PDOException $e) {
            header('Location: ../rendez-vous.php?error=1'); exit();
        }
    } else {
        header('Location: ../rendez-vous.php?error=2'); exit();
    }
}
header('Location: ../rendez-vous.php'); exit();
