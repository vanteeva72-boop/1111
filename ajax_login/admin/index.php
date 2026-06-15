<?php
require_once '../includes/db.php';

// Проверка авторизации и прав администратора
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /urst/login.php');
    exit();
}

// API для получения последних новостей (AJAX)
if (isset($_GET['get_recent_news']) && $_GET['get_recent_news'] == 1) {
    header('Content-Type: application/json');
    
    $stmt = $pdo->prepare("SELECT id, title, created_at FROM news ORDER BY created_at DESC LIMIT 4");
    $stmt->execute();
    $recentNewsAjax = $stmt->fetchAll();
    
    echo json_encode(['news' => $recentNewsAjax]);
    exit;
}

// API для получения количества непрочитанных сообщений (AJAX)
if (isset($_GET['get_unread_count']) && $_GET['get_unread_count'] == 1) {
    header('Content-Type: application/json');
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM messages WHERE is_read = 0");
    $unreadCount = (int)$stmt->fetchColumn();
    
    echo json_encode(['unread_count' => $unreadCount]);
    exit;
}

// API для получения количества новых элементов (AJAX)
if (isset($_GET['get_new_counts']) && $_GET['get_new_counts'] == 1) {
    header('Content-Type: application/json');
    
    $user_id = $_SESSION['user_id'];
    $result = [];

    $stmt = $pdo->prepare("SELECT section, last_visit FROM admin_visits WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $visits = [];
    while ($row = $stmt->fetch()) {
        $visits[$row['section']] = $row['last_visit'];
    }

    function getNewCount($pdo, $table, $date_field, $last_visit, $additional_condition = '') {
        if (!$last_visit) {
            $sql = "SELECT COUNT(*) FROM $table WHERE $date_field >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            if ($additional_condition) {
                $sql .= " AND $additional_condition";
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            return (int)$stmt->fetchColumn();
        }
        
        $sql = "SELECT COUNT(*) FROM $table WHERE $date_field > ?";
        if ($additional_condition) {
            $sql .= " AND $additional_condition";
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$last_visit]);
        return (int)$stmt->fetchColumn();
    }

    $result['news'] = getNewCount($pdo, 'news', 'created_at', $visits['news'] ?? null);
    $result['projects'] = getNewCount($pdo, 'projects', 'created_at', $visits['projects'] ?? null);
    $result['tenders'] = getNewCount($pdo, 'tenders', 'created_at', $visits['tenders'] ?? null);
    $result['users'] = getNewCount($pdo, 'users', 'created_at', $visits['users'] ?? null);
    $result['applications'] = getNewCount($pdo, 'applications', 'created_at', $visits['applications'] ?? null, "status = 'pending'");
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM messages WHERE is_read = 0");
    $result['messages'] = (int)$stmt->fetchColumn();

    echo json_encode($result);
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$admin = $stmt->fetch();

$stmt = $pdo->query("SELECT COUNT(*) as count FROM news");
$newsCount = $stmt->fetch()['count'];

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM news 
    WHERE created_at > COALESCE(
        (SELECT last_visit FROM admin_visits WHERE user_id = ? AND section = 'news'), 
        DATE_SUB(NOW(), INTERVAL 30 DAY)
    )
");
$stmt->execute([$user_id]);
$newNewsCount = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) as count FROM projects");
$projectsCount = $stmt->fetch()['count'];

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM projects 
    WHERE created_at > COALESCE(
        (SELECT last_visit FROM admin_visits WHERE user_id = ? AND section = 'projects'), 
        DATE_SUB(NOW(), INTERVAL 30 DAY)
    )
");
$stmt->execute([$user_id]);
$newProjectsCount = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) as count FROM tenders");
$tendersCount = $stmt->fetch()['count'];
$stmt = $pdo->query("SELECT COUNT(*) as count FROM tenders WHERE status = 'active'");
$activeTendersCount = $stmt->fetch()['count'];

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM tenders 
    WHERE created_at > COALESCE(
        (SELECT last_visit FROM admin_visits WHERE user_id = ? AND section = 'tenders'), 
        DATE_SUB(NOW(), INTERVAL 30 DAY)
    )
");
$stmt->execute([$user_id]);
$newTendersCount = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
$usersCount = $stmt->fetch()['count'];

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM users 
    WHERE created_at > COALESCE(
        (SELECT last_visit FROM admin_visits WHERE user_id = ? AND section = 'users'), 
        DATE_SUB(NOW(), INTERVAL 30 DAY)
    )
");
$stmt->execute([$user_id]);
$newUsersCount = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) as count FROM applications");
$applicationsCount = $stmt->fetch()['count'];

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM applications 
    WHERE created_at > COALESCE(
        (SELECT last_visit FROM admin_visits WHERE user_id = ? AND section = 'applications'), 
        DATE_SUB(NOW(), INTERVAL 30 DAY)
    ) AND status = 'pending'
");
$stmt->execute([$user_id]);
$newApplicationsCount = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) as count FROM messages");
$messagesCount = $stmt->fetch()['count'];
$stmt = $pdo->query("SELECT COUNT(*) as count FROM messages WHERE is_read = 0");
$unreadMessagesCount = $stmt->fetch()['count'];

$stmt = $pdo->prepare("SELECT * FROM news ORDER BY created_at DESC LIMIT 4");
$stmt->execute();
$recentNews = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
$stmt->execute();
$recentUsers = $stmt->fetchAll();

$displayName = $admin['username'];
$firstLetter = mb_strtoupper(mb_substr($displayName, 0, 1));

function getFormattedCount($count, $word1, $word2, $word5) {
    if ($count == 1) return $word1;
    elseif ($count >= 2 && $count <= 4) return $word2;
    else return $word5;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>АО УРСТ — Дашборд администратора</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Golos+Text:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Golos Text', 'Inter', system-ui, sans-serif;
            background: #f7f8fc;
            color: #0a0f1e;
        }
        
        .admin-header {
            background: #0a0f1e;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .stat-card {
            background: white;
            border: 1px solid #e4e8f0;
            border-radius: 16px;
            padding: 20px;
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
            text-decoration: none;
            display: block;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 48px rgba(10, 15, 30, 0.1);
        }
        
        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
        }
        
        .stat-number {
            font-family: 'Inter', sans-serif;
            font-weight: 800;
            font-size: 1.8rem;
            color: #0a0f1e;
            letter-spacing: -0.03em;
            line-height: 1;
        }
        
        .stat-title {
            font-size: 0.8rem;
            font-weight: 600;
            color: #0a0f1e;
            margin-top: 4px;
        }
        
        .new-badge {
            display: inline-block;
            background: #0066ff;
            color: white;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 0.65rem;
            font-weight: 600;
            margin-top: 6px;
        }
        
        .stat-link {
            font-size: 0.72rem;
            margin-top: 8px;
        }
        
        .info-block {
            background: white;
            border: 1px solid #e4e8f0;
            border-radius: 16px;
            padding: 20px;
        }
        
        .block-title {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 0.88rem;
            color: #0a0f1e;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        
        .block-link {
            font-size: 0.72rem;
            color: #0066ff;
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            text-decoration: none;
        }
        
        .block-link:hover {
            text-decoration: underline;
        }
        
        .news-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 0;
        }
        
        .news-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #0066ff;
            flex-shrink: 0;
        }
        
        .news-title {
            font-size: 0.85rem;
            color: #0a0f1e;
            flex: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .news-date {
            font-size: 0.72rem;
            color: #6b7896;
            flex-shrink: 0;
        }
        
        .user-avatar {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 0.78rem;
            flex-shrink: 0;
        }
        
        .user-name {
            font-size: 0.85rem;
            color: #0a0f1e;
            flex: 1;
        }
        
        .user-date {
            font-size: 0.72rem;
            color: #6b7896;
            flex-shrink: 0;
        }
        
        .quick-action-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 12px;
            font-size: 0.82rem;
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            transition: all 0.2s ease;
            cursor: pointer;
            text-decoration: none;
        }
        
        .quick-action-btn:hover {
            transform: translateY(-2px);
        }
        
        .quick-actions-block {
            background: white;
            border: 1px solid #e4e8f0;
            border-radius: 16px;
            padding: 20px;
        }
        
        .profile-trigger {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            border-radius: 12px;
            transition: all 0.2s;
            text-decoration: none;
        }
        
        .profile-trigger:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .profile-avatar {
            width: 32px;
            height: 32px;
            background: #f59e0b;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.9rem;
            font-family: 'Inter', sans-serif;
            font-weight: 800;
        }
        
        .notification-badge {
            position: relative;
        }
        
        .badge-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #ef4444;
            color: white;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 20px;
            min-width: 18px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .stat-card.unread-highlight {
            border-left: 4px solid #ef4444;
            background: linear-gradient(to right, #fff, #fef2f2);
        }
        
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(10, 15, 30, 0.6);
            backdrop-filter: blur(4px);
            z-index: 1000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        
        .modal-container {
            background: white;
            border-radius: 16px;
            width: 100%;
            max-width: 32rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            overflow: hidden;
        }
        
        .modal-header-bar {
            height: 4px;
            background: #0066ff;
        }
        
        .modal-body {
            padding: 1.75rem;
        }
        
        .modal-title {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 1rem;
            color: #0a0f1e;
        }
        
        .close-btn {
            padding: 0.375rem;
            border-radius: 9999px;
            background: transparent;
            border: none;
            cursor: pointer;
            transition: background 0.2s;
            color: #6b7896;
        }
        
        .close-btn:hover {
            background: #f7f8fc;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-label {
            display: block;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.5rem;
            color: #6b7896;
            font-family: 'Inter', sans-serif;
        }
        
        .field {
            width: 100%;
            padding: 0.75rem 1rem;
            background: #f7f8fc;
            border: 1.5px solid #e4e8f0;
            border-radius: 8px;
            font-family: "Golos Text", sans-serif;
            font-size: 0.9rem;
            color: #0a0f1e;
            outline: none;
            transition: border-color 0.2s, background 0.2s;
        }
        
        .field:focus {
            border-color: #0066ff;
            background: #fff;
        }
        
        .field.error {
            border-color: #ef4444 !important;
            background: #fef2f2 !important;
        }
        
        .field.success {
            border-color: #10b981 !important;
            background: #f0fdf4 !important;
        }
        
        .field-hint {
            display: block;
            font-size: 0.65rem;
            margin-top: 4px;
            transition: all 0.2s ease;
        }
        
        .field-hint.error {
            color: #ef4444;
        }
        
        .field-hint.success {
            color: #10b981;
        }
        
        .field-hint.default {
            color: #6b7896;
        }
        
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: #0066ff;
            color: #fff;
            font-family: "Inter", sans-serif;
            font-weight: 600;
            font-size: 0.8125rem;
            letter-spacing: 0.02em;
            padding: 0.6875rem 1.5rem;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: background 0.2s, transform 0.15s;
            width: 100%;
        }
        
        .btn-primary:hover:not(:disabled) {
            background: #0052cc;
            transform: translateY(-1px);
        }
        
        .btn-primary:disabled {
            background: #ccc;
            cursor: not-allowed;
            opacity: 0.6;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            margin-bottom: 1rem;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            margin-bottom: 1rem;
            border: 1px solid #f5c6cb;
        }
        
        .loading-spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.6s linear infinite;
            margin-right: 8px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .max-w-7xl { max-width: 80rem; margin: 0 auto; }
        .px-6 { padding-left: 1.5rem; padding-right: 1.5rem; }
        .px-4 { padding-left: 1rem; padding-right: 1rem; }
        .py-4 { padding-top: 1rem; padding-bottom: 1rem; }
        .py-8 { padding-top: 2rem; padding-bottom: 2rem; }
        .space-y-6 > :not([hidden]) ~ :not([hidden]) { margin-top: 1.5rem; }
        .space-y-4 > :not([hidden]) ~ :not([hidden]) { margin-top: 1rem; }
        .space-y-2\.5 > :not([hidden]) ~ :not([hidden]) { margin-top: 0.625rem; }
        .gap-2 { gap: 0.5rem; }
        .gap-3 { gap: 0.75rem; }
        .gap-4 { gap: 1rem; }
        .grid { display: grid; }
        .grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .flex { display: flex; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .flex-wrap { flex-wrap: wrap; }
        .mb-3 { margin-bottom: 0.75rem; }
        .mb-4 { margin-bottom: 1rem; }
        .mb-6 { margin-bottom: 1.5rem; }
        .ml-auto { margin-left: auto; }
        .text-left { text-align: left; }
        .w-full { width: 100%; }
        
        @media (min-width: 768px) {
            .md\:grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .md\:grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .md\:block { display: block; }
        }
        
        @media (min-width: 1024px) {
            .lg\:grid-cols-5 { grid-template-columns: repeat(5, minmax(0, 1fr)); }
            .lg\:grid-cols-6 { grid-template-columns: repeat(6, minmax(0, 1fr)); }
        }
    </style>
</head>
<body>

<div class="admin-header">
    <div class="px-6 py-4">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
            <div>
                <div style="font-family: Inter, sans-serif; font-weight: 800; font-size: 1.1rem; color: #fff; letter-spacing: -0.02em;">Дашборд АО УРСТ</div>
                <div style="font-size: 0.78rem; color: rgba(255, 255, 255, 0.4); margin-top: 2px;">Главный администратор</div>
            </div>
            <div class="flex items-center gap-2">
                <a href="/urst/admin/profile.php" class="profile-trigger">
                    <div class="profile-avatar"><?= $firstLetter ?></div>
                    <div class="text-left hidden md:block">
                        <div style="color: #fff; font-size: 0.82rem; font-weight: 600;"><?= htmlspecialchars($displayName) ?></div>
                        <div style="font-size: 0.68rem; color: #f59e0b;">Личный кабинет →</div>
                    </div>
                </a>
                <a href="/urst/logout.php" class="p-2 rounded-xl hover:bg-white/10 transition-all" title="Выйти" style="color: rgba(255, 255, 255, 0.5);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" x2="9" y1="12" y2="12"></line>
                    </svg>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 py-8 space-y-6">

    <!-- Карточки статистики -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        
        <a href="/urst/news.php" class="stat-card" data-section="news" data-public="1">
            <div class="stat-icon" style="background: rgba(0, 102, 255, 0.094);">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0066ff" stroke-width="2">
                    <path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"></path>
                    <path d="M18 14h-8"></path>
                    <path d="M15 18h-5"></path>
                    <path d="M10 6h8v4h-8V6Z"></path>
                </svg>
            </div>
            <div class="stat-number"><?= $newsCount ?></div>
            <div class="stat-title">Новости</div>
            <?php if ($newNewsCount > 0): ?>
                <div class="new-badge" id="badge-news">+<?= $newNewsCount ?> <?= getFormattedCount($newNewsCount, 'Новость', 'Новости', 'Новостей') ?></div>
            <?php endif; ?>
            <div class="stat-link" style="color: #0066ff;">Перейти →</div>
        </a>

        <a href="/urst/projects.php" class="stat-card" data-section="projects" data-public="1">
            <div class="stat-icon" style="background: rgba(139, 92, 246, 0.094);">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#8b5cf6" stroke-width="2">
                    <path d="M10 10V5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v5"></path>
                    <path d="M14 6a6 6 0 0 1 6 6v3"></path>
                    <path d="M4 15v-3a6 6 0 0 1 6-6"></path>
                    <rect x="2" y="15" width="20" height="4" rx="1"></rect>
                </svg>
            </div>
            <div class="stat-number"><?= $projectsCount ?></div>
            <div class="stat-title">Проекты</div>
            <?php if ($newProjectsCount > 0): ?>
                <div class="new-badge" id="badge-projects">+<?= $newProjectsCount ?> <?= getFormattedCount($newProjectsCount, 'Проект', 'Проекта', 'Проектов') ?></div>
            <?php endif; ?>
            <div class="stat-link" style="color: #8b5cf6;">Перейти →</div>
        </a>

        <a href="/urst/tenders.php" class="stat-card" data-section="tenders" data-public="1">
            <div class="stat-icon" style="background: rgba(245, 158, 11, 0.094);">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2">
                    <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path>
                    <path d="M14 2v4a2 2 0 0 0 2 2h4"></path>
                    <path d="M10 9H8"></path>
                    <path d="M16 13H8"></path>
                    <path d="M16 17H8"></path>
                </svg>
            </div>
            <div class="stat-number"><?= $tendersCount ?></div>
            <div class="stat-title">Тендеры</div>
            <?php if ($newTendersCount > 0): ?>
                <div class="new-badge" id="badge-tenders">+<?= $newTendersCount ?> <?= getFormattedCount($newTendersCount, 'Тендер', 'Тендера', 'Тендеров') ?></div>
            <?php endif; ?>
            <div class="stat-link" style="color: #f59e0b;">Перейти →</div>
        </a>

        <a href="/urst/admin/users.php" class="stat-card" data-section="users">
            <div class="stat-icon" style="background: rgba(16, 185, 129, 0.094);">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
            </div>
            <div class="stat-number"><?= $usersCount ?></div>
            <div class="stat-title">Пользователи</div>
            <?php if ($newUsersCount > 0): ?>
                <div class="new-badge" id="badge-users">+<?= $newUsersCount ?> <?= getFormattedCount($newUsersCount, 'Пользователь', 'Пользователя', 'Пользователей') ?></div>
            <?php endif; ?>
            <div class="stat-link" style="color: #10b981;">Управление →</div>
        </a>

        <a href="/urst/admin/applications.php" class="stat-card" data-section="applications">
            <div class="stat-icon" style="background: rgba(239, 68, 68, 0.094);">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2">
                    <rect width="8" height="4" x="8" y="2" rx="1" ry="1"></rect>
                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                    <path d="M12 11h4"></path>
                    <path d="M12 16h4"></path>
                    <path d="M8 11h.01"></path>
                    <path d="M8 16h.01"></path>
                </svg>
            </div>
            <div class="stat-number"><?= $applicationsCount ?></div>
            <div class="stat-title">Заявки</div>
            <?php if ($newApplicationsCount > 0): ?>
                <div class="new-badge" id="badge-applications">+<?= $newApplicationsCount ?> <?= getFormattedCount($newApplicationsCount, 'Заявка', 'Заявки', 'Заявок') ?></div>
            <?php endif; ?>
            <div class="stat-link" style="color: #ef4444;">Перейти →</div>
        </a>

        <a href="/urst/admin/messages.php" class="stat-card <?= $unreadMessagesCount > 0 ? 'unread-highlight' : '' ?>" id="messagesStatCard" data-section="messages">
            <div class="stat-icon notification-badge" style="background: rgba(99, 102, 241, 0.094);">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2">
                    <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                </svg>
                <?php if ($unreadMessagesCount > 0): ?>
                    <span class="badge-count" id="unreadMessagesBadge"><?= $unreadMessagesCount ?></span>
                <?php endif; ?>
            </div>
            <div class="stat-number"><?= $messagesCount ?></div>
            <div class="stat-title">Сообщения</div>
            <?php if ($unreadMessagesCount > 0): ?>
                <div class="new-badge" style="background: #ef4444;">+<?= $unreadMessagesCount ?> непрочитанных</div>
            <?php endif; ?>
            <div class="stat-link" style="color: #6366f1;">Перейти →</div>
        </a>
    </div>

    <!-- Блоки с последними новостями и пользователями -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        
        <div class="info-block" id="recentNewsBlock">
            <div class="flex items-center justify-between mb-3">
                <div class="block-title">Последние новости</div>
                <a href="/urst/news.php" class="block-link">Все →</a>
            </div>
            <div class="space-y-2.5" id="recentNewsList">
                <?php if (empty($recentNews)): ?>
                    <div class="news-item">
                        <div class="news-dot"></div>
                        <span class="news-title" style="color: #6b7896;">Нет новостей</span>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentNews as $news): ?>
                    <div class="news-item">
                        <div class="news-dot"></div>
                        <span class="news-title"><?= htmlspecialchars(mb_substr($news['title'], 0, 50)) ?></span>
                        <span class="news-date"><?= date('d.m.Y', strtotime($news['created_at'])) ?></span>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="info-block">
            <div class="flex items-center justify-between mb-3">
                <div class="block-title">Последние пользователи</div>
                <a href="/urst/admin/users.php" class="block-link">Все →</a>
            </div>
            <div class="space-y-2.5">
                <?php if (empty($recentUsers)): ?>
                    <div class="flex items-center gap-3">
                        <div class="user-avatar" style="background: rgba(107, 114, 128, 0.094); color: #6b7280;">—</div>
                        <span class="user-name" style="color: #6b7896;">Нет пользователей</span>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentUsers as $user): ?>
                    <?php 
                        $userLetter = mb_strtoupper(mb_substr($user['username'], 0, 1));
                        $roleColor = $user['role'] === 'admin' ? '#f59e0b' : ($user['role'] === 'manager' ? '#8b5cf6' : '#10b981');
                    ?>
                    <div class="flex items-center gap-3">
                        <div class="user-avatar" style="background: <?= $roleColor ?>10; color: <?= $roleColor ?>;"><?= $userLetter ?></div>
                        <span class="user-name"><?= htmlspecialchars($user['username']) ?></span>
                        <span class="user-date"><?= date('d.m.Y', strtotime($user['created_at'])) ?></span>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Быстрые действия -->
    <div class="quick-actions-block">
        <div class="block-title mb-4">Быстрые действия</div>
        <div class="flex flex-wrap gap-3">
            <button onclick="openAddNewsModal()" class="quick-action-btn" style="background: rgba(0, 102, 255, 0.063); border: 1.5px solid rgba(0, 102, 255, 0.19); color: #0066ff; cursor: pointer;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"></path>
                    <path d="M18 14h-8"></path>
                    <path d="M15 18h-5"></path>
                    <path d="M10 6h8v4h-8V6Z"></path>
                </svg>
                Добавить новость
            </button>
            <button onclick="openAddProjectModal()" class="quick-action-btn" style="background: rgba(139, 92, 246, 0.063); border: 1.5px solid rgba(139, 92, 246, 0.19); color: #8b5cf6; cursor: pointer;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M10 10V5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v5"></path>
                    <path d="M14 6a6 6 0 0 1 6 6v3"></path>
                    <path d="M4 15v-3a6 6 0 0 1 6-6"></path>
                    <rect x="2" y="15" width="20" height="4" rx="1"></rect>
                </svg>
                Добавить проект
            </button>
            <button onclick="openAddTenderModal()" class="quick-action-btn" style="background: rgba(245, 158, 11, 0.063); border: 1.5px solid rgba(245, 158, 11, 0.19); color: #f59e0b; cursor: pointer;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path>
                    <path d="M14 2v4a2 2 0 0 0 2 2h4"></path>
                    <path d="M10 9H8"></path>
                    <path d="M16 13H8"></path>
                    <path d="M16 17H8"></path>
                </svg>
                Добавить тендер
            </button>
            <button onclick="openAddUserModal()" class="quick-action-btn" style="background: rgba(16, 185, 129, 0.063); border: 1.5px solid rgba(16, 185, 129, 0.19); color: #10b981; cursor: pointer;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <line x1="19" x2="19" y1="8" y2="14"></line>
                    <line x1="22" x2="16" y1="11" y2="11"></line>
                </svg>
                Добавить пользователя
            </button>
            <button onclick="openAddDocumentModal()" class="quick-action-btn" style="background: rgba(0, 102, 255, 0.063); border: 1.5px solid rgba(0, 102, 255, 0.19); color: #0066ff; cursor: pointer;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path>
                    <path d="M14 2v4a2 2 0 0 0 2 2h4"></path>
                    <path d="M9 15h6"></path>
                    <path d="M12 18v-6"></path>
                </svg>
                Добавить документ
            </button>
            <a href="/urst/admin/applications.php" class="quick-action-btn" style="background: rgba(239, 68, 68, 0.063); border: 1.5px solid rgba(239, 68, 68, 0.19); color: #ef4444; text-decoration: none;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect width="8" height="4" x="8" y="2" rx="1" ry="1"></rect>
                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                    <path d="M12 11h4"></path>
                    <path d="M12 16h4"></path>
                    <path d="M8 11h.01"></path>
                    <path d="M8 16h.01"></path>
                </svg>
                Заявки на тендеры
            </a>
            <a href="/urst/admin/messages.php" class="quick-action-btn" style="background: rgba(99, 102, 241, 0.063); border: 1.5px solid rgba(99, 102, 241, 0.19); color: #6366f1; text-decoration: none;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                </svg>
                Входящие сообщения
            </a>
            <a href="/urst/admin/settings.php" class="quick-action-btn" style="background: rgba(107, 114, 128, 0.063); border: 1.5px solid rgba(107, 114, 128, 0.19); color: #6b7280; text-decoration: none;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                </svg>
                Настройки
            </a>
        </div>
    </div>
</div>

<!-- Модальное окно добавления новости -->
<div id="addNewsModal" class="modal-overlay" style="display: none;">
    <div class="modal-container" style="max-width: 32rem;">
        <div class="modal-header-bar" style="background: #0066ff; height: 4px;"></div>
        <div class="modal-body" style="padding: 1.75rem;">
            <div class="flex items-center justify-between mb-6">
                <h2 class="modal-title">Новая новость</h2>
                <button class="close-btn" onclick="closeAddNewsModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
            <div id="addNewsMessage"></div>
            <form id="addNewsForm" class="space-y-4">
                <div class="form-group">
                    <label class="form-label">Категория</label>
                    <select name="category" id="news_category" class="field">
                        <option value="company">Компания</option>
                        <option value="projects">Проекты</option>
                        <option value="tenders">Тендеры</option>
                        <option value="events">События</option>
                    </select>
                    <div class="field-hint">Выберите категорию новости</div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Заголовок *</label>
                    <input type="text" name="title" id="news_title" class="field" placeholder="Введите заголовок новости" required>
                    <div class="field-hint" id="title_hint_news">Минимум 5 символов</div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Краткий текст</label>
                    <textarea name="short_text" id="news_short_text" class="field" rows="3" placeholder="Краткое описание новости (будет отображаться в карточке)"></textarea>
                    <div class="field-hint">Краткое описание, до 200 символов</div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Полный текст *</label>
                    <textarea name="full_text" id="news_full_text" class="field" rows="5" placeholder="Введите полный текст новости..." required></textarea>
                    <div class="field-hint" id="full_text_hint">Минимум 20 символов</div>
                </div>
                
                <input type="hidden" name="is_published" value="1">
                
                <button type="submit" class="btn-primary" id="submitNewsBtn" disabled>
                    Опубликовать новость
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11z"></path>
                        <path d="m21.854 2.147-10.94 10.939"></path>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Модальное окно добавления пользователя -->
<div id="addUserModal" class="modal-overlay" style="display: none;">
    <div class="modal-container">
        <div class="modal-header-bar" style="background: #10b981;"></div>
        <div class="modal-body">
            <div class="flex items-center justify-between mb-6">
                <h2 class="modal-title">Добавление пользователя</h2>
                <button class="close-btn" onclick="closeAddUserModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
            <div id="addModalMessage"></div>
            <form id="addUserForm" class="space-y-4">
                <div class="form-group">
                    <label class="form-label">ФИО *</label>
                    <input type="text" name="fullname" id="add_fullname" class="field" placeholder="Иванов Иван Иванович" required>
                    <div class="field-hint" id="fullname_hint">Минимум 2 слова, только буквы</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" id="add_email" class="field" placeholder="user@example.ru" required>
                    <div class="field-hint" id="email_hint">Введите действующий email</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Телефон</label>
                    <input type="tel" name="phone" id="add_phone" class="field" placeholder="+7 (___) ___-__-__">
                    <div class="field-hint" id="phone_hint">Необязательно, формат: +7 (XXX) XXX-XX-XX</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Компания</label>
                    <input type="text" name="company" id="add_company" class="field" placeholder="Название компании">
                    <div class="field-hint" id="company_hint">Необязательное поле</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Пароль *</label>
                    <div class="password-wrapper" style="position: relative;">
                        <input type="password" name="password" id="add_password" class="field" placeholder="Минимум 6 символов" required style="padding-right: 40px;">
                        <button type="button" class="password-toggle" data-target="add_password" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #6b7896; padding: 4px;">
                            <svg class="eye-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                    <div class="field-hint" id="password_hint">Минимум 6 символов</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Роль *</label>
                    <select name="role" id="add_role" class="field" required>
                        <option value="user">Пользователь</option>
                        <option value="manager">Менеджер</option>
                        <option value="admin">Администратор</option>
                    </select>
                    <div class="field-hint" id="role_hint">Выберите роль пользователя</div>
                </div>
                <button type="submit" class="btn-primary" id="submitUserBtn" disabled>Добавить пользователя</button>
            </form>
        </div>
    </div>
</div>

<!-- Модальное окно добавления тендера -->
<div id="addTenderModal" class="modal-overlay" style="display: none;">
    <div class="modal-container" style="max-width: 32rem;">
        <div class="modal-header-bar" style="background: #f59e0b;"></div>
        <div class="modal-body">
            <div class="flex items-center justify-between mb-6">
                <h2 class="modal-title">Новый тендер</h2>
                <button class="close-btn" onclick="closeAddTenderModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
            <div id="addTenderMessage"></div>
            <form id="addTenderForm" class="space-y-4" enctype="multipart/form-data">
                <div class="form-group">
                    <label class="form-label">Наименование тендера *</label>
                    <input type="text" name="title" id="tender_title" class="field" required>
                    <div class="field-hint" id="title_hint">Минимум 5 символов</div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="form-group">
                        <label class="form-label">Тип тендера *</label>
                        <select name="type" id="tender_type" class="field" required>
                            <option value="Открытый конкурс">Открытый конкурс</option>
                            <option value="Закрытый конкурс">Закрытый конкурс</option>
                            <option value="Запрос котировок">Запрос котировок</option>
                            <option value="Запрос предложений">Запрос предложений</option>
                            <option value="Электронный аукцион">Электронный аукцион</option>
                        </select>
                        <div class="field-hint" id="type_hint">Выберите тип тендера</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Статус</label>
                        <select name="status" id="tender_status" class="field">
                            <option value="active">Активный</option>
                            <option value="completed">Завершён</option>
                        </select>
                        <div class="field-hint" id="status_hint">Статус тендера</div>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="form-group">
                        <label class="form-label">Дата начала *</label>
                        <input type="date" name="start_date" id="tender_start_date" class="field" required>
                        <div class="field-hint" id="start_date_hint">Выберите дату начала</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Дата окончания</label>
                        <input type="date" name="end_date" id="tender_end_date" class="field">
                        <div class="field-hint" id="end_date_hint">Необязательно</div>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Сумма (₽) *</label>
                    <input type="text" name="amount" id="tender_amount" class="field" placeholder="5 000 000" required>
                    <div class="field-hint" id="amount_hint">Сумма должна быть больше 0</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Описание тендера</label>
                    <textarea name="description" id="tender_description" class="field" rows="3"></textarea>
                    <div class="field-hint" id="description_hint">Необязательное поле</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Пакет документов *</label>
                    <input type="file" name="tender_file" id="tender_file" class="field" accept=".pdf,.doc,.docx,.zip,.rar" required>
                    <div class="field-hint" id="file_hint">Выберите файл (обязательно)</div>
                </div>
                <button type="submit" class="btn-primary" id="submitTenderBtn" disabled>Создать тендер</button>
            </form>
        </div>
    </div>
</div>

<!-- Модальное окно добавления документа -->
<div id="addDocumentModal" class="modal-overlay" style="display: none;">
    <div class="modal-container">
        <div class="modal-header-bar" style="background: #0066ff;"></div>
        <div class="modal-body">
            <div class="flex items-center justify-between mb-6">
                <h2 class="modal-title">Добавить документ</h2>
                <button class="close-btn" onclick="closeAddDocumentModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
            <div id="addDocumentMessage"></div>
            <form id="addDocumentForm" class="space-y-4" enctype="multipart/form-data">
                <div class="form-group">
                    <label class="form-label">Раздел документации *</label>
                    <select name="category" id="docCategory" class="field" required>
                        <option value="">Выберите раздел</option>
                        <option value="Подрядным организациям">Подрядным организациям</option>
                        <option value="Прайс-лист на услуги техники с экипажем и оборудования">Прайс-лист на услуги техники с экипажем и оборудования</option>
                        <option value="Сертификаты соответствия ИСМ">Сертификаты соответствия ИСМ</option>
                        <option value="Положение об обработке и защите персональных данных работников">Положение об обработке и защите персональных данных работников</option>
                        <option value="Охрана труда">Охрана труда</option>
                    </select>
                    <div class="field-hint" id="category_hint">Выберите существующий раздел</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Наименование документа *</label>
                    <input type="text" name="title" id="docTitle" class="field" placeholder="Название документа" required>
                    <div class="field-hint" id="title_hint_doc">Введите название документа</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Файл *</label>
                    <input type="file" name="document_file" id="documentFile" class="field" accept=".pdf,.doc,.docx" required>
                    <div class="field-hint" id="file_hint_doc">Выберите файл (обязательно)</div>
                </div>
                <button type="submit" class="btn-primary" id="submitDocBtn" disabled>Добавить документ</button>
            </form>
        </div>
    </div>
</div>

<!-- Модальное окно добавления проекта -->
<div id="addProjectModal" class="modal-overlay" style="display: none;">
    <div class="modal-container" style="max-width: 32rem;">
        <div class="modal-header-bar" style="background: #8b5cf6; height: 4px;"></div>
        <div class="modal-body" style="padding: 1.75rem;">
            <div class="flex items-center justify-between mb-6">
                <h2 class="modal-title">Новый проект</h2>
                <button class="close-btn" onclick="closeAddProjectModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
            <div id="addProjectMessage"></div>
            <form id="addProjectForm" class="space-y-4" enctype="multipart/form-data">
                
                <div class="form-group">
                    <label class="form-label">Категория</label>
                    <div class="flex gap-2 mb-2">
                        <button type="button" id="existingCategoryBtn" class="category-tab-btn active" style="padding: 6px 16px; border-radius: 8px; font-size: 0.75rem; font-weight: 600; background: #0a0f1e; color: #fff; font-family: 'Inter', sans-serif;">Существующая</button>
                        <button type="button" id="newCategoryBtn" class="category-tab-btn inactive" style="padding: 6px 16px; border-radius: 8px; font-size: 0.75rem; font-weight: 600; background: #f7f8fc; color: #6b7896; border: 1px solid #e4e8f0; font-family: 'Inter', sans-serif;">Новая категория</button>
                    </div>
                    
                    <div id="existingCategoryBlock">
                        <select name="category" id="project_category" class="field">
                            <option value="pgs">ПГС</option>
                            <option value="metro">Метро и тоннели</option>
                            <option value="road">Дорожное строительство</option>
                            <option value="infrastructure">Инженерная инфраструктура</option>
                        </select>
                        <div class="field-hint">Выберите категорию проекта</div>
                    </div>
                    
                    <div id="newCategoryBlock" style="display: none;">
                        <input type="text" name="new_category" id="project_new_category" class="field" placeholder="Например: Жилые комплексы">
                        <div class="field-hint" id="new_category_hint">Введите название новой категории</div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Наименование проекта *</label>
                    <input type="text" name="title" id="project_title" class="field" placeholder="Название объекта" required>
                    <div class="field-hint" id="title_hint_project">Минимум 5 символов</div>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div class="form-group">
                        <label class="form-label">Год окончания</label>
                        <input type="number" name="year" id="project_year" class="field" placeholder="2026 (необязательно)">
                        <div class="field-hint">Необязательное поле</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Статус</label>
                        <select name="status" id="project_status" class="field">
                            <option value="completed">Сдан</option>
                            <option value="in_progress">В процессе</option>
                        </select>
                        <div class="field-hint">Выберите статус проекта</div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Описание проекта *</label>
                    <textarea name="description" id="project_description" class="field" rows="4" placeholder="Краткое описание проекта..." required></textarea>
                    <div class="field-hint" id="description_hint_project">Минимум 20 символов</div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Размер / Масштаб</label>
                    <input type="text" name="size" id="project_size" class="field" placeholder="Например: 25 000 м²">
                    <div class="field-hint">Необязательное поле</div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Фото для баннера</label>
                    <div id="projectFileDropZone" class="file-drop-zone" style="border: 2px dashed #cbd5e1; border-radius: 12px; padding: 20px; text-align: center; cursor: pointer; background: #fafbfc;">
                        <input type="file" name="project_image" id="project_image" accept="image/jpeg,image/png,image/jpg" style="display: none;">
                        <div id="projectFileUploadPlaceholder">
                            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#6b7896" stroke-width="1.5">
                                <rect width="18" height="18" x="3" y="3" rx="2" ry="2"></rect>
                                <circle cx="9" cy="9" r="2"></circle>
                                <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"></path>
                            </svg>
                            <p style="margin-top: 8px; font-size: 0.85rem; color: #6b7896;">
                                <strong style="color: #8b5cf6;">Нажмите для выбора</strong> или перетащите файл<br>
                                <span style="font-size: 0.7rem;">JPG, PNG (макс. 5 МБ)</span>
                            </p>
                        </div>
                        <div id="projectFileSelectedInfo" style="display: none; text-align: left; background: #e8f5e9; border-radius: 8px; padding: 12px;">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2">
                                        <path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path>
                                        <polyline points="13 2 13 9 20 9"></polyline>
                                    </svg>
                                    <div>
                                        <div id="projectSelectedFileName" style="font-weight: 600; font-size: 0.85rem; color: #0a0f1e;"></div>
                                        <div id="projectSelectedFileSize" style="font-size: 0.7rem; color: #6b7896;"></div>
                                    </div>
                                </div>
                                <button type="button" id="clearProjectFileBtn" style="background: none; border: none; cursor: pointer; color: #ef4444; padding: 4px;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <line x1="18" y1="6" x2="6" y2="18"></line>
                                        <line x1="6" y1="6" x2="18" y2="18"></line>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div id="projectFileError" style="display: none; margin-top: 8px; font-size: 0.7rem; color: #ef4444;"></div>
                    <div class="field-hint">Необязательное поле. Рекомендуемый размер: 800x600px</div>
                </div>
                
                <input type="hidden" name="is_active" value="1">
                
                <button type="submit" class="btn-primary" id="submitProjectBtn" style="background: #8b5cf6;" disabled>
                    Опубликовать проект
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11z"></path>
                        <path d="m21.854 2.147-10.94 10.939"></path>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    // ========== ДИНАМИЧЕСКАЯ ВАЛИДАЦИЯ ФОРМЫ НОВОСТИ ==========
    
    function validateNewsTitle() {
        const field = document.getElementById('news_title');
        const hint = document.getElementById('title_hint_news');
        const value = field.value.trim();
        const submitBtn = document.getElementById('submitNewsBtn');
        const fullText = document.getElementById('news_full_text').value.trim();
        
        if (value.length === 0) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Пожалуйста, укажите заголовок';
            hint.className = 'field-hint error';
            if (submitBtn) submitBtn.disabled = true;
            return false;
        } else if (value.length < 5) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Заголовок должен содержать минимум 5 символов';
            hint.className = 'field-hint error';
            if (submitBtn) submitBtn.disabled = true;
            return false;
        } else {
            field.classList.remove('error');
            field.classList.add('success');
            hint.innerHTML = '✓ Заголовок заполнен корректно';
            hint.className = 'field-hint success';
            if (fullText.length >= 20 && submitBtn) {
                submitBtn.disabled = false;
            }
            return true;
        }
    }
    
    function validateNewsFullText() {
        const field = document.getElementById('news_full_text');
        const hint = document.getElementById('full_text_hint');
        const value = field.value.trim();
        const submitBtn = document.getElementById('submitNewsBtn');
        const title = document.getElementById('news_title').value.trim();
        
        if (value.length === 0) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Пожалуйста, введите текст новости';
            hint.className = 'field-hint error';
            if (submitBtn) submitBtn.disabled = true;
            return false;
        } else if (value.length < 20) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Текст должен содержать минимум 20 символов';
            hint.className = 'field-hint error';
            if (submitBtn) submitBtn.disabled = true;
            return false;
        } else {
            field.classList.remove('error');
            field.classList.add('success');
            hint.innerHTML = '✓ Текст новости заполнен';
            hint.className = 'field-hint success';
            if (title.length >= 5 && submitBtn) {
                submitBtn.disabled = false;
            }
            return true;
        }
    }
    
    function validateAllNewsFields() {
        const isTitleValid = validateNewsTitle();
        const isFullTextValid = validateNewsFullText();
        return isTitleValid && isFullTextValid;
    }
    
    // ========== ФУНКЦИИ ДЛЯ МОДАЛЬНОГО ОКНА НОВОСТЕЙ ==========
    
    function openAddNewsModal() {
        document.getElementById('addNewsModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
        document.getElementById('news_title').value = '';
        document.getElementById('news_short_text').value = '';
        document.getElementById('news_full_text').value = '';
        document.getElementById('news_category').value = 'company';
        document.getElementById('addNewsMessage').innerHTML = '';
        
        const submitBtn = document.getElementById('submitNewsBtn');
        if (submitBtn) submitBtn.disabled = true;
        
        const titleHint = document.getElementById('title_hint_news');
        const fullTextHint = document.getElementById('full_text_hint');
        if (titleHint) {
            titleHint.innerHTML = 'Минимум 5 символов';
            titleHint.className = 'field-hint default';
        }
        if (fullTextHint) {
            fullTextHint.innerHTML = 'Минимум 20 символов';
            fullTextHint.className = 'field-hint default';
        }
    }
    
    function closeAddNewsModal() {
        document.getElementById('addNewsModal').style.display = 'none';
        document.body.style.overflow = '';
    }
    
    // ========== ФУНКЦИИ ДЛЯ МОДАЛЬНОГО ОКНА ПОЛЬЗОВАТЕЛЯ ==========
    
    function openAddUserModal() {
        document.getElementById('add_fullname').value = '';
        document.getElementById('add_email').value = '';
        document.getElementById('add_phone').value = '';
        document.getElementById('add_company').value = '';
        document.getElementById('add_password').value = '';
        document.getElementById('add_role').value = 'user';
        document.getElementById('addModalMessage').innerHTML = '';
        document.getElementById('addUserModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function closeAddUserModal() {
        document.getElementById('addUserModal').style.display = 'none';
        document.body.style.overflow = '';
    }
    
    // ========== ФУНКЦИИ ДЛЯ МОДАЛЬНОГО ОКНА ТЕНДЕРА ==========
    
    function openAddTenderModal() {
        document.getElementById('tender_title').value = '';
        document.getElementById('tender_type').value = 'Открытый конкурс';
        document.getElementById('tender_status').value = 'active';
        document.getElementById('tender_start_date').value = '';
        document.getElementById('tender_end_date').value = '';
        document.getElementById('tender_amount').value = '';
        document.getElementById('tender_description').value = '';
        document.getElementById('addTenderMessage').innerHTML = '';
        document.getElementById('addTenderModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function closeAddTenderModal() {
        document.getElementById('addTenderModal').style.display = 'none';
        document.body.style.overflow = '';
    }
    
    // ========== ФУНКЦИИ ДЛЯ МОДАЛЬНОГО ОКНА ДОКУМЕНТА ==========
    
    function openAddDocumentModal() {
        document.getElementById('docTitle').value = '';
        document.getElementById('docCategory').value = '';
        document.getElementById('addDocumentMessage').innerHTML = '';
        document.getElementById('addDocumentModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function closeAddDocumentModal() {
        document.getElementById('addDocumentModal').style.display = 'none';
        document.body.style.overflow = '';
    }
    
    // ========== МОДАЛЬНОЕ ОКНО ДЛЯ ПРОЕКТА ==========
    
    let selectedProjectFile = null;
    let isNewCategory = false;
    
    function openAddProjectModal() {
        document.getElementById('addProjectModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
        document.getElementById('project_title').value = '';
        document.getElementById('project_year').value = '';
        document.getElementById('project_status').value = 'completed';
        document.getElementById('project_description').value = '';
        document.getElementById('project_size').value = '';
        document.getElementById('project_category').value = 'pgs';
        document.getElementById('project_new_category').value = '';
        document.getElementById('addProjectMessage').innerHTML = '';
        clearSelectedProjectFile();
        
        isNewCategory = false;
        document.getElementById('existingCategoryBlock').style.display = 'block';
        document.getElementById('newCategoryBlock').style.display = 'none';
        document.getElementById('existingCategoryBtn').style.background = '#0a0f1e';
        document.getElementById('existingCategoryBtn').style.color = '#fff';
        document.getElementById('newCategoryBtn').style.background = '#f7f8fc';
        document.getElementById('newCategoryBtn').style.color = '#6b7896';
        document.getElementById('newCategoryBtn').style.border = '1px solid #e4e8f0';
        
        document.getElementById('project_title').classList.remove('error', 'success');
        document.getElementById('project_description').classList.remove('error', 'success');
        
        const titleHint = document.getElementById('title_hint_project');
        const descHint = document.getElementById('description_hint_project');
        if (titleHint) {
            titleHint.innerHTML = 'Минимум 5 символов';
            titleHint.className = 'field-hint default';
        }
        if (descHint) {
            descHint.innerHTML = 'Минимум 20 символов';
            descHint.className = 'field-hint default';
        }
        
        const submitBtn = document.getElementById('submitProjectBtn');
        if (submitBtn) submitBtn.disabled = true;
    }
    
    function closeAddProjectModal() {
        document.getElementById('addProjectModal').style.display = 'none';
        document.body.style.overflow = '';
        clearSelectedProjectFile();
    }
    
    document.getElementById('existingCategoryBtn')?.addEventListener('click', function() {
        isNewCategory = false;
        document.getElementById('existingCategoryBlock').style.display = 'block';
        document.getElementById('newCategoryBlock').style.display = 'none';
        this.style.background = '#0a0f1e';
        this.style.color = '#fff';
        document.getElementById('newCategoryBtn').style.background = '#f7f8fc';
        document.getElementById('newCategoryBtn').style.color = '#6b7896';
        document.getElementById('newCategoryBtn').style.border = '1px solid #e4e8f0';
        validateAllProjectFields();
    });
    
    document.getElementById('newCategoryBtn')?.addEventListener('click', function() {
        isNewCategory = true;
        document.getElementById('existingCategoryBlock').style.display = 'none';
        document.getElementById('newCategoryBlock').style.display = 'block';
        this.style.background = '#0a0f1e';
        this.style.color = '#fff';
        this.style.border = 'none';
        document.getElementById('existingCategoryBtn').style.background = '#f7f8fc';
        document.getElementById('existingCategoryBtn').style.color = '#6b7896';
        document.getElementById('existingCategoryBtn').style.border = '1px solid #e4e8f0';
        validateAllProjectFields();
    });
    
    function validateProjectTitle() {
        const field = document.getElementById('project_title');
        const hint = document.getElementById('title_hint_project');
        const value = field.value.trim();
        const submitBtn = document.getElementById('submitProjectBtn');
        const description = document.getElementById('project_description').value.trim();
        
        if (value.length === 0) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Пожалуйста, укажите наименование проекта';
            hint.className = 'field-hint error';
            if (submitBtn) submitBtn.disabled = true;
            return false;
        } else if (value.length < 5) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Название должно содержать минимум 5 символов';
            hint.className = 'field-hint error';
            if (submitBtn) submitBtn.disabled = true;
            return false;
        } else {
            field.classList.remove('error');
            field.classList.add('success');
            hint.innerHTML = '✓ Название заполнено корректно';
            hint.className = 'field-hint success';
            if (description.length >= 20 && submitBtn) {
                submitBtn.disabled = false;
            }
            return true;
        }
    }
    
    function validateProjectDescription() {
        const field = document.getElementById('project_description');
        const hint = document.getElementById('description_hint_project');
        const value = field.value.trim();
        const submitBtn = document.getElementById('submitProjectBtn');
        const title = document.getElementById('project_title').value.trim();
        
        if (value.length === 0) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Пожалуйста, введите описание проекта';
            hint.className = 'field-hint error';
            if (submitBtn) submitBtn.disabled = true;
            return false;
        } else if (value.length < 20) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Описание должно содержать минимум 20 символов';
            hint.className = 'field-hint error';
            if (submitBtn) submitBtn.disabled = true;
            return false;
        } else {
            field.classList.remove('error');
            field.classList.add('success');
            hint.innerHTML = '✓ Описание заполнено корректно';
            hint.className = 'field-hint success';
            if (title.length >= 5 && submitBtn) {
                submitBtn.disabled = false;
            }
            return true;
        }
    }
    
    function validateNewCategory() {
        if (!isNewCategory) return true;
        
        const field = document.getElementById('project_new_category');
        const hint = document.getElementById('new_category_hint');
        const value = field.value.trim();
        
        if (value.length === 0) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Введите название новой категории';
            hint.className = 'field-hint error';
            return false;
        } else if (value.length < 3) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Название категории должно содержать минимум 3 символа';
            hint.className = 'field-hint error';
            return false;
        } else {
            field.classList.remove('error');
            field.classList.add('success');
            hint.innerHTML = '✓ Новая категория "' + value + '" будет создана';
            hint.className = 'field-hint success';
            return true;
        }
    }
    
    function validateAllProjectFields() {
        const isTitleValid = validateProjectTitle();
        const isDescValid = validateProjectDescription();
        const isCategoryValid = validateNewCategory();
        const allValid = isTitleValid && isDescValid && isCategoryValid;
        
        const submitBtn = document.getElementById('submitProjectBtn');
        if (submitBtn) submitBtn.disabled = !allValid;
        
        return allValid;
    }
    
    function validateAndDisplayProjectFile(file) {
        const allowedExtensions = ['jpg', 'jpeg', 'png'];
        const maxSize = 5 * 1024 * 1024;
        const errorDiv = document.getElementById('projectFileError');
        const placeholder = document.getElementById('projectFileUploadPlaceholder');
        const selectedInfo = document.getElementById('projectFileSelectedInfo');
        
        if (!file) {
            errorDiv.style.display = 'none';
            placeholder.style.display = 'block';
            selectedInfo.style.display = 'none';
            selectedProjectFile = null;
            return false;
        }
        
        const ext = file.name.split('.').pop().toLowerCase();
        if (!allowedExtensions.includes(ext)) {
            errorDiv.innerHTML = '❌ Неподдерживаемый формат. Разрешены: JPG, JPEG, PNG';
            errorDiv.style.display = 'block';
            placeholder.style.display = 'block';
            selectedInfo.style.display = 'none';
            selectedProjectFile = null;
            return false;
        }
        
        if (file.size > maxSize) {
            errorDiv.innerHTML = '❌ Размер файла не должен превышать 5 МБ';
            errorDiv.style.display = 'block';
            placeholder.style.display = 'block';
            selectedInfo.style.display = 'none';
            selectedProjectFile = null;
            return false;
        }
        
        errorDiv.style.display = 'none';
        placeholder.style.display = 'none';
        selectedInfo.style.display = 'block';
        document.getElementById('projectSelectedFileName').innerHTML = file.name;
        document.getElementById('projectSelectedFileSize').innerHTML = formatFileSize(file.size);
        selectedProjectFile = file;
        return true;
    }
    
    function clearSelectedProjectFile() {
        const fileInput = document.getElementById('project_image');
        if (fileInput) fileInput.value = '';
        selectedProjectFile = null;
        const placeholder = document.getElementById('projectFileUploadPlaceholder');
        const selectedInfo = document.getElementById('projectFileSelectedInfo');
        const errorDiv = document.getElementById('projectFileError');
        if (placeholder) placeholder.style.display = 'block';
        if (selectedInfo) selectedInfo.style.display = 'none';
        if (errorDiv) errorDiv.style.display = 'none';
    }
    
    function initProjectValidation() {
        const titleField = document.getElementById('project_title');
        const descField = document.getElementById('project_description');
        const newCategoryField = document.getElementById('project_new_category');
        const fileInput = document.getElementById('project_image');
        
        if (titleField) {
            titleField.addEventListener('input', validateAllProjectFields);
            titleField.addEventListener('blur', validateProjectTitle);
        }
        if (descField) {
            descField.addEventListener('input', validateAllProjectFields);
            descField.addEventListener('blur', validateProjectDescription);
        }
        if (newCategoryField) {
            newCategoryField.addEventListener('input', validateAllProjectFields);
            newCategoryField.addEventListener('blur', validateNewCategory);
        }
        if (fileInput) {
            fileInput.addEventListener('change', function() {
                if (this.files.length > 0) {
                    validateAndDisplayProjectFile(this.files[0]);
                } else {
                    clearSelectedProjectFile();
                }
            });
        }
        
        const dropZone = document.getElementById('projectFileDropZone');
        if (dropZone) {
            dropZone.addEventListener('click', () => fileInput?.click());
            dropZone.addEventListener('dragover', (e) => {
                e.preventDefault();
                dropZone.classList.add('drag-over');
            });
            dropZone.addEventListener('dragleave', () => {
                dropZone.classList.remove('drag-over');
            });
            dropZone.addEventListener('drop', (e) => {
                e.preventDefault();
                dropZone.classList.remove('drag-over');
                const files = e.dataTransfer.files;
                if (files.length > 0 && fileInput) {
                    fileInput.files = files;
                    validateAndDisplayProjectFile(files[0]);
                }
            });
        }
        
        const clearBtn = document.getElementById('clearProjectFileBtn');
        if (clearBtn) {
            clearBtn.addEventListener('click', clearSelectedProjectFile);
        }
    }
    
    document.getElementById('addProjectForm')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        if (!validateAllProjectFields()) {
            document.getElementById('addProjectMessage').innerHTML = '<div class="alert-error">Пожалуйста, заполните все обязательные поля корректно</div>';
            return;
        }
        
        const formData = new FormData(this);
        
        if (isNewCategory) {
            const newCategory = document.getElementById('project_new_category').value.trim();
            formData.set('category', newCategory);
            formData.delete('new_category');
        }
        
        if (selectedProjectFile) {
            formData.set('project_image', selectedProjectFile);
        }
        
        const submitBtn = document.getElementById('submitProjectBtn');
        const originalText = submitBtn.innerHTML;
        const messageDiv = document.getElementById('addProjectMessage');
        
        submitBtn.innerHTML = '<span class="loading-spinner"></span> Публикация...';
        submitBtn.disabled = true;
        messageDiv.innerHTML = '';
        
        try {
            const response = await fetch('/urst/admin/ajax_add_project.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            
            if (result.success) {
                messageDiv.innerHTML = '<div class="alert-success">' + result.message + '</div>';
                setTimeout(() => {
                    closeAddProjectModal();
                    location.reload();
                }, 1500);
            } else {
                messageDiv.innerHTML = '<div class="alert-error">' + result.message + '</div>';
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        } catch (error) {
            console.error('Error:', error);
            messageDiv.innerHTML = '<div class="alert-error">Ошибка: ' + error.message + '</div>';
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });
    
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Байт';
        const k = 1024;
        const sizes = ['Байт', 'КБ', 'МБ', 'ГБ'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    // ========== ОБНОВЛЕНИЕ СЧЁТЧИКОВ ==========
    
    let unreadCount = <?= $unreadMessagesCount ?>;
    
    async function updateUnreadMessagesCount() {
        try {
            const response = await fetch(window.location.href + '?get_unread_count=1');
            const data = await response.json();
            unreadCount = data.unread_count;
            updateUnreadBadges();
        } catch (error) {
            console.error('Error updating unread count:', error);
        }
    }
    
    function updateUnreadBadges() {
        const statCardBadge = document.getElementById('unreadMessagesBadge');
        if (statCardBadge) {
            if (unreadCount > 0) {
                statCardBadge.textContent = unreadCount;
                statCardBadge.style.display = 'inline-block';
            } else {
                statCardBadge.style.display = 'none';
            }
        }
        
        const messagesCard = document.getElementById('messagesStatCard');
        if (messagesCard) {
            if (unreadCount > 0) {
                messagesCard.classList.add('unread-highlight');
            } else {
                messagesCard.classList.remove('unread-highlight');
            }
        }
        
        if (unreadCount > 0) {
            document.title = `(${unreadCount}) АО УРСТ — Дашборд администратора`;
        } else {
            document.title = 'АО УРСТ — Дашборд администратора';
        }
    }
    
    async function fetchNewCounts() {
        try {
            const response = await fetch(window.location.href + '?get_new_counts=1');
            const data = await response.json();
            if (data.error) return;
            
            updateBadge('news', data.news);
            updateBadge('projects', data.projects);
            updateBadge('tenders', data.tenders);
            updateBadge('users', data.users);
            updateBadge('applications', data.applications);
        } catch (error) {
            console.error('Error fetching new counts:', error);
        }
    }
    
    function updateBadge(section, count) {
        const badge = document.getElementById(`badge-${section}`);
        const card = document.querySelector(`.stat-card[data-section="${section}"]`);
        
        if (!badge || !card) return;
        
        if (count > 0) {
            let wordForm = '';
            if (section === 'news') wordForm = getWordForm(count, 'Новость', 'Новости', 'Новостей');
            else if (section === 'projects') wordForm = getWordForm(count, 'Проект', 'Проекта', 'Проектов');
            else if (section === 'tenders') wordForm = getWordForm(count, 'Тендер', 'Тендера', 'Тендеров');
            else if (section === 'users') wordForm = getWordForm(count, 'Пользователь', 'Пользователя', 'Пользователей');
            else if (section === 'applications') wordForm = getWordForm(count, 'Заявка', 'Заявки', 'Заявок');
            else wordForm = 'новых';
            
            badge.innerHTML = `+${count} ${wordForm}`;
            badge.style.display = 'inline-block';
            card.style.borderLeft = '4px solid #0066ff';
            card.style.background = 'linear-gradient(to right, #fff, #f8faff)';
        } else {
            badge.style.display = 'none';
            card.style.borderLeft = '';
            card.style.background = '';
        }
    }
    
    function getWordForm(count, form1, form2, form5) {
        if (count % 10 === 1 && count % 100 !== 11) return form1;
        if (count % 10 >= 2 && count % 10 <= 4 && (count % 100 < 10 || count % 100 >= 20)) return form2;
        return form5;
    }
    
    function setupCardTracking() {
        document.querySelectorAll('.stat-card[data-section]').forEach(card => {
            card.addEventListener('click', function(e) {
                const section = this.getAttribute('data-section');
                if (section && section !== 'messages') {
                    fetch('/urst/admin/track_visit.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `section=${section}`
                    }).catch(err => console.error('Error tracking visit:', err));
                    
                    const badge = document.getElementById(`badge-${section}`);
                    if (badge) {
                        badge.style.display = 'none';
                        this.style.borderLeft = '';
                        this.style.background = '';
                    }
                }
            });
        });
    }
    
    // ========== ОТПРАВКА ФОРМЫ НОВОСТИ ==========
    
    document.addEventListener('DOMContentLoaded', function() {
        const newsForm = document.getElementById('addNewsForm');
        
        if (newsForm) {
            newsForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const isTitleValid = validateNewsTitle();
                const isFullTextValid = validateNewsFullText();
                
                if (!isTitleValid || !isFullTextValid) {
                    document.getElementById('addNewsMessage').innerHTML = '<div class="alert-error">Пожалуйста, заполните все обязательные поля корректно</div>';
                    return;
                }
                
                const formData = new FormData(newsForm);
                const submitBtn = document.getElementById('submitNewsBtn');
                const originalText = submitBtn.innerHTML;
                const messageDiv = document.getElementById('addNewsMessage');
                
                submitBtn.innerHTML = '<span class="loading-spinner"></span> Публикация...';
                submitBtn.disabled = true;
                messageDiv.innerHTML = '';
                
                try {
                    const response = await fetch('/urst/admin/ajax_add_news.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();
                    
                    if (result.success) {
                        messageDiv.innerHTML = '<div class="alert-success">' + result.message + '</div>';
                        setTimeout(() => {
                            closeAddNewsModal();
                            location.reload();
                        }, 1500);
                    } else {
                        messageDiv.innerHTML = '<div class="alert-error">' + result.message + '</div>';
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    }
                } catch (error) {
                    console.error('Error:', error);
                    messageDiv.innerHTML = '<div class="alert-error">Ошибка: ' + error.message + '</div>';
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            });
        }
        
        const titleField = document.getElementById('news_title');
        const fullTextField = document.getElementById('news_full_text');
        
        if (titleField) {
            titleField.addEventListener('input', validateNewsTitle);
            titleField.addEventListener('blur', validateNewsTitle);
        }
        if (fullTextField) {
            fullTextField.addEventListener('input', validateNewsFullText);
            fullTextField.addEventListener('blur', validateNewsFullText);
        }
    });
    
    // ========== ОТПРАВКА ФОРМЫ ПОЛЬЗОВАТЕЛЯ ==========
    
    document.getElementById('addUserForm')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const messageDiv = document.getElementById('addModalMessage');
        const password = formData.get('password');
        
        if (password.length < 6) {
            messageDiv.innerHTML = '<div class="alert-error">Пароль должен содержать минимум 6 символов</div>';
            return;
        }
        
        const email = formData.get('email');
        const emailRegex = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
        if (!emailRegex.test(email)) {
            messageDiv.innerHTML = '<div class="alert-error">Введите корректный email</div>';
            return;
        }
        
        const submitBtn = document.getElementById('submitUserBtn');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="loading-spinner"></span> Добавление...';
        submitBtn.disabled = true;
        
        try {
            const response = await fetch('/urst/admin/ajax_add_user.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) {
                messageDiv.innerHTML = '<div class="alert-success">' + result.message + '</div>';
                setTimeout(() => { closeAddUserModal(); location.reload(); }, 1500);
            } else {
                messageDiv.innerHTML = '<div class="alert-error">' + result.message + '</div>';
            }
        } catch (error) {
            messageDiv.innerHTML = '<div class="alert-error">Ошибка при добавлении пользователя</div>';
        } finally {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });
    
    // ========== ОТПРАВКА ФОРМЫ ТЕНДЕРА ==========
    
    document.getElementById('addTenderForm')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const messageDiv = document.getElementById('addTenderMessage');
        
        const submitBtn = document.getElementById('submitTenderBtn');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="loading-spinner"></span> Сохранение...';
        submitBtn.disabled = true;
        
        try {
            const response = await fetch('/urst/admin/ajax_add_tender.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) {
                messageDiv.innerHTML = '<div class="alert-success">' + result.message + '</div>';
                setTimeout(() => { closeAddTenderModal(); location.reload(); }, 1500);
            } else {
                messageDiv.innerHTML = '<div class="alert-error">' + result.message + '</div>';
            }
        } catch (error) {
            messageDiv.innerHTML = '<div class="alert-error">Ошибка при добавлении тендера</div>';
        } finally {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });
    
    // ========== ОТПРАВКА ФОРМЫ ДОКУМЕНТА ==========
    
    document.getElementById('addDocumentForm')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const messageDiv = document.getElementById('addDocumentMessage');
        
        const submitBtn = document.getElementById('submitDocBtn');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="loading-spinner"></span> Загрузка...';
        submitBtn.disabled = true;
        
        try {
            const response = await fetch('/urst/admin/ajax_add_document.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) {
                messageDiv.innerHTML = '<div class="alert-success">' + result.message + '</div>';
                setTimeout(() => { closeAddDocumentModal(); location.reload(); }, 1500);
            } else {
                messageDiv.innerHTML = '<div class="alert-error">' + result.message + '</div>';
            }
        } catch (error) {
            messageDiv.innerHTML = '<div class="alert-error">Ошибка при добавлении документа</div>';
        } finally {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });
    
    // ========== ЗАКРЫТИЕ ПО КЛИКУ НА OVERLAY ==========
    
    document.getElementById('addNewsModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeAddNewsModal();
    });
    document.getElementById('addUserModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeAddUserModal();
    });
    document.getElementById('addTenderModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeAddTenderModal();
    });
    document.getElementById('addDocumentModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeAddDocumentModal();
    });
    document.getElementById('addProjectModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeAddProjectModal();
    });
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (document.getElementById('addNewsModal')?.style.display === 'flex') closeAddNewsModal();
            if (document.getElementById('addUserModal')?.style.display === 'flex') closeAddUserModal();
            if (document.getElementById('addTenderModal')?.style.display === 'flex') closeAddTenderModal();
            if (document.getElementById('addDocumentModal')?.style.display === 'flex') closeAddDocumentModal();
            if (document.getElementById('addProjectModal')?.style.display === 'flex') closeAddProjectModal();
        }
    });
    
    // ========== ИНИЦИАЛИЗАЦИЯ ==========
    
    document.addEventListener('DOMContentLoaded', function() {
        setupCardTracking();
        fetchNewCounts();
        updateUnreadMessagesCount();
        initProjectValidation();
    });
    
    setInterval(() => {
        fetchNewCounts();
        updateUnreadMessagesCount();
    }, 30000);
</script>

</body>
</html>