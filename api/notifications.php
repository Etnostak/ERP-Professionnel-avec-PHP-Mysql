<?php
require_once __DIR__ . '/../includes/auth_check.php';
header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

if ($action === 'liste') {
    $notifs = recuperer_notifications($pdo);
    $out = array_map(function ($n) {
        return [
            'id'       => $n['id'],
            'titre'    => $n['titre'],
            'message'  => $n['message'],
            'type'     => $n['type'],
            'lien'     => $n['lien'],
            'lu'       => (bool)$n['lu'],
            'date'     => formater_datetime($n['date_creation']),
        ];
    }, $notifs);
    echo json_encode(['success' => true, 'notifications' => $out, 'non_lues' => compter_notifications_non_lues($pdo)]);
    exit;
}

if ($action === 'marquer_lu') {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE notifications SET lu = 1 WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'marquer_tout_lu') {
    $pdo->exec("UPDATE notifications SET lu = 1");
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Action inconnue']);
