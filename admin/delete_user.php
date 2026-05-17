<?php
// /urst/admin/delete_user.php
require_once '../includes/db.php';
session_start();

// Проверка авторизации и прав администратора
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /urst/login.php');
    exit();
}

$user_id = (int)($_GET['id'] ?? 0);

if ($user_id <= 0) {
    header('Location: /urst/admin/users.php?error=invalid_id');
    exit();
}

if ($user_id == $_SESSION['user_id']) {
    header('Location: /urst/admin/users.php?error=cannot_delete_self');
    exit();
}

try {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    
    if ($stmt->rowCount() > 0) {
        header('Location: /urst/admin/users.php?success=deleted');
    } else {
        header('Location: /urst/admin/users.php?error=user_not_found');
    }
} catch (PDOException $e) {
    header('Location: /urst/admin/users.php?error=delete_failed');
}
exit();
?>