<?php
// /urst/admin/ajax_add_news.php
require_once '../includes/db.php';
session_start();

// Очищаем буфер вывода на всякий случай
ob_clean();

header('Content-Type: application/json');

// Проверка прав администратора
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Доступ запрещён']);
    exit();
}

$title = trim($_POST['title'] ?? '');
$category = trim($_POST['category'] ?? 'company');
$short_text = trim($_POST['short_text'] ?? '');
$full_text = trim($_POST['full_text'] ?? '');
$is_published = isset($_POST['is_published']) ? 1 : 0;

if (empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Введите заголовок новости']);
    exit();
}

if (strlen($title) < 5) {
    echo json_encode(['success' => false, 'message' => 'Заголовок должен содержать минимум 5 символов']);
    exit();
}

if (empty($full_text)) {
    echo json_encode(['success' => false, 'message' => 'Введите текст новости']);
    exit();
}

if (strlen($full_text) < 20) {
    echo json_encode(['success' => false, 'message' => 'Текст должен содержать минимум 20 символов']);
    exit();
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO news (title, category, short_text, full_text, is_published, created_at) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$title, $category, $short_text, $full_text, $is_published]);
    
    echo json_encode(['success' => true, 'message' => 'Новость успешно добавлена!']);
    exit();
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка БД: ' . $e->getMessage()]);
    exit();
}
?>