<?php
// /urst/ajax_register.php
session_start();
require_once 'includes/db.php';

header('Content-Type: application/json');

$fullname = trim($_POST['fullname'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$company = trim($_POST['company'] ?? '');
$password = $_POST['password'] ?? '';

// Валидация
$errors = [];

if (empty($fullname)) {
    $errors['fullname'] = 'Пожалуйста, укажите ФИО';
} else {
    $words = preg_split('/\s+/', trim($fullname));
    if (count($words) < 2) {
        $errors['fullname'] = 'Укажите полностью ФИО (Фамилия и Имя)';
    }
    if (!preg_match('/^[а-яА-Яa-zA-Z\s\-]+$/u', $fullname)) {
        $errors['fullname'] = 'ФИО может содержать только буквы, пробелы и дефисы';
    }
}

if (empty($email)) {
    $errors['email'] = 'Пожалуйста, укажите email';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Введите корректный email';
} else {
    // Проверка на существующего пользователя
    $stmt = $pdo->prepare("SELECT id, is_blocked FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        if ($existing['is_blocked'] == 1) {
            $errors['email'] = '❌ Этот email заблокирован. Регистрация невозможна.';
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
    } elseif ($numbers[0] !== '7' && $numbers[0] !== '8') {
        $errors['phone'] = 'Номер должен начинаться с +7 или 8';
    }
}

if (empty($password)) {
    $errors['password'] = 'Пожалуйста, укажите пароль';
} elseif (strlen($password) < 6) {
    $errors['password'] = 'Пароль должен содержать минимум 6 символов';
}

// Проверка подтверждения пароля
if (!isset($_POST['confirm_password']) || $password !== $_POST['confirm_password']) {
    $errors['confirm_password'] = 'Пароли не совпадают';
}

// Проверка согласия
if (!isset($_POST['privacy']) || $_POST['privacy'] != 1) {
    $errors['privacy'] = 'Пожалуйста, примите условия Политики конфиденциальности';
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'errors' => $errors, 'message' => 'Пожалуйста, исправьте ошибки в форме']);
    exit;
}

// Регистрация
$phone_clean = preg_replace('/[^0-9]/', '', $phone);
if ($phone_clean[0] == '8') {
    $phone_clean = '7' . substr($phone_clean, 1);
}

$hashed_password = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("
        INSERT INTO users (username, email, password, phone, company, role, is_blocked, consent_personal_data, consent_date, created_at) 
        VALUES (?, ?, ?, ?, ?, 'user', 0, 1, NOW(), NOW())
    ");
    $stmt->execute([$fullname, $email, $hashed_password, $phone_clean, $company]);
    
    $user_id = $pdo->lastInsertId();
    
    // Привязываем сообщения к пользователю
    $stmt = $pdo->prepare("UPDATE messages SET user_id = ? WHERE email = ? AND user_id IS NULL");
    $stmt->execute([$user_id, $email]);
    
    echo json_encode(['success' => true, 'message' => 'Регистрация прошла успешно!']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка при регистрации: ' . $e->getMessage()]);
}
?>