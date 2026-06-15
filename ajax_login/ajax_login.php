<?php
session_start();
require_once 'includes/db.php';

header('Content-Type: application/json');

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Заполните все поля']);
    exit;
}

// Сначала ищем пользователя по email
$stmt = $pdo->prepare("SELECT id, username, email, password, role, is_blocked FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

// Если пользователь не найден
if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Пользователь с таким email не найден']);
    exit;
}

// ПРОВЕРКА НА БЛОКИРОВКУ (ДО ПРОВЕРКИ ПАРОЛЯ!)
if ($user['is_blocked'] == 1) {
    echo json_encode(['success' => false, 'message' => '❌ Ваша учётная запись заблокирована. Обратитесь к администратору.']);
    exit;
}

// Проверка пароля
if (!password_verify($password, $user['password'])) {
    echo json_encode(['success' => false, 'message' => 'Неверный пароль']);
    exit;
}

// Функция для привязки сообщений
function linkMessagesToUser($pdo, $user_id, $email) {
    $stmt = $pdo->prepare("UPDATE messages SET user_id = ? WHERE email = ? AND user_id IS NULL");
    $stmt->execute([$user_id, $email]);
    return $stmt->rowCount();
}

linkMessagesToUser($pdo, $user['id'], $user['email']);

$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['role'] = $user['role'];

echo json_encode(['success' => true, 'message' => 'Вход выполнен успешно']);
?>