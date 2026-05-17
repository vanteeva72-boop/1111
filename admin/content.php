<?php
require_once '../includes/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /urst/login.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление контентом - Админка</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f0f2f5; font-family: 'Inter', sans-serif; }
        .sidebar { background: #0a0f1e; min-height: 100vh; color: white; }
        .sidebar a { color: rgba(255,255,255,0.7); text-decoration: none; padding: 10px 15px; display: block; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: #0066ff; color: white; }
        .content { padding: 20px; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 p-0 sidebar">
            <div class="p-4">
                <h4 class="text-white">Админ-панель</h4>
                <div class="small text-white-50">АО УРСТ</div>
            </div>
            <nav>
                <a href="index.php"><i class="fas fa-tachometer-alt me-2"></i> Главная</a>
                <a href="tenders.php"><i class="fas fa-gavel me-2"></i> Тендеры</a>
                <a href="users.php"><i class="fas fa-users me-2"></i> Пользователи</a>
                <a href="content.php" class="active"><i class="fas fa-news me-2"></i> Контент</a>
                <a href="../logout.php" class="mt-3"><i class="fas fa-sign-out-alt me-2"></i> Выйти</a>
            </nav>
        </div>

        <div class="col-md-9 col-lg-10 content">
            <h2>Управление контентом</h2>
            <div class="alert alert-info mt-3">
                <i class="fas fa-info-circle"></i> Раздел в разработке. Здесь можно будет управлять новостями, проектами и другой информацией на сайте.
            </div>
        </div>
    </div>
</div>
</body>
</html>