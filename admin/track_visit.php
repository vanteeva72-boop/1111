<?php
require_once '../includes/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    exit();
}

if (isset($_POST['section'])) {
    $section = $_POST['section'];
    $user_id = $_SESSION['user_id'];
    
    $allowed_sections = ['news', 'projects', 'tenders', 'users', 'applications'];
    if (!in_array($section, $allowed_sections)) {
        exit();
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO admin_visits (user_id, section, last_visit) 
        VALUES (?, ?, NOW()) 
        ON DUPLICATE KEY UPDATE last_visit = NOW()
    ");
    $stmt->execute([$user_id, $section]);
}