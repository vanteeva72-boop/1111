<?php
require_once '../includes/db.php';
header('Content-Type: application/json');

// Проверка авторизации и прав администратора
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Доступ запрещён']);
    exit();
}

$fullname = trim($_POST['fullname'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$company = trim($_POST['company'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? 'user';

// Валидация
if (empty($fullname)) {
    echo json_encode(['success' => false, 'message' => 'Укажите ФИО']);
    exit();
}

if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Укажите email']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Введите корректный email']);
    exit();
}

// Проверка на существующий email
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Пользователь с таким email уже существует']);
    exit();
}

if (empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Укажите пароль']);
    exit();
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Пароль должен содержать минимум 6 символов']);
    exit();
}

$allowed_roles = ['user', 'manager', 'admin'];
if (!in_array($role, $allowed_roles)) {
    echo json_encode(['success' => false, 'message' => 'Недопустимая роль']);
    exit();
}

// Обработка телефона
if (!empty($phone)) {
    $phone_clean = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone_clean) == 10) {
        $phone_clean = '7' . $phone_clean;
    }
} else {
    $phone_clean = null;
}

// Добавление пользователя
try {
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, phone, company_name, role, consent_personal_data, consent_date, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW(), NOW())");
    $stmt->execute([$fullname, $email, $hashed_password, $phone_clean, $company, $role]);
    
    echo json_encode(['success' => true, 'message' => 'Пользователь успешно добавлен']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка базы данных: ' . $e->getMessage()]);
}
?>