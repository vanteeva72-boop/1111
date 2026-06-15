<?php
require_once '../includes/db.php';

header('Content-Type: application/json');

// Проверка авторизации
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$application_id = isset($_GET['app_id']) ? (int)$_GET['app_id'] : 0;

if (!$application_id) {
    echo json_encode(['comments' => []]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT ac.*, u.username as admin_name 
        FROM admin_comments ac 
        LEFT JOIN users u ON ac.admin_id = u.id 
        WHERE ac.application_id = ? 
        ORDER BY ac.created_at DESC
    ");
    $stmt->execute([$application_id]);
    $comments = $stmt->fetchAll();
    
    echo json_encode(['comments' => $comments]);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage(), 'comments' => []]);
}
?>