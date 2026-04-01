<?php
// Endpoint AJAX — retourne le dossier complet d'une pré-admission
define('BASE_URL', '../');
include '../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!$pdo) { echo json_encode(['error' => 'db']); exit(); }

$pa_id = intval($_GET['pa_id'] ?? 0);
if (!$pa_id) { echo json_encode(['error' => 'id_manquant']); exit(); }

try {
    // 1. Pré-admission + patient + médecin
    $stmt = $pdo->prepare("
        SELECT pa.id AS pa_id,
               pa.type_admission, pa.date_hospitalisation, pa.heure_intervention,
               pa.statut, pa.date_creation,
               pt.id AS patient_id,
               pt.civilite, pt.prenom, pt.nom, pt.nom_epouse,
               pt.date_naissance, pt.sexe,
               pt.telephone, pt.email,
               pt.adresse, pt.code_postal, pt.ville,
               pt.numero_secu,
               pe.nom AS medecin_nom, pe.specialite AS medecin_specialite,
               sv.nom AS service_nom
        FROM pre_admissions pa
        LEFT JOIN patients  pt ON pt.id = pa.patient_id
        LEFT JOIN personnel pe ON pe.id = pa.personnel_id
        LEFT JOIN services  sv ON sv.id = pe.service_id
        WHERE pa.id = :pa_id
        LIMIT 1
    ");
    $stmt->execute([':pa_id' => $pa_id]);
    $pa = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pa) { echo json_encode(['error' => 'introuvable']); exit(); }

    // 2. Personnes contact
    $stmtPC = $pdo->prepare("
        SELECT type_contact, nom, prenom, telephone, adresse
        FROM personnes_contact
        WHERE pre_admission_id = :pa_id
    ");
    $stmtPC->execute([':pa_id' => $pa_id]);
    $contacts = $stmtPC->fetchAll(PDO::FETCH_ASSOC);

    // 3. Couverture sociale + chambre
    $stmtCS = $pdo->prepare("
        SELECT cs.organisme_secu, cs.numero_secu, cs.est_assure, cs.est_ald,
               cs.nom_mutuelle, cs.numero_adherent,
               cs.chambre_particuliere,
               c.numero AS chambre_numero, c.type AS chambre_type, c.prix_nuit
        FROM couverture_sociale cs
        LEFT JOIN chambres c ON c.id = cs.chambre_id
        WHERE cs.pre_admission_id = :pa_id
        LIMIT 1
    ");
    $stmtCS->execute([':pa_id' => $pa_id]);
    $cs = $stmtCS->fetch(PDO::FETCH_ASSOC);

    // 4. Documents uploadés
    $stmtDoc = $pdo->prepare("
        SELECT type_document, nom_fichier, date_upload
        FROM documents_admission
        WHERE pre_admission_id = :pa_id
        ORDER BY date_upload ASC
    ");
    $stmtDoc->execute([':pa_id' => $pa_id]);
    $docs = $stmtDoc->fetchAll(PDO::FETCH_ASSOC);

    // 5. Pour chaque document, encoder en base64 si image
    $uploadDir = dirname(__DIR__) . '/uploads/documents/';
    foreach ($docs as &$doc) {
        $path = $uploadDir . $doc['nom_fichier'];
        $ext  = strtolower(pathinfo($doc['nom_fichier'], PATHINFO_EXTENSION));
        $doc['est_image'] = in_array($ext, ['jpg','jpeg','png','gif','webp']);
        $doc['ext']       = $ext;

        if (file_exists($path)) {
            if ($doc['est_image']) {
                $mime = match($ext) {
                    'png'  => 'image/png',
                    'gif'  => 'image/gif',
                    'webp' => 'image/webp',
                    default => 'image/jpeg',
                };
                $doc['data_url'] = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            } else {
                // PDF — on fournit juste l'URL relative pour ouvrir dans un nouvel onglet
                $doc['data_url'] = null;
                $doc['url']      = BASE_URL . 'uploads/documents/' . rawurlencode($doc['nom_fichier']);
            }
        } else {
            $doc['data_url'] = null;
            $doc['url']      = null;
        }
    }
    unset($doc);

    echo json_encode([
        'pa'       => $pa,
        'contacts' => $contacts,
        'cs'       => $cs ?: null,
        'docs'     => $docs,
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    echo json_encode(['error' => 'sql', 'msg' => $e->getMessage()]);
}
