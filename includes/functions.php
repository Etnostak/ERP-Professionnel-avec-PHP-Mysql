<?php
/**
 * Fonctions utilitaires globales
 */
require_once __DIR__ . '/icons.php';

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect($chemin) {
    header('Location: ' . $chemin);
    exit;
}

function formater_montant($montant) {
    return number_format((float)$montant, 0, ',', ' ') . ' FCFA';
}

function formater_date($date) {
    if (empty($date)) return '-';
    $ts = strtotime($date);
    return date('d/m/Y', $ts);
}

function formater_datetime($date) {
    if (empty($date)) return '-';
    $ts = strtotime($date);
    return date('d/m/Y H:i', $ts);
}

function generer_numero($prefixe, $pdo, $table, $colonne) {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM {$table}");
    $total = $stmt->fetch()['total'] + 1;
    return $prefixe . '-' . date('Y') . '-' . str_pad($total, 4, '0', STR_PAD_LEFT);
}

function generer_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifier_csrf_token($token) {
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? '');
}

function flash_message($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function afficher_flash_message() {
    if (!empty($_SESSION['flash'])) {
        $type = $_SESSION['flash']['type'];
        $message = e($_SESSION['flash']['message']);
        $classe = $type === 'success' ? 'success' : ($type === 'error' ? 'danger' : $type);
        echo "<div class='alerte alerte-{$classe}' id='flash-message'>{$message}</div>";
        unset($_SESSION['flash']);
    }
}
