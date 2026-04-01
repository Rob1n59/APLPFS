<?php
// Endpoint AJAX — retourne les chambres libres pour une date donnée
define('BASE_URL', '../');
include '../includes/db.php';
header('Content-Type: application/json');

if (!$pdo) { echo json_encode([]); exit(); }

$date = trim($_GET['date'] ?? '');
if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode([]); exit();
}

try {
    // Chambres actives, moins celles déjà réservées pour cette date
    $stmt = $pdo->prepare("
        SELECT c.id, c.numero, c.type, c.prix_nuit
        FROM chambres c
        WHERE c.actif = 1
          AND c.id NOT IN (
              SELECT cs.chambre_id
              FROM couverture_sociale cs
              JOIN pre_admissions pa ON cs.pre_admission_id = pa.id
              WHERE cs.chambre_id IS NOT NULL
                AND pa.date_hospitalisation = :date
          )
        ORDER BY c.numero ASC
    ");
    $stmt->execute([':date' => $date]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    echo json_encode([]);
}
