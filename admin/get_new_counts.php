<?php
require_once '../includes/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$result = [];

// Получаем время последнего посещения каждого раздела
$stmt = $pdo->prepare("SELECT section, last_visit FROM admin_visits WHERE user_id = ?");
$stmt->execute([$user_id]);
$visits = [];
while ($row = $stmt->fetch()) {
    $visits[$row['section']] = $row['last_visit'];
}

// Функция для подсчёта новых элементов
function getNewCount($pdo, $table, $date_field, $last_visit, $additional_condition = '') {
    if (!$last_visit) {
        // Если никогда не посещал, считаем всё за последние 30 дней
        $sql = "SELECT COUNT(*) FROM $table WHERE $date_field >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        if ($additional_condition) {
            $sql .= " AND $additional_condition";
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }
    
    $sql = "SELECT COUNT(*) FROM $table WHERE $date_field > ?";
    if ($additional_condition) {
        $sql .= " AND $additional_condition";
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$last_visit]);
    return (int)$stmt->fetchColumn();
}

// Новости
$result['news'] = getNewCount($pdo, 'news', 'created_at', $visits['news'] ?? null);

// Проекты
$result['projects'] = getNewCount($pdo, 'projects', 'created_at', $visits['projects'] ?? null);

// Тендеры
$result['tenders'] = getNewCount($pdo, 'tenders', 'created_at', $visits['tenders'] ?? null);

// Пользователи
$result['users'] = getNewCount($pdo, 'users', 'created_at', $visits['users'] ?? null);

// Заявки (только новые, не обработанные)
$result['applications'] = getNewCount($pdo, 'applications', 'created_at', $visits['applications'] ?? null, "status = 'pending'");

// Сообщения (непрочитанные)
if (isset($visits['messages'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE is_read = 0 AND created_at > ?");
    $stmt->execute([$visits['messages']]);
    $result['messages'] = (int)$stmt->fetchColumn();
} else {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE is_read = 0 AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmt->execute();
    $result['messages'] = (int)$stmt->fetchColumn();
}

echo json_encode($result);