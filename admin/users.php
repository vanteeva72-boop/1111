<?php
require_once '../includes/db.php';

// Проверка авторизации и прав администратора
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /urst/login.php');
    exit();
}

// Получаем всех пользователей
$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();

// Функция для получения цвета роли
function getRoleColor($role) {
    switch ($role) {
        case 'admin':
            return ['bg' => '#f59e0b', 'color' => '#f59e0b'];
        case 'manager':
            return ['bg' => '#8b5cf6', 'color' => '#8b5cf6'];
        default:
            return ['bg' => '#10b981', 'color' => '#10b981'];
    }
}

// Функция для форматирования даты
function formatDate($date) {
    if (!$date) return '—';
    return date('d.m.Y', strtotime($date));
}

// Функция для получения инициалов
function getInitials($name) {
    $words = explode(' ', trim($name));
    if (count($words) >= 2) {
        return mb_strtoupper(mb_substr($words[0], 0, 1)) . mb_strtoupper(mb_substr($words[1], 0, 1));
    }
    return mb_strtoupper(mb_substr($name, 0, 2));
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>АО УРСТ — Управление пользователями</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Golos+Text:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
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
            -webkit-font-smoothing: antialiased;
        }
        
        .admin-header {
            background: #0a0f1e;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .btn-primary {
            display: inline-flex;
            align-items: center;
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
            transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
            text-decoration: none;
        }
        
        .btn-primary:hover {
            background: #0052cc;
            transform: translateY(-1px);
        }
        
        .btn-icon {
            padding: 6px;
            border-radius: 8px;
            transition: all 0.2s;
            cursor: pointer;
            background: transparent;
            border: none;
        }
        
        .btn-icon:hover:not(:disabled) {
            background: #f7f8fc;
        }
        
        .btn-icon:disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }
        
        .btn-edit { color: #0066ff; }
        .btn-lock { color: #f59e0b; }
        .btn-unlock { color: #10b981; }
        .btn-delete { color: #ef4444; }
        
        .role-select {
            border: none;
            background: rgba(16, 185, 129, 0.094);
            color: #10b981;
            padding: 4px 8px;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            outline: none;
            font-family: 'Inter', sans-serif;
            transition: all 0.2s;
        }
        
        .role-select.admin {
            background: rgba(245, 158, 11, 0.094);
            color: #f59e0b;
        }
        
        .role-select.manager {
            background: rgba(139, 92, 246, 0.094);
            color: #8b5cf6;
        }
        
        .role-select.user {
            background: rgba(16, 185, 129, 0.094);
            color: #10b981;
        }
        
        .role-select:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .consent-yes {
            color: #16a34a;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .consent-no {
            color: #ef4444;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .user-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .user-table th {
            text-align: left;
            padding: 12px 16px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #6b7896;
            background: #f7f8fc;
            border-bottom: 1px solid #e4e8f0;
            font-family: 'Inter', sans-serif;
        }
        
        .user-table td {
            padding: 16px;
            border-bottom: 1px solid #e4e8f0;
            font-size: 0.82rem;
            vertical-align: middle;
        }
        
        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.8rem;
            margin-right: 10px;
            transition: all 0.2s;
        }
        
        .user-name-cell {
            display: flex;
            align-items: center;
        }
        
        .blocked-row {
            opacity: 0.6;
            background: #fef2f2;
        }
        
        .blocked-badge {
            display: inline-block;
            background: #ef4444;
            color: white;
            font-size: 0.6rem;
            padding: 2px 6px;
            border-radius: 10px;
            margin-left: 8px;
            font-weight: 600;
        }
        
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(10, 15, 30, 0.6);
            backdrop-filter: blur(4px);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        
        .modal-container {
            background: white;
            border-radius: 16px;
            width: 100%;
            max-width: 28rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            overflow: hidden;
            animation: scaleIn 0.3s cubic-bezier(0.22, 1, 0.36, 1);
        }
        
        @keyframes scaleIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        
        .modal-header-bar {
            height: 4px;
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
            margin-bottom: 0.375rem;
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
        
        .field-error {
            border-color: #ef4444 !important;
            background: #fef2f2 !important;
        }
        
        .field-success {
            border-color: #10b981 !important;
            background: #f0fdf4 !important;
        }
        
        .password-wrapper {
            position: relative;
        }
        
        .password-toggle {
            position: absolute;
            right: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6b7896;
        }
        
        .password-toggle:hover {
            color: #0066ff;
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
        
        .role-select-modal {
            width: 100%;
            padding: 0.75rem 1rem;
            background: #f7f8fc;
            border: 1.5px solid #e4e8f0;
            border-radius: 8px;
            font-family: "Inter", sans-serif;
            font-size: 0.9rem;
            color: #0a0f1e;
            outline: none;
            cursor: pointer;
        }
        
        .role-select-modal:focus {
            border-color: #0066ff;
            background: #fff;
        }
        
        .notification-toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #10b981;
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 0.85rem;
            z-index: 10001;
            animation: slideIn 0.3s ease;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .notification-toast.error {
            background: #ef4444;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .loading-spinner {
            display: inline-block;
            width: 14px;
            height: 14px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.6s linear infinite;
            margin-right: 8px;
        }
        
        .max-w-7xl { max-width: 80rem; margin: 0 auto; }
        .px-6 { padding-left: 1.5rem; padding-right: 1.5rem; }
        .px-4 { padding-left: 1rem; padding-right: 1rem; }
        .py-4 { padding-top: 1rem; padding-bottom: 1rem; }
        .py-8 { padding-top: 2rem; padding-bottom: 2rem; }
        .mb-4 { margin-bottom: 1rem; }
        .ml-auto { margin-left: auto; }
        .flex { display: flex; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .gap-1 { gap: 0.25rem; }
        .gap-2 { gap: 0.5rem; }
        .gap-4 { gap: 1rem; }
        .text-sm { font-size: 0.875rem; }
        .rounded-2xl { border-radius: 1rem; }
        .overflow-hidden { overflow: hidden; }
        .bg-white { background: white; }
        .border { border: 1px solid #e4e8f0; }
        .space-y-4 > :not([hidden]) ~ :not([hidden]) { margin-top: 1rem; }
        
        @media (max-width: 768px) {
            .user-table thead { display: none; }
            .user-table tr { display: block; margin-bottom: 16px; border: 1px solid #e4e8f0; border-radius: 12px; background: white; }
            .user-table td { display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; border-bottom: 1px solid #e4e8f0; }
            .user-table td:last-child { border-bottom: none; }
            .user-table td::before { content: attr(data-label); font-weight: 600; color: #6b7896; font-size: 0.7rem; text-transform: uppercase; }
        }
    </style>
</head>
<body>

<div class="admin-header">
    <div class="px-6 py-4">
        <div class="max-w-7xl mx-auto flex items-center gap-4">
            <a href="/urst/admin/index.php" class="p-2 rounded-xl hover:bg-white/10 transition-all" style="color: rgba(255, 255, 255, 0.6);">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m12 19-7-7 7-7"></path>
                    <path d="M19 12H5"></path>
                </svg>
            </a>
            <div>
                <div style="font-family: Inter, sans-serif; font-weight: 800; font-size: 1.1rem; color: #fff; letter-spacing: -0.02em;">Пользователи</div>
                <div style="font-size: 0.78rem; color: rgba(255, 255, 255, 0.4); margin-top: 2px;">Управление учётными записями</div>
            </div>
            <div class="ml-auto">
                <button onclick="openAddUserModal()" class="btn-primary text-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <line x1="19" x2="19" y1="8" y2="14"></line>
                        <line x1="22" x2="16" y1="11" y2="11"></line>
                    </svg>
                    Добавить пользователя
                </button>
            </div>
        </div>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="bg-white rounded-2xl overflow-hidden border">
        <table class="user-table">
            <thead>
                <tr>
                    <th>ФИО</th>
                    <th>Логин</th>
                    <th>Email</th>
                    <th>Телефон</th>
                    <th>Дата регистрации</th>
                    <th>Роль</th>
                    <th>Согласие ПД</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): 
                    $roleColor = getRoleColor($user['role']);
                    $initials = getInitials($user['username']);
                    $consentGiven = ($user['consent_personal_data'] ?? 0) == 1 && empty($user['consent_revoked_date']);
                    $isBlocked = ($user['is_blocked'] ?? 0) == 1;
                ?>
                <tr class="<?= $isBlocked ? 'blocked-row' : '' ?>" data-user-id="<?= $user['id'] ?>">
                    <td data-label="ФИО">
                        <div class="user-name-cell">
                            <div class="user-avatar" style="background: <?= $roleColor['bg'] ?>20; color: <?= $roleColor['color'] ?>;">
                                <?= $initials ?>
                            </div>
                            <span style="font-weight: 600; font-size: 0.85rem; font-family: Inter, sans-serif;">
                                <?= htmlspecialchars($user['username']) ?>
                                <?php if ($isBlocked): ?>
                                    <span class="blocked-badge">Заблокирован</span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </td>
                    <td data-label="Логин" style="color: #6b7896; font-family: Inter, sans-serif;"><?= htmlspecialchars(explode('@', $user['email'])[0]) ?></td>
                    <td data-label="Email" style="color: #6b7896;" class="user-email"><?= htmlspecialchars($user['email']) ?></td>
                    <td data-label="Телефон" style="color: #6b7896;"><?= htmlspecialchars($user['phone'] ?? '—') ?></td>
                    <td data-label="Дата регистрации" style="color: #6b7896;"><?= formatDate($user['created_at']) ?></td>
                    <td data-label="Роль">
                        <select class="role-select <?= $user['role'] ?>" data-user-id="<?= $user['id'] ?>" <?= $user['id'] == $_SESSION['user_id'] ? 'disabled' : '' ?>>
                            <option value="user" <?= $user['role'] == 'user' ? 'selected' : '' ?>>Пользователь</option>
                            <option value="manager" <?= $user['role'] == 'manager' ? 'selected' : '' ?>>Менеджер</option>
                            <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Администратор</option>
                        </select>
                    </td>
                    <td data-label="Согласие ПД">
                        <?php if ($consentGiven): ?>
                            <div class="consent-yes">
                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path>
                                    <path d="m9 12 2 2 4-4"></path>
                                </svg>
                                Дано
                                <?php if ($user['consent_date']): ?>
                                    <span style="font-size: 0.68rem; color: #6b7896;"><?= date('d.m.Y', strtotime($user['consent_date'])) ?></span>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="consent-no">
                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path>
                                    <line x1="2" y1="2" x2="22" y2="22"></line>
                                </svg>
                                Не дано
                            </div>
                        <?php endif; ?>
                    </td>
                    <td data-label="Действия">
                        <div class="flex items-center gap-1">
                            <button class="btn-icon btn-edit" onclick="openEditModal(<?= $user['id'] ?>, '<?= htmlspecialchars(addslashes($user['username'])) ?>', '<?= htmlspecialchars($user['email']) ?>')" title="Редактировать">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                    <path d="M18.375 2.625a1 1 0 0 1 3 3l-9.013 9.014a2 2 0 0 1-.853.505l-2.873.84a.5.5 0 0 1-.62-.62l.84-2.873a2 2 0 0 1 .506-.852z"></path>
                                </svg>
                            </button>
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                <button class="btn-icon <?= $isBlocked ? 'btn-unlock' : 'btn-lock' ?>" onclick="openBlockModal(<?= $user['id'] ?>, <?= $isBlocked ? 'true' : 'false' ?>, '<?= htmlspecialchars(addslashes($user['username'])) ?>')" title="<?= $isBlocked ? 'Разблокировать' : 'Заблокировать' ?>">
                                    <?php if ($isBlocked): ?>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                                            <path d="M7 11V7a5 5 0 0 1 9.9-1"></path>
                                        </svg>
                                    <?php else: ?>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                        </svg>
                                    <?php endif; ?>
                                </button>
                                <button class="btn-icon btn-delete" onclick="openDeleteModal(<?= $user['id'] ?>, '<?= htmlspecialchars(addslashes($user['username'])) ?>')" title="Удалить">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 6h18"></path>
                                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                                        <line x1="10" x2="10" y1="11" y2="17"></line>
                                        <line x1="14" x2="14" y1="11" y2="17"></line>
                                    </svg>
                                </button>
                            <?php else: ?>
                                <button class="btn-icon btn-lock" disabled style="opacity: 0.3; cursor: not-allowed;" title="Нельзя заблокировать себя">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                    </svg>
                                </button>
                                <button class="btn-icon btn-delete" disabled style="opacity: 0.3; cursor: not-allowed;" title="Нельзя удалить себя">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 6h18"></path>
                                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                                        <line x1="10" x2="10" y1="11" y2="17"></line>
                                        <line x1="14" x2="14" y1="11" y2="17"></line>
                                    </svg>
                                </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Модальное окно добавления пользователя -->
<div id="addUserModal" class="modal-overlay" style="display: none;">
    <div class="modal-container">
        <div class="modal-header-bar" style="background: #0066ff;"></div>
        <div class="modal-body">
            <div class="flex items-center justify-between mb-6">
                <h2 class="modal-title">Добавление пользователя</h2>
                <button class="close-btn" onclick="closeAddUserModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
            <div id="addModalMessage"></div>
            <form id="addUserForm" class="space-y-4">
                <div class="form-group">
                    <label class="form-label">ФИО *</label>
                    <input type="text" name="fullname" id="add_fullname" class="field" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" id="add_email" class="field" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Телефон</label>
                    <input type="tel" name="phone" id="add_phone" class="field" placeholder="+7 (___) ___-__-__">
                </div>
                <div class="form-group">
                    <label class="form-label">Компания</label>
                    <input type="text" name="company" id="add_company" class="field" placeholder="Название компании">
                </div>
                <div class="form-group">
                    <label class="form-label">Пароль *</label>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="add_password" class="field" placeholder="Минимум 6 символов" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('add_password', this)">
                            <svg class="eye-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Роль *</label>
                    <select name="role" id="add_role" class="role-select-modal">
                        <option value="user">Пользователь</option>
                        <option value="manager">Менеджер</option>
                        <option value="admin">Администратор</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary">Добавить пользователя</button>
            </form>
        </div>
    </div>
</div>

<!-- Модальное окно редактирования пользователя -->
<div id="editUserModal" class="modal-overlay" style="display: none;">
    <div class="modal-container">
        <div class="modal-header-bar" style="background: #0066ff;"></div>
        <div class="modal-body">
            <div class="flex items-center justify-between mb-6">
                <h2 class="modal-title">Редактирование пользователя</h2>
                <button class="close-btn" onclick="closeEditModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
            <div id="editModalMessage"></div>
            <form id="editUserForm" class="space-y-4">
                <input type="hidden" name="user_id" id="edit_user_id">
                <input type="hidden" name="action" value="edit_user">
                <div class="form-group">
                    <label class="form-label">ФИО *</label>
                    <input type="text" name="fullname" id="edit_fullname" class="field" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" id="edit_email" class="field" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Новый пароль</label>
                    <div class="password-wrapper">
                        <input type="password" name="new_password" id="edit_new_password" class="field" placeholder="Оставьте пустым, если не меняете">
                        <button type="button" class="password-toggle" onclick="togglePassword('edit_new_password', this)">
                            <svg class="eye-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn-primary">Сохранить изменения</button>
            </form>
        </div>
    </div>
</div>

<!-- Модальное окно подтверждения блокировки/разблокировки -->
<div id="blockUserModal" class="modal-overlay" style="display: none;">
    <div class="modal-container" style="max-width: 400px;">
        <div class="modal-header-bar" id="blockModalHeader" style="background: #f59e0b;"></div>
        <div class="modal-body" style="text-align: center; padding: 28px 24px;">
            <div class="block-icon" id="blockModalIcon" style="width: 56px; height: 56px; background: #fef3c7; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
            </div>
            <h3 class="block-modal-title" id="blockModalTitle" style="font-family: 'Inter', sans-serif; font-weight: 700; font-size: 1.2rem; color: #0a0f1e; margin-bottom: 8px;">Блокировка пользователя</h3>
            <p class="block-modal-text" id="blockModalText" style="font-size: 0.85rem; color: #6b7896; margin-bottom: 24px;">Вы уверены, что хотите заблокировать этого пользователя?</p>
            <div class="block-modal-actions" style="display: flex; gap: 12px; justify-content: center;">
                <button onclick="closeBlockModal()" class="btn-cancel-block" style="padding: 8px 20px; background: transparent; border: 1.5px solid #0066ff; color: #0066ff; border-radius: 8px; font-weight: 600; font-size: 0.8rem; cursor: pointer; transition: all 0.2s;">Отмена</button>
                <button id="confirmBlockBtn" class="btn-confirm-block" style="padding: 8px 20px; background: #f59e0b; border: none; color: white; border-radius: 8px; font-weight: 600; font-size: 0.8rem; cursor: pointer; transition: all 0.2s;">Заблокировать</button>
            </div>
        </div>
    </div>
</div>

<!-- Модальное окно подтверждения разблокировки -->
<div id="unblockUserModal" class="modal-overlay" style="display: none;">
    <div class="modal-container" style="max-width: 400px;">
        <div class="modal-header-bar" id="unblockModalHeader" style="background: #10b981;"></div>
        <div class="modal-body" style="text-align: center; padding: 28px 24px;">
            <div class="unblock-icon" id="unblockModalIcon" style="width: 56px; height: 56px; background: #d1fae5; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 9.9-1"></path>
                </svg>
            </div>
            <h3 class="unblock-modal-title" id="unblockModalTitle" style="font-family: 'Inter', sans-serif; font-weight: 700; font-size: 1.2rem; color: #0a0f1e; margin-bottom: 8px;">Разблокировка пользователя</h3>
            <p class="unblock-modal-text" id="unblockModalText" style="font-size: 0.85rem; color: #6b7896; margin-bottom: 24px;">Вы уверены, что хотите разблокировать этого пользователя?</p>
            <div class="unblock-modal-actions" style="display: flex; gap: 12px; justify-content: center;">
                <button onclick="closeUnblockModal()" class="btn-cancel-unblock" style="padding: 8px 20px; background: transparent; border: 1.5px solid #0066ff; color: #0066ff; border-radius: 8px; font-weight: 600; font-size: 0.8rem; cursor: pointer; transition: all 0.2s;">Отмена</button>
                <button id="confirmUnblockBtn" class="btn-confirm-unblock" style="padding: 8px 20px; background: #10b981; border: none; color: white; border-radius: 8px; font-weight: 600; font-size: 0.8rem; cursor: pointer; transition: all 0.2s;">Разблокировать</button>
            </div>
        </div>
    </div>
</div>

<!-- Модальное окно подтверждения удаления пользователя -->
<div id="deleteUserModal" class="modal-overlay" style="display: none;">
    <div class="modal-container" style="max-width: 400px;">
        <div class="modal-header-bar" style="background: #ef4444;"></div>
        <div class="modal-body" style="text-align: center; padding: 28px 24px;">
            <div class="delete-icon" style="width: 56px; height: 56px; background: #fee2e2; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <h3 class="delete-modal-title" style="font-family: 'Inter', sans-serif; font-weight: 700; font-size: 1.2rem; color: #0a0f1e; margin-bottom: 8px;">Удалить пользователя?</h3>
            <p class="delete-modal-text" id="deleteModalText" style="font-size: 0.85rem; color: #6b7896; margin-bottom: 24px;">Это действие нельзя отменить.</p>
            <div class="delete-modal-actions" style="display: flex; gap: 12px; justify-content: center;">
                <button onclick="closeDeleteModal()" class="btn-cancel-delete" style="padding: 8px 20px; background: transparent; border: 1.5px solid #0066ff; color: #0066ff; border-radius: 8px; font-weight: 600; font-size: 0.8rem; cursor: pointer; transition: all 0.2s;">Отмена</button>
                <button id="confirmDeleteBtn" class="btn-confirm-delete" style="padding: 8px 20px; background: #ef4444; border: none; color: white; border-radius: 8px; font-weight: 600; font-size: 0.8rem; cursor: pointer; transition: all 0.2s;">Удалить</button>
            </div>
        </div>
    </div>
</div>

<script>
    // Переменные для хранения данных блокировки
    let pendingBlockUserId = null;
    let pendingBlockAction = null; // 'block' или 'unblock'
    let pendingBlockUserName = null;
    
    // ========== ФУНКЦИИ ДЛЯ УВЕДОМЛЕНИЙ ==========
    function showNotification(message, type) {
        const toast = document.createElement('div');
        toast.className = `notification-toast ${type === 'error' ? 'error' : ''}`;
        toast.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i> ${message}`;
        document.body.appendChild(toast);
        
        setTimeout(() => {
            if (toast.parentElement) toast.remove();
        }, 3000);
    }
    
    // ========== ФУНКЦИИ ДЛЯ МОДАЛЬНОГО ОКНА ДОБАВЛЕНИЯ ==========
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
    
    // ========== ФУНКЦИИ ДЛЯ МОДАЛЬНОГО ОКНА РЕДАКТИРОВАНИЯ ==========
    function openEditModal(userId, fullname, email) {
        document.getElementById('edit_user_id').value = userId;
        document.getElementById('edit_fullname').value = fullname;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_new_password').value = '';
        document.getElementById('editModalMessage').innerHTML = '';
        document.getElementById('editUserModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function closeEditModal() {
        document.getElementById('editUserModal').style.display = 'none';
        document.body.style.overflow = '';
    }
    
    // ========== ФУНКЦИИ ДЛЯ БЛОКИРОВКИ/РАЗБЛОКИРОВКИ ==========
    function openBlockModal(userId, isBlocked, userName) {
        pendingBlockUserId = userId;
        pendingBlockUserName = userName;
        
        if (isBlocked) {
            // Пользователь уже заблокирован - показываем разблокировку
            pendingBlockAction = 'unblock';
            const modal = document.getElementById('unblockUserModal');
            const title = document.getElementById('unblockModalTitle');
            const text = document.getElementById('unblockModalText');
            if (title) title.innerHTML = 'Разблокировка пользователя';
            if (text) text.innerHTML = `Вы уверены, что хотите разблокировать пользователя <strong>${escapeHtml(userName)}</strong>?<br>После разблокировки пользователь сможет войти в систему.`;
            modal.style.display = 'flex';
        } else {
            // Пользователь не заблокирован - показываем блокировку
            pendingBlockAction = 'block';
            const modal = document.getElementById('blockUserModal');
            const title = document.getElementById('blockModalTitle');
            const text = document.getElementById('blockModalText');
            if (title) title.innerHTML = 'Блокировка пользователя';
            if (text) text.innerHTML = `Вы уверены, что хотите заблокировать пользователя <strong>${escapeHtml(userName)}</strong>?<br>Заблокированный пользователь не сможет войти в систему.`;
            modal.style.display = 'flex';
        }
        document.body.style.overflow = 'hidden';
    }
    
    function closeBlockModal() {
        document.getElementById('blockUserModal').style.display = 'none';
        document.body.style.overflow = '';
        clearPendingBlock();
    }
    
    function closeUnblockModal() {
        document.getElementById('unblockUserModal').style.display = 'none';
        document.body.style.overflow = '';
        clearPendingBlock();
    }
    
    function clearPendingBlock() {
        pendingBlockUserId = null;
        pendingBlockAction = null;
        pendingBlockUserName = null;
    }
    
    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }
    
    // ========== ФУНКЦИИ ДЛЯ УДАЛЕНИЯ ==========
    let pendingDeleteUserId = null;
    
    function openDeleteModal(userId, userName) {
        pendingDeleteUserId = userId;
        const modalText = document.getElementById('deleteModalText');
        if (modalText) {
            modalText.innerHTML = `Вы уверены, что хотите удалить пользователя <strong>${escapeHtml(userName)}</strong>?<br>Это действие нельзя отменить.`;
        }
        document.getElementById('deleteUserModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function closeDeleteModal() {
        document.getElementById('deleteUserModal').style.display = 'none';
        document.body.style.overflow = '';
        pendingDeleteUserId = null;
    }
    
    // ========== ИЗМЕНЕНИЕ РОЛИ ==========
    document.querySelectorAll('.role-select').forEach(select => {
        select.addEventListener('change', async function() {
            if (this.disabled) return;
            
            const userId = this.dataset.userId;
            const newRole = this.value;
            const oldRole = this.className.split(' ')[1] || 'user';
            
            this.classList.remove(oldRole);
            this.classList.add(newRole);
            
            try {
                const response = await fetch('/urst/admin/ajax_update_user.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'update_role', user_id: userId, role: newRole })
                });
                const result = await response.json();
                
                if (result.success) {
                    const row = this.closest('tr');
                    const avatar = row.querySelector('.user-avatar');
                    const roleColors = {
                        admin: '#f59e0b',
                        manager: '#8b5cf6',
                        user: '#10b981'
                    };
                    if (avatar && roleColors[newRole]) {
                        avatar.style.background = `${roleColors[newRole]}20`;
                        avatar.style.color = roleColors[newRole];
                    }
                    showNotification('Роль успешно обновлена', 'success');
                } else {
                    this.classList.remove(newRole);
                    this.classList.add(oldRole);
                    this.value = oldRole;
                    showNotification(result.message || 'Ошибка при обновлении', 'error');
                }
            } catch (error) {
                this.classList.remove(newRole);
                this.classList.add(oldRole);
                this.value = oldRole;
                showNotification('Ошибка при обновлении роли', 'error');
            }
        });
    });
    
    // ========== ПОДТВЕРЖДЕНИЕ БЛОКИРОВКИ ==========
    document.getElementById('confirmBlockBtn')?.addEventListener('click', async function() {
        if (pendingBlockUserId && pendingBlockAction === 'block') {
            const confirmBtn = this;
            const originalText = confirmBtn.innerHTML;
            confirmBtn.innerHTML = '<span class="loading-spinner"></span> Загрузка...';
            confirmBtn.disabled = true;
            
            try {
                const response = await fetch('/urst/admin/ajax_update_user.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'toggle_block', user_id: pendingBlockUserId, block: true })
                });
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Пользователь успешно заблокирован', 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(result.message || 'Ошибка при блокировке', 'error');
                    closeBlockModal();
                }
            } catch (error) {
                showNotification('Ошибка при блокировке пользователя', 'error');
                closeBlockModal();
            } finally {
                confirmBtn.innerHTML = originalText;
                confirmBtn.disabled = false;
            }
        }
    });
    
    // ========== ПОДТВЕРЖДЕНИЕ РАЗБЛОКИРОВКИ ==========
    document.getElementById('confirmUnblockBtn')?.addEventListener('click', async function() {
        if (pendingBlockUserId && pendingBlockAction === 'unblock') {
            const confirmBtn = this;
            const originalText = confirmBtn.innerHTML;
            confirmBtn.innerHTML = '<span class="loading-spinner"></span> Загрузка...';
            confirmBtn.disabled = true;
            
            try {
                const response = await fetch('/urst/admin/ajax_update_user.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'toggle_block', user_id: pendingBlockUserId, block: false })
                });
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Пользователь успешно разблокирован', 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(result.message || 'Ошибка при разблокировке', 'error');
                    closeUnblockModal();
                }
            } catch (error) {
                showNotification('Ошибка при разблокировке пользователя', 'error');
                closeUnblockModal();
            } finally {
                confirmBtn.innerHTML = originalText;
                confirmBtn.disabled = false;
            }
        }
    });
    
    // ========== ПОДТВЕРЖДЕНИЕ УДАЛЕНИЯ ==========
    document.getElementById('confirmDeleteBtn')?.addEventListener('click', function() {
        if (pendingDeleteUserId) {
            window.location.href = '/urst/admin/delete_user.php?id=' + pendingDeleteUserId;
        }
    });
    
    // ========== ОБРАБОТЧИК ФОРМЫ ДОБАВЛЕНИЯ ==========
    document.getElementById('addUserForm').addEventListener('submit', async function(e) {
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
        
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="loading-spinner"></span> Добавление...';
        submitBtn.disabled = true;
        
        try {
            const response = await fetch('/urst/admin/ajax_add_user.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            
            if (result.success) {
                messageDiv.innerHTML = '<div class="alert-success">' + result.message + '</div>';
                setTimeout(() => {
                    closeAddUserModal();
                    location.reload();
                }, 1500);
            } else {
                messageDiv.innerHTML = '<div class="alert-error">' + result.message + '</div>';
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        } catch (error) {
            messageDiv.innerHTML = '<div class="alert-error">Ошибка при добавлении пользователя</div>';
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });
    
    // ========== ОБРАБОТЧИК ФОРМЫ РЕДАКТИРОВАНИЯ ==========
    document.getElementById('editUserForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const messageDiv = document.getElementById('editModalMessage');
        
        const email = formData.get('email');
        const emailRegex = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
        if (!emailRegex.test(email)) {
            messageDiv.innerHTML = '<div class="alert-error">Введите корректный email</div>';
            return;
        }
        
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="loading-spinner"></span> Сохранение...';
        submitBtn.disabled = true;
        
        try {
            const response = await fetch('/urst/admin/ajax_update_user.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            
            if (result.success) {
                messageDiv.innerHTML = '<div class="alert-success">' + result.message + '</div>';
                
                const userId = document.getElementById('edit_user_id').value;
                const newFullname = document.getElementById('edit_fullname').value;
                const newEmail = document.getElementById('edit_email').value;
                
                const row = document.querySelector(`tr[data-user-id="${userId}"]`);
                if (row) {
                    const nameSpan = row.querySelector('td[data-label="ФИО"] .user-name-cell span');
                    if (nameSpan) {
                        const hasBadge = nameSpan.querySelector('.blocked-badge');
                        const badgeHtml = hasBadge ? '<span class="blocked-badge">Заблокирован</span>' : '';
                        nameSpan.innerHTML = newFullname + badgeHtml;
                    }
                    const emailCell = row.querySelector('td[data-label="Email"]');
                    if (emailCell) emailCell.textContent = newEmail;
                    const loginCell = row.querySelector('td[data-label="Логин"]');
                    if (loginCell) loginCell.textContent = newEmail.split('@')[0];
                }
                
                setTimeout(() => {
                    closeEditModal();
                    messageDiv.innerHTML = '';
                }, 1500);
            } else {
                messageDiv.innerHTML = '<div class="alert-error">' + result.message + '</div>';
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        } catch (error) {
            console.error('Error:', error);
            messageDiv.innerHTML = '<div class="alert-error">Ошибка при сохранении</div>';
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });
    
    // ========== ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ ==========
    function togglePassword(fieldId, button) {
        const field = document.getElementById(fieldId);
        const svg = button.querySelector('.eye-icon');
        
        if (field.type === 'password') {
            field.type = 'text';
            svg.innerHTML = '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path><circle cx="12" cy="12" r="3"></circle>';
        } else {
            field.type = 'password';
            svg.innerHTML = '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path><circle cx="12" cy="12" r="3"></circle><line x1="3" y1="3" x2="21" y2="21" stroke="currentColor" stroke-width="2"/>';
        }
    }
    
    // Маска для телефона
    const phoneInput = document.getElementById('add_phone');
    if (phoneInput) {
        function formatPhone(value) {
            let numbers = value.replace(/\D/g, '');
            if (numbers.length === 0) return '';
            let result = '+7';
            if (numbers.startsWith('7') || numbers.startsWith('8')) {
                numbers = numbers.substring(1);
            }
            numbers = numbers.substring(0, 10);
            if (numbers.length > 0) {
                result += ' (' + numbers.substring(0, Math.min(3, numbers.length));
            }
            if (numbers.length >= 4) {
                result += ') ' + numbers.substring(3, Math.min(6, numbers.length));
            }
            if (numbers.length >= 7) {
                result += '-' + numbers.substring(6, Math.min(8, numbers.length));
            }
            if (numbers.length >= 9) {
                result += '-' + numbers.substring(8, Math.min(10, numbers.length));
            }
            return result;
        }
        
        phoneInput.addEventListener('input', function(e) {
            let oldValue = e.target.value;
            let newValue = formatPhone(oldValue);
            if (oldValue !== newValue) {
                e.target.value = newValue;
            }
        });
    }
    
    // Закрытие по клику на overlay
    document.getElementById('addUserModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeAddUserModal();
    });
    
    document.getElementById('editUserModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeEditModal();
    });
    
    document.getElementById('blockUserModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeBlockModal();
    });
    
    document.getElementById('unblockUserModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeUnblockModal();
    });
    
    document.getElementById('deleteUserModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeDeleteModal();
    });
    
    // Закрытие по Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (document.getElementById('addUserModal')?.style.display === 'flex') closeAddUserModal();
            if (document.getElementById('editUserModal')?.style.display === 'flex') closeEditModal();
            if (document.getElementById('blockUserModal')?.style.display === 'flex') closeBlockModal();
            if (document.getElementById('unblockUserModal')?.style.display === 'flex') closeUnblockModal();
            if (document.getElementById('deleteUserModal')?.style.display === 'flex') closeDeleteModal();
        }
    });
</script>

</body>
</html>