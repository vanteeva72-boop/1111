<?php
require_once '../includes/db.php';
require_once '../includes/header.php';

// Проверка авторизации и прав администратора
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /urst/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// Получаем данные администратора
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$admin = $stmt->fetch();

// Статус согласия
$has_consent = $admin['consent_personal_data'] == 1 && $admin['consent_revoked_date'] === null;

// Обновление профиля
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        // Обновление личных данных
        if ($_POST['action'] === 'update_profile') {
            $fullname = trim($_POST['fullname'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            
            if (empty($errors)) {
                $stmt = $pdo->prepare("UPDATE users SET username = ?, phone = ? WHERE id = ?");
                if ($stmt->execute([$fullname, $phone, $user_id])) {
                    $_SESSION['username'] = $fullname;
                    $success = 'Данные успешно обновлены';
                    $admin['username'] = $fullname;
                    $admin['phone'] = $phone;
                } else {
                    $errors[] = 'Ошибка при сохранении';
                }
            }
        }
        
        // Смена пароля (без проверки текущего)
        elseif ($_POST['action'] === 'change_password') {
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            
            if (strlen($new_password) < 6) {
                $errors[] = 'Новый пароль должен содержать минимум 6 символов';
            }
            
            if ($new_password !== $confirm_password) {
                $errors[] = 'Пароли не совпадают';
            }
            
            if (empty($errors)) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                if ($stmt->execute([$hashed_password, $user_id])) {
                    $success = 'Пароль успешно изменён';
                }
            }
        }
        
        // Отзыв согласия
        elseif ($_POST['action'] === 'revoke_consent') {
            $stmt = $pdo->prepare("UPDATE users SET consent_personal_data = 0, consent_revoked_date = NOW() WHERE id = ? AND consent_personal_data = 1");
            $stmt->execute([$user_id]);
            $has_consent = false;
            $success = 'Согласие на обработку персональных данных отозвано';
            $admin['consent_personal_data'] = 0;
            $admin['consent_revoked_date'] = date('Y-m-d H:i:s');
        }
        
        // Восстановление согласия
        elseif ($_POST['action'] === 'restore_consent') {
            $stmt = $pdo->prepare("UPDATE users SET consent_personal_data = 1, consent_date = NOW(), consent_revoked_date = NULL WHERE id = ?");
            $stmt->execute([$user_id]);
            $has_consent = true;
            $success = 'Согласие на обработку персональных данных восстановлено';
            $admin['consent_personal_data'] = 1;
            $admin['consent_revoked_date'] = null;
            $admin['consent_date'] = date('Y-m-d H:i:s');
        }
    }
}
?>

<!-- Hero секция -->
<div class="px-4" style="background: #f7f8fc; padding-top: 30px; padding-bottom: 30px; border-bottom: 1px solid #e4e8f0;">
    <div class="max-w-5xl mx-auto">
        <div class="flex items-center gap-4">
            <div class="flex items-center justify-center text-white flex-shrink-0" style="background: #f59e0b; width: 52px; height: 52px; border-radius: 14px; font-size: 1.3rem; font-family: Inter, sans-serif; font-weight: 800;">
                <?php 
                    $firstLetter = mb_strtoupper(mb_substr($admin['username'], 0, 1));
                    echo $firstLetter;
                ?>
            </div>
            <div>
                <div style="font-family: Inter, sans-serif; font-weight: 800; font-size: 1.15rem; color: #0a0f1e;"><?= htmlspecialchars($admin['username']) ?></div>
                <div style="font-size: 0.8rem; color: #6b7896;">Личный кабинет</div>
            </div>
        </div>
    </div>
</div>

<div style="background: #f7f8fc; min-height: calc(100vh - 200px);">
    <div class="max-w-5xl mx-auto px-6 py-10">
        
        <!-- Личные данные -->
        <div class="bg-white rounded-2xl p-8" style="border: 1px solid #e4e8f0;">
            <div class="flex items-center justify-between mb-6">
                <h2 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 1rem; color: #0a0f1e;">Личные данные</h2>
                <button id="editProfileBtn" class="btn-outline text-xs py-2 px-4" style="display: inline-flex; align-items: center; gap: 8px; background: transparent; color: #0066ff; font-weight: 600; font-size: 0.75rem; padding: 0.5rem 1rem; border-radius: 8px; border: 1.5px solid rgba(0, 102, 255, 0.4); cursor: pointer;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"></path>
                        <path d="m15 5 4 4"></path>
                    </svg>
                    Редактировать
                </button>
            </div>
            
            <div id="profileView">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Имя и фамилия</label>
                        <div class="px-3 py-2.5 rounded-xl" style="background: #f7f8fc; font-size: 0.88rem; color: #0a0f1e;"><?= htmlspecialchars($admin['username']) ?></div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Email</label>
                        <div class="px-3 py-2.5 rounded-xl" style="background: #f7f8fc; font-size: 0.88rem; color: #0a0f1e;"><?= htmlspecialchars($admin['email']) ?></div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Телефон</label>
                        <div class="px-3 py-2.5 rounded-xl" style="background: #f7f8fc; font-size: 0.88rem; color: #0a0f1e;"><?= htmlspecialchars($admin['phone'] ?? 'Не указан') ?></div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Роль</label>
                        <div class="px-3 py-2.5 rounded-xl" style="background: #f7f8fc; font-size: 0.95rem; color: #f59e0b; font-weight: 700;">Главный администратор</div>
                    </div>
                </div>
            </div>
            
            <div id="profileEdit" style="display: none;">
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Имя и фамилия *</label>
                            <input type="text" name="fullname" class="field" value="<?= htmlspecialchars($admin['username']) ?>" required style="width: 100%; padding: 0.75rem 1rem; background: #f7f8fc; border: 1.5px solid #e4e8f0; border-radius: 8px; font-family: 'Golos Text', sans-serif; font-size: 0.9rem; outline: none;">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Email</label>
                            <input type="email" class="field" value="<?= htmlspecialchars($admin['email']) ?>" disabled style="width: 100%; padding: 0.75rem 1rem; background: #f7f8fc; border: 1.5px solid #e4e8f0; border-radius: 8px; opacity: 0.6;">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Телефон</label>
                            <input type="tel" name="phone" id="phoneInput" class="field" value="<?= htmlspecialchars($admin['phone'] ?? '') ?>" placeholder="+7 (___) ___-__-__" style="width: 100%; padding: 0.75rem 1rem; background: #f7f8fc; border: 1.5px solid #e4e8f0; border-radius: 8px; outline: none;">
                            <small class="text-muted" style="font-size: 0.7rem; color: #6b7896;">Формат: +7 (XXX) XXX-XX-XX</small>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Роль</label>
                            <input type="text" class="field" value="Главный администратор" disabled style="width: 100%; padding: 0.75rem 1rem; background: #f7f8fc; border: 1.5px solid #e4e8f0; border-radius: 8px; opacity: 0.6;">
                        </div>
                    </div>
                    <div class="flex gap-3 mt-6">
                        <button type="submit" class="btn-primary" style="background: #0066ff; color: #fff; padding: 10px 24px; border-radius: 8px; font-weight: 600; border: none; cursor: pointer;">Сохранить</button>
                        <button type="button" id="cancelEditBtn" class="btn-outline" style="background: transparent; color: #0066ff; padding: 10px 24px; border-radius: 8px; font-weight: 600; border: 1.5px solid rgba(0,102,255,0.4); cursor: pointer;">Отмена</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Безопасность (смена пароля без поля "Текущий пароль") -->
        <div class="bg-white rounded-2xl p-8 mt-5" style="border: 1px solid #e4e8f0;">
            <div class="flex items-center justify-between mb-6">
                <h2 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 1rem; color: #0a0f1e;">Безопасность</h2>
                <button id="changePasswordBtn" class="btn-outline text-xs py-2 px-4" style="display: inline-flex; align-items: center; gap: 8px; background: transparent; color: #0066ff; font-weight: 600; font-size: 0.75rem; padding: 0.5rem 1rem; border-radius: 8px; border: 1.5px solid rgba(0,102,255,0.4); cursor: pointer;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"></path>
                        <path d="m21 2-9.6 9.6"></path>
                        <circle cx="7.5" cy="15.5" r="5.5"></circle>
                    </svg>
                    Сменить пароль
                </button>
            </div>
            <div class="flex items-center gap-3 px-4 py-3 rounded-xl" style="background: #f7f8fc;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #10b981;">
                    <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path>
                </svg>
                <span style="font-size: 0.85rem; color: #6b7896;">Пароль установлен. Для безопасности рекомендуется периодически менять пароль.</span>
            </div>
            
            <!-- Форма смены пароля (без поля "Текущий пароль") -->
            <div id="passwordForm" style="display: none; margin-top: 20px;">
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Новый пароль</label>
                            <div style="position: relative;">
                                <input type="password" name="new_password" id="new_password" class="field" required style="width: 100%; padding: 0.75rem 1rem; padding-right: 40px; background: #f7f8fc; border: 1.5px solid #e4e8f0; border-radius: 8px; outline: none;">
                                <button type="button" class="toggle-password" data-target="new_password" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #6b7896;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Подтверждение пароля</label>
                            <div style="position: relative;">
                                <input type="password" name="confirm_password" id="confirm_password" class="field" required style="width: 100%; padding: 0.75rem 1rem; padding-right: 40px; background: #f7f8fc; border: 1.5px solid #e4e8f0; border-radius: 8px; outline: none;">
                                <button type="button" class="toggle-password" data-target="confirm_password" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #6b7896;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div class="flex gap-3">
                            <button type="submit" class="btn-primary" style="background: #0066ff; color: #fff; padding: 10px 24px; border-radius: 8px; font-weight: 600; border: none; cursor: pointer;">Сохранить пароль</button>
                            <button type="button" id="cancelPasswordBtn" class="btn-outline" style="background: transparent; color: #0066ff; padding: 10px 24px; border-radius: 8px; font-weight: 600; border: 1.5px solid rgba(0,102,255,0.4); cursor: pointer;">Отмена</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Блок согласия на обработку ПД -->
        <div class="bg-white rounded-2xl p-6 mt-5" style="border: 1px solid #e4e8f0;">
            <div class="flex items-start justify-between gap-4 flex-wrap">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: <?= $has_consent ? '#16a34a' : '#ef4444' ?>;">
                            <?php if ($has_consent): ?>
                                <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path>
                                <path d="m9 12 2 2 4-4"></path>
                            <?php else: ?>
                                <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path>
                                <line x1="2" y1="2" x2="22" y2="22"></line>
                            <?php endif; ?>
                        </svg>
                        <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.92rem; color: #0a0f1e;">Согласие на обработку персональных данных</h3>
                    </div>
                    <p style="font-size: 0.8rem; color: #6b7896;">
                        <?php if ($has_consent): ?>
                            Дано <?= date('d.m.Y H:i', strtotime($admin['consent_date'])) ?>. Данные обрабатываются согласно 
                            <a href="javascript:void(0)" onclick="openPrivacyModal()" style="color: #0066ff; font-weight: 600; text-decoration: underline;">Политике конфиденциальности</a>
                        <?php elseif ($admin['consent_revoked_date']): ?>
                            Отозвано <?= date('d.m.Y H:i', strtotime($admin['consent_revoked_date'])) ?>
                        <?php else: ?>
                            Согласие на обработку персональных данных не дано
                        <?php endif; ?>
                    </p>
                </div>
                <div>
                    <?php if ($has_consent): ?>
                        <form method="POST" id="revokeConsentForm">
                            <input type="hidden" name="action" value="revoke_consent">
                            <button type="button" onclick="openRevokeConsentModal()" class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition-all" style="background: rgba(239, 68, 68, 0.07); border: 1.5px solid rgba(239, 68, 68, 0.25); color: #ef4444; font-family: Inter, sans-serif;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path>
                                    <line x1="2" y1="2" x2="22" y2="22"></line>
                                </svg>
                                Отозвать согласие
                            </button>
                        </form>
                    <?php else: ?>
                        <form method="POST">
                            <input type="hidden" name="action" value="restore_consent">
                            <button type="submit" class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition-all" style="background: rgba(34, 197, 94, 0.07); border: 1.5px solid rgba(34, 197, 94, 0.25); color: #16a34a; font-family: Inter, sans-serif;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path>
                                    <path d="m9 12 2 2 4-4"></path>
                                </svg>
                                Дать согласие
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <?php if (!empty($errors) || $success): ?>
            <div class="mt-4">
                <?php if ($success): ?>
                    <div class="alert alert-success" style="background: #d4edda; color: #155724; padding: 12px 16px; border-radius: 8px;"><?= $success ?></div>
                <?php endif; ?>
                <?php foreach ($errors as $error): ?>
                    <div class="alert alert-danger" style="background: #f8d7da; color: #721c24; padding: 12px 16px; border-radius: 8px; margin-bottom: 8px;"><?= $error ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .max-w-5xl { max-width: 64rem; margin: 0 auto; }
    .mx-auto { margin-left: auto; margin-right: auto; }
    .px-6 { padding-left: 1.5rem; padding-right: 1.5rem; }
    .py-10 { padding-top: 2.5rem; padding-bottom: 2.5rem; }
    .grid { display: grid; }
    .grid-cols-1 { grid-template-columns: repeat(1, minmax(0, 1fr)); }
    .gap-5 { gap: 1.25rem; }
    .mt-6 { margin-top: 1.5rem; }
    .mt-5 { margin-top: 1.25rem; }
    .mt-4 { margin-top: 1rem; }
    .mb-6 { margin-bottom: 1.5rem; }
    .gap-3 { gap: 0.75rem; }
    .flex { display: flex; }
    .items-center { align-items: center; }
    .justify-between { justify-content: space-between; }
    .flex-wrap { flex-wrap: wrap; }
    .rounded-xl { border-radius: 0.75rem; }
    .rounded-2xl { border-radius: 1rem; }
    .p-8 { padding: 2rem; }
    .p-6 { padding: 1.5rem; }
    .p-4 { padding: 1rem; }
    .p-3 { padding: 0.75rem; }
    .px-4 { padding-left: 1rem; padding-right: 1rem; }
    .px-5 { padding-left: 1.25rem; padding-right: 1.25rem; }
    .py-2 { padding-top: 0.5rem; padding-bottom: 0.5rem; }
    .py-3 { padding-top: 0.75rem; padding-bottom: 0.75rem; }
    .py-2\.5 { padding-top: 0.625rem; padding-bottom: 0.625rem; }
    .text-sm { font-size: 0.875rem; line-height: 1.25rem; }
    .text-xs { font-size: 0.75rem; line-height: 1rem; }
    .font-semibold { font-weight: 600; }
    .uppercase { text-transform: uppercase; }
    .tracking-wider { letter-spacing: 0.05em; }
    .block { display: block; }
    .alert { margin-bottom: 1rem; }
    .space-y-4 > :not([hidden]) ~ :not([hidden]) { margin-top: 1rem; }
    
    .field:focus {
        border-color: #0066ff;
        background: #fff;
        outline: none;
    }
    
    .btn-outline:hover {
        background: #0066ff;
        color: #fff;
        border-color: #0066ff;
    }
    
    .btn-primary:hover {
        background: #0052cc;
        transform: translateY(-1px);
    }
    
    .toggle-password svg {
        transition: color 0.2s;
    }
    
    .toggle-password:hover svg {
        color: #0066ff;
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
        max-width: 28rem;
        border-radius: 16px;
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
    }
    
    .privacy-modal-container {
        max-width: 48rem;
        max-height: 80vh;
        overflow-y: auto;
    }
    
    .privacy-text {
        font-size: 0.85rem;
        line-height: 1.6;
        color: #4a5568;
    }
    
    .privacy-text h4 {
        font-weight: 700;
        color: #0a0f1e;
        margin-top: 1rem;
        margin-bottom: 0.5rem;
        font-family: 'Inter', sans-serif;
    }
    
    .privacy-text p {
        margin-bottom: 0.75rem;
    }
    
    .privacy-text ul {
        margin-left: 1.5rem;
        margin-bottom: 0.75rem;
    }
    
    .privacy-text li {
        margin-bottom: 0.25rem;
    }
    
    .btn-danger {
        background: #ef4444;
        color: #fff;
        padding: 10px 24px;
        border-radius: 8px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    
    .btn-danger:hover {
        background: #dc2626;
        transform: translateY(-1px);
    }
    
    @media (min-width: 768px) {
        .md\:grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
</style>

<script>
    // Маска для телефона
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
    
    const phoneInput = document.getElementById('phoneInput');
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let oldValue = e.target.value;
            let newValue = formatPhone(oldValue);
            if (oldValue !== newValue) {
                e.target.value = newValue;
            }
        });
        phoneInput.addEventListener('blur', function(e) {
            let value = e.target.value;
            let numbers = value.replace(/\D/g, '');
            if (numbers.length === 11 && (numbers.startsWith('7') || numbers.startsWith('8'))) {
                numbers = numbers.substring(1);
            }
            if (numbers.length === 10 && numbers.length > 0) {
                e.target.value = formatPhone('7' + numbers);
            }
        });
        if (phoneInput.value) {
            let numbers = phoneInput.value.replace(/\D/g, '');
            if (numbers.length === 10) {
                phoneInput.value = formatPhone('7' + numbers);
            } else if (numbers.length === 11 && (numbers.startsWith('7') || numbers.startsWith('8'))) {
                phoneInput.value = formatPhone(numbers);
            }
        }
    }
    
    // Переключение видимости пароля
    document.querySelectorAll('.toggle-password').forEach(button => {
        button.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
            input.setAttribute('type', type);
            
            const svg = this.querySelector('svg');
            if (type === 'text') {
                svg.innerHTML = '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle><line x1="2" y1="2" x2="22" y2="22"></line>';
            } else {
                svg.innerHTML = '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle>';
            }
        });
    });
    
    // Редактирование профиля
    const editBtn = document.getElementById('editProfileBtn');
    const cancelBtn = document.getElementById('cancelEditBtn');
    const profileView = document.getElementById('profileView');
    const profileEdit = document.getElementById('profileEdit');
    
    if (editBtn) {
        editBtn.addEventListener('click', () => {
            profileView.style.display = 'none';
            profileEdit.style.display = 'block';
        });
    }
    
    if (cancelBtn) {
        cancelBtn.addEventListener('click', () => {
            profileView.style.display = 'block';
            profileEdit.style.display = 'none';
        });
    }
    
    // Смена пароля
    const changePasswordBtn = document.getElementById('changePasswordBtn');
    const cancelPasswordBtn = document.getElementById('cancelPasswordBtn');
    const passwordForm = document.getElementById('passwordForm');
    
    if (changePasswordBtn) {
        changePasswordBtn.addEventListener('click', () => {
            passwordForm.style.display = 'block';
        });
    }
    
    if (cancelPasswordBtn) {
        cancelPasswordBtn.addEventListener('click', () => {
            passwordForm.style.display = 'none';
            document.getElementById('new_password').value = '';
            document.getElementById('confirm_password').value = '';
        });
    }
    
    // Функции для модальных окон
    function openPrivacyModal() {
        const modal = document.getElementById('privacyModal');
        if (modal) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    }
    
    function closePrivacyModal() {
        const modal = document.getElementById('privacyModal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    }
    
    function openRevokeConsentModal() {
        const modal = document.getElementById('revokeConsentModal');
        if (modal) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    }
    
    function closeRevokeConsentModal() {
        const modal = document.getElementById('revokeConsentModal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    }
    
    // Закрытие модальных окон при клике на overlay
    document.getElementById('privacyModal')?.addEventListener('click', function(e) {
        if (e.target === this) closePrivacyModal();
    });
    
    document.getElementById('revokeConsentModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeRevokeConsentModal();
    });
    
    // Закрытие по Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const privacyModal = document.getElementById('privacyModal');
            if (privacyModal && privacyModal.style.display === 'flex') closePrivacyModal();
            const revokeModal = document.getElementById('revokeConsentModal');
            if (revokeModal && revokeModal.style.display === 'flex') closeRevokeConsentModal();
        }
    });
</script>

<!-- Модальное окно Политики конфиденциальности -->
<div id="privacyModal" class="modal-overlay" style="display: none;">
    <div class="modal-container privacy-modal-container">
        <div class="modal-header">
            <div>
                <h3>Политика конфиденциальности</h3>
                <p>Последнее обновление: 30 апреля 2026 г.</p>
            </div>
            <button class="modal-close" onclick="closePrivacyModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
            </button>
        </div>
        <div class="modal-body privacy-text">
            <p>Настоящая Политика конфиденциальности описывает, как АО «УРСТ» (далее — «Оператор») собирает, использует и хранит персональные данные пользователей сайта в соответствии с Федеральным законом № 152-ФЗ «О персональных данных».</p>
            
            <h4>1. Какие данные мы собираем</h4>
            <ul>
                <li>Имя и фамилия — для идентификации пользователя</li>
                <li>Адрес электронной почты — для входа в систему и уведомлений</li>
                <li>Номер телефона — для связи по заявкам и тендерам</li>
                <li>Наименование компании и ИНН — при подаче заявок на тендеры</li>
                <li>IP-адрес — в технических целях обеспечения безопасности</li>
            </ul>
            
            <h4>2. Цели обработки данных</h4>
            <ul>
                <li>Регистрация и аутентификация на сайте</li>
                <li>Обработка заявок на участие в тендерах</li>
                <li>Направление уведомлений об изменении статуса заявок</li>
                <li>Обеспечение обратной связи с пользователем</li>
                <li>Улучшение качества работы сервиса</li>
            </ul>
            
            <h4>3. Правовые основания</h4>
            <p>Обработка персональных данных осуществляется на основании Федерального закона от 27.07.2006 № 152-ФЗ «О персональных данных», а также на основании согласия субъекта персональных данных, выраженного при регистрации на сайте или при подаче заявки на тендер.</p>
            
            <h4>4. Срок хранения данных</h4>
            <p>Персональные данные хранятся в течение всего срока действия учётной записи, а также в течение 3 лет после её удаления или отзыва согласия — в целях исполнения требований законодательства. По истечении указанного срока данные уничтожаются или обезличиваются.</p>
            
            <h4>5. Права пользователя</h4>
            <ul>
                <li>Право на доступ — запросить сведения об обрабатываемых данных</li>
                <li>Право на исправление — потребовать уточнения неточных данных</li>
                <li>Право на удаление — потребовать удаления данных (право «быть забытым»)</li>
                <li>Право на отзыв согласия — в любое время через личный кабинет или обратившись к нам</li>
                <li>Право на ограничение обработки — при оспаривании точности данных</li>
            </ul>
            
            <h4>6. Контактная информация</h4>
            <p>
                АО «УРСТ»<br>
                Адрес: г. Москва, ул. Климашкина, 22 с 2<br>
                Email: info@ao-urst.ru<br>
                Телефон: +7 (495) 940-07-03
            </p>
        </div>
    </div>
</div>

<!-- Модальное окно отзыва согласия (ИСПРАВЛЕННОЕ - с формой внутри) -->
<div id="revokeConsentModal" class="modal-overlay" style="display: none;">
    <div class="modal-container" style="max-width: 480px;">
        <div class="modal-header" style="background: #0a0f1e; padding: 20px 24px;">
            <div>
                <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 1.2rem; color: #fff; margin: 0;">Вы уверены?</h3>
                <p style="font-size: 0.85rem; color: rgba(255,255,255,0.6); margin: 4px 0 0 0;">Отзыв согласия на обработку данных</p>
            </div>
            <button class="modal-close" onclick="closeRevokeConsentModal()" style="background: none; border: none; cursor: pointer; padding: 4px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.6)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
            </button>
        </div>
        
        <!-- ФОРМА ВНУТРИ МОДАЛЬНОГО ОКНА -->
        <form method="POST" id="revokeConsentFormModal">
            <input type="hidden" name="action" value="revoke_consent">
            <div class="modal-body" style="text-align: center; padding: 32px 24px;">
                <div style="width: 64px; height: 64px; background: #fee2e2; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                </div>
                <h4 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 1.2rem; color: #0a0f1e; margin-bottom: 12px;">Отозвать согласие?</h4>
                <p style="font-size: 0.9rem; color: #6b7896; line-height: 1.5; margin-bottom: 24px;">
                    После отзыва вы не сможете подавать заявки на тендеры. Ваши данные будут удалены в течение 30 дней в соответствии с 152-ФЗ.
                </p>
                <div class="flex" style="display: flex; gap: 12px; justify-content: center;">
                    <button type="button" onclick="closeRevokeConsentModal()" class="btn-outline" style="padding: 10px 24px; background: transparent; border: 1.5px solid #0066ff; color: #0066ff; border-radius: 8px; font-weight: 600; cursor: pointer;">Отмена</button>
                    <button type="submit" class="btn-danger">Да, отозвать</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>