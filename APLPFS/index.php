<?php
session_start();
define('BASE_URL', '');

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php'); exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    include 'includes/db.php';
    $authenticated = false;

    if ($pdo) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE username=? AND password=?");
            $stmt->execute([$username, $password]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user) {
                $_SESSION['admin_id']     = $user['id'];
                $_SESSION['admin_name']   = $user['nom_complet'];
                $_SESSION['role']         = $user['role'];
                $_SESSION['personnel_id'] = $user['personnel_id'];
                $authenticated = true;
            }
        } catch (PDOException $e) { /* fallback */ }
    }

    // Fallback comptes en dur
    $fallback = [
        'admin'       => ['pass'=>'Clinique', 'name'=>'Administrateur Système',  'role'=>'admin',         'pid'=>null],
        'secretaire'  => ['pass'=>'Clinique', 'name'=>'Marie Dupont',            'role'=>'secretaire',    'pid'=>null],
        'directeur'   => ['pass'=>'Clinique', 'name'=>'Dr. Jean Martin',         'role'=>'administration','pid'=>null],
        'dr.jean dupuis'  => ['pass'=>'Clinique', 'name'=>'jean.dupuis',         'role'=>'medecin',       'pid'=>null],
        'chef.cardio' => ['pass'=>'Clinique', 'name'=>'Dr. Pierre Lefèvre',      'role'=>'chef_service',  'pid'=>null],
    ];
    if (!$authenticated && isset($fallback[$username]) && $fallback[$username]['pass'] === $password) {
        $u = $fallback[$username];
        $_SESSION['admin_id']    = array_search($username, array_keys($fallback)) + 1;
        $_SESSION['admin_name']  = $u['name'];
        $_SESSION['role']        = $u['role'];
        $_SESSION['personnel_id']= $u['pid'];
        $authenticated = true;
    }

    if ($authenticated) {
        header('Location: dashboard.php');
        exit();
    } else {
        $error = 'Identifiants incorrects';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion — APLPFS Clinique</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
.login-logo-wrap{margin-bottom:20px;line-height:0;}
        .login-logo-wrap img{width:100%;max-height:160px;object-fit:contain;display:block;}
    </style>
</head>
<body class="login-page">
<div class="login-container" style="max-width:480px">
    <div class="login-box">
        <div class="login-logo-wrap">
            <img src="images/logo.png" alt="Logo LPFS Clinique">
        </div>
        <div class="login-header" style="margin-top:0">
            <h1>APLPFS</h1>
            <p>Système de Gestion Clinique</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Nom d'utilisateur</label>
                <input type="text" name="username" required autofocus>
            </div>
            <div class="form-group">
                <label>Mot de passe</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
        </form>


    </div>
</div>
</body>
</html>
