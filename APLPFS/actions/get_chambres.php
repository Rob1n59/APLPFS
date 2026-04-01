<?php
// Endpoint AJAX — retourne les chambres libres à une date donnée
header('Content-Type: application/json; charset=utf-8');
define('BASE_URL', '../');
include '../includes/db.php';

if (!$pdo) {
    echo json_encode(['error' => 'db']);
    exit();
}

$date = trim($_GET['date'] ?? '');
if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['error' => 'date_invalide']);
    exit();
}

// Chambres déjà réservées ce jour-là (pre_admissions avec chambre_id non nul)
$stmt = $pdo->prepare(
    "SELECT DISTINCT cs.chambre_id
       FROM couverture_sociale cs
       JOIN pre_admissions pa ON pa.id = cs.pre_admission_id
      WHERE pa.date_hospitalisation = :date
        AND cs.chambre_id IS NOT NULL
        AND pa.statut != 'annulee'"
);
$stmt->execute([':date' => $date]);
$occupees = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Toutes les chambres actives
$stmtC = $pdo->query(
    "SELECT id, numero, type, prix_nuit
       FROM chambres
      WHERE actif = 1
      ORDER BY numero ASC"
);
$toutes = $stmtC->fetchAll(PDO::FETCH_ASSOC);

// Marquer celles disponibles
$result = [];
foreach ($toutes as $c) {
    $result[] = [
        'id'         => $c['id'],
        'numero'     => $c['numero'],
        'type'       => $c['type'],
        'prix_nuit'  => $c['prix_nuit'],
        'disponible' => !in_array($c['id'], $occupees),
    ];
}

echo json_encode($result);
