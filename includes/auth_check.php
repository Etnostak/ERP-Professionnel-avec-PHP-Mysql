<?php
/**
 * À inclure en tout début de chaque page protégée.
 * Vérifie que l'utilisateur est connecté, sinon redirige vers login.php
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// Détermine le chemin racine de l'app pour construire des liens fiables depuis n'importe quel module
if (!defined('BASE_URL')) {
    define('BASE_URL', '/erp');
}

if (empty($_SESSION['user_id'])) {
    redirect(BASE_URL . '/login.php');
}

$utilisateur_connecte = [
    'id'     => $_SESSION['user_id'],
    'nom'    => $_SESSION['user_nom'],
    'prenom' => $_SESSION['user_prenom'],
    'role'   => $_SESSION['user_role'],
];

/**
 * Bloque l'accès si l'utilisateur n'est pas admin.
 */
function exiger_role_admin() {
    if ($_SESSION['user_role'] !== 'admin') {
        flash_message('error', "Accès refusé : cette section est réservée à l'administrateur.");
        redirect(BASE_URL . '/index.php');
    }
}

// Génère automatiquement les notifications pertinentes (stock bas, factures en retard...)
require_once __DIR__ . '/notifications.php';
verifier_et_generer_notifications($pdo);
