<?php
require_once '../includes/db.php';
header('Content-Type: application/json');

// Проверка авторизации и прав администратора
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Доступ запрещён']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

if ($action === 'update_role') {
    $user_id = $data['user_id'] ?? 0;
    $new_role = $data['role'] ?? '';
    
    $allowed_roles = ['user', 'manager', 'admin'];
    if (!in_array($new_role, $allowed_roles)) {
        echo json_encode(['success' => false, 'message' => 'Недопустимая роль']);
        exit();
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->execute([$new_role, $user_id]);
        echo json_encode(['success' => true, 'message' => 'Роль обновлена']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Ошибка базы данных']);
    }
    exit();
}

// Новый action для блокировки/разблокировки
if ($action === 'toggle_block') {
    $user_id = $data['user_id'] ?? 0;
    $block = $data['block'] ?? false;
    $is_blocked = $block ? 1 : 0;
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET is_blocked = ? WHERE id = ?");
        $stmt->execute([$is_blocked, $user_id]);
        echo json_encode(['success' => true, 'message' => 'Статус обновлён']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Ошибка базы данных']);
    }
    exit();
}

echo json_encode(['success' => false, 'message' => 'Неизвестное действие']);
?>