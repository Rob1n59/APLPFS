<?php
/**
 * À inclure en tête de chaque page protégée (après session_start)
 * Redirige vers index.php si l'utilisateur n'est pas connecté
 */
if (!isset($_SESSION['admin_id'])) {
    header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . 'index.php');
    exit();
}

