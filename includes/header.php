<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$is_logged_in = isset($_SESSION['user_id']);
$user_role = $_SESSION['role'] ?? 'guest';

$current_page = basename($_SERVER['REQUEST_URI'], '?' . ($_SERVER['QUERY_STRING'] ?? ''));
if ($current_page == '' || $current_page == 'index.php') $active_page = 'home';
elseif ($current_page == 'about.php') $active_page = 'about';
elseif ($current_page == 'projects.php') $active_page = 'projects';
elseif ($current_page == 'news.php') $active_page = 'news';
elseif ($current_page == 'contacts.php') $active_page = 'contacts';
elseif ($current_page == 'tenders.php') $active_page = 'tenders';
elseif ($current_page == 'documents.php') $active_page = 'documents';
else $active_page = '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>АО УРСТ — Строительная компания</title>
    <meta name="description" content="Профессиональное строительство и управление проектами">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Golos+Text:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* ФОН ДЛЯ ВСЕЙ СТРАНИЦЫ */
        body {
            background: #05091a;
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
            padding-top: 110px;
        }
        
        .hero-bg {
            position: relative;
            overflow: hidden;
        }
        .hero-bg::before {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(ellipse 70% 55% at 65% -5%, rgba(0, 102, 255, 0.28) 0%, transparent 65%), radial-gradient(ellipse 45% 35% at 95% 85%, rgba(0, 102, 255, 0.12) 0%, transparent 55%);
            pointer-events: none;
        }
        
        .glass {
            background: rgba(255, 255, 255, 0.07);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.13);
            border-radius: 0.75rem;
        }
        
        .container-custom {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .fixed-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: #05091a;
        }
        
        .nav-link {
            position: relative;
            color: white !important;
            font-weight: 500;
            font-size: 0.9rem;
            transition: color 0.3s;
            padding: 5px 0;
            text-decoration: none;
            background: transparent;
        }
        
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -4px;
            left: 0;
            width: 0;
            height: 2px;
            background: #0066ff;
            transition: width 0.3s ease;
        }
        
        .nav-link:hover::after,
        .nav-link.active::after {
            width: 100%;
        }
        
        .nav-link.active {
            color: white !important;
        }
        
        /* Эффект для логотипа */
        .logo-img {
            transition: all 0.3s ease;
            border-radius: 8px;
        }
        
        .logo-img:hover {
            transform: scale(1.05);
            filter: drop-shadow(0 0 6px #0066ff);
        }
        
        .btn-primary {
            background: #0066ff;
            color: white;
            padding: 12px 28px;
            border-radius: 40px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
            text-decoration: none;
        }
        
        .btn-primary:hover {
            background: #0052cc;
            transform: translateY(-2px);
            color: white;
        }
        
        .btn-outline {
            border: 1px solid rgba(255,255,255,0.3);
            background: transparent;
            color: white;
            padding: 12px 28px;
            border-radius: 40px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
            text-decoration: none;
        }
        
        .btn-outline:hover {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        
        /* КНОПКА ВХОДА */
        .btn-login-header {
            background: #0066ff;
            color: white;
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.3s;
            display: inline-block;
            text-decoration: none;
            box-shadow: 0 2px 8px rgba(0, 102, 255, 0.3);
            cursor: pointer;
        }
        
        .btn-login-header:hover {
            background: #0052cc;
            transform: translateY(-1px);
            color: white;
            box-shadow: 0 4px 12px rgba(0, 102, 255, 0.4);
        }
        
        .chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: rgba(0, 102, 255, 0.09);
            color: #0066ff;
            font-family: "Inter", sans-serif;
            font-size: 0.6875rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            border: 1px solid rgba(0, 102, 255, 0.15);
        }
        
        /* Стили для карточек */
        .card-lift {
            transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.3s ease;
        }
        .card-lift:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 48px rgba(10, 15, 30, 0.1);
        }
        
        .section-label {
            font-family: "Inter", sans-serif;
            font-size: 0.6875rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #0066ff;
        }
        
        .section-title {
            font-family: "Inter", sans-serif;
            font-weight: 800;
            font-size: clamp(1.75rem, 3vw, 2.5rem);
            line-height: 1.15;
            letter-spacing: -0.03em;
            color: #0a0f1e;
        }
        
        .accent-bar {
            width: 36px;
            height: 3px;
            background: #0066ff;
            border-radius: 2px;
        }
        
        /* ВЫПАДАЮЩИЙ ПРОФИЛЬ */
        .profile-dropdown {
            position: relative;
            display: inline-block;
        }
        
        .profile-trigger {
            cursor: pointer;
            display: flex;
            align-items: center;
        }
        
        .profile-avatar {
            width: 36px;
            height: 36px;
            background: #0066ff;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        
        .profile-avatar span {
            color: white;
            font-size: 15px;
            font-weight: 700;
        }
        
        .profile-trigger:hover .profile-avatar {
            transform: scale(1.05);
            box-shadow: 0 0 10px rgba(0, 102, 255, 0.5);
        }
        
        .profile-dropdown-content {
            position: absolute;
            top: 45px;
            right: 0;
            background: #0a0f1e;
            border-radius: 12px;
            min-width: 200px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.25s ease, visibility 0.25s ease, transform 0.25s ease;
            transform: translateY(-8px);
            z-index: 100;
            border: 1px solid rgba(255, 255, 255, 0.1);
            overflow: hidden;
        }
        
        .profile-dropdown:hover .profile-dropdown-content {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .profile-info {
            padding: 12px 16px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            line-height: 1.3;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .profile-info .name {
            color: white;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 4px;
        }
        
        .profile-info .link {
            color: rgba(255, 255, 255, 0.55);
            font-size: 12px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .profile-info .link:hover {
            color: #0066ff;
        }
        
        .admin-link,
        .logout-link {
            display: block;
            padding: 8px 16px;
            text-decoration: none;
            font-size: 0.85rem;
        }
        
        .admin-link {
            color: #0066ff;
        }
        
        .logout-link {
            color: rgba(255, 255, 255, 0.7);
        }
        
        .admin-link:hover,
        .logout-link:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .logout-link:hover {
            color: #ff4444 !important;
        }
        
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(24px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-up {
            animation: fadeUp 0.65s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        .d-100 { animation-delay: 0.1s; }
        .d-200 { animation-delay: 0.2s; }
        .d-300 { animation-delay: 0.3s; }
        .d-400 { animation-delay: 0.4s; }
    </style>
    
    <script>
        function openAuthModal() {
            window.location.href = '/urst/login.php';
        }
    </script>
</head>
<body>

<div class="fixed-header">
    <div class="text-white text-sm py-2" style="background: rgba(0, 102, 255, 0.9); backdrop-filter: blur(8px);">
        <div class="container-custom flex justify-between flex-wrap gap-3">
            <div class="flex items-center gap-6">
                <span class="flex items-center gap-1.5"><i class="fas fa-phone-alt text-xs"></i> +7 (495) 940-07-03</span>
                <span class="flex items-center gap-1.5"><i class="fas fa-envelope text-xs"></i> info@ao-urst.ru</span>
            </div>
            <span class="flex items-center gap-1.5"><i class="far fa-clock text-xs"></i> Пн–Пт, 9:00–18:00</span>
        </div>
    </div>

    <header class="py-3" style="background: #05091a;">
        <div class="container-custom flex flex-wrap justify-between items-center gap-5">
            <!-- Логотип -->
            <a href="/urst/index.php" style="display: flex; align-items: center; gap: 12px; text-decoration: none;">
                <img src="/urst/assets/images/logo.png" alt="АО УРСТ" class="logo-img" style="height: 40px; width: auto; border-radius: 8px;">
                <div style="text-align: center;">
                    <div style="font-family: Inter, sans-serif; font-weight: 800; font-size: 1rem; color: #fff; letter-spacing: -0.5px;">АО УРСТ</div>
                    <div style="font-size: 0.55rem; color: rgba(255,255,255,0.65); letter-spacing: 1px;">СТРОИТЕЛЬНАЯ КОМПАНИЯ</div>
                </div>
            </a>
            
            <!-- НАВИГАЦИЯ -->
            <nav class="flex gap-8 flex-wrap">
                <a href="/urst/index.php" class="nav-link <?= $active_page == 'home' ? 'active' : '' ?>">Главная</a>
                <a href="/urst/about.php" class="nav-link <?= $active_page == 'about' ? 'active' : '' ?>">О компании</a>
                <a href="/urst/projects.php" class="nav-link <?= $active_page == 'projects' ? 'active' : '' ?>">Проекты</a>
                <a href="/urst/news.php" class="nav-link <?= $active_page == 'news' ? 'active' : '' ?>">Новости</a>
                
                <!-- ДОПОЛНИТЕЛЬНЫЕ РАЗДЕЛЫ ТОЛЬКО ДЛЯ АВТОРИЗОВАННЫХ ПОЛЬЗОВАТЕЛЕЙ -->
                <?php if ($is_logged_in): ?>
                    <a href="/urst/tenders.php" class="nav-link <?= $active_page == 'tenders' ? 'active' : '' ?>">Тендеры</a>
                    <a href="/urst/documents.php" class="nav-link <?= $active_page == 'documents' ? 'active' : '' ?>">Документация</a>
                <?php endif; ?>
                
                <a href="/urst/contacts.php" class="nav-link <?= $active_page == 'contacts' ? 'active' : '' ?>">Контакты</a>
            </nav>
            
            <div class="flex gap-3 items-center">
                <?php if ($is_logged_in): ?>
                    <!-- ВЫПАДАЮЩИЙ ПРОФИЛЬ -->
                    <div class="profile-dropdown">
                        <div class="profile-trigger">
                            <div class="profile-avatar" style="background: <?= ($user_role === 'admin') ? '#f59e0b' : '#0066ff' ?>;">
                                <span>
                                    <?php 
                                        $username = $_SESSION['username'] ?? 'Пользователь';
                                        $firstLetter = mb_strtoupper(mb_substr($username, 0, 1));
                                        echo $firstLetter;
                                    ?>
                                </span>
                            </div>
                        </div>
                        <div class="profile-dropdown-content">
                            <div class="profile-info">
                                <span class="name"><?= htmlspecialchars($username) ?></span>
                                <a href="<?= $user_role === 'admin' ? '/urst/admin/profile.php' : '/urst/profile.php' ?>" class="link">
                                    Личный кабинет <span>→</span>
                                </a>
                            </div>
                            <?php if ($user_role === 'admin'): ?>
                                <a href="/urst/admin/index.php" class="admin-link">Админ-панель</a>
                            <?php endif; ?>
                            <a href="/urst/logout.php" class="logout-link">Выйти</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="javascript:void(0)" class="btn-login-header" onclick="openAuthModal()">Войти</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
</div>

<main>