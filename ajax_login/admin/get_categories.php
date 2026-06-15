<?php
require_once '../includes/db.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['categories' => []]);
    exit();
}

try {
    // Получаем уникальные разделы из таблицы documents
    $stmt = $pdo->query("SELECT DISTINCT category FROM documents WHERE category IS NOT NULL AND category != '' ORDER BY category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Добавляем стандартные категории, если их нет в БД
    $defaultCategories = [
        'Подрядным организациям',
        'Прайс-лист на услуги техники с экипажем и оборудования',
        'Сертификаты соответствия ИСМ',
        'Положение об обработке и защите персональных данных работников',
        'Охрана труда'
    ];
    
    // Объединяем и удаляем дубликаты
    $allCategories = array_unique(array_merge($categories, $defaultCategories));
    sort($allCategories);
    
    echo json_encode(['categories' => $allCategories]);
} catch (PDOException $e) {
    echo json_encode(['categories' => [], 'error' => $e->getMessage()]);
}