<?php
require_once '../includes/db.php';

header('Content-Type: application/json');

// Проверка авторизации
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
    exit;
}

// Включаем отображение ошибок для отладки (уберите после настройки)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Получаем данные из формы
$title = trim($_POST['title'] ?? '');
$category = trim($_POST['category'] ?? '');

// Проверяем, был ли загружен файл
$file = $_FILES['document_file'] ?? null;

// Логируем для отладки
$logData = [
    'title' => $title,
    'category' => $category,
    'has_file' => $file ? 'yes' : 'no',
    'file_error' => $file ? $file['error'] : 'no_file',
    'post_data' => $_POST,
    'files_data' => $_FILES
];

file_put_contents(__DIR__ . '/debug_log.txt', print_r($logData, true) . PHP_EOL, FILE_APPEND);

// Валидация
if (empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Введите наименование документа']);
    exit;
}

if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
    $errorMessage = 'Ошибка загрузки файла';
    if ($file) {
        switch ($file['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $errorMessage = 'Файл слишком большой';
                break;
            case UPLOAD_ERR_NO_FILE:
                $errorMessage = 'Файл не выбран';
                break;
            case UPLOAD_ERR_PARTIAL:
                $errorMessage = 'Файл загружен частично';
                break;
            default:
                $errorMessage = 'Ошибка загрузки файла: ' . $file['error'];
        }
    }
    echo json_encode(['success' => false, 'message' => $errorMessage]);
    exit;
}

// Проверка типа файла
$allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'Разрешены только файлы PDF, DOC и DOCX']);
    exit;
}

// Проверка размера (10MB)
if ($file['size'] > 10 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'Размер файла не должен превышать 10 МБ']);
    exit;
}

// Создаем директорию для документов, если её нет
$uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/urst/uploads/documents/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Очищаем название файла
function cleanFileName($name) {
    $name = preg_replace('/[^a-zA-Z0-9а-яА-Я]/u', '_', $name);
    $name = preg_replace('/_+/', '_', $name);
    return trim($name, '_');
}

// Генерируем уникальное имя файла
$fileExt = pathinfo($file['name'], PATHINFO_EXTENSION);
$cleanTitle = cleanFileName($title);
$fileName = uniqid() . '_' . $cleanTitle . '.' . $fileExt;
$relativePath = 'uploads/documents/' . $fileName;
$fullPath = $uploadDir . $fileName;

// Перемещаем файл
if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
    echo json_encode(['success' => false, 'message' => 'Ошибка сохранения файла на сервере']);
    exit;
}

// Сохраняем в БД
try {
    // Проверяем структуру таблицы documents
    $stmt = $pdo->query("DESCRIBE documents");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $fileSize = round($file['size'] / 1024 / 1024, 2) . ' МБ';
    
    // Адаптируем запрос под структуру таблицы
    if (in_array('subcategory', $columns)) {
        $stmt = $pdo->prepare("
            INSERT INTO documents (title, category, file_name, file_path, file_size, subcategory, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$title, $category, $file['name'], $relativePath, $fileSize, '']);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO documents (title, category, file_name, file_path, file_size, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$title, $category, $file['name'], $relativePath, $fileSize]);
    }
    
    echo json_encode(['success' => true, 'message' => 'Документ успешно добавлен']);
} catch (PDOException $e) {
    // Удаляем файл, если ошибка БД
    if (file_exists($fullPath)) {
        unlink($fullPath);
    }
    echo json_encode(['success' => false, 'message' => 'Ошибка базы данных: ' . $e->getMessage()]);
}
?>