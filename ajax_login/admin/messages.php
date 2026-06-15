<?php
require_once '../includes/db.php';

// Проверка авторизации и прав администратора
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /urst/login.php');
    exit();
}

// ========== ОБРАБОТКА AJAX-ЗАПРОСОВ (ДОЛЖНА БЫТЬ ПЕРВОЙ) ==========

// Отметить сообщение как прочитанное (AJAX)
if (isset($_GET['mark_read']) && isset($_GET['id'])) {
    header('Content-Type: application/json');
    $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    echo json_encode(['success' => true]);
    exit;
}

// Обработка ответа на сообщение (AJAX POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reply') {
    header('Content-Type: application/json');
    
    $message_id = (int)$_POST['message_id'];
    $reply_text = trim($_POST['reply_text'] ?? '');
    
    if (empty($reply_text)) {
        echo json_encode(['success' => false, 'message' => 'Введите текст ответа']);
        exit;
    }
    
    try {
        // Обновляем сообщение: помечаем как прочитанное и добавляем ответ
        $stmt = $pdo->prepare("
            UPDATE messages 
            SET is_read = 1, 
                admin_reply = ?, 
                admin_reply_date = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$reply_text, $message_id]);
        
        // Получаем обновлённое количество непрочитанных сообщений
        $stmt = $pdo->query("SELECT COUNT(*) FROM messages WHERE is_read = 0");
        $unread_count = (int)$stmt->fetchColumn();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Ответ успешно отправлен',
            'unread_count' => $unread_count
        ]);
        exit;
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Ошибка при отправке ответа: ' . $e->getMessage()]);
        exit;
    }
}

// ========== ОСНОВНОЙ КОД СТРАНИЦЫ ==========

// Получаем все сообщения
$stmt = $pdo->prepare("
    SELECT * FROM messages 
    ORDER BY 
        CASE WHEN is_read = 0 THEN 0 ELSE 1 END,
        created_at DESC
");
$stmt->execute();
$messages = $stmt->fetchAll();

// Подсчёт непрочитанных сообщений
$unread_count = 0;
foreach ($messages as $msg) {
    if ($msg['is_read'] == 0) $unread_count++;
}

// Функция для форматирования даты
function formatDateTime($date) {
    if (!$date) return '—';
    return date('d.m.Y H:i', strtotime($date));
}

// Функция для обрезания текста
function truncate($text, $length = 100) {
    if (mb_strlen($text) <= $length) return $text;
    return mb_substr($text, 0, $length) . '...';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Сообщения — Админ-панель АО УРСТ</title>
    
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
            -webkit-font-smoothing: antialiased;
        }
        
        .admin-header {
            background: #0a0f1e;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .message-card {
            background: white;
            border: 1px solid #e4e8f0;
            border-radius: 16px;
            padding: 20px;
            transition: all 0.3s cubic-bezier(0.22, 1, 0.36, 1);
            cursor: pointer;
            width: 100%;
            text-align: left;
        }
        
        .message-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(10, 15, 30, 0.08);
            border-color: #0066ff;
        }
        
        .message-card.unread {
            border-left: 4px solid #0066ff;
            background: linear-gradient(to right, #fff, #f8faff);
        }
        
        .message-avatar {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: #f0f4ff;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .message-avatar i {
            font-size: 1.2rem;
            color: #0066ff;
        }
        
        .message-sender {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 0.95rem;
            color: #0a0f1e;
        }
        
        .message-subject {
            font-size: 0.85rem;
            font-weight: 600;
            color: #0a0f1e;
            margin-top: 4px;
        }
        
        .message-preview {
            font-size: 0.8rem;
            color: #6b7896;
            margin-top: 8px;
            line-height: 1.4;
        }
        
        .message-date {
            font-size: 0.7rem;
            color: #a0a8b8;
            flex-shrink: 0;
            margin-left: 20px;
        }
        
        .unread-dot {
            width: 8px;
            height: 8px;
            background: #0066ff;
            border-radius: 50%;
            flex-shrink: 0;
        }
        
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
            max-width: 680px;
            border-radius: 20px;
            box-shadow: 0 32px 80px rgba(5, 9, 26, 0.25);
            overflow: hidden;
            animation: scaleIn 0.3s cubic-bezier(0.22, 1, 0.36, 1);
        }
        
        @keyframes scaleIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        
        .modal-header {
            background: #0a0f1e;
            padding: 20px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h2 {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 1.1rem;
            color: #fff;
        }
        
        .modal-close {
            background: none;
            border: none;
            color: #6b7896;
            cursor: pointer;
            padding: 4px;
            transition: color 0.2s;
        }
        
        .modal-close:hover { color: #fff; }
        
        .modal-body {
            padding: 24px;
            max-height: 60vh;
            overflow-y: auto;
        }
        
        .modal-footer {
            padding: 20px 24px;
            border-top: 1px solid #e4e8f0;
            background: #fafbfc;
        }
        
        .reply-textarea {
            width: 100%;
            padding: 12px 16px;
            border: 1.5px solid #e4e8f0;
            border-radius: 12px;
            font-family: 'Golos Text', sans-serif;
            font-size: 0.85rem;
            resize: vertical;
            outline: none;
            transition: border-color 0.2s;
        }
        
        .reply-textarea:focus {
            border-color: #0066ff;
        }
        
        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #0066ff;
            color: #fff;
            font-weight: 600;
            font-size: 0.8rem;
            padding: 10px 20px;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-primary:hover {
            background: #0052cc;
            transform: translateY(-1px);
        }
        
        .btn-secondary {
            background: transparent;
            color: #6b7896;
            font-weight: 600;
            font-size: 0.8rem;
            padding: 10px 20px;
            border-radius: 10px;
            border: 1.5px solid #e4e8f0;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-secondary:hover { background: #f7f8fc; }
        
        .info-row {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #e4e8f0;
        }
        
        .info-label {
            width: 100px;
            font-size: 0.75rem;
            font-weight: 600;
            color: #6b7896;
            flex-shrink: 0;
        }
        
        .info-value {
            flex: 1;
            font-size: 0.85rem;
            color: #0a0f1e;
            word-break: break-word;
        }
        
        .message-content {
            background: #f7f8fc;
            border-radius: 12px;
            padding: 16px;
            margin: 16px 0;
            font-size: 0.9rem;
            line-height: 1.6;
            color: #0a0f1e;
        }
        
        .admin-reply {
            background: #e8f5e9;
            border-left: 4px solid #10b981;
            border-radius: 12px;
            padding: 16px;
            margin-top: 16px;
        }
        
        .admin-reply-label {
            font-size: 0.7rem;
            font-weight: 700;
            color: #2e7d32;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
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
        
        .btn-loading {
            opacity: 0.7;
            cursor: wait !important;
            transform: none !important;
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
        
        .reply-indicator {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.65rem;
            color: #10b981;
            background: #e8f5e9;
            padding: 4px 10px;
            border-radius: 20px;
            width: fit-content;
            margin-top: 8px;
        }
        
        .max-w-7xl { max-width: 80rem; margin: 0 auto; }
        .px-6 { padding-left: 1.5rem; padding-right: 1.5rem; }
        .px-4 { padding-left: 1rem; padding-right: 1rem; }
        .py-4 { padding-top: 1rem; padding-bottom: 1rem; }
        .py-8 { padding-top: 2rem; padding-bottom: 2rem; }
        .flex { display: flex; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .gap-3 { gap: 0.75rem; }
        .gap-4 { gap: 1rem; }
        .grid { display: grid; }
        .grid-cols-1 { grid-template-columns: repeat(1, minmax(0, 1fr)); }
        .mb-2 { margin-bottom: 0.5rem; }
        .mb-4 { margin-bottom: 1rem; }
        .mt-2 { margin-top: 0.5rem; }
        .mt-4 { margin-top: 1rem; }
        .text-center { text-align: center; }
        .text-sm { font-size: 0.875rem; }
        .text-xs { font-size: 0.75rem; }
        .font-semibold { font-weight: 600; }
        
        @media (min-width: 768px) {
            .md\:grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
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
                <div style="font-family: Inter, sans-serif; font-weight: 800; font-size: 1.1rem; color: #fff; letter-spacing: -0.02em;">Входящие сообщения</div>
                <div style="font-size: 0.78rem; color: rgba(255, 255, 255, 0.4); margin-top: 2px;">Обращения от пользователей · Непрочитанных: <span id="unreadCounter"><?= $unread_count ?></span></div>
            </div>
        </div>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 py-8">
    <div id="alertContainer"></div>
    
    <?php if (empty($messages)): ?>
        <div class="text-center py-12 bg-white rounded-2xl border">
            <i class="fas fa-envelope-open-text" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 16px;"></i>
            <p style="color: #6b7896;">Нет входящих сообщений</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="messagesGrid">
            <?php foreach ($messages as $msg): ?>
                <div class="message-card <?= $msg['is_read'] == 0 ? 'unread' : '' ?>" 
                     data-id="<?= $msg['id'] ?>"
                     data-fio="<?= htmlspecialchars($msg['fio']) ?>"
                     data-email="<?= htmlspecialchars($msg['email']) ?>"
                     data-phone="<?= htmlspecialchars($msg['phone']) ?>"
                     data-company="<?= htmlspecialchars($msg['company'] ?? '—') ?>"
                     data-subject="<?= htmlspecialchars($msg['subject'] ?? 'Без темы') ?>"
                     data-message="<?= htmlspecialchars($msg['message']) ?>"
                     data-created="<?= $msg['created_at'] ?>"
                     data-admin-reply="<?= htmlspecialchars($msg['admin_reply'] ?? '') ?>"
                     data-is-read="<?= $msg['is_read'] ?>">
                    <div class="flex items-start gap-3">
                        <div class="message-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="message-sender"><?= htmlspecialchars($msg['fio']) ?></span>
                                <span class="message-date"><?= formatDateTime($msg['created_at']) ?></span>
                            </div>
                            <div class="message-subject">
                                <?= htmlspecialchars($msg['subject'] ?? 'Без темы') ?>
                            </div>
                            <div class="message-preview">
                                <?= truncate($msg['message'], 120) ?>
                            </div>
                            <?php if ($msg['is_read'] == 0): ?>
                                <div class="flex items-center gap-2 mt-2">
                                    <div class="unread-dot"></div>
                                    <span style="font-size: 0.65rem; color: #0066ff; font-weight: 500;">Новое</span>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($msg['admin_reply'])): ?>
                                <div class="reply-indicator">
                                    <i class="fas fa-reply"></i> Ответ отправлен
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Модальное окно -->
<div id="messageModal" class="modal-overlay" style="display: none;">
    <div class="modal-container">
        <div class="modal-header">
            <h2>Детали сообщения</h2>
            <button class="modal-close" onclick="closeModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 6 6 18"></path>
                    <path d="m6 6 12 12"></path>
                </svg>
            </button>
        </div>
        <div class="modal-body" id="modalContent"></div>
        <div class="modal-footer">
            <form id="replyForm">
                <input type="hidden" name="action" value="reply">
                <input type="hidden" name="message_id" id="replyMessageId">
                <textarea name="reply_text" id="replyText" class="reply-textarea" rows="4" placeholder="Введите ответ на сообщение..."></textarea>
                <div class="flex justify-end gap-3 mt-4">
                    <button type="button" class="btn-secondary" onclick="closeModal()">Отмена</button>
                    <button type="submit" class="btn-primary" id="sendReplyBtn">
                        <i class="fas fa-paper-plane"></i> Отправить ответ
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    let currentMessageId = null;
    
    function showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `notification-toast ${type === 'error' ? 'error' : ''}`;
        toast.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i> ${escapeHtml(message)}`;
        document.body.appendChild(toast);
        
        setTimeout(() => {
            if (toast.parentElement) toast.remove();
        }, 3000);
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
    
    function formatDate(dateStr) {
        const date = new Date(dateStr);
        return date.toLocaleString('ru-RU', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }
    
    function updateUnreadCounter(count) {
        const counterSpan = document.getElementById('unreadCounter');
        if (counterSpan) {
            counterSpan.textContent = count;
        }
        
        // Также обновляем favicon badge (если нужно)
        if (count > 0) {
            document.title = `(${count}) Сообщения — Админ-панель АО УРСТ`;
        } else {
            document.title = 'Сообщения — Админ-панель АО УРСТ';
        }
    }
    
    function decrementUnreadCounter() {
        const counterSpan = document.getElementById('unreadCounter');
        if (counterSpan) {
            let current = parseInt(counterSpan.textContent) || 0;
            let newCount = Math.max(0, current - 1);
            updateUnreadCounter(newCount);
        }
    }
    
    function openModal(messageData) {
        currentMessageId = messageData.id;
        document.getElementById('replyMessageId').value = messageData.id;
        document.getElementById('replyText').value = '';
        
        let adminReplyHtml = '';
        if (messageData.adminReply && messageData.adminReply !== '') {
            adminReplyHtml = `
                <div class="admin-reply">
                    <div class="admin-reply-label">
                        <i class="fas fa-reply-all"></i> Ваш ответ от ${formatDate(messageData.created)}
                    </div>
                    <p>${escapeHtml(messageData.adminReply).replace(/\n/g, '<br>')}</p>
                </div>
            `;
        }
        
        const content = `
            <div class="info-row">
                <div class="info-label">Отправитель</div>
                <div class="info-value">
                    <strong>${escapeHtml(messageData.fio)}</strong><br>
                    <span style="font-size: 0.75rem; color: #6b7896;">${escapeHtml(messageData.email)}</span>
                </div>
            </div>
            <div class="info-row">
                <div class="info-label">Телефон</div>
                <div class="info-value">${escapeHtml(messageData.phone)}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Компания</div>
                <div class="info-value">${escapeHtml(messageData.company)}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Тема</div>
                <div class="info-value">${escapeHtml(messageData.subject)}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Дата</div>
                <div class="info-value">${formatDate(messageData.created)}</div>
            </div>
            <div class="message-content">
                ${escapeHtml(messageData.message).replace(/\n/g, '<br>')}
            </div>
            ${adminReplyHtml}
        `;
        
        document.getElementById('modalContent').innerHTML = content;
        document.getElementById('messageModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
        // Если сообщение непрочитанное, отмечаем как прочитанное
        if (messageData.isRead == 0) {
            markAsRead(messageData.id);
        }
    }
    
    function closeModal() {
        document.getElementById('messageModal').style.display = 'none';
        document.body.style.overflow = '';
        currentMessageId = null;
    }
    
    async function markAsRead(messageId) {
        try {
            await fetch(`/urst/admin/messages.php?mark_read=1&id=${messageId}`);
            const card = document.querySelector(`.message-card[data-id="${messageId}"]`);
            if (card) {
                card.classList.remove('unread');
                const unreadIndicator = card.querySelector('.flex.items-center.gap-2.mt-2');
                if (unreadIndicator) {
                    unreadIndicator.remove();
                }
                // Обновляем data-is-read атрибут
                card.dataset.isRead = '1';
            }
            decrementUnreadCounter();
        } catch (error) {
            console.error('Error marking as read:', error);
        }
    }
    
    // Клик по карточке
    document.querySelectorAll('.message-card').forEach(card => {
        card.addEventListener('click', function(e) {
            if (e.target.closest('.btn-reply')) return;
            
            const messageData = {
                id: this.dataset.id,
                fio: this.dataset.fio,
                email: this.dataset.email,
                phone: this.dataset.phone,
                company: this.dataset.company,
                subject: this.dataset.subject,
                message: this.dataset.message,
                created: this.dataset.created,
                adminReply: this.dataset.adminReply || '',
                isRead: parseInt(this.dataset.isRead)
            };
            openModal(messageData);
        });
    });
    
    // Отправка ответа
    document.getElementById('replyForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const messageId = document.getElementById('replyMessageId').value;
        const replyText = document.getElementById('replyText').value;
        
        if (!replyText.trim()) {
            showToast('Введите текст ответа', 'error');
            return;
        }
        
        const submitBtn = document.getElementById('sendReplyBtn');
        const originalHtml = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="loading-spinner"></span> Отправка...';
        submitBtn.disabled = true;
        submitBtn.classList.add('btn-loading');
        
        try {
            const formData = new URLSearchParams();
            formData.append('action', 'reply');
            formData.append('message_id', messageId);
            formData.append('reply_text', replyText);
            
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
                showToast(result.message, 'success');
                
                // Обновляем карточку
                const card = document.querySelector(`.message-card[data-id="${messageId}"]`);
                if (card) {
                    card.dataset.adminReply = replyText;
                    card.dataset.isRead = '1';
                    card.classList.remove('unread');
                    
                    // Удаляем индикатор "Новое" если есть
                    const unreadIndicator = card.querySelector('.flex.items-center.gap-2.mt-2');
                    if (unreadIndicator) unreadIndicator.remove();
                    
                    // Добавляем или обновляем индикатор ответа
                    let replyIndicator = card.querySelector('.reply-indicator');
                    if (!replyIndicator) {
                        const indicator = document.createElement('div');
                        indicator.className = 'reply-indicator';
                        indicator.innerHTML = '<i class="fas fa-reply"></i> Ответ отправлен';
                        card.querySelector('.flex-1').appendChild(indicator);
                    }
                }
                
                // Обновляем счётчик непрочитанных из ответа сервера
                if (result.unread_count !== undefined) {
                    updateUnreadCounter(result.unread_count);
                } else {
                    decrementUnreadCounter();
                }
                
                closeModal();
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Ошибка при отправке ответа', 'error');
        } finally {
            submitBtn.innerHTML = originalHtml;
            submitBtn.disabled = false;
            submitBtn.classList.remove('btn-loading');
        }
    });
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('messageModal');
            if (modal && modal.style.display === 'flex') {
                closeModal();
            }
        }
    });
    
    document.getElementById('messageModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });
    
    // Инициализация счётчика при загрузке страницы
    updateUnreadCounter(<?= $unread_count ?>);
</script>

</body>
</html>