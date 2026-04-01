<?php
define('BASE_URL', '../');   // relatif depuis /actions/
// Depuis la racine on redéfinit si besoin
if (!defined('BASE_URL')) define('BASE_URL', '');

$db_host = 'localhost';
$db_name = 'aplpfs_clinique';
$db_user = 'root';
$db_pass = 'sio2024';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    $pdo = null;
}
