<?php
session_start();
header('Content-Type: application/json');

require_once 'includes/db.php';

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Необходимо авторизоваться']);
    exit();
}

// Проверка метода запроса
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Неверный метод запроса']);
    exit();
}

// Получаем данные
$user_id = $_SESSION['user_id'];
$tender_id = $_POST['tender_id'] ?? null;
$company_name = trim($_POST['company_name'] ?? '');
$inn = trim($_POST['inn'] ?? '');
$contact_person = trim($_POST['contact_person'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$message = trim($_POST['message'] ?? '');

// Валидация
if (!$tender_id) {
    echo json_encode(['success' => false, 'message' => 'Не указан тендер']);
    exit();
}

if (empty($company_name)) {
    echo json_encode(['success' => false, 'message' => 'Укажите название компании']);
    exit();
}

// Проверка юридической формы
$legalForms = ['ООО', 'ОАО', 'ЗАО', 'ПАО', 'АО', 'ИП'];
$hasLegalForm = false;
foreach ($legalForms as $form) {
    if (strpos($company_name, $form) !== false) {
        $hasLegalForm = true;
        break;
    }
}

if (!$hasLegalForm) {
    echo json_encode(['success' => false, 'message' => 'Название компании должно содержать юридическую аббревиатуру (ООО, ОАО, ЗАО, ПАО, АО, ИП)']);
    exit();
}

if (empty($inn) || !preg_match('/^\d{10}$|^\d{12}$/', $inn)) {
    echo json_encode(['success' => false, 'message' => 'ИНН должен содержать 10 или 12 цифр']);
    exit();
}

if (empty($contact_person)) {
    echo json_encode(['success' => false, 'message' => 'Укажите контактное лицо']);
    exit();
}

if (empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Укажите контактный телефон']);
    exit();
}

// Проверка согласия на обработку ПД
$stmt = $pdo->prepare("SELECT consent_personal_data, consent_revoked_date FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user || $user['consent_personal_data'] != 1 || $user['consent_revoked_date'] !== null) {
    echo json_encode(['success' => false, 'message' => 'Необходимо согласие на обработку персональных данных']);
    exit();
}

// Обработка загруженного файла
$file_path = null;
if (isset($_FILES['application_file']) && $_FILES['application_file']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../uploads/applications/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_extension = pathinfo($_FILES['application_file']['name'], PATHINFO_EXTENSION);
    $allowed_extensions = ['pdf', 'doc', 'docx', 'zip', 'rar'];
    
    if (!in_array(strtolower($file_extension), $allowed_extensions)) {
        echo json_encode(['success' => false, 'message' => 'Неподдерживаемый формат файла. Разрешены: PDF, DOC, DOCX, ZIP, RAR']);
        exit();
    }
    
    $file_name = 'application_' . $user_id . '_' . $tender_id . '_' . time() . '.' . $file_extension;
    $file_path = 'uploads/applications/' . $file_name;
    
    if (!move_uploaded_file($_FILES['application_file']['tmp_name'], '../' . $file_path)) {
        echo json_encode(['success' => false, 'message' => 'Ошибка при загрузке файла']);
        exit();
    }
}

// Сохраняем заявку в БД
try {
    // Проверяем, существует ли таблица applications
    $stmt = $pdo->query("SHOW TABLES LIKE 'applications'");
    if ($stmt->rowCount() == 0) {
        // Создаём таблицу, если её нет
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `applications` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `tender_id` int(11) NOT NULL,
                `user_id` int(11) NOT NULL,
                `company_name` varchar(255) NOT NULL,
                `inn` varchar(12) NOT NULL,
                `contact_person` varchar(255) NOT NULL,
                `phone` varchar(50) NOT NULL,
                `message` text,
                `file_path` varchar(500) DEFAULT NULL,
                `status` enum('pending','approved','rejected') DEFAULT 'pending',
                `created_at` datetime NOT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO applications (tender_id, user_id, company_name, inn, contact_person, phone, message, file_path, status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    
    $stmt->execute([
        $tender_id,
        $user_id,
        $company_name,
        $inn,
        $contact_person,
        $phone,
        $message,
        $file_path
    ]);
    
    echo json_encode(['success' => true, 'message' => 'Заявка успешно отправлена']);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка базы данных: ' . $e->getMessage()]);
}
?>