<?php
session_start();

require_once '../includes/db.php';

// Проверка авторизации и прав администратора
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['success' => false, 'message' => 'Доступ запрещён']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['file_path'])) {
    $filePath = $_POST['file_path'];
    
    // Защита от directory traversal
    $baseDir = realpath(__DIR__ . '/../');
    $fullPath = realpath($baseDir . '/' . $filePath);
    
    // Проверяем, что файл находится в пределах разрешённой директории
    if ($fullPath === false || strpos($fullPath, $baseDir) !== 0) {
        header('HTTP/1.1 404 Not Found');
        echo json_encode(['success' => false, 'message' => 'Файл не найден']);
        exit();
    }
    
    // Проверяем существование файла
    if (!file_exists($fullPath)) {
        header('HTTP/1.1 404 Not Found');
        echo json_encode(['success' => false, 'message' => 'Файл не существует']);
        exit();
    }
    
    // Получаем информацию о файле
    $fileName = basename($fullPath);
    $fileSize = filesize($fullPath);
    
    // Определяем MIME-тип файла
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $fullPath);
    finfo_close($finfo);
    
    // Если MIME-тип не определился, используем application/octet-stream
    if (!$mimeType) {
        $mimeType = 'application/octet-stream';
    }
    
    // Отправляем заголовки для принудительного скачивания
    header('Content-Description: File Transfer');
    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Content-Transfer-Encoding: binary');
    header('Expires: 0');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    header('Content-Length: ' . $fileSize);
    
    // Очищаем буфер вывода
    ob_clean();
    flush();
    
    // Читаем файл и отправляем его браузеру
    readfile($fullPath);
    exit();
}

// Если запрос не POST или нет file_path
header('HTTP/1.1 400 Bad Request');
echo json_encode(['success' => false, 'message' => 'Неверный запрос']);
exit();
?>