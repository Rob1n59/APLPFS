<?php
session_start();
if (!isset($_SESSION['admin_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../index.php'); exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    include '../includes/db.php';

    $id             = intval($_POST['id'] ?? 0);
    $prenom         = trim($_POST['prenom'] ?? '');
    $nom_famille    = trim($_POST['nom'] ?? '');
    // On stocke "Prénom NomFamille" dans la colonne `nom` existante
    $nom            = trim($prenom . ' ' . $nom_famille);
    $specialite     = trim($_POST['specialite'] ?? '');
    $telephone      = preg_replace('/\s+/', '', trim($_POST['telephone'] ?? ''));
    $email          = trim($_POST['email'] ?? '');
    $adresse        = trim($_POST['adresse'] ?? '');
    $date_embauche  = $_POST['date_embauche'] ?? null;
    $service_id     = !empty($_POST['service_id']) ? intval($_POST['service_id']) : null;
    $role_personnel = $_POST['role_personnel'] ?? 'autre';

    $errors = [];
    if (!$id)            $errors[] = 'ID manquant.';
    if (!$prenom)        $errors[] = 'Le prénom est requis.';
    if (!$nom_famille)   $errors[] = 'Le nom est requis.';
    if (!$specialite)    $errors[] = 'La spécialité est requise.';
    if (!$email)         $errors[] = "L'email est requis.";
    if (!$date_embauche) $errors[] = "La date d'embauche est requise.";

    if (empty($telephone)) {
        $errors[] = 'Le téléphone est requis.';
    } elseif (!preg_match('/^[0-9]{10}$/', $telephone)) {
        $errors[] = 'Le numéro de téléphone doit contenir exactement 10 chiffres.';
    }

    if ($date_embauche && $date_embauche > date('Y-m-d')) {
        $errors[] = "La date d'embauche ne peut pas être dans le futur.";
    }

    if (!empty($errors)) {
        header('Location: ../personnel.php?error=2&msg=' . urlencode(implode(' | ', $errors))); exit();
    }

    try {
        $pdo->prepare(
            "UPDATE personnel SET nom=?, specialite=?, telephone=?, email=?, adresse=?, date_embauche=?, service_id=?, role_personnel=? WHERE id=?"
        )->execute([$nom, $specialite, $telephone, $email, $adresse, $date_embauche, $service_id, $role_personnel, $id]);

        // Mettre à jour le nom_complet dans utilisateurs si un compte existe
        $pdo->prepare("UPDATE utilisateurs SET nom_complet=? WHERE personnel_id=?")
            ->execute([$nom, $id]);

        header('Location: ../personnel.php?success=1'); exit();
    } catch (PDOException $e) {
        header('Location: ../personnel.php?error=1&msg=' . urlencode($e->getMessage())); exit();
    }
}
header('Location: ../personnel.php'); exit();
