<?php
// Запускаем сессию только если она еще не активна
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db.php';

// Проверка авторизации
$is_logged_in = isset($_SESSION['user_id']);
$user_id = $_SESSION['user_id'] ?? null;
$success_message = '';
$error_message = '';
$errors = [];
$form_data = [];
$message_sent = false;

// Если пользователь авторизован, получаем его данные и проверяем блокировку
$user = null;
$is_blocked = false;
$user_email_from_session = null;
$user_phone_from_session = null;
$user_name_from_session = null;
$user_company_from_session = null;

if ($is_logged_in && $user_id) {
    $stmt = $pdo->prepare("SELECT username, email, phone, company_name, is_blocked FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if ($user) {
        $user_email_from_session = $user['email'];
        $user_phone_from_session = $user['phone'];
        $user_name_from_session = $user['username'];
        $user_company_from_session = $user['company_name'];
        
        // Проверяем, заблокирован ли пользователь
        if ($user['is_blocked'] == 1) {
            $is_blocked = true;
            $error_message = '❌ Ваша учётная запись заблокирована. Вы не можете отправлять сообщения. Обратитесь к администратору.';
        }
    }
}

// Обработка отправки формы сообщения (только если пользователь не заблокирован)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['fio']) && !$is_blocked) {
    
    // ДЛЯ АВТОРИЗОВАННЫХ ПОЛЬЗОВАТЕЛЕЙ - ИГНОРИРУЕМ EMAIL ИЗ ФОРМЫ!
    if ($is_logged_in) {
        // Используем данные из сессии, а не из формы
        $fio = $user_name_from_session;
        $email = $user_email_from_session;
        $phone = $user_phone_from_session;
        $company = $user_company_from_session;
        $subject = trim($_POST['subject'] ?? '');
        $message_text = trim($_POST['message']);
        
        // Дополнительная проверка: если email из сессии пустой - ошибка
        if (empty($email)) {
            $error_message = 'Ошибка: у вашего аккаунта не указан email. Обратитесь к администратору.';
            $errors['email'] = 'Email не указан в профиле';
        }
    } else {
        // Для неавторизованных пользователей - берём данные из формы
        $fio = trim($_POST['fio']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $company = trim($_POST['company'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message_text = trim($_POST['message']);
    }
    
    $form_data = ['fio' => $fio, 'email' => $email, 'phone' => $phone, 'company' => $company, 'subject' => $subject, 'message' => $message_text];
    
    // Валидация ФИО
    if (empty($fio)) {
        $errors['fio'] = 'Пожалуйста, укажите ФИО';
    } else {
        $nameParts = preg_split('/\s+/', trim($fio));
        if (count($nameParts) < 2) {
            $errors['fio'] = 'Укажите полностью ФИО (Имя и Фамилию)';
        } elseif (!preg_match('/^[а-яА-Яa-zA-Z\s\-]+$/u', $fio)) {
            $errors['fio'] = 'ФИО может содержать только буквы, пробелы и дефисы';
        }
    }
    
    // Валидация Email
    if (empty($email)) {
        $errors['email'] = 'Пожалуйста, укажите email';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Введите корректный email (например: name@domain.ru)';
    }
    
    // Валидация телефона - строго 11 цифр
    if (empty($phone)) {
        $errors['phone'] = 'Пожалуйста, укажите телефон';
    } else {
        $phone_clean = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($phone_clean) !== 11) {
            $errors['phone'] = 'Телефон должен содержать 11 цифр (например: 79123456789)';
        } elseif (!preg_match('/^7\d{10}$/', $phone_clean) && !preg_match('/^8\d{10}$/', $phone_clean)) {
            $errors['phone'] = 'Номер должен начинаться с +7 или 8';
        }
    }
    
    // Валидация сообщения
    if (empty($message_text)) {
        $errors['message'] = 'Пожалуйста, введите сообщение';
    } elseif (strlen($message_text) < 10) {
        $errors['message'] = 'Сообщение должно содержать минимум 10 символов';
    }
    
    // Сохранение
    if (empty($errors)) {
        $phone_clean = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($phone_clean) == 11 && ($phone_clean[0] == '7' || $phone_clean[0] == '8')) {
            if ($phone_clean[0] == '8') {
                $phone_clean = '7' . substr($phone_clean, 1);
            }
        }
        
        try {
            // Для авторизованных пользователей всегда сохраняем user_id
            $save_user_id = $is_logged_in ? $user_id : null;
            
            $sql = "INSERT INTO messages (user_id, fio, company, email, phone, subject, message, is_read, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 0, NOW())";
            $params = [$save_user_id, $fio, $company, $email, $phone_clean, $subject, $message_text];
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            $success_message = 'Сообщение успешно отправлено!';
            $message_sent = true;
            $form_data = [];
            $errors = [];
        } catch (PDOException $e) {
            $error_message = 'Ошибка при отправке сообщения. Пожалуйста, попробуйте позже.';
        }
    } else {
        $error_message = 'Пожалуйста, исправьте ошибки в форме.';
    }
}

// Подключаем header.php
require_once 'includes/header.php';
?>

<!-- Hero секция -->
<div style="background: #0a0f1e; padding-top: 60px; padding-bottom: 60px;">
    <div class="max-w-7xl mx-auto px-6">
        <div class="chip mb-2" style="display: inline-flex;">Свяжитесь с нами</div>
        <h1 style="font-family: Inter, sans-serif; font-weight: 800; font-size: clamp(1.8rem, 4vw, 2.5rem); color: #fff; letter-spacing: -0.03em; line-height: 1.1;">Контакты</h1>
        <p style="color: rgba(255,255,255,0.5); font-size: 0.9rem; max-width: 520px;">Будем рады ответить на ваши вопросы и обсудить сотрудничество.</p>
    </div>
</div>

<section class="py-20 bg-white">
    <div class="max-w-7xl mx-auto px-6">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-16">
            
            <!-- Левая колонка - Форма связи -->
            <div>
                <div class="text-blue-600 font-semibold text-sm uppercase tracking-wider mb-2">Форма связи</div>
                <div class="w-12 h-1 bg-blue-600 mb-4"></div>
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-6">Написать нам</h2>
                
                <?php if ($error_message && !$message_sent): ?>
                    <div class="alert-error"><?= htmlspecialchars($error_message) ?></div>
                <?php endif; ?>
                
                <!-- Форма (видна только если сообщение не отправлено И пользователь не заблокирован) -->
                <?php if ($is_blocked): ?>
                    <div class="alert-error" style="text-align: center; padding: 30px;">
                        <i class="fas fa-lock" style="font-size: 48px; margin-bottom: 16px; display: block;"></i>
                        <h3 style="font-size: 1.2rem; margin-bottom: 10px;">Доступ ограничен</h3>
                        <p>❌ Ваша учётная запись заблокирована. Вы не можете отправлять сообщения.</p>
                        <p style="margin-top: 10px;">Пожалуйста, обратитесь к администратору для решения вопроса.</p>
                        <a href="/urst/logout.php" class="btn-primary" style="display: inline-block; margin-top: 20px; text-decoration: none;">
                            <i class="fas fa-sign-out-alt"></i> Выйти из аккаунта
                        </a>
                    </div>
                <?php elseif ($message_sent): ?>
                    <div id="successMessageBlock" class="success-sent-box p-6 rounded-2xl text-center" style="background: #e8f4fd; border: 1px solid #b8e1fc;">
                        <div class="w-16 h-16 mx-auto mb-4 rounded-full flex items-center justify-center" style="background: #d1eafb;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#0066ff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                            </svg>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 mb-2">Сообщение отправлено!</h3>
                        <p class="text-gray-600 mb-4">Ваше сообщение успешно отправлено.</p>
                        
                        <?php if ($is_logged_in): ?>
                            <p class="text-gray-600 mb-6">Вы можете отслеживать статус обработки вашего обращения в <strong>личном кабинете</strong>.</p>
                            <div class="flex flex-col gap-3">
                                <a href="/urst/profile.php" class="btn-primary" style="background: #0066ff; color: #fff; padding: 12px 24px; border-radius: 8px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px;">
                                    <i class="fas fa-user-circle"></i> Перейти в личный кабинет
                                </a>
                                <button onclick="location.reload()" class="new-message-link" style="color: #0066ff; font-size: 0.85rem; font-weight: 500; background: none; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 6px; margin-top: 8px;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                        <polyline points="17 8 12 3 7 8"></polyline>
                                        <line x1="12" x2="12" y1="3" y2="15"></line>
                                    </svg>
                                    Написать новое сообщение
                                </button>
                            </div>
                        <?php else: ?>
                            <p class="text-gray-600 mb-6">Для получения ответа от администратора и просмотра истории обращений, пожалуйста, <strong>авторизуйтесь</strong> или <strong>зарегистрируйтесь</strong>.</p>
                            <div class="flex flex-col gap-3">
                                <div class="flex gap-3 justify-center flex-wrap">
                                    <button onclick="openLoginModal()" class="btn-primary" style="background: #0066ff; color: #fff; padding: 12px 24px; border-radius: 8px; font-weight: 600; border: none; cursor: pointer;">
                                        <i class="fas fa-sign-in-alt"></i> Войти
                                    </button>
                                    <button onclick="openRegisterModal()" class="btn-register" style="background: #10b981; color: #fff; padding: 12px 24px; border-radius: 8px; font-weight: 600; border: none; cursor: pointer;">
                                        <i class="fas fa-user-plus"></i> Зарегистрироваться
                                    </button>
                                </div>
                                <button onclick="location.reload()" class="new-message-link" style="color: #0066ff; font-size: 0.85rem; font-weight: 500; background: none; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 6px; margin-top: 8px;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                        <polyline points="17 8 12 3 7 8"></polyline>
                                        <line x1="12" x2="12" y1="3" y2="15"></line>
                                    </svg>
                                    Написать новое сообщение
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <form method="POST" class="space-y-4" id="contactForm">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="form-group">
                                <label class="form-label">ФИО *</label>
                                <?php if ($is_logged_in): ?>
                                    <input type="text" name="fio" id="fio" class="field w-full" value="<?= htmlspecialchars($user_name_from_session ?? '') ?>" placeholder="Иванов Иван Иванович" readonly style="background: #f0f0f0; cursor: not-allowed;">
                                    <div class="field-hint">
                                        <i class="fas fa-info-circle"></i> Используется ФИО из вашего аккаунта
                                    </div>
                                <?php else: ?>
                                    <input type="text" name="fio" id="fio" class="field w-full <?= isset($errors['fio']) ? 'field-error' : '' ?>" value="<?= htmlspecialchars($form_data['fio'] ?? '') ?>" placeholder="Иванов Иван Иванович">
                                    <div class="field-hint" id="fioHint">
                                        <?php if (isset($errors['fio'])): ?>
                                            <i class="fas fa-exclamation-circle"></i> <?= $errors['fio'] ?>
                                        <?php else: ?>
                                            <i class="fas fa-info-circle"></i> Укажите полностью ФИО (Имя и Фамилию)
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Компания</label>
                                <?php if ($is_logged_in): ?>
                                    <input type="text" name="company" id="company" class="field w-full" value="<?= htmlspecialchars($user_company_from_session ?? '') ?>" placeholder="Название компании" readonly style="background: #f0f0f0; cursor: not-allowed;">
                                <?php else: ?>
                                    <input type="text" name="company" id="company" class="field w-full" value="<?= htmlspecialchars($form_data['company'] ?? '') ?>" placeholder="Название компании">
                                    <div class="field-hint">
                                        <i class="fas fa-info-circle"></i> Необязательное поле
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div class="form-group">
                                <label class="form-label">Email *</label>
                                <?php if ($is_logged_in): ?>
                                    <input type="email" name="email" id="email" class="field w-full" value="<?= htmlspecialchars($user_email_from_session ?? '') ?>" placeholder="info@example.ru" readonly style="background: #f0f0f0; cursor: not-allowed;">
                                    <div class="field-hint">
                                        <i class="fas fa-info-circle"></i> Используется email из вашего аккаунта
                                    </div>
                                <?php else: ?>
                                    <input type="email" name="email" id="email" class="field w-full <?= isset($errors['email']) ? 'field-error' : '' ?>" value="<?= htmlspecialchars($form_data['email'] ?? '') ?>" placeholder="info@example.ru">
                                    <div class="field-hint" id="emailHint">
                                        <?php if (isset($errors['email'])): ?>
                                            <i class="fas fa-exclamation-circle"></i> <?= $errors['email'] ?>
                                        <?php else: ?>
                                            <i class="fas fa-info-circle"></i> Введите действующий email
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Телефон *</label>
                                <?php if ($is_logged_in): ?>
                                    <input type="tel" name="phone" id="phone" class="field w-full" value="<?= htmlspecialchars($user_phone_from_session ?? '') ?>" placeholder="+7 (___) ___-__-__" readonly style="background: #f0f0f0; cursor: not-allowed;">
                                    <div class="field-hint">
                                        <i class="fas fa-info-circle"></i> Используется телефон из вашего аккаунта
                                    </div>
                                <?php else: ?>
                                    <input type="tel" name="phone" id="phone" class="field w-full <?= isset($errors['phone']) ? 'field-error' : '' ?>" value="<?= htmlspecialchars($form_data['phone'] ?? '') ?>" placeholder="+7 (___) ___-__-__">
                                    <div class="field-hint" id="phoneHint">
                                        <?php if (isset($errors['phone'])): ?>
                                            <i class="fas fa-exclamation-circle"></i> <?= $errors['phone'] ?>
                                        <?php else: ?>
                                            <i class="fas fa-info-circle"></i> 11 цифр, например: 79123456789
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Тема обращения</label>
                            <select name="subject" id="subject" class="field w-full">
                                <option value="Строительный проект" <?= (($form_data['subject'] ?? '') == 'Строительный проект') ? 'selected' : '' ?>>Строительный проект</option>
                                <option value="Участие в тендере" <?= (($form_data['subject'] ?? '') == 'Участие в тендере') ? 'selected' : '' ?>>Участие в тендере</option>
                                <option value="Партнёрство" <?= (($form_data['subject'] ?? '') == 'Партнёрство') ? 'selected' : '' ?>>Партнёрство</option>
                                <option value="Другое" <?= (($form_data['subject'] ?? '') == 'Другое') ? 'selected' : '' ?>>Другое</option>
                            </select>
                            <div class="field-hint">
                                <i class="fas fa-info-circle"></i> Выберите тему обращения
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Сообщение *</label>
                            <textarea name="message" id="message" class="field w-full <?= isset($errors['message']) ? 'field-error' : '' ?>" rows="5" placeholder="Опишите ваш вопрос или предложение..."><?= htmlspecialchars($form_data['message'] ?? '') ?></textarea>
                            <div class="field-hint" id="messageHint">
                                <?php if (isset($errors['message'])): ?>
                                    <i class="fas fa-exclamation-circle"></i> <?= $errors['message'] ?>
                                <?php else: ?>
                                    <i class="fas fa-info-circle"></i> Минимум 10 символов. Опишите подробнее ваш вопрос
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-primary w-full justify-center flex items-center gap-2">
                            <i class="fas fa-paper-plane"></i> Отправить сообщение
                        </button>
                    </form>
                <?php endif; ?>
            </div>
            
            <!-- Правая колонка - Контактная информация -->
            <div>
                <div class="text-blue-600 font-semibold text-sm uppercase tracking-wider mb-2">Контакты</div>
                <div class="w-12 h-1 bg-blue-600 mb-4"></div>
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-6">Наши офисы</h2>
                
                <div class="space-y-4 mb-6">
                    <div class="card-lift p-5 rounded-2xl" style="border: 1px solid #e4e8f0;">
                        <h3 class="text-blue-600 font-bold text-sm mb-2.5">Москва (Главный офис)</h3>
                        <div class="space-y-2" style="font-size: 0.85rem; color: #6b7896;">
                            <div class="flex items-start gap-2.5">
                                <i class="fas fa-map-marker-alt text-xs mt-0.5"></i>
                                <span>г. Москва, ул. Климашкина 22 с 2</span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <i class="fas fa-phone-alt text-xs"></i>
                                <span>+7 (495) 940-07-03</span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <i class="fas fa-envelope text-xs"></i>
                                <span>info@ao-urst.ru</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-lift p-5 rounded-2xl" style="border: 1px solid #e4e8f0;">
                        <h3 class="text-blue-600 font-bold text-sm mb-2.5">Москва (Офис)</h3>
                        <div class="space-y-2" style="font-size: 0.85rem; color: #6b7896;">
                            <div class="flex items-start gap-2.5">
                                <i class="fas fa-map-marker-alt text-xs mt-0.5"></i>
                                <span>г. Москва, ул. 5-я Магистральная 10</span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <i class="fas fa-phone-alt text-xs"></i>
                                <span>+7 (495) 374-18-92</span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <i class="fas fa-envelope text-xs"></i>
                                <span>office2@ao-urst.ru</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Блок Реквизиты -->
                <div class="rounded-2xl p-6" style="border: 1px solid #e4e8f0;">
                    <h3 class="font-bold text-gray-800 text-sm mb-4">Реквизиты</h3>
                    <p style="font-weight: 600; font-size: 0.82rem; margin-bottom: 12px;">Акционерное общество «Управление развития строительных технологий»</p>
                    
                    <div class="space-y-2" style="font-size: 0.82rem;">
                        <div class="flex justify-between gap-4" style="border-bottom: 1px solid #f0f2f7; padding-bottom: 6px;">
                            <span style="color: #6b7896;">ИНН</span>
                            <span style="font-weight: 600;">7703800010</span>
                        </div>
                        <div class="flex justify-between gap-4" style="border-bottom: 1px solid #f0f2f7; padding-bottom: 6px;">
                            <span style="color: #6b7896;">КПП</span>
                            <span style="font-weight: 600;">770301001</span>
                        </div>
                        <div class="flex justify-between gap-4" style="border-bottom: 1px solid #f0f2f7; padding-bottom: 6px;">
                            <span style="color: #6b7896;">ОГРН</span>
                            <span style="font-weight: 600;">5137746040372</span>
                        </div>
                        <div class="flex justify-between gap-4" style="border-bottom: 1px solid #f0f2f7; padding-bottom: 6px;">
                            <span style="color: #6b7896;">ОКПО</span>
                            <span style="font-weight: 600;">03994521</span>
                        </div>
                    </div>
                    
                    <div style="margin-top: 16px; padding-top: 12px; border-top: 1px solid #e4e8f0;">
                        <div style="font-size: 0.7rem; font-weight: 700; color: #0a0f1e; text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 12px;">Банковские реквизиты</div>
                        <div class="space-y-2" style="font-size: 0.82rem;">
                            <div class="flex justify-between gap-4" style="border-bottom: 1px solid #f0f2f7; padding-bottom: 6px;">
                                <span style="color: #6b7896;">Расчётный счёт</span>
                                <span style="font-weight: 600; text-align: right;">40702810638170022413</span>
                            </div>
                            <div class="flex justify-between gap-4" style="border-bottom: 1px solid #f0f2f7; padding-bottom: 6px;">
                                <span style="color: #6b7896;">Банк</span>
                                <span style="font-weight: 600; text-align: right;">ПАО СБЕРБАНК</span>
                            </div>
                            <div class="flex justify-between gap-4" style="border-bottom: 1px solid #f0f2f7; padding-bottom: 6px;">
                                <span style="color: #6b7896;">БИК</span>
                                <span style="font-weight: 600; text-align: right;">044525225</span>
                            </div>
                            <div class="flex justify-between gap-4" style="border-bottom: 1px solid #f0f2f7; padding-bottom: 6px;">
                                <span style="color: #6b7896;">Корр. счёт</span>
                                <span style="font-weight: 600; text-align: right;">30101810400000000225</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Яндекс.Карта -->
        <div class="mt-20">
            <div class="text-blue-600 font-semibold text-sm uppercase tracking-wider mb-2">На карте</div>
            <div class="w-12 h-1 bg-blue-600 mb-4"></div>
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-6">Офисы на карте</h2>
            <div id="map" style="width: 100%; height: 400px; border-radius: 1rem; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1); border: 1px solid #e4e8f0;"></div>
        </div>
    </div>
</section>

<!-- Модальное окно Входа -->
<div id="loginModal" class="modal-overlay" style="display: none;">
    <div class="modal-container" style="max-width: 400px;">
        <div class="modal-header-bar" style="background: #0066ff; height: 4px;"></div>
        <div class="modal-body" style="padding: 1.75rem;">
            <div class="flex items-center justify-between mb-6">
                <h2 class="modal-title">Вход в личный кабинет</h2>
                <button class="close-btn" onclick="closeLoginModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
            <div id="loginMessage"></div>
            <form id="loginFormAjax" class="space-y-4">
                <div class="form-group">
                    <label class="form-label">Email <span style="color: #ef4444;">*</span></label>
                    <input type="email" name="email" id="login_email" class="field" placeholder="user@example.ru" required>
                    <div class="field-hint" id="login_email_hint">Введите действующий email</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Пароль <span style="color: #ef4444;">*</span></label>
                    <div style="position: relative;">
                        <input type="password" name="password" id="login_password" class="field" placeholder="••••••" required style="padding-right: 40px;">
                        <button type="button" class="password-toggle" onclick="togglePasswordField('login_password', this)" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #6b7896;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                    <div class="field-hint" id="login_password_hint">Введите пароль</div>
                </div>
                <button type="submit" class="btn-primary" style="width: 100%;" id="loginSubmitBtn">Войти</button>
            </form>
            <div class="text-center mt-4">
                <span style="font-size: 0.8rem; color: #6b7896;">Нет аккаунта?</span>
                <button onclick="switchToRegister()" class="register-link-btn" style="color: #0066ff; font-size: 0.8rem; background: none; border: none; cursor: pointer; font-weight: 600;">Зарегистрироваться</button>
            </div>
        </div>
    </div>
</div>

<!-- Модальное окно Регистрации -->
<div id="registerModal" class="modal-overlay" style="display: none;">
    <div class="modal-container" style="max-width: 450px;">
        <div class="modal-header-bar" style="background: #10b981; height: 4px;"></div>
        <div class="modal-body" style="padding: 1.75rem;">
            <div class="flex items-center justify-between mb-6">
                <h2 class="modal-title">Регистрация</h2>
                <button class="close-btn" onclick="closeRegisterModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
            <div id="registerMessage"></div>
            <form id="registerFormAjax" class="space-y-4">
                <div class="form-group">
                    <label class="form-label">ФИО <span style="color: #ef4444;">*</span></label>
                    <input type="text" name="fullname" id="reg_fullname" class="field" placeholder="Иванов Иван Иванович" required>
                    <div class="field-hint" id="reg_fullname_hint">Минимум 2 слова, только буквы</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email <span style="color: #ef4444;">*</span></label>
                    <input type="email" name="email" id="reg_email" class="field" placeholder="user@example.ru" required>
                    <div class="field-hint" id="reg_email_hint">Введите действующий email</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Телефон <span style="color: #ef4444;">*</span></label>
                    <input type="tel" name="phone" id="reg_phone" class="field" placeholder="+7 (___) ___-__-__" required>
                    <div class="field-hint" id="reg_phone_hint">11 цифр, например: 79123456789</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Компания</label>
                    <input type="text" name="company" id="reg_company" class="field" placeholder="Название компании">
                    <div class="field-hint" id="reg_company_hint">Необязательное поле</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Пароль <span style="color: #ef4444;">*</span></label>
                    <div style="position: relative;">
                        <input type="password" name="password" id="reg_password" class="field" placeholder="Минимум 6 символов" required style="padding-right: 40px;">
                        <button type="button" class="password-toggle" onclick="togglePasswordField('reg_password', this)" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #6b7896;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                    <div class="field-hint" id="reg_password_hint">Минимум 6 символов</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Подтверждение пароля <span style="color: #ef4444;">*</span></label>
                    <div style="position: relative;">
                        <input type="password" name="confirm_password" id="reg_confirm_password" class="field" placeholder="Подтвердите пароль" required style="padding-right: 40px;">
                        <button type="button" class="password-toggle" onclick="togglePasswordField('reg_confirm_password', this)" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #6b7896;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                    <div class="field-hint" id="reg_confirm_password_hint">Пароли должны совпадать</div>
                </div>
                <div class="form-group">
                    <label class="checkbox-label" style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" name="privacy" id="reg_privacy" value="1" style="width: 16px; height: 16px;">
                        <span style="font-size: 0.7rem; color: #6b7896;">Я принимаю условия <a href="javascript:void(0)" onclick="openPrivacyModal()" style="color: #0066ff; text-decoration: underline;">Политики конфиденциальности</a> <span style="color: #ef4444;">*</span></span>
                    </label>
                    <div class="field-hint" id="reg_privacy_hint">Необходимо принять условия</div>
                </div>
                <button type="submit" class="btn-register-submit" style="width: 100%; background: #10b981; color: #fff; padding: 12px 24px; border-radius: 8px; font-weight: 600; border: none; cursor: pointer;" id="registerSubmitBtn">Зарегистрироваться</button>
            </form>
            <div class="text-center mt-4">
                <span style="font-size: 0.8rem; color: #6b7896;">Уже есть аккаунт?</span>
                <button onclick="switchToLogin()" class="login-link-btn" style="color: #0066ff; font-size: 0.8rem; background: none; border: none; cursor: pointer; font-weight: 600;">Войти</button>
            </div>
        </div>
    </div>
</div>

<!-- Модальное окно Политики конфиденциальности -->
<div id="privacyModal" class="modal-overlay" style="display: none;">
    <div class="modal-container privacy-modal-container" style="max-width: 48rem; max-height: 80vh; overflow-y: auto;">
        <div class="modal-header" style="background: #0a0f1e; padding: 1.25rem 2rem; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 1.05rem; color: white; margin: 0;">Политика конфиденциальности</h3>
                <p style="font-size: 0.85rem; color: rgba(255,255,255,0.5); margin: 0.25rem 0 0 0;">Последнее обновление: 30 апреля 2026 г.</p>
            </div>
            <button class="modal-close" onclick="closePrivacyModal()" style="color: #6b7896; background: none; border: none; cursor: pointer; padding: 0.25rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
            </button>
        </div>
        <div class="modal-body privacy-text" style="padding: 1.5rem 2rem;">
            <p>Настоящая Политика конфиденциальности описывает, как АО «УРСТ» (далее — «Оператор») собирает, использует и хранит персональные данные пользователей сайта в соответствии с Федеральным законом № 152-ФЗ «О персональных данных».</p>
            <h4>1. Какие данные мы собираем</h4>
            <ul><li>Имя и фамилия — для идентификации пользователя</li><li>Адрес электронной почты — для входа в систему и уведомлений</li><li>Номер телефона — для связи по заявкам и тендерам</li><li>Наименование компании и ИНН — при подаче заявок на тендеры</li><li>IP-адрес — в технических целях обеспечения безопасности</li></ul>
            <h4>2. Цели обработки данных</h4>
            <ul><li>Регистрация и аутентификация на сайте</li><li>Обработка заявок на участие в тендерах</li><li>Направление уведомлений об изменении статуса заявок</li><li>Обеспечение обратной связи с пользователем</li><li>Улучшение качества работы сервиса</li></ul>
            <h4>3. Правовые основания</h4>
            <p>Обработка персональных данных осуществляется на основании Федерального закона от 27.07.2006 № 152-ФЗ «О персональных данных», а также на основании согласия субъекта персональных данных, выраженного при регистрации на сайте или при подаче заявки на тендер.</p>
            <h4>4. Срок хранения данных</h4>
            <p>Персональные данные хранятся в течение всего срока действия учётной записи, а также в течение 3 лет после её удаления или отзыва согласия — в целях исполнения требований законодательства. По истечении указанного срока данные уничтожаются или обезличиваются.</p>
            <h4>5. Права пользователя</h4>
            <ul><li>Право на доступ — запросить сведения об обрабатываемых данных</li><li>Право на исправление — потребовать уточнения неточных данных</li><li>Право на удаление — потребовать удаления данных (право «быть забытым»)</li><li>Право на отзыв согласия — в любое время через личный кабинет или обратившись к нам</li><li>Право на ограничение обработки — при оспаривании точности данных</li></ul>
            <h4>6. Контактная информация</h4>
            <p>АО «УРСТ»<br>Адрес: г. Москва, ул. Климашкина, 22 с 2<br>Email: info@ao-urst.ru<br>Телефон: +7 (495) 940-07-03</p>
        </div>
    </div>
</div>

<style>
    .max-w-7xl { max-width: 80rem; margin: 0 auto; }
    .px-6 { padding-left: 1.5rem; padding-right: 1.5rem; }
    .py-20 { padding-top: 5rem; padding-bottom: 5rem; }
    .grid { display: grid; }
    .grid-cols-1 { grid-template-columns: repeat(1, minmax(0, 1fr)); }
    .gap-16 { gap: 4rem; }
    .space-y-4 > :not([hidden]) ~ :not([hidden]) { margin-top: 1rem; }
    .space-y-2 > :not([hidden]) ~ :not([hidden]) { margin-top: 0.5rem; }
    .mb-2 { margin-bottom: 0.5rem; }
    .mb-4 { margin-bottom: 1rem; }
    .mb-6 { margin-bottom: 1.5rem; }
    .mb-1\.5 { margin-bottom: 0.375rem; }
    .w-12 { width: 3rem; }
    .h-1 { height: 0.25rem; }
    .w-full { width: 100%; }
    .rounded-2xl { border-radius: 1rem; }
    .rounded-lg { border-radius: 0.5rem; }
    .p-5 { padding: 1.25rem; }
    .p-6 { padding: 1.5rem; }
    .justify-center { justify-content: center; }
    .gap-2 { gap: 0.5rem; }
    .text-center { text-align: center; }
    .text-xl { font-size: 1.25rem; line-height: 1.75rem; }
    .mt-20 { margin-top: 5rem; }
    .mt-4 { margin-top: 1rem; }
    .mt-3 { margin-top: 0.75rem; }
    .pt-2 { padding-top: 0.5rem; }
    
    .modal-overlay {
        position: fixed;
        inset: 0;
        background: rgba(10, 15, 30, 0.6);
        backdrop-filter: blur(4px);
        z-index: 10000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    
    .modal-container {
        background: white;
        border-radius: 16px;
        width: 100%;
        max-width: 450px;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        overflow: hidden;
        animation: scaleIn 0.3s cubic-bezier(0.22, 1, 0.36, 1);
    }
    
    .privacy-modal-container { max-width: 48rem; max-height: 80vh; overflow-y: auto; }
    .modal-header-bar { height: 4px; background: #0066ff; }
    .modal-body { padding: 1.75rem; }
    .modal-title { font-family: 'Inter', sans-serif; font-weight: 700; font-size: 1.1rem; color: #0a0f1e; }
    .close-btn { padding: 0.375rem; border-radius: 9999px; background: transparent; border: none; cursor: pointer; color: #6b7896; transition: background 0.2s; }
    .close-btn:hover { background: #f7f8fc; }
    @keyframes scaleIn { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
    
    .success-sent-box { animation: fadeIn 0.5s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    
    .form-group { position: relative; margin-bottom: 1rem; }
    .form-label { display: block; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.5rem; color: #6b7896; font-family: 'Inter', sans-serif; }
    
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
        transition: all 0.2s ease;
    }
    .field:focus { border-color: #0066ff; background: #fff; }
    .field-error { border-color: #ef4444 !important; background: #fef2f2 !important; }
    .field-success { border-color: #10b981 !important; background: #f0fdf4 !important; }
    
    .field-hint { font-size: 0.65rem; margin-top: 4px; transition: all 0.2s ease; color: #6b7896; }
    .field-hint.error { color: #ef4444; }
    .field-hint.success { color: #10b981; }
    
    .chip { display: inline-flex; align-items: center; gap: 4px; background: rgba(0, 102, 255, 0.09); color: #0066ff; font-family: "Inter", sans-serif; font-size: 0.6875rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; padding: 0.25rem 0.75rem; border-radius: 999px; border: 1px solid rgba(0, 102, 255, 0.15); }
    .card-lift { transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.3s ease; }
    .card-lift:hover { transform: translateY(-4px); box-shadow: 0 20px 48px rgba(10, 15, 30, 0.1); }
    
    .btn-primary, .btn-register, .btn-register-submit, .register-link-btn, .login-link-btn, .new-message-link {
        transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    }
    
    .btn-primary:hover, .btn-register:hover, .btn-register-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    
    .register-link-btn:hover, .login-link-btn:hover, .new-message-link:hover {
        transform: translateY(-1px);
        color: #0052cc;
        text-decoration: underline;
    }
    
    .btn-primary:active, .btn-register:active, .btn-register-submit:active {
        transform: translateY(0);
    }
    
    .btn-primary { background: #0066ff; color: #fff; padding: 12px 24px; border-radius: 8px; font-weight: 600; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; }
    .btn-primary:hover { background: #0052cc; }
    .btn-primary:disabled { background: #ccc; cursor: not-allowed; transform: none; }
    
    .btn-register, .btn-register-submit { background: #10b981; color: #fff; }
    .btn-register:hover, .btn-register-submit:hover { background: #059669; }
    .btn-register:disabled, .btn-register-submit:disabled { background: #ccc; cursor: not-allowed; transform: none; }
    
    .new-message-link { display: inline-flex; align-items: center; gap: 6px; }
    
    .alert-success { background: #d4edda; color: #155724; padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.875rem; margin-bottom: 1rem; border: 1px solid #c3e6cb; }
    .alert-error { background: #f8d7da; color: #721c24; padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.875rem; margin-bottom: 1rem; border: 1px solid #f5c6cb; }
    
    .privacy-text { font-size: 0.85rem; line-height: 1.6; color: #4a5568; }
    .privacy-text h4 { font-weight: 700; color: #0a0f1e; margin-top: 1rem; margin-bottom: 0.5rem; }
    .privacy-text ul { margin-left: 1.5rem; margin-bottom: 0.75rem; }
    .checkbox-label { display: flex; align-items: center; gap: 8px; cursor: pointer; }
    
    @media (min-width: 768px) { .md\:text-4xl { font-size: 2.25rem; } }
    @media (min-width: 1024px) { .lg\:grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>

<!-- Подключение Яндекс.Карт API -->
<script src="https://api-maps.yandex.ru/2.1/?apikey=ваш_API-ключ&lang=ru_RU"></script>
<script>
    // Данные авторизованного пользователя
    const userData = {
        is_logged_in: <?= json_encode($is_logged_in) ?>,
        is_blocked: <?= json_encode($is_blocked) ?>,
        username: <?= json_encode($user_name_from_session ?? '') ?>,
        email: <?= json_encode($user_email_from_session ?? '') ?>,
        phone: <?= json_encode($user_phone_from_session ?? '') ?>,
        company_name: <?= json_encode($user_company_from_session ?? '') ?>
    };
    
    // ========== ФУНКЦИИ ДЛЯ МОДАЛЬНЫХ ОКОН ==========
    
    function openLoginModal() {
        document.getElementById('loginModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
        document.getElementById('loginMessage').innerHTML = '';
        document.getElementById('login_email').value = '';
        document.getElementById('login_password').value = '';
        
        const emailField = document.getElementById('login_email');
        const passwordField = document.getElementById('login_password');
        const emailHint = document.getElementById('login_email_hint');
        const passwordHint = document.getElementById('login_password_hint');
        
        if (emailField) emailField.classList.remove('error', 'success');
        if (passwordField) passwordField.classList.remove('error', 'success');
        if (emailHint) { emailHint.innerHTML = 'Введите действующий email'; emailHint.className = 'field-hint'; }
        if (passwordHint) { passwordHint.innerHTML = 'Введите пароль'; passwordHint.className = 'field-hint'; }
        
        validateLoginFields();
    }
    
    function closeLoginModal() {
        document.getElementById('loginModal').style.display = 'none';
        document.body.style.overflow = '';
    }
    
    function openRegisterModal() {
        document.getElementById('registerModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
        document.getElementById('registerMessage').innerHTML = '';
        document.getElementById('reg_fullname').value = '';
        document.getElementById('reg_email').value = '';
        document.getElementById('reg_phone').value = '';
        document.getElementById('reg_company').value = '';
        document.getElementById('reg_password').value = '';
        document.getElementById('reg_confirm_password').value = '';
        document.getElementById('reg_privacy').checked = false;
        
        const fields = ['reg_fullname', 'reg_email', 'reg_phone', 'reg_password', 'reg_confirm_password'];
        fields.forEach(fieldId => {
            const field = document.getElementById(fieldId);
            const hint = document.getElementById(fieldId + '_hint');
            if (field) field.classList.remove('error', 'success');
            if (hint) {
                if (fieldId === 'reg_fullname') hint.innerHTML = 'Минимум 2 слова, только буквы';
                else if (fieldId === 'reg_email') hint.innerHTML = 'Введите действующий email';
                else if (fieldId === 'reg_phone') hint.innerHTML = '11 цифр, например: 79123456789';
                else if (fieldId === 'reg_password') hint.innerHTML = 'Минимум 6 символов';
                else if (fieldId === 'reg_confirm_password') hint.innerHTML = 'Пароли должны совпадать';
                hint.className = 'field-hint';
            }
        });
        
        const privacyHint = document.getElementById('reg_privacy_hint');
        if (privacyHint) { privacyHint.innerHTML = 'Необходимо принять условия'; privacyHint.className = 'field-hint'; }
        
        validateRegisterFields();
    }
    
    function closeRegisterModal() {
        document.getElementById('registerModal').style.display = 'none';
        document.body.style.overflow = '';
    }
    
    function openPrivacyModal() {
        document.getElementById('privacyModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function closePrivacyModal() {
        document.getElementById('privacyModal').style.display = 'none';
        document.body.style.overflow = '';
    }
    
    function switchToRegister() {
        closeLoginModal();
        openRegisterModal();
    }
    
    function switchToLogin() {
        closeRegisterModal();
        openLoginModal();
    }
    
    function togglePasswordField(fieldId, button) {
        const field = document.getElementById(fieldId);
        const svg = button.querySelector('svg');
        if (field.type === 'password') {
            field.type = 'text';
            svg.innerHTML = '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path><circle cx="12" cy="12" r="3"></circle>';
        } else {
            field.type = 'password';
            svg.innerHTML = '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path><circle cx="12" cy="12" r="3"></circle><line x1="3" y1="3" x2="21" y2="21" stroke="currentColor" stroke-width="2"/>';
        }
    }
    
    // ========== ДИНАМИЧЕСКАЯ ВАЛИДАЦИЯ ФОРМЫ ВХОДА ==========
    
    function validateLoginEmail() {
        const field = document.getElementById('login_email');
        const hint = document.getElementById('login_email_hint');
        const value = field.value.trim();
        const emailRegex = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
        
        if (value.length === 0) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Пожалуйста, укажите email';
            hint.className = 'field-hint error';
            return false;
        }
        if (!emailRegex.test(value)) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Введите корректный email (например: name@domain.ru)';
            hint.className = 'field-hint error';
            return false;
        }
        field.classList.remove('error');
        field.classList.add('success');
        hint.innerHTML = '✓ Email введён корректно';
        hint.className = 'field-hint success';
        return true;
    }
    
    function validateLoginPassword() {
        const field = document.getElementById('login_password');
        const hint = document.getElementById('login_password_hint');
        const value = field.value;
        
        if (value.length === 0) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Пожалуйста, введите пароль';
            hint.className = 'field-hint error';
            return false;
        }
        field.classList.remove('error');
        field.classList.add('success');
        hint.innerHTML = '✓ Пароль введён';
        hint.className = 'field-hint success';
        return true;
    }
    
    function validateLoginFields() {
        const isEmailValid = validateLoginEmail();
        const isPasswordValid = validateLoginPassword();
        const allValid = isEmailValid && isPasswordValid;
        
        const submitBtn = document.getElementById('loginSubmitBtn');
        if (submitBtn) submitBtn.disabled = !allValid;
        
        return allValid;
    }
    
    // ========== ДИНАМИЧЕСКАЯ ВАЛИДАЦИЯ ФОРМЫ РЕГИСТРАЦИИ ==========
    
    function validateRegisterFullname() {
        const field = document.getElementById('reg_fullname');
        const hint = document.getElementById('reg_fullname_hint');
        const value = field.value.trim();
        
        if (value.length === 0) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Пожалуйста, укажите ФИО';
            hint.className = 'field-hint error';
            return false;
        }
        const nameParts = value.split(/\s+/);
        if (nameParts.length < 2) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Укажите полностью Имя и Фамилию';
            hint.className = 'field-hint error';
            return false;
        }
        if (!/^[а-яА-Яa-zA-Z\s\-]+$/u.test(value)) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Используйте только буквы, пробелы и дефисы';
            hint.className = 'field-hint error';
            return false;
        }
        field.classList.remove('error');
        field.classList.add('success');
        hint.innerHTML = '✓ ФИО заполнено корректно';
        hint.className = 'field-hint success';
        return true;
    }
    
    function validateRegisterEmail() {
        const field = document.getElementById('reg_email');
        const hint = document.getElementById('reg_email_hint');
        const value = field.value.trim();
        const emailRegex = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
        
        if (value.length === 0) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Пожалуйста, укажите email';
            hint.className = 'field-hint error';
            return false;
        }
        if (!emailRegex.test(value)) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Введите корректный email';
            hint.className = 'field-hint error';
            return false;
        }
        field.classList.remove('error');
        field.classList.add('success');
        hint.innerHTML = '✓ Email введён корректно';
        hint.className = 'field-hint success';
        return true;
    }
    
    function validateRegisterPhone() {
        const field = document.getElementById('reg_phone');
        const hint = document.getElementById('reg_phone_hint');
        const value = field.value;
        const phoneClean = value.replace(/\D/g, '');
        
        if (value.length === 0) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Пожалуйста, укажите телефон';
            hint.className = 'field-hint error';
            return false;
        }
        if (phoneClean.length !== 11) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Телефон должен содержать 11 цифр';
            hint.className = 'field-hint error';
            return false;
        }
        if (phoneClean[0] !== '7' && phoneClean[0] !== '8') {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Номер должен начинаться с +7 или 8';
            hint.className = 'field-hint error';
            return false;
        }
        field.classList.remove('error');
        field.classList.add('success');
        hint.innerHTML = '✓ Телефон указан корректно';
        hint.className = 'field-hint success';
        return true;
    }
    
    function validateRegisterPassword() {
        const field = document.getElementById('reg_password');
        const hint = document.getElementById('reg_password_hint');
        const value = field.value;
        
        if (value.length === 0) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Пожалуйста, введите пароль';
            hint.className = 'field-hint error';
            return false;
        }
        if (value.length < 6) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.innerHTML = '❌ Пароль должен содержать минимум 6 символов';
            hint.className = 'field-hint error';
            return false;
        }
        field.classList.remove('error');
        field.classList.add('success');
        hint.innerHTML = '✓ Пароль задан';
        hint.className = 'field-hint success';
        return true;
    }
    
    function validateRegisterConfirmPassword() {
        const passwordField = document.getElementById('reg_password');
        const confirmField = document.getElementById('reg_confirm_password');
        const hint = document.getElementById('reg_confirm_password_hint');
        const password = passwordField.value;
        const confirm = confirmField.value;
        
        if (confirm.length === 0) {
            confirmField.classList.remove('success');
            confirmField.classList.add('error');
            hint.innerHTML = '❌ Подтвердите пароль';
            hint.className = 'field-hint error';
            return false;
        }
        if (password !== confirm) {
            confirmField.classList.remove('success');
            confirmField.classList.add('error');
            hint.innerHTML = '❌ Пароли не совпадают';
            hint.className = 'field-hint error';
            return false;
        }
        confirmField.classList.remove('error');
        confirmField.classList.add('success');
        hint.innerHTML = '✓ Пароли совпадают';
        hint.className = 'field-hint success';
        return true;
    }
    
    function validateRegisterPrivacy() {
        const checkbox = document.getElementById('reg_privacy');
        const hint = document.getElementById('reg_privacy_hint');
        const isChecked = checkbox.checked;
        
        if (!isChecked) {
            hint.innerHTML = '❌ Необходимо принять условия Политики конфиденциальности';
            hint.className = 'field-hint error';
            return false;
        }
        hint.innerHTML = '✓ Согласие получено';
        hint.className = 'field-hint success';
        return true;
    }
    
    function validateRegisterFields() {
        const isFullnameValid = validateRegisterFullname();
        const isEmailValid = validateRegisterEmail();
        const isPhoneValid = validateRegisterPhone();
        const isPasswordValid = validateRegisterPassword();
        const isConfirmValid = validateRegisterConfirmPassword();
        const isPrivacyValid = validateRegisterPrivacy();
        
        const allValid = isFullnameValid && isEmailValid && isPhoneValid && isPasswordValid && isConfirmValid && isPrivacyValid;
        
        const submitBtn = document.getElementById('registerSubmitBtn');
        if (submitBtn) submitBtn.disabled = !allValid;
        
        return allValid;
    }
    
    // ========== ИНИЦИАЛИЗАЦИЯ ОБРАБОТЧИКОВ ==========
    function initLoginValidation() {
        const emailField = document.getElementById('login_email');
        const passwordField = document.getElementById('login_password');
        
        if (emailField) {
            emailField.addEventListener('input', validateLoginFields);
            emailField.addEventListener('blur', validateLoginEmail);
        }
        if (passwordField) {
            passwordField.addEventListener('input', validateLoginFields);
            passwordField.addEventListener('blur', validateLoginPassword);
        }
    }
    
    function initRegisterValidation() {
        const fields = ['reg_fullname', 'reg_email', 'reg_phone', 'reg_password', 'reg_confirm_password'];
        fields.forEach(fieldId => {
            const field = document.getElementById(fieldId);
            if (field) {
                field.addEventListener('input', validateRegisterFields);
                if (fieldId === 'reg_fullname') field.addEventListener('blur', validateRegisterFullname);
                if (fieldId === 'reg_email') field.addEventListener('blur', validateRegisterEmail);
                if (fieldId === 'reg_phone') field.addEventListener('blur', validateRegisterPhone);
                if (fieldId === 'reg_password') field.addEventListener('blur', validateRegisterPassword);
                if (fieldId === 'reg_confirm_password') field.addEventListener('blur', validateRegisterConfirmPassword);
            }
        });
        
        const privacyCheckbox = document.getElementById('reg_privacy');
        if (privacyCheckbox) {
            privacyCheckbox.addEventListener('change', validateRegisterFields);
        }
        
        const phoneField = document.getElementById('reg_phone');
        if (phoneField) {
            phoneField.addEventListener('input', function(e) {
                let formatted = formatPhoneNumber(e.target.value);
                if (e.target.value !== formatted) e.target.value = formatted;
                validateRegisterFields();
            });
        }
    }
    
    function formatPhoneNumber(value) {
        let numbers = value.replace(/\D/g, '');
        if (numbers.length === 0) return '';
        if (numbers.length > 11) numbers = numbers.substring(0, 11);
        if (numbers[0] === '8') numbers = '7' + numbers.substring(1);
        if (numbers[0] !== '7') numbers = '7' + numbers;
        if (numbers.length > 11) numbers = numbers.substring(0, 11);
        
        let result = '+7';
        const rest = numbers.substring(1);
        if (rest.length > 0) result += ' (' + rest.substring(0, Math.min(3, rest.length));
        if (rest.length >= 4) result += ') ' + rest.substring(3, Math.min(6, rest.length));
        if (rest.length >= 7) result += '-' + rest.substring(6, Math.min(8, rest.length));
        if (rest.length >= 9) result += '-' + rest.substring(8, Math.min(10, rest.length));
        return result;
    }
    
    function cleanPhoneNumber(phone) {
        let cleaned = phone.replace(/\D/g, '');
        if (cleaned.length === 0) return '';
        if (cleaned[0] === '8') cleaned = '7' + cleaned.substring(1);
        if (cleaned[0] !== '7') cleaned = '7' + cleaned;
        if (cleaned.length > 11) cleaned = cleaned.substring(0, 11);
        return cleaned;
    }
    
    // ========== ОБРАБОТКА ФОРМЫ ВХОДА (AJAX) ==========
    document.getElementById('loginFormAjax').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        if (!validateLoginFields()) {
            document.getElementById('loginMessage').innerHTML = '<div class="alert-error">Пожалуйста, заполните все поля корректно</div>';
            return;
        }
        
        const email = document.getElementById('login_email').value.trim();
        const password = document.getElementById('login_password').value;
        const messageDiv = document.getElementById('loginMessage');
        
        const submitBtn = document.getElementById('loginSubmitBtn');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="loading-spinner"></span> Вход...';
        submitBtn.disabled = true;
        
        try {
            const response = await fetch('/urst/ajax_login.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `email=${encodeURIComponent(email)}&password=${encodeURIComponent(password)}`
            });
            const result = await response.json();
            
            if (result.success) {
                messageDiv.innerHTML = '<div class="alert-success">Вход выполнен успешно! Обновляем страницу...</div>';
                setTimeout(() => { window.location.reload(); }, 1000);
            } else {
                messageDiv.innerHTML = '<div class="alert-error">' + result.message + '</div>';
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        } catch (error) {
            messageDiv.innerHTML = '<div class="alert-error">Ошибка при входе. Попробуйте позже.</div>';
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });
    
    // ========== ОБРАБОТКА ФОРМЫ РЕГИСТРАЦИИ (AJAX) ==========
    document.getElementById('registerFormAjax').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        if (!validateRegisterFields()) {
            document.getElementById('registerMessage').innerHTML = '<div class="alert-error">Пожалуйста, заполните все поля корректно</div>';
            return;
        }
        
        const fullname = document.getElementById('reg_fullname').value.trim();
        const email = document.getElementById('reg_email').value.trim();
        const phoneRaw = document.getElementById('reg_phone').value;
        const company = document.getElementById('reg_company').value.trim();
        const password = document.getElementById('reg_password').value;
        const confirmPassword = document.getElementById('reg_confirm_password').value;
        const privacy = document.getElementById('reg_privacy').checked ? 1 : 0;
        
        // Очищаем телефон
        const phone = cleanPhoneNumber(phoneRaw);
        
        const messageDiv = document.getElementById('registerMessage');
        const submitBtn = document.getElementById('registerSubmitBtn');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="loading-spinner"></span> Регистрация...';
        submitBtn.disabled = true;
        
        try {
            const formData = new URLSearchParams();
            formData.append('fullname', fullname);
            formData.append('email', email);
            formData.append('phone', phone);
            formData.append('company', company);
            formData.append('password', password);
            formData.append('confirm_password', confirmPassword);
            formData.append('privacy', privacy);
            
            const response = await fetch('/urst/ajax_register.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: formData.toString()
            });
            
            const result = await response.json();
            
            if (result.success) {
                messageDiv.innerHTML = '<div class="alert-success">' + result.message + ' Перенаправление...</div>';
                setTimeout(() => { 
                    window.location.reload(); 
                }, 1500);
            } else {
                let errorHtml = '<div class="alert-error">';
                if (result.errors) {
                    errorHtml += '<ul style="margin: 0; padding-left: 20px;">';
                    for (const [field, error] of Object.entries(result.errors)) {
                        errorHtml += '<li>' + error + '</li>';
                    }
                    errorHtml += '</ul>';
                } else if (result.message) {
                    errorHtml += result.message;
                } else {
                    errorHtml += 'Ошибка при регистрации';
                }
                errorHtml += '</div>';
                messageDiv.innerHTML = errorHtml;
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        } catch (error) {
            console.error('Ошибка:', error);
            messageDiv.innerHTML = '<div class="alert-error">Ошибка соединения. Проверьте интернет и повторите попытку.</div>';
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });
    
    // ========== ОБРАБОТКА ФОРМЫ ОТПРАВКИ СООБЩЕНИЯ ==========
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            <?php if (!$is_logged_in): ?>
                if (typeof validateField === 'function') {
                    validateField('fio');
                    validateField('email');
                    validateField('phone');
                    validateField('message');
                }
                
                const hasErrors = document.querySelectorAll('.field-error').length > 0;
                if (hasErrors) {
                    e.preventDefault();
                    const firstError = document.querySelector('.field-error');
                    if (firstError) {
                        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        firstError.focus();
                    }
                    return;
                }
            <?php endif; ?>
            
            const submitBtn = contactForm.querySelector('button[type="submit"]');
            if (submitBtn) {
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="loading-spinner"></span> Отправка...';
                submitBtn.disabled = true;
            }
        });
    }
    
    // ========== ФУНКЦИИ ВАЛИДАЦИИ ДЛЯ ОСНОВНОЙ ФОРМЫ ==========
    <?php if (!$is_logged_in): ?>
    function validateField(fieldName) {
        const field = document.getElementById(fieldName);
        const hint = document.getElementById(fieldName + 'Hint');
        if (!field || !hint) return;
        
        let isValid = true;
        let errorMessage = '';
        let successMessage = '';
        
        switch(fieldName) {
            case 'fio':
                if (!field.value.trim()) {
                    isValid = false;
                    errorMessage = 'Пожалуйста, укажите ФИО';
                } else {
                    const nameParts = field.value.trim().split(/\s+/);
                    if (nameParts.length < 2) {
                        isValid = false;
                        errorMessage = 'Укажите полностью ФИО (Имя и Фамилию)';
                    } else if (!/^[а-яА-Яa-zA-Z\s\-]+$/u.test(field.value)) {
                        isValid = false;
                        errorMessage = 'ФИО может содержать только буквы, пробелы и дефисы';
                    } else {
                        successMessage = '✓ ФИО заполнено корректно';
                    }
                }
                break;
            case 'email':
                const emailRegex = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
                if (!field.value.trim()) {
                    isValid = false;
                    errorMessage = 'Пожалуйста, укажите email';
                } else if (!emailRegex.test(field.value)) {
                    isValid = false;
                    errorMessage = 'Введите корректный email (например: name@domain.ru)';
                } else {
                    successMessage = '✓ Email введён корректно';
                }
                break;
            case 'phone':
                const phoneClean = field.value.replace(/\D/g, '');
                if (!field.value.trim()) {
                    isValid = false;
                    errorMessage = 'Пожалуйста, укажите телефон';
                } else if (phoneClean.length !== 11) {
                    isValid = false;
                    errorMessage = 'Телефон должен содержать 11 цифр';
                } else if (phoneClean[0] !== '7' && phoneClean[0] !== '8') {
                    isValid = false;
                    errorMessage = 'Номер должен начинаться с +7 или 8';
                } else {
                    successMessage = '✓ Телефон введён корректно';
                }
                break;
            case 'message':
                if (!field.value.trim()) {
                    isValid = false;
                    errorMessage = 'Пожалуйста, введите сообщение';
                } else if (field.value.trim().length < 10) {
                    isValid = false;
                    errorMessage = 'Сообщение должно содержать минимум 10 символов';
                } else {
                    successMessage = '✓ Сообщение заполнено корректно';
                }
                break;
        }
        
        if (isValid && field.value.trim()) {
            field.classList.remove('field-error');
            field.classList.add('field-success');
            hint.innerHTML = `<i class="fas fa-check-circle"></i> ${successMessage}`;
            hint.classList.remove('error');
            hint.classList.add('success');
        } else if (!isValid) {
            field.classList.remove('field-success');
            field.classList.add('field-error');
            hint.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${errorMessage}`;
            hint.classList.remove('success');
            hint.classList.add('error');
        } else {
            field.classList.remove('field-error', 'field-success');
            if (fieldName === 'fio') hint.innerHTML = '<i class="fas fa-info-circle"></i> Укажите полностью ФИО (Имя и Фамилию)';
            else if (fieldName === 'email') hint.innerHTML = '<i class="fas fa-info-circle"></i> Введите действующий email';
            else if (fieldName === 'phone') hint.innerHTML = '<i class="fas fa-info-circle"></i> 11 цифр, например: 79123456789';
            else if (fieldName === 'message') hint.innerHTML = '<i class="fas fa-info-circle"></i> Минимум 10 символов. Опишите подробнее ваш вопрос';
            hint.classList.remove('error', 'success');
        }
    }
    
    const fioField = document.getElementById('fio');
    const emailField = document.getElementById('email');
    const messageField = document.getElementById('message');
    const phoneFieldMain = document.getElementById('phone');
    
    if (fioField) fioField.addEventListener('input', () => validateField('fio'));
    if (emailField) emailField.addEventListener('input', () => validateField('email'));
    if (messageField) messageField.addEventListener('input', () => validateField('message'));
    if (phoneFieldMain) {
        phoneFieldMain.addEventListener('input', function(e) {
            let formatted = formatPhoneNumber(e.target.value);
            if (e.target.value !== formatted) e.target.value = formatted;
            validateField('phone');
        });
    }
    <?php endif; ?>
    
    // ========== ИНИЦИАЛИЗАЦИЯ ЯНДЕКС КАРТЫ ==========
    if (typeof ymaps !== 'undefined') {
        ymaps.ready(init);
    }
    
    function init() {
        var office1 = [55.768385, 37.567249];
        var office2 = [55.772461, 37.526348];
        var centerLat = (office1[0] + office2[0]) / 2;
        var centerLon = (office1[1] + office2[1]) / 2;
        
        var map = new ymaps.Map("map", {
            center: [centerLat, centerLon],
            zoom: 13,
            controls: ["zoomControl", "fullscreenControl"]
        });
        
        var placemark1 = new ymaps.Placemark(office1, {
            hintContent: "АО УРСТ – Главный офис",
            balloonContent: "<strong>Главный офис</strong><br/>г. Москва, ул. Климашкина 22 с 2<br/>Тел.: +7 (495) 940-07-03<br/>Email: info@ao-urst.ru"
        }, { preset: "islands#blueCircleIcon", iconColor: "#0066ff" });
        
        var placemark2 = new ymaps.Placemark(office2, {
            hintContent: "АО УРСТ – Офис",
            balloonContent: "<strong>Офис</strong><br/>г. Москва, ул. 5-я Магистральная 10<br/>Тел.: +7 (495) 374-18-92<br/>Email: office2@ao-urst.ru"
        }, { preset: "islands#blueCircleIcon", iconColor: "#0066ff" });
        
        map.geoObjects.add(placemark1);
        map.geoObjects.add(placemark2);
        
        var bounds = map.geoObjects.getBounds();
        if (bounds) map.setBounds(bounds, { checkZoomRange: true, zoomMargin: 50 });
    }
    
    // Закрытие модальных окон по клику на overlay
    document.getElementById('loginModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeLoginModal();
    });
    document.getElementById('registerModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeRegisterModal();
    });
    document.getElementById('privacyModal')?.addEventListener('click', function(e) {
        if (e.target === this) closePrivacyModal();
    });
    
    // Закрытие по Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (document.getElementById('loginModal')?.style.display === 'flex') closeLoginModal();
            if (document.getElementById('registerModal')?.style.display === 'flex') closeRegisterModal();
            if (document.getElementById('privacyModal')?.style.display === 'flex') closePrivacyModal();
        }
    });
    
    // Инициализация валидации модальных окон
    initLoginValidation();
    initRegisterValidation();
    
    // Стиль для спиннера загрузки
    const style = document.createElement('style');
    style.textContent = `
        @keyframes spin { to { transform: rotate(360deg); } }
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
    `;
    document.head.appendChild(style);
</script>

<?php require_once 'includes/footer.php'; ?>