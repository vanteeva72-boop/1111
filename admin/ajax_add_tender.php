<?php
require_once '../includes/db.php';
header('Content-Type: application/json');

// Проверка авторизации и прав администратора
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Доступ запрещён']);
    exit();
}

$title = trim($_POST['title'] ?? '');
$type = trim($_POST['type'] ?? 'Открытый конкурс');
$status = trim($_POST['status'] ?? 'active');
$start_date = $_POST['start_date'] ?? '';
$end_date = $_POST['end_date'] ?? null;
$amount = floatval($_POST['amount'] ?? 0);
$description = trim($_POST['description'] ?? '');

// Валидация
if (empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Укажите наименование тендера']);
    exit();
}

if (empty($start_date)) {
    echo json_encode(['success' => false, 'message' => 'Укажите дату начала']);
    exit();
}

if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Укажите корректную сумму']);
    exit();
}

// Обработка загруженного файла
$file_path = null;
if (isset($_FILES['tender_file']) && $_FILES['tender_file']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../uploads/tenders/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_extension = pathinfo($_FILES['tender_file']['name'], PATHINFO_EXTENSION);
    $allowed_extensions = ['pdf', 'zip', 'doc', 'docx'];
    
    if (!in_array(strtolower($file_extension), $allowed_extensions)) {
        echo json_encode(['success' => false, 'message' => 'Неподдерживаемый формат файла. Разрешены: PDF, ZIP, DOC, DOCX']);
        exit();
    }
    
    $file_name = 'tender_' . time() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $title) . '.' . $file_extension;
    $file_path = 'uploads/tenders/' . $file_name;
    
    if (!move_uploaded_file($_FILES['tender_file']['tmp_name'], '../' . $file_path)) {
        echo json_encode(['success' => false, 'message' => 'Ошибка при загрузке файла']);
        exit();
    }
}

// Добавление тендера в БД
try {
    $stmt = $pdo->prepare("
        INSERT INTO tenders (title, description, type, status, start_date, end_date, amount, file_path, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$title, $description, $type, $status, $start_date, $end_date, $amount, $file_path]);
    
    echo json_encode(['success' => true, 'message' => 'Тендер успешно добавлен']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка базы данных: ' . $e->getMessage()]);
}
?>