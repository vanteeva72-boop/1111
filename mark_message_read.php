<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /urst/login.php');
    exit();
}

$message_id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ? AND user_id = ?");
$stmt->execute([$message_id, $_SESSION['user_id']]);

header('Location: /urst/profile.php');
exit();
?>