<?php
session_start();
if (!isset($_SESSION['admin_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../index.php'); exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    include '../includes/db.php';
    include '../includes/mailer.php';

    $prenom         = trim($_POST['prenom'] ?? '');
    $nom_famille    = trim($_POST['nom'] ?? '');
    // On stocke "Prénom NOM" dans la colonne `nom` existante
    $nom            = trim($prenom . ' ' . $nom_famille);
    $specialite     = trim($_POST['specialite'] ?? '');
    $telephone      = preg_replace('/[^0-9]/', '', trim($_POST['telephone'] ?? ''));
    $email          = trim($_POST['email'] ?? '');
    $adresse        = trim($_POST['adresse'] ?? '');
    $date_embauche  = $_POST['date_embauche'] ?? null;
    $service_id     = !empty($_POST['service_id']) ? intval($_POST['service_id']) : null;
    $role_personnel = $_POST['role_personnel'] ?? 'autre';

    $errors = [];
    if (!$prenom)        $errors[] = 'Le prénom est requis.';
    if (!$nom_famille)   $errors[] = 'Le nom est requis.';
    if (!$specialite)    $errors[] = 'La spécialité est requise.';
    if (!$email)         $errors[] = "L'email est requis.";
    if (!$date_embauche) $errors[] = "La date d'embauche est requise.";

    if (empty($telephone)) {
        $errors[] = 'Le téléphone est requis.';
    } elseif (strlen($telephone) !== 10) {
        $errors[] = 'Le téléphone doit contenir exactement 10 chiffres.';
    }

    if ($date_embauche && $date_embauche > date('Y-m-d')) {
        $errors[] = "La date d'embauche ne peut pas être dans le futur.";
    }

    if (!empty($errors)) {
        header('Location: ../personnel.php?error=validation&msg=' . urlencode(implode(' | ', $errors)));
        exit();
    }

    try {
        // 1. Insérer dans personnel (colonne `nom` = "Prénom NomFamille")
        $stmt = $pdo->prepare(
            "INSERT INTO personnel (nom, specialite, telephone, email, adresse, date_embauche, service_id, role_personnel, statut)
             VALUES (:nom, :specialite, :telephone, :email, :adresse, :date_embauche, :service_id, :role_personnel, 'Actif')"
        );
        $stmt->execute([
            ':nom'            => $nom,
            ':specialite'     => $specialite,
            ':telephone'      => $telephone,
            ':email'          => $email,
            ':adresse'        => $adresse,
            ':date_embauche'  => $date_embauche,
            ':service_id'     => $service_id,
            ':role_personnel' => $role_personnel,
        ]);
        $personnelId = (int)$pdo->lastInsertId();

        // 2. Créer un compte si médecin / chef de service
        $needsAccount = in_array($role_personnel, ['medecin', 'chef_service']);

        if ($needsAccount && $personnelId > 0) {
            // Username : prenom.nom (ex: jean.dupont)
            $baseUser = transliterate(strtolower($prenom) . '.' . strtolower($nom_famille));
            $baseUser = preg_replace('/[^a-z0-9._-]/', '', $baseUser);
            if (empty($baseUser)) $baseUser = 'medecin';

            // Unicité du username
            $username = $baseUser;
            $suffix   = 1;
            while (true) {
                $c = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE username = :u");
                $c->execute([':u' => $username]);
                if ((int)$c->fetchColumn() === 0) break;
                $username = $baseUser . $suffix++;
            }

            $password = 'Clinique';

            // Mapper le rôle personnel vers un rôle utilisateur valide dans l'ENUM
            $roleMap = [
                'medecin'      => 'medecin',
                'chef_service' => 'chef_service',
            ];
            $userRole = $roleMap[$role_personnel] ?? 'medecin';

            $ins = $pdo->prepare(
                "INSERT INTO utilisateurs
                    (username, password, nom_complet, role, personnel_id, must_change_password)
                 VALUES
                    (:username, :password, :nom_complet, :role, :personnel_id, 1)"
            );
            $ins->execute([
                ':username'     => $username,
                ':password'     => $password,
                ':nom_complet'  => $nom,
                ':role'         => $userRole,
                ':personnel_id' => $personnelId,
            ]);

            $mailSent   = sendEmailCredentials($email, $nom, $username, $password);
            $mailStatus = $mailSent ? 'ok' : 'fail';
            $mailError  = $mailSent ? '' : (new Mailer())->getLastError();

            header('Location: ../personnel.php?success=1&compte_cree=1'
                . '&medecin='    . urlencode($nom)
                . '&username='   . urlencode($username)
                . '&email='      . urlencode($email)
                . '&mail_sent='  . $mailStatus
                . '&mail_error=' . urlencode($mailError));
            exit();
        }

        header('Location: ../personnel.php?success=1');
        exit();

    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if (strpos($msg, 'actif') !== false || strpos($msg, 'personnel_id') !== false || strpos($msg, 'must_change_password') !== false) {
            $msg = 'Colonnes manquantes dans utilisateurs. Exécutez fix_db.sql dans phpMyAdmin. Détail : ' . $msg;
        }
        header('Location: ../personnel.php?error=1&msg=' . urlencode($msg));
        exit();
    }
}
header('Location: ../personnel.php'); exit();

function transliterate(string $s): string {
    $from = ['à','â','ä','é','è','ê','ë','î','ï','ô','ö','ù','û','ü','ç',
             'À','Â','Ä','É','È','Ê','Ë','Î','Ï','Ô','Ö','Ù','Û','Ü','Ç',' ','-',"'"];
    $to   = ['a','a','a','e','e','e','e','i','i','o','o','u','u','u','c',
             'a','a','a','e','e','e','e','i','i','o','o','u','u','u','c','.','.','.'];
    return str_replace($from, $to, $s);
}
