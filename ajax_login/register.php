<?php
// /urst/register.php - отдельный файл для AJAX-регистрации
session_start();
require_once 'includes/db.php';

header('Content-Type: application/json');

$fullname = trim($_POST['fullname'] ?? '');
$company = trim($_POST['company'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
$privacy = isset($_POST['privacy']);

// Валидация
$errors = [];

if (empty($fullname)) {
    $errors['fullname'] = 'Пожалуйста, укажите ФИО';
} else {
    $words = preg_split('/\s+/', trim($fullname));
    if (count($words) < 2) {
        $errors['fullname'] = 'Укажите полностью Имя и Фамилию';
    }
}

if (empty($email)) {
    $errors['email'] = 'Пожалуйста, укажите email';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Введите корректный email';
} else {
    // ПРОВЕРКА НА БЛОКИРОВКУ
    $stmt = $pdo->prepare("SELECT id, is_blocked FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        if ($existing['is_blocked'] == 1) {
            $errors['email'] = '❌ Этот email ЗАБЛОКИРОВАН! Регистрация невозможна.';
        } else {
            $errors['email'] = 'Пользователь с таким email уже существует';
        }
    }
}

if (empty($phone)) {
    $errors['phone'] = 'Пожалуйста, укажите телефон';
} else {
    $numbers = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($numbers) !== 11) {
        $errors['phone'] = 'Телефон должен содержать 11 цифр';
    }
}

if (empty($password)) {
    $errors['password'] = 'Пожалуйста, укажите пароль';
} elseif (strlen($password) < 6) {
    $errors['password'] = 'Пароль должен содержать минимум 6 символов';
}

if ($password !== $confirm_password) {
    $errors['confirm_password'] = 'Пароли не совпадают';
}

if (!$privacy) {
    $errors['privacy'] = 'Необходимо принять условия';
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'errors' => $errors, 'message' => 'Пожалуйста, исправьте ошибки']);
    exit;
}

// Регистрация
$phone_clean = preg_replace('/[^0-9]/', '', $phone);
if ($phone_clean[0] == '8') $phone_clean = '7' . substr($phone_clean, 1);

$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("INSERT INTO users (username, email, password, phone, company, role, is_blocked, consent_personal_data, consent_date, created_at) VALUES (?, ?, ?, ?, ?, 'user', 0, 1, NOW(), NOW())");

if ($stmt->execute([$fullname, $email, $hashed_password, $phone_clean, $company])) {
    $user_id = $pdo->lastInsertId();
    
    // Привязываем сообщения
    $stmt = $pdo->prepare("UPDATE messages SET user_id = ? WHERE email = ? AND user_id IS NULL");
    $stmt->execute([$user_id, $email]);
    
    echo json_encode(['success' => true, 'message' => 'Регистрация прошла успешно!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Ошибка при регистрации']);
}
?>