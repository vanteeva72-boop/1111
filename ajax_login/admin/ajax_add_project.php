<?php
// /urst/admin/ajax_add_project.php
require_once '../includes/db.php';
// session_start() уже вызывается в db.php, поэтому повторно не нужно

header('Content-Type: application/json');

// Проверка прав администратора
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Доступ запрещён']);
    exit();
}

// Для отладки - посмотрим, что приходит
error_log("POST data: " . print_r($_POST, true));
error_log("FILES data: " . print_r($_FILES, true));

// Получаем данные из формы
$title = trim($_POST['title'] ?? '');
$category = trim($_POST['category'] ?? 'pgs');
$year = trim($_POST['year'] ?? '');
$status = trim($_POST['status'] ?? 'completed');
$description = trim($_POST['description'] ?? '');
$size = trim($_POST['size'] ?? '');
$is_active = 1;

// Валидация
if (empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Введите наименование проекта']);
    exit();
}

if (strlen($title) < 5) {
    echo json_encode(['success' => false, 'message' => 'Название должно содержать минимум 5 символов']);
    exit();
}

if (empty($description)) {
    echo json_encode(['success' => false, 'message' => 'Введите описание проекта']);
    exit();
}

if (strlen($description) < 20) {
    echo json_encode(['success' => false, 'message' => 'Описание должно содержать минимум 20 символов']);
    exit();
}

// Маппинг категорий
$category_names = [
    'pgs' => 'ПГС',
    'metro' => 'Метро и тоннели',
    'road' => 'Дорожное строительство',
    'infrastructure' => 'Инженерная инфраструктура'
];
$category_name = $category_names[$category] ?? $category;

// Обработка загруженного изображения
$image_path = null;
if (isset($_FILES['project_image']) && $_FILES['project_image']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/urst/uploads/projects/';
    
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_extension = strtolower(pathinfo($_FILES['project_image']['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png'];
    
    if (in_array($file_extension, $allowed_extensions) && $_FILES['project_image']['size'] <= 5 * 1024 * 1024) {
        $new_filename = 'project_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
        $destination = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['project_image']['tmp_name'], $destination)) {
            $image_path = 'uploads/projects/' . $new_filename;
        }
    }
}

// Сохранение в базу данных
try {
    $stmt = $pdo->prepare("
        INSERT INTO projects (title, category, category_name, year, size, status, description, image, is_active, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$title, $category, $category_name, $year, $size, $status, $description, $image_path, $is_active]);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Проект успешно добавлен!'
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка БД: ' . $e->getMessage()]);
}
?>