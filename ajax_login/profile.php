<?php
require_once 'includes/db.php';

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header('Location: /urst/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// Получаем данные пользователя
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Проверяем наличие полей согласия
$needsUpdate = false;
if (!isset($user['consent_personal_data'])) {
    $needsUpdate = true;
    $user['consent_personal_data'] = 1;
}
if (!isset($user['consent_date'])) {
    $needsUpdate = true;
    $user['consent_date'] = date('Y-m-d H:i:s');
}
if (!isset($user['consent_revoked_date'])) {
    $user['consent_revoked_date'] = null;
}

if ($needsUpdate) {
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS consent_personal_data TINYINT DEFAULT 1");
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS consent_date DATETIME DEFAULT NULL");
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS consent_revoked_date DATETIME DEFAULT NULL");
        $stmt = $pdo->prepare("UPDATE users SET consent_personal_data = 1, consent_date = NOW() WHERE id = ? AND consent_personal_data IS NULL");
        $stmt->execute([$user_id]);
        $user['consent_personal_data'] = 1;
        $user['consent_date'] = date('Y-m-d H:i:s');
    } catch (PDOException $e) {}
}

// Статус согласия
$has_consent = ($user['consent_personal_data'] == 1 && $user['consent_revoked_date'] === null);

// ========== ВСЯ ОБРАБОТКА POST-ЗАПРОСОВ ДО ПОДКЛЮЧЕНИЯ HEADER ==========

// Обработка дополнительных файлов для заявки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_additional_file') {
    $application_id = (int)$_POST['application_id'];
    $additional_comment = trim($_POST['additional_comment'] ?? '');
    
    // Проверяем, что заявка принадлежит пользователю
    $stmt = $pdo->prepare("SELECT * FROM applications WHERE id = ? AND user_id = ?");
    $stmt->execute([$application_id, $user_id]);
    $existing_app = $stmt->fetch();
    
    if ($existing_app) {
        $uploadDir = '../uploads/applications/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $file_path = null;
        if (isset($_FILES['additional_file']) && $_FILES['additional_file']['error'] === UPLOAD_ERR_OK) {
            $fileExt = pathinfo($_FILES['additional_file']['name'], PATHINFO_EXTENSION);
            $fileName = 'additional_' . $application_id . '_' . time() . '.' . $fileExt;
            $fullPath = $uploadDir . $fileName;
            if (move_uploaded_file($_FILES['additional_file']['tmp_name'], $fullPath)) {
                $file_path = 'uploads/applications/' . $fileName;
            }
        }
        
        // Сохраняем дополнительный комментарий
        $stmt = $pdo->prepare("
            INSERT INTO application_comments (application_id, user_id, comment, file_path, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$application_id, $user_id, $additional_comment, $file_path]);
        
        $success = 'Дополнительные материалы отправлены. Администратор рассмотрит их.';
    }
}

// Обновление профиля
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'update_profile') {
            $fullname = trim($_POST['fullname'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $company_name = trim($_POST['company_name'] ?? '');
            $inn = trim($_POST['inn'] ?? '');
            
            if (!empty($phone)) {
                $phone_clean = preg_replace('/[^0-9]/', '', $phone);
                if (!preg_match('/^7\d{10}$/', $phone_clean)) {
                    $errors[] = 'Телефон должен быть в формате +7 (XXX) XXX-XX-XX';
                }
            }
            
            if (!empty($company_name)) {
                $legal_forms = ['ООО', 'ОАО', 'ЗАО', 'ПАО', 'АО', 'ИП', 'ООО "', 'ОАО "', 'ЗАО "', 'ПАО "', 'АО "'];
                $has_legal_form = false;
                foreach ($legal_forms as $form) {
                    if (strpos($company_name, $form) !== false) {
                        $has_legal_form = true;
                        break;
                    }
                }
                if (!$has_legal_form) {
                    $errors[] = 'Название компании должно содержать юридическую аббревиатуру (ООО, ОАО, ЗАО, ПАО, АО, ИП)';
                }
            }
            
            if (!empty($inn) && !preg_match('/^\d{10}$|^\d{12}$/', $inn)) {
                $errors[] = 'ИНН должен содержать 10 или 12 цифр';
            }
            
            if (empty($errors)) {
                $stmt = $pdo->prepare("UPDATE users SET username = ?, phone = ?, company_name = ?, inn = ? WHERE id = ?");
                if ($stmt->execute([$fullname, $phone, $company_name, $inn, $user_id])) {
                    $_SESSION['username'] = $fullname;
                    $success = 'Данные успешно обновлены';
                    $user['username'] = $fullname;
                    $user['phone'] = $phone;
                    $user['company_name'] = $company_name;
                    $user['inn'] = $inn;
                } else {
                    $errors[] = 'Ошибка при сохранении';
                }
            }
        }
        
        // Смена пароля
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
        
        elseif ($_POST['action'] === 'revoke_consent') {
            $stmt = $pdo->prepare("UPDATE users SET consent_personal_data = 0, consent_revoked_date = NOW() WHERE id = ? AND consent_personal_data = 1");
            $stmt->execute([$user_id]);
            $has_consent = false;
            $success = 'Согласие на обработку персональных данных отозвано';
            $user['consent_personal_data'] = 0;
            $user['consent_revoked_date'] = date('Y-m-d H:i:s');
        }
        
        elseif ($_POST['action'] === 'restore_consent') {
            $stmt = $pdo->prepare("UPDATE users SET consent_personal_data = 1, consent_date = NOW(), consent_revoked_date = NULL WHERE id = ?");
            $stmt->execute([$user_id]);
            $has_consent = true;
            $success = 'Согласие на обработку персональных данных восстановлено';
            $user['consent_personal_data'] = 1;
            $user['consent_revoked_date'] = null;
            $user['consent_date'] = date('Y-m-d H:i:s');
        }
    }
    
    // Перенаправление после успешной обработки POST (с сохранением активной вкладки)
    if (empty($errors) && $success) {
        // Определяем, с какой вкладки был отправлен запрос
        $active_tab = 'profile'; // по умолчанию вкладка профиля
        
        if (isset($_POST['action'])) {
            if ($_POST['action'] === 'add_additional_file') {
                $active_tab = 'applications';
            } elseif ($_POST['action'] === 'update_profile' || $_POST['action'] === 'change_password' || 
                      $_POST['action'] === 'revoke_consent' || $_POST['action'] === 'restore_consent') {
                $active_tab = 'profile';
            }
        }
        
        header('Location: ' . $_SERVER['PHP_SELF'] . '?success=1&tab=' . $active_tab);
        exit;
    }
}

// Показываем сообщение об успехе из GET-параметра
if (isset($_GET['success'])) {
    $success = 'Данные успешно сохранены';
}

// Определяем активную вкладку из URL
$active_tab_from_url = isset($_GET['tab']) ? $_GET['tab'] : 'profile';

// ========== ТОЛЬКО ТЕПЕРЬ ПОДКЛЮЧАЕМ HEADER ==========
require_once 'includes/header.php';
?>

<!-- Hero секция -->
<div class="px-4" style="background: #f7f8fc; padding-top: 30px; padding-bottom: 30px; border-bottom: 1px solid #e4e8f0;">
    <div class="max-w-5xl mx-auto">
        <div class="flex items-center gap-4">
            <div class="flex items-center justify-center text-white flex-shrink-0" style="background: #0066ff; width: 52px; height: 52px; border-radius: 14px; font-size: 1.3rem; font-family: Inter, sans-serif; font-weight: 800;">
                <?php 
                    $firstLetter = mb_strtoupper(mb_substr($user['username'], 0, 1));
                    echo $firstLetter;
                ?>
            </div>
            <div>
                <div style="font-family: Inter, sans-serif; font-weight: 800; font-size: 1.15rem; color: #0a0f1e;"><?= htmlspecialchars($user['username']) ?></div>
                <div style="font-size: 0.8rem; color: #6b7896;">Личный кабинет</div>
            </div>
        </div>
    </div>
</div>

<div style="background: #f7f8fc; min-height: calc(100vh - 200px);">
    <div class="max-w-5xl mx-auto px-6 py-10">
        
        <!-- Вкладки -->
        <div class="flex gap-1 p-1 rounded-xl mb-8 w-fit" style="background: #fff; border: 1px solid #e4e8f0;">
            <button class="tab-btn flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-semibold transition-all" data-tab="profile" style="background: <?= $active_tab_from_url == 'profile' ? '#0a0f1e' : 'transparent'; ?>; color: <?= $active_tab_from_url == 'profile' ? '#fff' : '#6b7896'; ?>;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                Профиль
            </button>
            <button class="tab-btn flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-semibold transition-all" data-tab="applications" style="background: <?= $active_tab_from_url == 'applications' ? '#0a0f1e' : 'transparent'; ?>; color: <?= $active_tab_from_url == 'applications' ? '#fff' : '#6b7896'; ?>;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path>
                    <path d="M14 2v4a2 2 0 0 0 2 2h4"></path>
                    <path d="M10 9H8"></path>
                    <path d="M16 13H8"></path>
                    <path d="M16 17H8"></path>
                </svg>
                Мои заявки
            </button>
            <button class="tab-btn flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-semibold transition-all" data-tab="messages" style="background: <?= $active_tab_from_url == 'messages' ? '#0a0f1e' : 'transparent'; ?>; color: <?= $active_tab_from_url == 'messages' ? '#fff' : '#6b7896'; ?>;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                Мои сообщения
            </button>
        </div>
        
        <!-- Вкладка: Профиль -->
        <div id="tab-profile" class="tab-content" style="display: <?= $active_tab_from_url == 'profile' ? 'block' : 'none'; ?>;">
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
                            <div class="px-3 py-2.5 rounded-xl" style="background: #f7f8fc; font-size: 0.88rem; color: #0a0f1e;"><?= htmlspecialchars($user['username']) ?></div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Email</label>
                            <div class="px-3 py-2.5 rounded-xl" style="background: #f7f8fc; font-size: 0.88rem; color: #0a0f1e;"><?= htmlspecialchars($user['email']) ?></div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Телефон</label>
                            <div class="px-3 py-2.5 rounded-xl" style="background: #f7f8fc; font-size: 0.88rem; color: #0a0f1e;"><?= htmlspecialchars($user['phone'] ?? 'Не указан') ?></div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Компания</label>
                            <div class="px-3 py-2.5 rounded-xl" style="background: #f7f8fc; font-size: 0.88rem; color: #0a0f1e;"><?= htmlspecialchars($user['company_name'] ?? 'Не указана') ?></div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">ИНН компании</label>
                            <div class="px-3 py-2.5 rounded-xl" style="background: #f7f8fc; font-size: 0.88rem; color: #0a0f1e;"><?= htmlspecialchars($user['inn'] ?? 'Не указан') ?></div>
                        </div>
                    </div>
                </div>
                
                <div id="profileEdit" style="display: none;">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Имя и фамилия *</label>
                                <input type="text" name="fullname" class="field" value="<?= htmlspecialchars($user['username']) ?>" required style="width: 100%; padding: 0.75rem 1rem; background: #f7f8fc; border: 1.5px solid #e4e8f0; border-radius: 8px; font-family: 'Golos Text', sans-serif; font-size: 0.9rem; outline: none;">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Email</label>
                                <input type="email" class="field" value="<?= htmlspecialchars($user['email']) ?>" disabled style="width: 100%; padding: 0.75rem 1rem; background: #f7f8fc; border: 1.5px solid #e4e8f0; border-radius: 8px; opacity: 0.6;">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Телефон</label>
                                <input type="tel" name="phone" id="phoneInput" class="field" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="+7 (___) ___-__-__" style="width: 100%; padding: 0.75rem 1rem; background: #f7f8fc; border: 1.5px solid #e4e8f0; border-radius: 8px; outline: none;">
                                <small class="text-muted" style="font-size: 0.7rem; color: #6b7896;">Формат: +7 (XXX) XXX-XX-XX</small>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Компания</label>
                                <input type="text" name="company_name" class="field" value="<?= htmlspecialchars($user['company_name'] ?? '') ?>" style="width: 100%; padding: 0.75rem 1rem; background: #f7f8fc; border: 1.5px solid #e4e8f0; border-radius: 8px; outline: none;">
                                <small class="text-muted" style="font-size: 0.7rem; color: #6b7896;">Должно содержать ООО, ОАО, ЗАО, ПАО, АО или ИП</small>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">ИНН компании</label>
                                <input type="text" name="inn" class="field" value="<?= htmlspecialchars($user['inn'] ?? '') ?>" style="width: 100%; padding: 0.75rem 1rem; background: #f7f8fc; border: 1.5px solid #e4e8f0; border-radius: 8px; outline: none;">
                                <small class="text-muted" style="font-size: 0.7rem; color: #6b7896;">10 или 12 цифр</small>
                            </div>
                        </div>
                        <div class="flex gap-3 mt-6">
                            <button type="submit" class="btn-primary" style="background: #0066ff; color: #fff; padding: 10px 24px; border-radius: 8px; font-weight: 600; border: none; cursor: pointer;">Сохранить</button>
                            <button type="button" id="cancelEditBtn" class="btn-outline" style="background: transparent; color: #0066ff; padding: 10px 24px; border-radius: 8px; font-weight: 600; border: 1.5px solid rgba(0,102,255,0.4); cursor: pointer;">Отмена</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Безопасность -->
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
                
                <div id="passwordForm" style="display: none; margin-top: 20px;">
                    <form method="POST">
                        <input type="hidden" name="action" value="change_password">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896;">Новый пароль</label>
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
                                <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896;">Подтверждение пароля</label>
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
                                Дано <?= date('d.m.Y H:i', strtotime($user['consent_date'] ?? 'now')) ?>. Данные обрабатываются согласно 
                                <a href="javascript:void(0)" onclick="openPrivacyModal()" style="color: #0066ff; font-weight: 600; text-decoration: underline;">Политике конфиденциальности</a>
                            <?php elseif ($user['consent_revoked_date']): ?>
                                Отозвано <?= date('d.m.Y H:i', strtotime($user['consent_revoked_date'])) ?>
                            <?php else: ?>
                                Согласие на обработку персональных данных не дано
                            <?php endif; ?>
                        </p>
                    </div>
                    <div>
                        <?php if ($has_consent): ?>
                            <form method="POST" id="revokeConsentForm">
                                <input type="hidden" name="action" value="revoke_consent">
                                <button type="button" onclick="openRevokeConsentModal(this.form)" class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition-all" style="background: rgba(239, 68, 68, 0.07); border: 1.5px solid rgba(239, 68, 68, 0.25); color: #ef4444; font-family: Inter, sans-serif;">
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
        
        <!-- Вкладка: Мои заявки -->
        <div id="tab-applications" class="tab-content" style="display: <?= $active_tab_from_url == 'applications' ? 'block' : 'none'; ?>;">
            <div class="bg-white rounded-2xl p-8" style="border: 1px solid #e4e8f0;">
                <h2 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 1rem; color: #0a0f1e; margin-bottom: 20px;">Мои заявки на тендеры</h2>
                
                <?php
                // Получаем заявки пользователя с историей комментариев
                try {
                    $stmt = $pdo->prepare("
                        SELECT a.*, t.title as tender_title 
                        FROM applications a 
                        LEFT JOIN tenders t ON a.tender_id = t.id 
                        WHERE a.user_id = ? 
                        ORDER BY a.created_at DESC
                    ");
                    $stmt->execute([$user_id]);
                    $applications = $stmt->fetchAll();
                    
                    // Получаем комментарии для каждой заявки
                    $comments_by_app = [];
                    $stmt_comments = $pdo->prepare("
                        SELECT * FROM application_comments 
                        WHERE application_id = ? 
                        ORDER BY created_at ASC
                    ");
                    foreach ($applications as $app) {
                        $stmt_comments->execute([$app['id']]);
                        $comments_by_app[$app['id']] = $stmt_comments->fetchAll();
                    }
                } catch (PDOException $e) {
                    $applications = [];
                }
                ?>
                
                <?php if (empty($applications)): ?>
                    <div class="text-center py-10" style="color: #6b7896;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin: 0 auto 16px; opacity: 0.5;">
                            <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path>
                            <path d="M14 2v4a2 2 0 0 0 2 2h4"></path>
                            <path d="M10 9H8"></path>
                            <path d="M16 13H8"></path>
                            <path d="M16 17H8"></path>
                        </svg>
                        <p>У вас пока нет поданных заявок</p>
                        <a href="/urst/tenders.php" class="btn-primary" style="display: inline-flex; align-items: center; gap: 8px; background: #0066ff; color: #fff; font-weight: 600; font-size: 0.75rem; padding: 0.5rem 1rem; border-radius: 8px; border: none; cursor: pointer; text-decoration: none; margin-top: 12px;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path>
                                <path d="M14 2v4a2 2 0 0 0 2 2h4"></path>
                            </svg>
                            Перейти к тендерам
                        </a>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($applications as $app): 
                            $statusMap = [
                                'pending' => ['text' => 'На рассмотрении', 'class' => 'badge-pending', 'color' => '#ff9800', 'bg' => '#fff3e0'],
                                'approved' => ['text' => 'Одобрена', 'class' => 'badge-approved', 'color' => '#2e7d32', 'bg' => '#e8f5e9'],
                                'rejected' => ['text' => 'Отклонена', 'class' => 'badge-rejected', 'color' => '#d32f2f', 'bg' => '#ffebee'],
                                'adjustment' => ['text' => 'Требуется корректировка', 'class' => 'badge-adjustment', 'color' => '#1976d2', 'bg' => '#e3f2fd']
                            ];
                            $status = $statusMap[$app['status']] ?? $statusMap['pending'];
                            $app_comments = $comments_by_app[$app['id']] ?? [];
                        ?>
                        <div class="rounded-2xl p-5" style="border: 1px solid #e4e8f0; background: #fff;">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-3">
                                <div>
                                    <span class="chip" style="background: rgba(0,102,255,0.09); color: #0066ff;">Тендер</span>
                                    <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.95rem; color: #0a0f1e; margin-top: 8px;"><?= htmlspecialchars($app['tender_title'] ?? 'Тендер') ?></h3>
                                </div>
                                <span class="badge" style="display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 0.7rem; font-weight: 600; background: <?= $status['bg'] ?>; color: <?= $status['color'] ?>;">
                                    <?= $status['text'] ?>
                                </span>
                            </div>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; font-size: 0.85rem; color: #6b7896;">
    <div><span class="font-semibold">Компания:</span> <?= htmlspecialchars($app['company_name']) ?></div>
    <div><span class="font-semibold">ИНН:</span> <?= htmlspecialchars($app['inn']) ?></div>
    <div><span class="font-semibold">Контакт:</span> <?= htmlspecialchars($app['contact_person']) ?></div>
    <div><span class="font-semibold">Телефон:</span> <?= htmlspecialchars($app['phone']) ?></div>
</div>
                            
                            <!-- Комментарий администратора -->
                            <?php if (!empty($app['admin_comment'])): ?>
                                <div class="mt-3 p-3 rounded-xl" style="background: #e8f0fe; border-left: 4px solid #0066ff;">
                                    <div class="flex items-center gap-2 mb-1">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0066ff" stroke-width="2">
                                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                        </svg>
                                        <span style="font-weight: 700; font-size: 0.75rem; color: #0066ff;">💬 Комментарий администратора</span>
                                    </div>
                                    <p style="font-size: 0.85rem; color: #0a0f1e;"><?= nl2br(htmlspecialchars($app['admin_comment'])) ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <!-- История переписки -->
                            <?php if (!empty($app_comments)): ?>
                                <div class="mt-3">
                                    <div class="flex items-center gap-2 mb-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0066ff" stroke-width="2">
                                            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
                                        </svg>
                                        <span style="font-weight: 700; font-size: 0.8rem; color: #0066ff;">Переписка по заявке</span>
                                    </div>
                                    <div class="space-y-2">
                                        <?php foreach ($app_comments as $comment): ?>
                                            <div class="p-3 rounded-xl" style="<?= $comment['is_admin'] ? 'background: #e8f0fe; border-left: 4px solid #0066ff;' : 'background: #e8f5e9; border-left: 4px solid #10b981;' ?>">
                                                <div class="flex justify-between items-center mb-1">
                                                    <span class="text-xs font-semibold" style="color: <?= $comment['is_admin'] ? '#0066ff' : '#10b981' ?>;">
                                                        <?= $comment['is_admin'] ? '👨‍💼 Администратор' : '👤 Вы' ?>
                                                    </span>
                                                    <span class="text-xs text-gray-400"><?= date('d.m.Y H:i', strtotime($comment['created_at'])) ?></span>
                                                </div>
                                                <?php if ($comment['comment']): ?>
                                                    <p class="text-sm text-gray-700 mt-1"><?= nl2br(htmlspecialchars($comment['comment'])) ?></p>
                                                <?php endif; ?>
                                                <?php if ($comment['file_path']): ?>
                                                    <div class="mt-2">
                                                        <a href="/urst/<?= $comment['file_path'] ?>" class="text-xs text-blue-600 hover:underline" target="_blank">
                                                            <i class="fas fa-paperclip"></i> Скачать вложение
                                                        </a>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Форма для досылки документов/комментария -->
<?php if ($app['status'] == 'adjustment' || $app['status'] == 'pending'): ?>
    <div class="mt-4 pt-3 border-t border-gray-200">
        <button onclick="toggleAdditionalForm(<?= $app['id'] ?>)" class="text-sm font-semibold flex items-center gap-2 px-3 py-2 rounded-lg transition-all" style="background: #0066ff10; color: #0066ff; border: 1px solid #0066ff30;">
            <i class="fas fa-paperclip"></i>
            <span>Дослать документы или ответить</span>
            <i class="fas fa-chevron-down text-xs" id="arrowIcon_<?= $app['id'] ?>"></i>
        </button>
        <div id="additionalForm_<?= $app['id'] ?>" style="display: none;" class="mt-3 p-4 rounded-xl" style="background: #f8f9fa; border: 1px solid #e4e8f0;">
            <form method="POST" enctype="multipart/form-data" class="space-y-3">
                <input type="hidden" name="action" value="add_additional_file">
                <input type="hidden" name="application_id" value="<?= $app['id'] ?>">
                
                <!-- Поле комментария на всю ширину -->
                <div style="width: 100%;">
                    <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Ваш комментарий</label>
                    <textarea name="additional_comment" rows="3" class="field" style="width: 100%; font-size: 0.85rem; border: 1.5px solid #e4e8f0; border-radius: 12px; box-sizing: border-box;" placeholder="Напишите ответ или пояснение..."></textarea>
                </div>
                
                <!-- Кнопка загрузки файла -->
                <div class="file-upload-wrapper">
                    <label class="file-upload-btn" style="display: inline-flex; align-items: center; gap: 8px; background: #f7f8fc; border: 1.5px dashed #cbd5e1; border-radius: 12px; padding: 10px 16px; cursor: pointer; transition: all 0.2s; width: 100%;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0066ff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path>
                            <polyline points="13 2 13 9 20 9"></polyline>
                        </svg>
                        <span id="fileName_<?= $app['id'] ?>" style="color: #6b7896; font-size: 0.8rem;">Прикрепить файл</span>
                        <input type="file" name="additional_file" id="fileInput_<?= $app['id'] ?>" style="display: none;" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                    </label>
                </div>
                
                <button type="submit" class="btn-primary" style="background: #10b981; padding: 10px 20px; font-size: 0.8rem; border-radius: 10px; width: 100%;">
                    <i class="fas fa-paper-plane"></i> Отправить ответ
                </button>
            </form>
        </div>
    </div>
<?php endif; ?>
                            
                            <?php if ($app['message']): ?>
                                <div class="mt-3 pt-3 border-t border-gray-100" style="border-top: 1px solid #e4e8f0;">
                                    <span class="font-semibold text-xs" style="color: #6b7896;">Сопроводительное письмо:</span>
                                    <p style="font-size: 0.8rem; color: #0a0f1e; margin-top: 4px;"><?= nl2br(htmlspecialchars($app['message'])) ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($app['file_path']): ?>
                                <div class="mt-3">
                                    <a href="/urst/<?= $app['file_path'] ?>" class="btn-outline text-xs py-1 px-3" download style="display: inline-flex; align-items: center; gap: 6px; background: transparent; color: #0066ff; font-weight: 600; font-size: 0.7rem; padding: 4px 12px; border-radius: 8px; border: 1.5px solid rgba(0,102,255,0.4); text-decoration: none;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                            <polyline points="7 10 12 15 17 10"></polyline>
                                            <line x1="12" x2="12" y1="15" y2="3"></line>
                                        </svg>
                                        Скачать прикреплённый файл
                                    </a>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mt-3 text-xs" style="color: #a0a8b8;">Подано: <?= date('d.m.Y H:i', strtotime($app['created_at'])) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Вкладка: Мои сообщения -->
        <div id="tab-messages" class="tab-content" style="display: <?= $active_tab_from_url == 'messages' ? 'block' : 'none'; ?>;">
            <div class="bg-white rounded-2xl p-8" style="border: 1px solid #e4e8f0;">
                <div class="flex items-center justify-between mb-6">
                    <h2 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 1rem; color: #0a0f1e;">Мои сообщения</h2>
                    <a href="/urst/contacts.php" class="btn-primary" style="display: inline-flex; align-items: center; gap: 8px; background: #0066ff; color: #fff; font-weight: 600; font-size: 0.75rem; padding: 0.5rem 1rem; border-radius: 8px; border: none; cursor: pointer; text-decoration: none;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                        Новое сообщение
                    </a>
                </div>
                
                <?php
                // Получаем сообщения пользователя из таблицы messages (включая ответы администратора)
                try {
                    $stmt = $pdo->prepare("
                        SELECT * FROM messages 
                        WHERE user_id = ? OR email = ?
                        ORDER BY created_at DESC
                    ");
                    $stmt->execute([$user_id, $user['email']]);
                    $messages = $stmt->fetchAll();
                } catch (PDOException $e) {
                    $messages = [];
                }
                ?>
                
                <?php if (empty($messages)): ?>
                    <div class="text-center py-10" style="color: #6b7896;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin: 0 auto 16px; opacity: 0.5;">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                        <p>У вас пока нет сообщений</p>
                        <p style="font-size: 0.8rem; margin-top: 8px;">Нажмите на кнопку <strong>"Новое сообщение"</strong>, чтобы связаться с нами</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($messages as $msg): ?>
                        <div class="rounded-2xl p-5" style="border: 1px solid #e4e8f0; background: #fff; transition: all 0.2s;">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-3">
                                <div class="flex items-center gap-2">
                                    <div style="width: 40px; height: 40px; background: #0066ff10; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0066ff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.95rem; color: #0a0f1e;"><?= htmlspecialchars($msg['subject'] ?? 'Сообщение') ?></h3>
                                        <p style="font-size: 0.7rem; color: #6b7896;"><?= date('d.m.Y H:i', strtotime($msg['created_at'])) ?></p>
                                    </div>
                                </div>
                                <span class="badge" style="display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 0.7rem; font-weight: 600; background: <?= !empty($msg['admin_reply']) ? '#e8f5e9' : '#fff3e0' ?>; color: <?= !empty($msg['admin_reply']) ? '#2e7d32' : '#ff9800' ?>;">
                                    <?= !empty($msg['admin_reply']) ? 'Ответ получен' : 'Ожидает ответа' ?>
                                </span>
                            </div>
                            
                            <div class="mt-3 p-3 rounded-xl" style="background: #f7f8fc;">
                                <p style="font-size: 0.85rem; color: #0a0f1e; line-height: 1.5;"><?= nl2br(htmlspecialchars($msg['message'])) ?></p>
                            </div>
                            
                            <?php if (!empty($msg['admin_reply'])): ?>
                                <div class="mt-3 p-3 rounded-xl" style="background: #e8f5e9; border-left: 4px solid #10b981;">
                                    <div class="flex items-center gap-2 mb-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#2e7d32" stroke-width="2">
                                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                        </svg>
                                        <span style="font-weight: 700; font-size: 0.75rem; color: #2e7d32;">Ответ от АО «УРСТ»</span>
                                        <span style="font-size: 0.65rem; color: #6b7896;"><?= !empty($msg['admin_reply_date']) ? date('d.m.Y H:i', strtotime($msg['admin_reply_date'])) : '' ?></span>
                                    </div>
                                    <p style="font-size: 0.85rem; color: #0a0f1e; line-height: 1.5;"><?= nl2br(htmlspecialchars($msg['admin_reply'])) ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($msg['company'])): ?>
                                <div class="mt-2 text-xs" style="color: #6b7896;">
                                    <span class="font-semibold">Компания:</span> <?= htmlspecialchars($msg['company']) ?>
                                </div>
                            <?php endif; ?>
                            <div class="mt-2 text-xs" style="color: #a0a8b8;">
                                <span class="font-semibold">Email:</span> <?= htmlspecialchars($msg['email']) ?> | 
                                <span class="font-semibold">Телефон:</span> <?= htmlspecialchars($msg['phone']) ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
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
    .mb-8 { margin-bottom: 2rem; }
    .gap-3 { gap: 0.75rem; }
    .flex { display: flex; }
    .items-center { align-items: center; }
    .justify-between { justify-content: space-between; }
    .flex-wrap { flex-wrap: wrap; }
    .w-fit { width: fit-content; }
    .rounded-xl { border-radius: 0.75rem; }
    .rounded-2xl { border-radius: 1rem; }
    .p-1 { padding: 0.25rem; }
    .p-8 { padding: 2rem; }
    .p-6 { padding: 1.5rem; }
    .p-5 { padding: 1.25rem; }
    .p-4 { padding: 1rem; }
    .p-3 { padding: 0.75rem; }
    .px-5 { padding-left: 1.25rem; padding-right: 1.25rem; }
    .py-2 { padding-top: 0.5rem; padding-bottom: 0.5rem; }
    .py-2\.5 { padding-top: 0.625rem; padding-bottom: 0.625rem; }
    .text-sm { font-size: 0.875rem; line-height: 1.25rem; }
    .text-xs { font-size: 0.75rem; line-height: 1rem; }
    .font-semibold { font-weight: 600; }
    .uppercase { text-transform: uppercase; }
    .tracking-wider { letter-spacing: 0.05em; }
    .block { display: block; }
    .alert { margin-bottom: 1rem; }
    .space-y-3 > :not([hidden]) ~ :not([hidden]) { margin-top: 0.75rem; }
    .space-y-4 > :not([hidden]) ~ :not([hidden]) { margin-top: 1rem; }
    .pt-3 { padding-top: 0.75rem; }
    .border-t { border-top-width: 1px; }
    .border-gray-200 { border-color: #e5e7eb; }
    
    .field:focus { border-color: #0066ff; background: #fff; outline: none; }
    .btn-outline:hover { background: #0066ff; color: #fff; border-color: #0066ff; }
    .btn-primary:hover { background: #0052cc; transform: translateY(-1px); }
    
    .badge-pending { background: #fff3e0; color: #ff9800; }
    .badge-approved { background: #e8f5e9; color: #2e7d32; }
    .badge-rejected { background: #ffebee; color: #d32f2f; }
    .badge-adjustment { background: #e3f2fd; color: #1976d2; }
    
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
    
    .modal-close:hover { color: white; }
    .modal-body { padding: 1.5rem 2rem; }
    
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
    
    .privacy-text p { margin-bottom: 0.75rem; }
    .privacy-text ul { margin-left: 1.5rem; margin-bottom: 0.75rem; }
    .privacy-text li { margin-bottom: 0.25rem; }
    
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
    
    .btn-danger:hover { background: #dc2626; transform: translateY(-1px); }
    
    @media (min-width: 768px) {
        .md\:grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .md\:grid-cols-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }
</style>

<script>
    function toggleAdditionalForm(applicationId) {
        const form = document.getElementById(`additionalForm_${applicationId}`);
        if (form.style.display === 'none') {
            form.style.display = 'block';
        } else {
            form.style.display = 'none';
        }
    }
    
    function formatPhone(value) {
        let numbers = value.replace(/\D/g, '');
        if (numbers.length === 0) return '';
        let result = '+7';
        if (numbers.startsWith('7') || numbers.startsWith('8')) numbers = numbers.substring(1);
        numbers = numbers.substring(0, 10);
        if (numbers.length > 0) result += ' (' + numbers.substring(0, Math.min(3, numbers.length));
        if (numbers.length >= 4) result += ') ' + numbers.substring(3, Math.min(6, numbers.length));
        if (numbers.length >= 7) result += '-' + numbers.substring(6, Math.min(8, numbers.length));
        if (numbers.length >= 9) result += '-' + numbers.substring(8, Math.min(10, numbers.length));
        return result;
    }
    
    const phoneInput = document.getElementById('phoneInput');
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let oldValue = e.target.value;
            let newValue = formatPhone(oldValue);
            if (oldValue !== newValue) e.target.value = newValue;
        });
        phoneInput.addEventListener('blur', function(e) {
            let value = e.target.value;
            let numbers = value.replace(/\D/g, '');
            if (numbers.length === 11 && (numbers.startsWith('7') || numbers.startsWith('8'))) numbers = numbers.substring(1);
            if (numbers.length === 10 && numbers.length > 0) e.target.value = formatPhone('7' + numbers);
        });
        if (phoneInput.value) {
            let numbers = phoneInput.value.replace(/\D/g, '');
            if (numbers.length === 10) phoneInput.value = formatPhone('7' + numbers);
            else if (numbers.length === 11 && (numbers.startsWith('7') || numbers.startsWith('8'))) phoneInput.value = formatPhone(numbers);
        }
    }
    
    // Переключение вкладок (сохранение в URL)
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const tabId = btn.getAttribute('data-tab');
            
            // Обновляем URL без перезагрузки страницы
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tabId);
            window.history.pushState({}, '', url);
            
            // Обновляем стили кнопок
            document.querySelectorAll('.tab-btn').forEach(b => {
                b.style.background = 'transparent';
                b.style.color = '#6b7896';
            });
            btn.style.background = '#0a0f1e';
            btn.style.color = '#fff';
            
            // Показываем нужную вкладку
            document.querySelectorAll('.tab-content').forEach(content => {
                content.style.display = 'none';
            });
            document.getElementById(`tab-${tabId}`).style.display = 'block';
        });
    });
    
    // При загрузке страницы проверяем URL и активируем соответствующую вкладку
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const tab = urlParams.get('tab');
        if (tab && (tab === 'profile' || tab === 'applications' || tab === 'messages')) {
            const tabBtn = document.querySelector(`.tab-btn[data-tab="${tab}"]`);
            if (tabBtn) {
                document.querySelectorAll('.tab-btn').forEach(b => {
                    b.style.background = 'transparent';
                    b.style.color = '#6b7896';
                });
                tabBtn.style.background = '#0a0f1e';
                tabBtn.style.color = '#fff';
                document.querySelectorAll('.tab-content').forEach(content => {
                    content.style.display = 'none';
                });
                document.getElementById(`tab-${tab}`).style.display = 'block';
            }
        }
    });
    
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
    
    function openRevokeConsentModal(formElement) {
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
    
    document.getElementById('privacyModal')?.addEventListener('click', function(e) {
        if (e.target === this) closePrivacyModal();
    });
    
    document.getElementById('revokeConsentModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeRevokeConsentModal();
    });
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const privacyModal = document.getElementById('privacyModal');
            if (privacyModal && privacyModal.style.display === 'flex') closePrivacyModal();
            const revokeModal = document.getElementById('revokeConsentModal');
            if (revokeModal && revokeModal.style.display === 'flex') closeRevokeConsentModal();
        }
    });
    
    document.getElementById('confirmRevokeBtn')?.addEventListener('click', function() {
        if (pendingRevokeForm) pendingRevokeForm.submit();
        closeRevokeConsentModal();
    });
    
    // Обработка выбора файла для каждой заявки
    document.querySelectorAll('[id^="fileInput_"]').forEach(input => {
        input.addEventListener('change', function(e) {
            const fileId = this.id;
            const appId = fileId.split('_')[1];
            const fileNameSpan = document.getElementById(`fileName_${appId}`);
            const fileName = e.target.files[0]?.name;
            if (fileName) {
                fileNameSpan.innerHTML = fileName;
                fileNameSpan.style.color = '#0066ff';
            } else {
                fileNameSpan.innerHTML = 'Выберите файл (PDF, DOC, JPG, PNG)';
                fileNameSpan.style.color = '#6b7896';
            }
        });
    });
    
    // Функция toggleAdditionalForm с анимацией стрелки
    window.toggleAdditionalForm = function(applicationId) {
        const form = document.getElementById(`additionalForm_${applicationId}`);
        const arrowIcon = document.getElementById(`arrowIcon_${applicationId}`);
        if (form.style.display === 'none' || form.style.display === '') {
            form.style.display = 'block';
            if (arrowIcon) arrowIcon.style.transform = 'rotate(180deg)';
        } else {
            form.style.display = 'none';
            if (arrowIcon) arrowIcon.style.transform = 'rotate(0deg)';
        }
    };
    
    // Добавляем стиль для стрелки и кнопки загрузки файла
    const style = document.createElement('style');
    style.textContent = `
        [id^="arrowIcon_"] {
            transition: transform 0.2s ease;
        }
        .file-upload-btn:hover {
            background: #f0f4ff;
            border-color: #0066ff;
        }
    `;
    document.head.appendChild(style);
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

<!-- Модальное окно отзыва согласия -->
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

<?php require_once 'includes/footer.php'; ?>