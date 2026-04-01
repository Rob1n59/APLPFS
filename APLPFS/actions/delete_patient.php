<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../index.php'); exit(); }
if (!in_array($_SESSION['role']??'', ['admin','secretaire'])) { header('Location: ../dashboard.php?denied=1'); exit(); }
if ($_SERVER['REQUEST_METHOD']==='POST') {
    include '../includes/db.php';
    $id = intval($_POST['id']??0);
    if ($id) { $pdo->prepare("DELETE FROM patients WHERE id=?")->execute([$id]); }
}
header('Location: ../patients.php'); exit();
