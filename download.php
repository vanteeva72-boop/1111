<?php
session_start();
require_once 'includes/db.php';

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header('Location: /urst/login.php');
    exit();
}

$tender_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($tender_id) {
    $stmt = $pdo->prepare("SELECT file_path, title FROM tenders WHERE id = ?");
    $stmt->execute([$tender_id]);
    $tender = $stmt->fetch();
    
    if ($tender && !empty($tender['file_path']) && file_exists($tender['file_path'])) {
        $filename = 'tender_' . $tender_id . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $tender['title']) . '.pdf';
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($tender['file_path']));
        readfile($tender['file_path']);
        exit();
    }
}

header('Location: /urst/tenders.php');
exit();