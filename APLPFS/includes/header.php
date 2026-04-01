<?php
// BASE_URL est '' quand on est à la racine
if (!defined('BASE_URL')) define('BASE_URL', '');
$role = $_SESSION['role'] ?? 'secretaire';
$page = basename($_SERVER['PHP_SELF']);

$rolLabels = [
    'admin'          => ['label'=>'Administrateur', 'color'=>'#e94560'],
    'secretaire'     => ['label'=>'Secrétaire',     'color'=>'#2196F3'],
    'administration' => ['label'=>'Direction',       'color'=>'#9C27B0'],
    'medecin'        => ['label'=>'Médecin',         'color'=>'#4CAF50'],
    'chef_service'   => ['label'=>'Chef de Service', 'color'=>'#FF9800'],
];
$ri = $rolLabels[$role] ?? ['label'=>$role,'color'=>'#888'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>APLPFS — Clinique</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
    <style>
        .role-badge{display:inline-block;padding:3px 10px;border-radius:12px;font-size:.75rem;font-weight:700;color:#fff;margin-left:8px;}
        .sidebar-role{font-size:.72rem;padding:3px 8px;border-radius:10px;color:#fff;display:inline-block;margin-top:4px;}
        .nav-section{font-size:.68rem;text-transform:uppercase;letter-spacing:1.5px;color:#ffffff55;padding:14px 20px 4px;font-weight:700;}
    </style>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-header">
        <div style="margin-bottom:10px;line-height:0;">
            <img src="<?= BASE_URL ?>images/logo.png" alt="Logo LPFS"
                 style="width:100%;max-height:90px;object-fit:contain;display:block;">
        </div>
        <span class="sidebar-role" style="background:<?= $ri['color'] ?>"><?= $ri['label'] ?></span>
    </div>

    <nav class="sidebar-menu">

        <?php if (in_array($role, ['admin','secretaire','administration'])): ?>
        <div class="nav-section">Principal</div>
        <a href="<?= BASE_URL ?>dashboard.php" class="menu-item <?= $page==='dashboard.php'?'active':'' ?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
                <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
            </svg>
            <span>Tableau de Bord</span>
        </a>
        <?php endif; ?>

        <?php if (in_array($role, ['admin','secretaire'])): ?>
        <div class="nav-section">Patients</div>
        <a href="<?= BASE_URL ?>patients.php" class="menu-item <?= $page==='patients.php'?'active':'' ?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
            </svg>
            <span>Patients</span>
        </a>

        <a href="<?= BASE_URL ?>rendez-vous.php" class="menu-item <?= $page==='rendez-vous.php'?'active':'' ?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
                <line x1="3" y1="10" x2="21" y2="10"/>
            </svg>
            <span>Rendez-vous</span>
        </a>

        <a href="<?= BASE_URL ?>pre_admissions_admin.php" class="menu-item <?= $page==='pre_admissions_admin.php'?'active':'' ?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M9 11l3 3L22 4"/>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
            </svg>
            <span>Pré-admissions</span>
        </a>
        <?php endif; ?>

        <?php if ($role === 'admin'): ?>
        <div class="nav-section">Administration</div>
        <a href="<?= BASE_URL ?>personnel.php" class="menu-item <?= $page==='personnel.php'?'active':'' ?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
            <span>Médecins / Personnel</span>
        </a>

        <a href="<?= BASE_URL ?>services.php" class="menu-item <?= $page==='services.php'?'active':'' ?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                <polyline points="9 22 9 12 15 12 15 22"/>
            </svg>
            <span>Services</span>
        </a>
        <?php endif; ?>

        <?php if (in_array($role, ['medecin','chef_service'])): ?>
        <div class="nav-section">Mon Service</div>
        <a href="<?= BASE_URL ?>dashboard.php" class="menu-item <?= $page==='dashboard.php'?'active':'' ?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
                <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
            </svg>
            <span>Accueil</span>
        </a>
        <a href="<?= BASE_URL ?>mes_rdv.php" class="menu-item <?= $page==='mes_rdv.php'?'active':'' ?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
                <line x1="3" y1="10" x2="21" y2="10"/>
            </svg>
            <span>Mes Rendez-vous</span>
        </a>
        <?php endif; ?>

        <?php if ($role === 'administration'): ?>
        <div class="nav-section">Rapports</div>
        <a href="<?= BASE_URL ?>statistiques.php" class="menu-item <?= $page==='statistiques.php'?'active':'' ?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/>
                <line x1="6" y1="20" x2="6" y2="14"/>
            </svg>
            <span>Statistiques</span>
        </a>
        <?php endif; ?>

    </nav>

    <div class="sidebar-footer">

        <a href="<?= BASE_URL ?>logout.php" class="menu-item">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
            <span>Déconnexion</span>
        </a>
    </div>
</div>

<div class="main-container">
    <header class="top-header">
        <div class="header-left">
            <h2>Bienvenue, <?= htmlspecialchars($_SESSION['admin_name'] ?? '') ?></h2>
        </div>
        <div class="header-right">
            <span class="role-badge" style="background:<?= $ri['color'] ?>"><?= $ri['label'] ?></span>
            <div class="user-info" style="margin-left:12px">
                <span><?= htmlspecialchars($_SESSION['admin_name'] ?? '') ?></span>
            </div>
        </div>
    </header>
