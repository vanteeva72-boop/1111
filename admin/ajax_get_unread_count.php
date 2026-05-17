<?php
require_once '../includes/db.php';

header('Content-Type: application/json');

// Проверка авторизации
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['unread_count' => 0]);
    exit;
}

$stmt = $pdo->query("SELECT COUNT(*) as count FROM messages WHERE is_read = 0");
$result = $stmt->fetch();

echo json_encode(['unread_count' => $result['count']]);
?>