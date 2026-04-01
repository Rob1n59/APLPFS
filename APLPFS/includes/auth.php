<?php
/**
 * Helpers de contrôle d'accès par rôle
 */

function requireLogin() {
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ' . BASE_URL . 'index.php');
        exit();
    }
}

function getRole(): string {
    return $_SESSION['role'] ?? 'secretaire';
}

function isAdmin(): bool        { return getRole() === 'admin'; }
function isSecretaire(): bool   { return getRole() === 'secretaire'; }
function isAdministration(): bool { return getRole() === 'administration'; }
function isMedecin(): bool      { return in_array(getRole(), ['medecin', 'chef_service']); }
function isChefService(): bool  { return getRole() === 'chef_service'; }

/** Admin OU secrétaire (gestion pré-admissions / patients) */
function canManageAdmissions(): bool {
    return in_array(getRole(), ['admin', 'secretaire']);
}

/** Uniquement admin */
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . 'dashboard.php?denied=1');
        exit();
    }
}

/** Admin ou secrétaire */
function requireStaff() {
    if (!canManageAdmissions()) {
        header('Location: ' . BASE_URL . 'dashboard.php?denied=1');
        exit();
    }
}
