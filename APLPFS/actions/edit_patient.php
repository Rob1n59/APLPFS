<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../index.php'); exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    include '../includes/db.php';

    $id             = $_POST['id'] ?? null;
    $civilite       = $_POST['civilite'] ?? null;
    $prenom         = trim($_POST['prenom'] ?? '');
    $nom            = trim($_POST['nom'] ?? '');
    $nom_epouse     = trim($_POST['nom_epouse'] ?? '') ?: null;
    $date_naissance = $_POST['date_naissance'] ?? null;
    $sexe           = $_POST['sexe'] ?? '';
    $telephone      = trim($_POST['telephone'] ?? '');
    $email          = trim($_POST['email'] ?? '') ?: null;
    $adresse        = trim($_POST['adresse'] ?? '') ?: null;
    $code_postal    = trim($_POST['code_postal'] ?? '') ?: null;
    $ville          = trim($_POST['ville'] ?? '') ?: null;
    $numero_secu    = trim($_POST['numero_secu'] ?? '') ?: null;
    $mutuelle       = trim($_POST['mutuelle'] ?? '') ?: null;
    $chambre_id     = !empty($_POST['chambre_id']) ? intval($_POST['chambre_id']) : null;

    $civilite = in_array($civilite, ['M.', 'Mme']) ? $civilite : null;

    if ($id && $prenom && $nom && $date_naissance && $sexe && $telephone) {
        try {
            $stmt = $pdo->prepare(
                "UPDATE patients
                 SET civilite=:civilite, prenom=:prenom, nom=:nom, nom_epouse=:nom_epouse,
                     date_naissance=:date_naissance, sexe=:sexe,
                     telephone=:telephone, email=:email,
                     adresse=:adresse, code_postal=:code_postal, ville=:ville,
                     numero_secu=:numero_secu, mutuelle=:mutuelle, chambre_id=:chambre_id
                 WHERE id=:id"
            );
            $stmt->execute([
                ':civilite'       => $civilite,
                ':prenom'         => $prenom,
                ':nom'            => $nom,
                ':nom_epouse'     => $nom_epouse,
                ':date_naissance' => $date_naissance,
                ':sexe'           => $sexe,
                ':telephone'      => $telephone,
                ':email'          => $email,
                ':adresse'        => $adresse,
                ':code_postal'    => $code_postal,
                ':ville'          => $ville,
                ':numero_secu'    => $numero_secu,
                ':mutuelle'       => $mutuelle,
                ':chambre_id'     => $chambre_id,
                ':id'             => $id,
            ]);
            header('Location: ../patients.php?success_edit=1'); exit();
        } catch (PDOException $e) {
            header('Location: ../patients.php?error_edit=1'); exit();
        }
    } else {
        header('Location: ../patients.php?error_edit=2'); exit();
    }
}
header('Location: ../patients.php'); exit();
