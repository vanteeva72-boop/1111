<?php
session_start();
require_once 'includes/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['has_consent' => false]);
    exit();
}

$stmt = $pdo->prepare("SELECT consent_personal_data, consent_revoked_date FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$has_consent = $user && $user['consent_personal_data'] == 1 && $user['consent_revoked_date'] === null;

echo json_encode(['has_consent' => $has_consent]);
?>