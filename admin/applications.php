<?php
require_once '../includes/db.php';

// Проверка авторизации и прав администратора
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /urst/login.php');
    exit();
}

$admin_id = $_SESSION['user_id'];

// Создаём таблицу для истории комментариев, если её нет
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `admin_comments` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `application_id` int(11) NOT NULL,
            `admin_id` int(11) NOT NULL,
            `old_status` enum('pending','approved','rejected','adjustment') DEFAULT NULL,
            `new_status` enum('pending','approved','rejected','adjustment') NOT NULL,
            `comment` text DEFAULT NULL,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `application_id` (`application_id`),
            KEY `admin_id` (`admin_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (PDOException $e) {
    // Таблица уже существует
}

// Создаём таблицу уведомлений, если её нет
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `notifications` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `application_id` int(11) NOT NULL,
            `title` varchar(255) NOT NULL,
            `message` text NOT NULL,
            `status` enum('unread','read') NOT NULL DEFAULT 'unread',
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `application_id` (`application_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (PDOException $e) {
    // Таблица уже существует
}

// Функция сохранения истории комментариев
function saveAdminCommentHistory($pdo, $application_id, $admin_id, $old_status, $new_status, $comment) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO admin_comments (application_id, admin_id, old_status, new_status, comment, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        return $stmt->execute([$application_id, $admin_id, $old_status, $new_status, $comment]);
    } catch (PDOException $e) {
        error_log("Save history error: " . $e->getMessage());
        return false;
    }
}

// Функция отправки уведомления пользователю
function sendNotification($pdo, $user_id, $application_id, $title, $message) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, application_id, title, message, status, created_at) 
            VALUES (?, ?, ?, ?, 'unread', NOW())
        ");
        return $stmt->execute([$user_id, $application_id, $title, $message]);
    } catch (PDOException $e) {
        error_log("Notification error: " . $e->getMessage());
        return false;
    }
}

// Обработка действий (одобрить/отклонить/корректировка)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['application_id'])) {
    $application_id = (int)$_POST['application_id'];
    $new_status = '';
    $message = '';
    $comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';
    
    // Получаем user_id и текущий статус заявки
    $stmt = $pdo->prepare("SELECT user_id, status, tender_id FROM applications WHERE id = ?");
    $stmt->execute([$application_id]);
    $app_data = $stmt->fetch();
    
    if (!$app_data) {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Заявка не найдена']);
            exit;
        }
        $error = 'Заявка не найдена';
    } else {
        $user_id = $app_data['user_id'];
        $old_status = $app_data['status'];
        $tender_id = $app_data['tender_id'];
        
        // Получаем название тендера для уведомления
        $stmt = $pdo->prepare("SELECT title FROM tenders WHERE id = ?");
        $stmt->execute([$tender_id]);
        $tender = $stmt->fetch();
        $tender_title = $tender ? $tender['title'] : 'Тендер';
        
        if ($_POST['action'] === 'approve') {
            $new_status = 'approved';
            $message = 'Заявка одобрена';
            $notification_title = '✅ Заявка одобрена';
            $notification_message = "Ваша заявка на тендер «{$tender_title}» одобрена администратором." . ($comment ? " Комментарий: {$comment}" : "");
        } elseif ($_POST['action'] === 'reject') {
            $new_status = 'rejected';
            $message = 'Заявка отклонена';
            $notification_title = '❌ Заявка отклонена';
            $notification_message = "Ваша заявка на тендер «{$tender_title}» отклонена." . ($comment ? " Причина: {$comment}" : "");
        } elseif ($_POST['action'] === 'adjustment') {
            $new_status = 'adjustment';
            $message = 'Отправлен запрос на корректировку';
            $notification_title = '✏️ Требуется корректировка';
            $notification_message = "Ваша заявка на тендер «{$tender_title}» требует корректировки." . ($comment ? " Комментарий: {$comment}" : " Пожалуйста, проверьте документы.");
        }
        
        if ($new_status) {
            try {
                // Добавляем колонку admin_comment, если её нет
                $pdo->exec("ALTER TABLE applications ADD COLUMN IF NOT EXISTS admin_comment TEXT DEFAULT NULL");
                
                // Добавляем статус adjustment в ENUM, если его нет
                $pdo->exec("ALTER TABLE applications MODIFY COLUMN status ENUM('pending','approved','rejected','adjustment') DEFAULT 'pending'");
                
                // Обновляем статус и комментарий
                $stmt = $pdo->prepare("UPDATE applications SET status = ?, admin_comment = ? WHERE id = ?");
                $stmt->execute([$new_status, $comment, $application_id]);
                
                // Сохраняем историю комментариев
                saveAdminCommentHistory($pdo, $application_id, $admin_id, $old_status, $new_status, $comment);
                
                // Отправляем уведомление пользователю
                sendNotification($pdo, $user_id, $application_id, $notification_title, $notification_message);
                
                // Получаем обновлённые данные заявки для ответа
                $stmt = $pdo->prepare("
                    SELECT a.*, u.username, u.email, u.phone, t.title as tender_title, t.type as tender_type 
                    FROM applications a 
                    LEFT JOIN users u ON a.user_id = u.id 
                    LEFT JOIN tenders t ON a.tender_id = t.id 
                    WHERE a.id = ?
                ");
                $stmt->execute([$application_id]);
                $updated_app = $stmt->fetch();
                
                // Возвращаем JSON для AJAX-запроса
                if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => true, 
                        'message' => $message, 
                        'status' => $new_status, 
                        'comment' => $comment,
                        'application' => $updated_app
                    ]);
                    exit;
                }
                
                $success = $message;
            } catch (PDOException $e) {
                if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'Ошибка при обновлении статуса: ' . $e->getMessage()]);
                    exit;
                }
                $error = 'Ошибка при обновлении статуса';
            }
        }
    }
}

// Получаем заявки из БД
$stmt = $pdo->prepare("
    SELECT a.*, u.username, u.email, u.phone, t.title as tender_title, t.type as tender_type 
    FROM applications a 
    LEFT JOIN users u ON a.user_id = u.id 
    LEFT JOIN tenders t ON a.tender_id = t.id 
    ORDER BY a.created_at DESC
");
$stmt->execute();
$applications = $stmt->fetchAll();

// Функция для получения инициалов
function getInitials($name) {
    $words = explode(' ', trim($name));
    if (count($words) >= 2) {
        return mb_strtoupper(mb_substr($words[0], 0, 1)) . mb_strtoupper(mb_substr($words[1], 0, 1));
    }
    return mb_strtoupper(mb_substr($name, 0, 2));
}

// Функция для форматирования даты
function formatDate($date) {
    if (!$date) return '—';
    return date('d.m.Y', strtotime($date));
}

// Функция получения истории комментариев
function getCommentsHistory($pdo, $application_id) {
    $stmt = $pdo->prepare("
        SELECT ac.*, u.username as admin_name 
        FROM admin_comments ac 
        LEFT JOIN users u ON ac.admin_id = u.id 
        WHERE ac.application_id = ? 
        ORDER BY ac.created_at DESC
    ");
    $stmt->execute([$application_id]);
    return $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>АО УРСТ — Заявки на тендеры</title>
    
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
        
        /* Карточка заявки */
        .application-card {
            background: white;
            border: 1px solid #e4e8f0;
            border-radius: 16px;
            padding: 20px;
            transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.3s ease;
            cursor: pointer;
        }
        
        .application-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 48px rgba(10, 15, 30, 0.1);
        }
        
        .app-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }
        
        .app-avatar {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        
        .app-info h3 {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 1rem;
            color: #0a0f1e;
            margin-bottom: 4px;
        }
        
        .app-info p {
            font-size: 0.75rem;
            color: #6b7896;
        }
        
        .app-details {
            margin-top: 12px;
        }
        
        .detail-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
            font-size: 0.8rem;
            color: #6b7896;
        }
        
        .detail-row i {
            width: 16px;
            color: #0066ff;
        }
        
        .app-footer {
            margin-top: 16px;
            padding-top: 12px;
            border-top: 1px solid #e4e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .app-date {
            font-size: 0.7rem;
            color: #a0a8b8;
        }
        
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .badge-pending {
            background: #fff3e0;
            color: #ff9800;
        }
        
        .badge-approved {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .badge-rejected {
            background: #ffebee;
            color: #d32f2f;
        }
        
        .badge-adjustment {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        /* Боковая панель */
        .side-panel {
            position: fixed;
            top: 0;
            right: -580px;
            width: 580px;
            height: 100vh;
            background: white;
            box-shadow: -4px 0 24px rgba(0, 0, 0, 0.08);
            z-index: 1001;
            transition: right 0.3s cubic-bezier(0.22, 1, 0.36, 1);
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }
        
        .side-panel.open {
            right: 0;
        }
        
        .panel-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease;
        }
        
        .panel-overlay.open {
            opacity: 1;
            visibility: visible;
        }
        
        .panel-header {
            background: #0a0f1e;
            padding: 20px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .panel-header h2 {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 1.1rem;
            color: #fff;
        }
        
        .panel-close {
            background: none;
            border: none;
            color: #6b7896;
            cursor: pointer;
            padding: 4px;
            transition: color 0.2s;
        }
        
        .panel-close:hover {
            color: #fff;
        }
        
        .panel-body {
            padding: 24px;
            flex: 1;
        }
        
        .panel-section {
            margin-bottom: 24px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e4e8f0;
        }
        
        .panel-section:last-child {
            border-bottom: none;
        }
        
        .panel-section-title {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 0.8rem;
            color: #0a0f1e;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 16px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 12px;
            font-size: 0.85rem;
        }
        
        .info-label {
            color: #6b7896;
            font-weight: 500;
        }
        
        .info-value {
            color: #0a0f1e;
            font-weight: 500;
        }
        
        .message-box {
            background: #f7f8fc;
            border-radius: 12px;
            padding: 16px;
            margin-top: 8px;
            font-size: 0.85rem;
            line-height: 1.5;
            color: #0a0f1e;
        }
        
        .comment-box {
            margin-top: 16px;
        }
        
        .comment-label {
            display: block;
            font-size: 0.75rem;
            font-weight: 600;
            color: #0a0f1e;
            margin-bottom: 8px;
        }
        
        .comment-textarea {
            width: 100%;
            padding: 12px;
            border: 1.5px solid #e4e8f0;
            border-radius: 12px;
            font-family: 'Inter', sans-serif;
            font-size: 0.85rem;
            resize: vertical;
            outline: none;
            transition: border-color 0.2s;
        }
        
        .comment-textarea:focus {
            border-color: #0066ff;
        }
        
        .file-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #0066ff;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            margin-top: 8px;
            cursor: pointer;
        }
        
        .file-link:hover {
            text-decoration: underline;
        }
        
        .action-buttons {
            margin-top: 16px;
        }
        
        .action-row {
            display: flex;
            gap: 12px;
        }
        
        .btn-approve {
            background: #10b981;
            color: #fff;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.8rem;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            width: 100%;
        }
        
        .btn-approve:hover {
            background: #059669;
            transform: translateY(-2px);
        }
        
        .btn-reject {
            background: #ef4444;
            color: #fff;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.8rem;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            width: 100%;
        }
        
        .btn-reject:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }
        
        .btn-adjustment {
            background: #0066ff;
            color: #fff;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.8rem;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            width: 100%;
        }
        
        .btn-adjustment:hover {
            background: #0052cc;
            transform: translateY(-2px);
        }
        
        .status-badge-large {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .admin-comment {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 12px;
            border-radius: 8px;
            margin-top: 12px;
        }
        
        .admin-comment-label {
            font-size: 0.7rem;
            font-weight: 600;
            color: #f59e0b;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        
        .admin-comment-text {
            font-size: 0.8rem;
            color: #0a0f1e;
        }
        
        /* История комментариев */
        .history-item {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 8px;
            transition: all 0.2s;
        }
        
        .history-item:hover {
            background: #f1f3f5;
        }
        
        .history-status-approved {
            border-left: 3px solid #10b981;
        }
        
        .history-status-rejected {
            border-left: 3px solid #ef4444;
        }
        
        .history-status-adjustment {
            border-left: 3px solid #0066ff;
        }
        
        .history-status-pending {
            border-left: 3px solid #ff9800;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        
        /* Модальные окна */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(5, 9, 26, 0.65);
            backdrop-filter: blur(10px);
            z-index: 10000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        
        .modal-container {
            background: white;
            width: 100%;
            max-width: 28rem;
            border-radius: 16px;
            box-shadow: 0 32px 80px rgba(5, 9, 26, 0.25);
            overflow: hidden;
            animation: scaleIn 0.3s cubic-bezier(0.22, 1, 0.36, 1);
        }
        
        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.95);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }
        
        .modal-header {
            background: #0a0f1e;
            padding: 1.25rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h3 {
            font-family: Inter, sans-serif;
            font-weight: 700;
            font-size: 1.05rem;
            color: white;
            margin: 0;
        }
        
        .modal-header p {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.5);
            margin: 0.25rem 0 0 0;
        }
        
        .modal-close {
            color: #6b7896;
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.25rem;
            transition: color 0.2s;
        }
        
        .modal-close:hover {
            color: white;
        }
        
        .modal-body {
            padding: 1.5rem 2rem;
            text-align: center;
        }
        
        .modal-body p {
            font-size: 0.9rem;
            color: #6b7896;
            line-height: 1.5;
            margin-bottom: 24px;
        }
        
        .flex-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
        }
        
        .btn-cancel {
            padding: 10px 24px;
            background: transparent;
            border: 1.5px solid #0066ff;
            color: #0066ff;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-cancel:hover {
            background: rgba(0, 102, 255, 0.1);
            transform: translateY(-2px);
        }
        
        .btn-confirm-approve {
            background: #10b981;
            color: #fff;
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-confirm-approve:hover {
            background: #059669;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }
        
        .btn-confirm-reject {
            background: #ef4444;
            color: #fff;
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-confirm-reject:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }
        
        .btn-confirm-adjustment {
            background: #0066ff;
            color: #fff;
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-confirm-adjustment:hover {
            background: #0052cc;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 102, 255, 0.3);
        }
        
        /* Анимация загрузки */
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
        
        .btn-loading {
            opacity: 0.7;
            cursor: wait !important;
            transform: none !important;
        }
        
        /* Уведомление о доставке */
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
        
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .max-w-7xl { max-width: 80rem; margin: 0 auto; }
        .px-6 { padding-left: 1.5rem; padding-right: 1.5rem; }
        .px-4 { padding-left: 1rem; padding-right: 1rem; }
        .py-4 { padding-top: 1rem; padding-bottom: 1rem; }
        .py-8 { padding-top: 2rem; padding-bottom: 2rem; }
        .mb-4 { margin-bottom: 1rem; }
        .mb-6 { margin-bottom: 1.5rem; }
        .ml-auto { margin-left: auto; }
        .flex { display: flex; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .gap-2 { gap: 0.5rem; }
        .gap-4 { gap: 1rem; }
        .grid { display: grid; }
        .grid-cols-1 { grid-template-columns: repeat(1, minmax(0, 1fr)); }
        .text-sm { font-size: 0.875rem; }
        .rounded-2xl { border-radius: 1rem; }
        .overflow-hidden { overflow: hidden; }
        .bg-white { background: white; }
        .border { border: 1px solid #e4e8f0; }
        .mt-2 { margin-top: 0.5rem; }
        .mt-3 { margin-top: 0.75rem; }
        .text-center { text-align: center; }
        .mx-auto { margin-left: auto; margin-right: auto; }
        .w-full { width: 100%; }
        
        @media (min-width: 768px) {
            .md\:grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .md\:grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        
        @media (min-width: 1024px) {
            .lg\:grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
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
                <div style="font-family: Inter, sans-serif; font-weight: 800; font-size: 1.1rem; color: #fff; letter-spacing: -0.02em;">Заявки на тендеры</div>
                <div style="font-size: 0.78rem; color: rgba(255, 255, 255, 0.4); margin-top: 2px;">Управление заявками участников</div>
            </div>
        </div>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 py-8">
    
    <div id="alertContainer"></div>
    
    <?php if (empty($applications)): ?>
        <div class="text-center py-12 bg-white rounded-2xl border">
            <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <p class="text-gray-500">Пока нет ни одной заявки</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="applicationsGrid">
            <?php foreach ($applications as $app): 
                $initials = getInitials($app['username']);
                $statusClass = $app['status'] == 'pending' ? 'badge-pending' : ($app['status'] == 'approved' ? 'badge-approved' : ($app['status'] == 'adjustment' ? 'badge-adjustment' : 'badge-rejected'));
                $statusText = $app['status'] == 'pending' ? 'На рассмотрении' : ($app['status'] == 'approved' ? 'Одобрена' : ($app['status'] == 'adjustment' ? 'Требуется корректировка' : 'Отклонена'));
                $statusColor = $app['status'] == 'pending' ? '#ff9800' : ($app['status'] == 'approved' ? '#10b981' : ($app['status'] == 'adjustment' ? '#1976d2' : '#ef4444'));
            ?>
                <div class="application-card" data-id="<?= $app['id'] ?>" data-status="<?= $app['status'] ?>" data-company="<?= htmlspecialchars($app['company_name']) ?>" data-username="<?= htmlspecialchars($app['username']) ?>" data-email="<?= htmlspecialchars($app['email']) ?>" data-phone="<?= htmlspecialchars($app['phone']) ?>" data-inn="<?= htmlspecialchars($app['inn']) ?>" data-contact="<?= htmlspecialchars($app['contact_person']) ?>" data-message="<?= htmlspecialchars($app['message']) ?>" data-file="<?= htmlspecialchars($app['file_path']) ?>" data-tender="<?= htmlspecialchars($app['tender_title'] ?? 'Тендер') ?>" data-tender-type="<?= htmlspecialchars($app['tender_type'] ?? '—') ?>" data-created="<?= $app['created_at'] ?>" data-admin-comment="<?= htmlspecialchars($app['admin_comment']) ?>">
                    <div class="app-header">
                        <div class="app-avatar" style="background: <?= $statusColor ?>20; color: <?= $statusColor ?>;">
                            <?= $initials ?>
                        </div>
                        <div class="app-info">
                            <h3><?= htmlspecialchars($app['tender_title'] ?? 'Тендер') ?></h3>
                            <p><?= htmlspecialchars($app['username']) ?></p>
                        </div>
                    </div>
                    
                    <div class="app-details">
                        <div class="detail-row">
                            <i class="fas fa-building"></i>
                            <span><?= htmlspecialchars($app['company_name']) ?></span>
                        </div>
                        <div class="detail-row">
                            <i class="fas fa-envelope"></i>
                            <span><?= htmlspecialchars($app['email']) ?></span>
                        </div>
                        <div class="detail-row">
                            <i class="fas fa-phone"></i>
                            <span><?= htmlspecialchars($app['phone']) ?></span>
                        </div>
                        <?php if ($app['file_path']): ?>
                        <div class="detail-row">
                            <i class="fas fa-paperclip"></i>
                            <span>Есть файл</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="app-footer">
                        <span class="badge <?= $statusClass ?> status-badge-<?= $app['id'] ?>"><?= $statusText ?></span>
                        <span class="app-date"><i class="far fa-clock"></i> <?= formatDate($app['created_at']) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Затемнение -->
<div id="panelOverlay" class="panel-overlay" onclick="closeSidePanel()"></div>

<!-- Боковая панель с деталями -->
<div id="sidePanel" class="side-panel">
    <div class="panel-header">
        <h2>Детали заявки</h2>
        <button class="panel-close" onclick="closeSidePanel()">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 6 6 18"></path>
                <path d="m6 6 12 12"></path>
            </svg>
        </button>
    </div>
    <div class="panel-body" id="panelContent">
        <!-- Контент будет вставлен через JS -->
    </div>
</div>

<!-- Модальное окно подтверждения для Одобрения -->
<div id="modalApprove" class="modal-overlay" style="display: none;">
    <div class="modal-container">
        <div class="modal-header">
            <div>
                <h3>Подтверждение действия</h3>
                <p>Одобрение заявки</p>
            </div>
            <button class="modal-close" onclick="closeModal('modalApprove')">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
            </button>
        </div>
        <div class="modal-body">
            <p>Вы уверены, что хотите <strong>одобрить</strong> эту заявку?</p>
            <div class="flex-buttons">
                <button class="btn-cancel" onclick="closeModal('modalApprove')">Отмена</button>
                <button class="btn-confirm-approve" id="confirmApproveBtn">Да, одобрить</button>
            </div>
        </div>
    </div>
</div>

<!-- Модальное окно подтверждения для Отклонения -->
<div id="modalReject" class="modal-overlay" style="display: none;">
    <div class="modal-container">
        <div class="modal-header">
            <div>
                <h3>Подтверждение действия</h3>
                <p>Отклонение заявки</p>
            </div>
            <button class="modal-close" onclick="closeModal('modalReject')">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
            </button>
        </div>
        <div class="modal-body">
            <p>Вы уверены, что хотите <strong>отклонить</strong> эту заявку?</p>
            <div class="flex-buttons">
                <button class="btn-cancel" onclick="closeModal('modalReject')">Отмена</button>
                <button class="btn-confirm-reject" id="confirmRejectBtn">Да, отклонить</button>
            </div>
        </div>
    </div>
</div>

<!-- Модальное окно подтверждения для Корректировки -->
<div id="modalAdjustment" class="modal-overlay" style="display: none;">
    <div class="modal-container">
        <div class="modal-header">
            <div>
                <h3>Подтверждение действия</h3>
                <p>Запрос на корректировку</p>
            </div>
            <button class="modal-close" onclick="closeModal('modalAdjustment')">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
            </button>
        </div>
        <div class="modal-body">
            <p>Отправить запрос на корректировку заявки?</p>
            <div class="flex-buttons">
                <button class="btn-cancel" onclick="closeModal('modalAdjustment')">Отмена</button>
                <button class="btn-confirm-adjustment" id="confirmAdjustmentBtn">Да, отправить</button>
            </div>
        </div>
    </div>
</div>

<script>
    let currentApplicationData = null;
    let currentApplicationCard = null;
    let pendingAction = null;
    let currentComment = '';
    
    function showNotificationToast(message) {
        const toast = document.createElement('div');
        toast.className = 'notification-toast';
        toast.innerHTML = `<i class="fas fa-check-circle" style="margin-right: 8px;"></i> ${escapeHtml(message)}`;
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.remove();
        }, 3000);
    }
    
    // ========== ФУНКЦИЯ ДЛЯ ПРИНУДИТЕЛЬНОГО СКАЧИВАНИЯ ФАЙЛА ==========
    async function downloadFile(filePath, fileName) {
        if (!filePath) {
            showAlert('Файл не найден', 'error');
            return;
        }
        
        showNotificationToast('⏳ Подготовка файла к скачиванию...');
        
        try {
            const response = await fetch('/urst/admin/download_file.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: `file_path=${encodeURIComponent(filePath)}`
            });
            
            if (response.ok) {
                const blob = await response.blob();
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = fileName;
                document.body.appendChild(a);
                a.click();
                
                setTimeout(() => {
                    document.body.removeChild(a);
                    window.URL.revokeObjectURL(url);
                }, 100);
                
                showNotificationToast('✅ Файл успешно скачан!');
            } else {
                const result = await response.json();
                showAlert(result.message || 'Ошибка при скачивании файла', 'error');
            }
        } catch (error) {
            console.error('Download error:', error);
            showAlert('Произошла ошибка при скачивании файла', 'error');
        }
    }
    
    async function loadCommentsHistory(applicationId) {
        try {
            const response = await fetch(`/urst/admin/get_comments_history.php?app_id=${applicationId}`);
            const data = await response.json();
            return data.comments || [];
        } catch (error) {
            console.error('Error loading history:', error);
            return [];
        }
    }
    
    function getStatusClass(status) {
        switch(status) {
            case 'approved': return 'badge-approved';
            case 'rejected': return 'badge-rejected';
            case 'adjustment': return 'badge-adjustment';
            default: return 'badge-pending';
        }
    }
    
    function getStatusText(status) {
        switch(status) {
            case 'approved': return 'Одобрена';
            case 'rejected': return 'Отклонена';
            case 'adjustment': return 'Требуется корректировка';
            default: return 'На рассмотрении';
        }
    }
    
    function openSidePanel(cardElement) {
        currentApplicationCard = cardElement;
        
        currentApplicationData = {
            id: cardElement.dataset.id,
            status: cardElement.dataset.status,
            username: cardElement.dataset.username,
            company_name: cardElement.dataset.company,
            email: cardElement.dataset.email,
            phone: cardElement.dataset.phone,
            inn: cardElement.dataset.inn,
            contact_person: cardElement.dataset.contact,
            message: cardElement.dataset.message,
            file_path: cardElement.dataset.file,
            tender_title: cardElement.dataset.tender,
            tender_type: cardElement.dataset.tenderType,
            created_at: cardElement.dataset.created,
            admin_comment: cardElement.dataset.adminComment
        };
        
        currentComment = currentApplicationData.admin_comment || '';
        
        let statusText = getStatusText(currentApplicationData.status);
        let statusClass = getStatusClass(currentApplicationData.status);
        
        let fileHtml = '';
        if (currentApplicationData.file_path && currentApplicationData.file_path !== '') {
            const fileName = currentApplicationData.file_path.split('/').pop();
            fileHtml = `
                <div class="panel-section">
                    <div class="panel-section-title">Прикреплённые файлы</div>
                    <a href="#" onclick="downloadFile('${currentApplicationData.file_path}', '${fileName}'); return false;" class="file-link">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 10v6m0 0l-3-3m3 3l3-3m-6 4H5a2 2 0 01-2-2V7a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V17a2 2 0 01-2 2z"/>
                        </svg>
                        Скачать файл: ${escapeHtml(fileName)}
                    </a>
                </div>
            `;
        }
        
        let adminCommentHtml = '';
        if (currentApplicationData.admin_comment && currentApplicationData.admin_comment !== '') {
            adminCommentHtml = `
                <div class="admin-comment">
                    <div class="admin-comment-label">Последний комментарий администратора:</div>
                    <div class="admin-comment-text">${escapeHtml(currentApplicationData.admin_comment)}</div>
                </div>
            `;
        }
        
        const commentFormHtml = `
            <div class="comment-box">
                <label class="comment-label">Комментарий для участника</label>
                <textarea id="adjustmentComment" class="comment-textarea" rows="3" placeholder="Укажите комментарий к решению...">${escapeHtml(currentComment)}</textarea>
            </div>
        `;
        
        const buttonsHtml = `
            <div class="action-buttons">
                <div class="action-row">
                    <button type="button" class="btn-approve" onclick="showConfirmModal('approve')">
                        <i class="fas fa-check-circle"></i> Одобрить
                    </button>
                    <button type="button" class="btn-reject" onclick="showConfirmModal('reject')">
                        <i class="fas fa-times-circle"></i> Отклонить
                    </button>
                    <button type="button" class="btn-adjustment" onclick="showConfirmModal('adjustment')">
                        <i class="fas fa-edit"></i> Корректировка
                    </button>
                </div>
            </div>
        `;
        
        const content = `
            <div class="panel-section">
                <div class="info-grid">
                    <div class="info-label">Тендер:</div>
                    <div class="info-value">${escapeHtml(currentApplicationData.tender_title || '—')}</div>
                    
                    <div class="info-label">Тип тендера:</div>
                    <div class="info-value">${escapeHtml(currentApplicationData.tender_type || '—')}</div>
                    
                    <div class="info-label">Статус:</div>
                    <div class="info-value"><span class="status-badge-large ${statusClass}" id="panelStatusBadge">${statusText}</span></div>
                </div>
            </div>
            
            <div class="panel-section">
                <div class="panel-section-title">Информация о заявителе</div>
                <div class="info-grid">
                    <div class="info-label">ФИО:</div>
                    <div class="info-value">${escapeHtml(currentApplicationData.username)}</div>
                    
                    <div class="info-label">Компания:</div>
                    <div class="info-value">${escapeHtml(currentApplicationData.company_name)}</div>
                    
                    <div class="info-label">ИНН:</div>
                    <div class="info-value">${escapeHtml(currentApplicationData.inn)}</div>
                    
                    <div class="info-label">Контактное лицо:</div>
                    <div class="info-value">${escapeHtml(currentApplicationData.contact_person)}</div>
                    
                    <div class="info-label">Телефон:</div>
                    <div class="info-value">${escapeHtml(currentApplicationData.phone)}</div>
                    
                    <div class="info-label">Email:</div>
                    <div class="info-value">${escapeHtml(currentApplicationData.email)}</div>
                </div>
            </div>
            
            ${currentApplicationData.message && currentApplicationData.message !== '' ? `
            <div class="panel-section">
                <div class="panel-section-title">Сопроводительное письмо</div>
                <div class="message-box">${escapeHtml(currentApplicationData.message).replace(/\n/g, '<br>')}</div>
            </div>
            ` : ''}
            
            ${fileHtml}
            
            <div class="panel-section" id="historySection">
                <div class="panel-section-title">История ответов администратора</div>
                <div id="historyContainer">Загрузка...</div>
            </div>
            
            ${adminCommentHtml}
            
            <div class="panel-section">
                <div class="info-grid">
                    <div class="info-label">Дата подачи:</div>
                    <div class="info-value">${new Date(currentApplicationData.created_at).toLocaleString('ru-RU')}</div>
                </div>
            </div>
            
            ${commentFormHtml}
            
            ${buttonsHtml}
        `;
        
        document.getElementById('panelContent').innerHTML = content;
        document.getElementById('sidePanel').classList.add('open');
        document.getElementById('panelOverlay').classList.add('open');
        document.body.style.overflow = 'hidden';
        
        loadCommentsHistoryIntoPanel(currentApplicationData.id);
    }
    
    async function loadCommentsHistoryIntoPanel(applicationId) {
        const historyContainer = document.getElementById('historyContainer');
        if (!historyContainer) return;
        
        historyContainer.innerHTML = '<div class="text-gray-500 text-sm">Загрузка истории...</div>';
        
        try {
            const response = await fetch(`/urst/admin/get_comments_history.php?app_id=${applicationId}`);
            
            if (!response.ok) {
                throw new Error('Ошибка загрузки истории');
            }
            
            const data = await response.json();
            
            if (data.comments && data.comments.length > 0) {
                let historyHtml = '';
                data.comments.forEach(comment => {
                    let statusClass = '';
                    let statusText = '';
                    let icon = '';
                    
                    switch(comment.new_status) {
                        case 'approved':
                            statusClass = 'history-status-approved';
                            statusText = '✅ Одобрено';
                            icon = '✅';
                            break;
                        case 'rejected':
                            statusClass = 'history-status-rejected';
                            statusText = '❌ Отклонено';
                            icon = '❌';
                            break;
                        case 'adjustment':
                            statusClass = 'history-status-adjustment';
                            statusText = '✏️ Требуется корректировка';
                            icon = '✏️';
                            break;
                        default:
                            statusClass = 'history-status-pending';
                            statusText = '📝 На рассмотрении';
                            icon = '📝';
                    }
                    
                    historyHtml += `
                        <div class="history-item ${statusClass}">
                            <div class="flex justify-between items-center mb-1">
                                <span class="text-xs font-semibold" style="color: ${comment.new_status === 'approved' ? '#10b981' : (comment.new_status === 'rejected' ? '#ef4444' : '#0066ff')}">
                                    ${icon} ${statusText}
                                </span>
                                <span class="text-xs text-gray-400">${new Date(comment.created_at).toLocaleString('ru-RU')}</span>
                            </div>
                            ${comment.comment ? `<p class="text-sm text-gray-700 mt-1">${escapeHtml(comment.comment)}</p>` : ''}
                            <div class="text-xs text-gray-400 mt-1">
                                Администратор: ${escapeHtml(comment.admin_name || 'АО УРСТ')}
                            </div>
                        </div>
                    `;
                });
                historyContainer.innerHTML = historyHtml;
            } else {
                historyContainer.innerHTML = '<div class="text-gray-500 text-sm">Нет записей в истории</div>';
            }
        } catch (error) {
            console.error('Error loading history:', error);
            historyContainer.innerHTML = '<div class="text-gray-500 text-sm">Ошибка загрузки истории</div>';
        }
    }
    
    function showConfirmModal(action) {
        pendingAction = action;
        
        const comment = document.getElementById('adjustmentComment')?.value || '';
        currentComment = comment;
        
        if (action === 'approve') {
            document.getElementById('modalApprove').style.display = 'flex';
        } else if (action === 'reject') {
            document.getElementById('modalReject').style.display = 'flex';
        } else if (action === 'adjustment') {
            document.getElementById('modalAdjustment').style.display = 'flex';
        }
        
        document.body.style.overflow = 'hidden';
    }
    
    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
        document.body.style.overflow = '';
        pendingAction = null;
    }
    
    function showAlert(message, type = 'success') {
        const alertContainer = document.getElementById('alertContainer');
        const alertClass = type === 'success' ? 'alert-success' : 'alert-error';
        const alertHtml = `<div class="${alertClass}" id="tempAlert">${escapeHtml(message)}</div>`;
        alertContainer.innerHTML = alertHtml;
        
        setTimeout(() => {
            const alert = document.getElementById('tempAlert');
            if (alert) alert.remove();
        }, 3000);
    }
    
    function updateApplicationStatus(applicationId, newStatus, adminComment = null, updatedApp = null) {
        const card = document.querySelector(`.application-card[data-id="${applicationId}"]`);
        if (card) {
            card.dataset.status = newStatus;
            
            let statusText = '';
            let statusClass = '';
            let statusColor = '';
            
            if (newStatus === 'approved') {
                statusText = 'Одобрена';
                statusClass = 'badge-approved';
                statusColor = '#10b981';
            } else if (newStatus === 'rejected') {
                statusText = 'Отклонена';
                statusClass = 'badge-rejected';
                statusColor = '#ef4444';
            } else if (newStatus === 'adjustment') {
                statusText = 'Требуется корректировка';
                statusClass = 'badge-adjustment';
                statusColor = '#1976d2';
            } else {
                statusText = 'На рассмотрении';
                statusClass = 'badge-pending';
                statusColor = '#ff9800';
            }
            
            const statusBadge = card.querySelector(`.status-badge-${applicationId}`);
            if (statusBadge) {
                statusBadge.textContent = statusText;
                statusBadge.className = `badge ${statusClass} status-badge-${applicationId}`;
            }
            
            const avatar = card.querySelector('.app-avatar');
            if (avatar) {
                avatar.style.background = `${statusColor}20`;
                avatar.style.color = statusColor;
            }
            
            if (adminComment !== null) {
                card.dataset.adminComment = adminComment;
            }
        }
        
        const panelStatusBadge = document.getElementById('panelStatusBadge');
        if (panelStatusBadge) {
            let newStatusText = '';
            let newStatusClass = '';
            if (newStatus === 'approved') {
                newStatusText = 'Одобрена';
                newStatusClass = 'badge-approved';
            } else if (newStatus === 'rejected') {
                newStatusText = 'Отклонена';
                newStatusClass = 'badge-rejected';
            } else if (newStatus === 'adjustment') {
                newStatusText = 'Требуется корректировка';
                newStatusClass = 'badge-adjustment';
            } else {
                newStatusText = 'На рассмотрении';
                newStatusClass = 'badge-pending';
            }
            panelStatusBadge.textContent = newStatusText;
            panelStatusBadge.className = `status-badge-large ${newStatusClass}`;
        }
        
        if (adminComment !== null && adminComment !== '') {
            let adminCommentDiv = document.querySelector('.admin-comment');
            if (!adminCommentDiv) {
                const historySection = document.getElementById('historySection');
                if (historySection && historySection.nextSibling) {
                    const newCommentHtml = `
                        <div class="admin-comment">
                            <div class="admin-comment-label">Последний комментарий администратора:</div>
                            <div class="admin-comment-text">${escapeHtml(adminComment)}</div>
                        </div>
                    `;
                    historySection.insertAdjacentHTML('afterend', newCommentHtml);
                }
            } else {
                const adminCommentText = adminCommentDiv.querySelector('.admin-comment-text');
                if (adminCommentText) {
                    adminCommentText.innerHTML = escapeHtml(adminComment);
                }
            }
        }
        
        loadCommentsHistoryIntoPanel(applicationId);
        
        const commentTextarea = document.getElementById('adjustmentComment');
        if (commentTextarea) {
            commentTextarea.value = '';
        }
        currentComment = '';
    }
    
    async function submitAction() {
        if (!pendingAction) return;
        
        const applicationId = currentApplicationData.id;
        const action = pendingAction;
        
        let modalId = '';
        if (action === 'approve') modalId = 'modalApprove';
        else if (action === 'reject') modalId = 'modalReject';
        else if (action === 'adjustment') modalId = 'modalAdjustment';
        closeModal(modalId);
        
        const buttons = document.querySelectorAll('.btn-approve, .btn-reject, .btn-adjustment');
        buttons.forEach(btn => {
            btn.classList.add('btn-loading');
            const originalText = btn.innerHTML;
            btn.innerHTML = `<span class="loading-spinner"></span>${originalText}`;
            btn.disabled = true;
        });
        
        try {
            const formData = new URLSearchParams();
            formData.append('application_id', applicationId);
            formData.append('action', action);
            formData.append('comment', currentComment);
            
            const response = await fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData.toString()
            });
            
            const result = await response.json();
            
            if (result.success) {
                showAlert(result.message, 'success');
                showNotificationToast(`✅ Уведомление отправлено пользователю!`);
                updateApplicationStatus(applicationId, result.status, result.comment, result.application);
            } else {
                showAlert(result.message, 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showAlert('Произошла ошибка при отправке запроса', 'error');
        } finally {
            buttons.forEach(btn => {
                btn.classList.remove('btn-loading');
                btn.disabled = false;
                if (action === 'approve') btn.innerHTML = '<i class="fas fa-check-circle"></i> Одобрить';
                else if (action === 'reject') btn.innerHTML = '<i class="fas fa-times-circle"></i> Отклонить';
                else if (action === 'adjustment') btn.innerHTML = '<i class="fas fa-edit"></i> Корректировка';
            });
        }
        
        pendingAction = null;
    }
    
    function closeSidePanel() {
        document.getElementById('sidePanel').classList.remove('open');
        document.getElementById('panelOverlay').classList.remove('open');
        document.body.style.overflow = '';
        currentApplicationData = null;
        currentApplicationCard = null;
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
    
    document.getElementById('confirmApproveBtn')?.addEventListener('click', function() {
        submitAction();
    });
    
    document.getElementById('confirmRejectBtn')?.addEventListener('click', function() {
        submitAction();
    });
    
    document.getElementById('confirmAdjustmentBtn')?.addEventListener('click', function() {
        submitAction();
    });
    
    document.querySelectorAll('.application-card').forEach(card => {
        card.addEventListener('click', function(e) {
            if (!this.closest('.modal-overlay')) {
                openSidePanel(this);
            }
        });
    });
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modals = ['modalApprove', 'modalReject', 'modalAdjustment'];
            for (let modalId of modals) {
                const modal = document.getElementById(modalId);
                if (modal && modal.style.display === 'flex') {
                    closeModal(modalId);
                }
            }
            if (document.getElementById('sidePanel').classList.contains('open')) {
                closeSidePanel();
            }
        }
    });
    
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
                document.body.style.overflow = '';
            }
        });
    });
</script>

</body>
</html>