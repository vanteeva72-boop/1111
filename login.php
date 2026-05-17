<?php
session_start();
require_once 'includes/db.php';

// Если пользователь уже авторизован, перенаправляем на главную
if (isset($_SESSION['user_id'])) {
    header('Location: /urst/index.php');
    exit();
}

$error = '';
$active_tab = 'login';
$errors = [];
$registration_success = false;
$success_message = '';

// ========== ФУНКЦИЯ ДЛЯ СВЯЗЫВАНИЯ СООБЩЕНИЙ С АККАУНТОМ ==========
function linkMessagesToUser($pdo, $user_id, $email) {
    try {
        $stmt = $pdo->prepare("UPDATE messages SET user_id = ? WHERE email = ? AND user_id IS NULL");
        $stmt->execute([$user_id, $email]);
        return $stmt->rowCount();
    } catch (PDOException $e) {
        error_log("Link messages error: " . $e->getMessage());
        return 0;
    }
}

// ========== ОБРАБОТКА ВХОДА ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login_action'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($email) || empty($password)) {
        $error = 'Пожалуйста, заполните все поля';
    } else {
        $stmt = $pdo->prepare("SELECT id, username, email, password, role, is_blocked FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        // Проверка по порядку: существует -> заблокирован -> пароль
        if (!$user) {
            $error = 'Пользователь с таким email не найден';
        } 
        elseif ($user['is_blocked'] == 1) {
            $error = '❌ Ваша учётная запись заблокирована. Обратитесь к администратору.';
        } 
        elseif (!password_verify($password, $user['password'])) {
            $error = 'Неверный пароль';
        } 
        else {
            $linked_count = linkMessagesToUser($pdo, $user['id'], $user['email']);
            if ($linked_count > 0) {
                error_log("Linked $linked_count messages to user {$user['id']}");
            }
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            if ($remember) {
                setcookie('user_email', $email, time() + 86400 * 30, '/');
            }
            
            header('Location: /urst/index.php');
            exit();
        }
    }
}

require_once 'includes/header.php';
?>

<style>
    .modal-overlay {
        position: fixed;
        inset: 0;
        background: rgba(5, 9, 26, 0.65);
        backdrop-filter: blur(10px);
        z-index: 1000;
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
    
    .privacy-modal-container {
        max-width: 48rem;
        max-height: 80vh;
        overflow-y: auto;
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
    
    .modal-tabs {
        display: flex;
        border-bottom: 1px solid #e4e8f0;
    }
    
    .modal-tab {
        flex: 1;
        padding: 0.75rem 1rem;
        text-align: center;
        font-family: Inter, sans-serif;
        font-size: 0.85rem;
        font-weight: 600;
        background: transparent;
        border: none;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .modal-tab.active {
        color: #0066ff;
        border-bottom: 2px solid #0066ff;
    }
    
    .modal-tab:not(.active) {
        color: #6b7896;
    }
    
    .modal-body {
        padding: 1.5rem 2rem;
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
        background: #0066ff;
        color: white;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        width: 100%;
        transition: background 0.2s, transform 0.15s;
    }
    
    .btn-primary:hover:not(:disabled) {
        background: #0052cc;
        transform: translateY(-1px);
    }
    
    .btn-primary:disabled {
        background: #ccc;
        cursor: not-allowed;
        transform: none;
        opacity: 0.6;
    }
    
    .btn-register {
        background: #10b981;
        color: white;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        width: 100%;
        transition: background 0.2s, transform 0.15s;
    }
    
    .btn-register:hover:not(:disabled) {
        background: #059669;
        transform: translateY(-1px);
    }
    
    .btn-register:disabled {
        background: #ccc;
        cursor: not-allowed;
        transform: none;
        opacity: 0.6;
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
    }
    
    .checkbox-label {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.8rem;
        color: #6b7896;
        cursor: pointer;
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
    }
    
    .privacy-text p {
        margin-bottom: 0.75rem;
    }
    
    .privacy-text ul {
        margin-left: 1.5rem;
        margin-bottom: 0.75rem;
    }
    
    .error-message {
        background-color: #fee2e2;
        color: #b91c1c;
        border-left: 4px solid #ef4444;
    }
    
    .success-message {
        background-color: #d1fae5;
        color: #047857;
        border-left: 4px solid #10b981;
    }
    
    .mb-4 { margin-bottom: 1rem; }
    .mb-6 { margin-bottom: 1.5rem; }
    .p-3 { padding: 0.75rem; }
    .rounded-lg { border-radius: 0.5rem; }
    .text-sm { font-size: 0.875rem; }
    .flex { display: flex; }
    .justify-between { justify-content: space-between; }
    .items-center { align-items: center; }
    .gap-2 { gap: 0.5rem; }
    .mr-2 { margin-right: 0.5rem; }
    .mt-4 { margin-top: 1rem; }
    .text-xs { font-size: 0.75rem; }
    .font-semibold { font-weight: 600; }
    .uppercase { text-transform: uppercase; }
    .tracking-wider { letter-spacing: 0.05em; }
    .block { display: block; }
    .w-full { width: 100%; }
</style>

<!-- Модальное окно входа/регистрации -->
<div class="modal-overlay" id="authModal">
    <div class="modal-container">
        <div class="modal-header">
            <div>
                <h3>Вход в систему</h3>
                <p>АО УРСТ</p>
            </div>
            <button class="modal-close" onclick="closeModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
            </button>
        </div>
        
        <div class="modal-tabs">
            <button class="modal-tab active" onclick="switchTab('login')">Вход</button>
            <button class="modal-tab" onclick="switchTab('register')">Регистрация</button>
        </div>
        
        <div class="modal-body">
            <!-- Форма входа -->
            <div id="loginForm" style="display: block;">
                <?php if ($error): ?>
                    <div class="mb-4 p-3 rounded-lg text-sm error-message">
                        <i class="fas fa-exclamation-circle mr-2"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="loginFormSubmit">
                    <input type="hidden" name="login_action" value="1">
                    <div class="mb-4">
                        <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896;">Email</label>
                        <input type="email" name="email" id="loginEmail" class="field" placeholder="Введите email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                        <div class="field-hint" id="loginEmailHint">Введите действующий email</div>
                    </div>
                    <div class="mb-4">
                        <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896;">Пароль</label>
                        <div class="password-wrapper">
                            <input type="password" name="password" id="loginPassword" class="field" placeholder="Введите пароль" required>
                            <button type="button" class="password-toggle" onclick="togglePasswordField('loginPassword', this)">
                                <svg class="eye-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        <div class="field-hint" id="loginPasswordHint">Введите пароль</div>
                    </div>
                    <div class="flex justify-between items-center mb-6">
                        <label class="checkbox-label">
                            <input type="checkbox" name="remember"> Запомнить меня
                        </label>
                    </div>
                    <button type="submit" class="btn-primary" id="loginSubmitBtn" disabled>Войти</button>
                </form>
            </div>
            
            <!-- Форма регистрации -->
            <div id="registerForm" style="display: none;">
                <form method="POST" action="/urst/ajax_register.php" id="registerFormSubmit">
                    <div class="mb-4">
                        <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896;">ФИО *</label>
                        <input type="text" name="fullname" id="regFullname" class="field" placeholder="Иванов Иван Иванович">
                        <div class="field-hint" id="regFullnameHint">Минимум 2 слова, только буквы</div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896;">Компания</label>
                        <input type="text" name="company" id="regCompany" class="field" placeholder="Название компании">
                        <div class="field-hint" id="regCompanyHint">Необязательное поле</div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896;">Email *</label>
                        <input type="email" name="email" id="regEmail" class="field" placeholder="email@company.ru">
                        <div class="field-hint" id="regEmailHint">Введите действующий email</div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896;">Телефон *</label>
                        <input type="tel" name="phone" id="regPhone" class="field" placeholder="+7 (___) ___-__-__">
                        <div class="field-hint" id="regPhoneHint">11 цифр, например: 79123456789</div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896;">Пароль *</label>
                        <div class="password-wrapper">
                            <input type="password" name="password" id="regPassword" class="field" placeholder="Минимум 6 символов">
                            <button type="button" class="password-toggle" onclick="togglePasswordField('regPassword', this)">
                                <svg class="eye-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        <div class="field-hint" id="regPasswordHint">Минимум 6 символов</div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896;">Подтверждение пароля *</label>
                        <div class="password-wrapper">
                            <input type="password" name="confirm_password" id="regConfirmPassword" class="field" placeholder="Повторите пароль">
                            <button type="button" class="password-toggle" onclick="togglePasswordField('regConfirmPassword', this)">
                                <svg class="eye-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        <div class="field-hint" id="regConfirmPasswordHint">Пароли должны совпадать</div>
                    </div>
                    
                    <!-- Чек-бокс согласия -->
                    <div class="mb-4">
                        <label class="checkbox-label" style="align-items: flex-start; gap: 10px;">
                            <input type="checkbox" name="privacy" id="regPrivacy" value="1" style="margin-top: 3px;">
                            <span style="font-size: 0.75rem; line-height: 1.4; color: #4a5568;">
                                Я принимаю условия 
                                <a href="javascript:void(0)" onclick="openPrivacyModal()" style="color: #0066ff; text-decoration: underline;">Политики конфиденциальности</a> 
                                и даю согласие на обработку моих персональных данных
                            </span>
                        </label>
                        <div class="field-hint" id="regPrivacyHint">Необходимо принять условия</div>
                    </div>
                    
                    <button type="submit" class="btn-register" id="registerSubmitBtn" disabled>Зарегистрироваться</button>
                </form>
            </div>
        </div>
    </div>
</div>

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

<script>
    // ========== ПЕРЕКЛЮЧЕНИЕ ВКЛАДОК ==========
    function switchTab(tab) {
        const loginForm = document.getElementById('loginForm');
        const registerForm = document.getElementById('registerForm');
        const tabs = document.querySelectorAll('.modal-tab');
        
        if (tab === 'login') {
            loginForm.style.display = 'block';
            registerForm.style.display = 'none';
            tabs[0].classList.add('active');
            tabs[1].classList.remove('active');
        } else {
            loginForm.style.display = 'none';
            registerForm.style.display = 'block';
            tabs[0].classList.remove('active');
            tabs[1].classList.add('active');
        }
    }
    
    // ========== ЗАКРЫТИЕ МОДАЛЬНЫХ ОКОН ==========
    function closeModal() {
        window.location.href = '/urst/index.php';
    }
    
    function openPrivacyModal() {
        document.getElementById('privacyModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function closePrivacyModal() {
        document.getElementById('privacyModal').style.display = 'none';
        document.body.style.overflow = '';
    }
    
    // ========== ПЕРЕКЛЮЧЕНИЕ ВИДИМОСТИ ПАРОЛЯ ==========
    function togglePasswordField(fieldId, button) {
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
    
    // ========== ДИНАМИЧЕСКАЯ ВАЛИДАЦИЯ ФОРМЫ ВХОДА ==========
    function validateLoginEmail() {
        const field = document.getElementById('loginEmail');
        const hint = document.getElementById('loginEmailHint');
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
        const field = document.getElementById('loginPassword');
        const hint = document.getElementById('loginPasswordHint');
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
        const field = document.getElementById('regFullname');
        const hint = document.getElementById('regFullnameHint');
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
        const field = document.getElementById('regEmail');
        const hint = document.getElementById('regEmailHint');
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
        hint.innerHTML = '✓ Формат email верный';
        hint.className = 'field-hint success';
        return true;
    }
    
    function validateRegisterPhone() {
        const field = document.getElementById('regPhone');
        const hint = document.getElementById('regPhoneHint');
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
        const field = document.getElementById('regPassword');
        const hint = document.getElementById('regPasswordHint');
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
        const passwordField = document.getElementById('regPassword');
        const confirmField = document.getElementById('regConfirmPassword');
        const hint = document.getElementById('regConfirmPasswordHint');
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
        const checkbox = document.getElementById('regPrivacy');
        const hint = document.getElementById('regPrivacyHint');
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
        const emailField = document.getElementById('loginEmail');
        const passwordField = document.getElementById('loginPassword');
        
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
        const fields = ['regFullname', 'regEmail', 'regPhone', 'regPassword', 'regConfirmPassword'];
        fields.forEach(fieldId => {
            const field = document.getElementById(fieldId);
            if (field) {
                field.addEventListener('input', validateRegisterFields);
                if (fieldId === 'regFullname') field.addEventListener('blur', validateRegisterFullname);
                if (fieldId === 'regEmail') field.addEventListener('blur', validateRegisterEmail);
                if (fieldId === 'regPhone') field.addEventListener('blur', validateRegisterPhone);
                if (fieldId === 'regPassword') field.addEventListener('blur', validateRegisterPassword);
                if (fieldId === 'regConfirmPassword') field.addEventListener('blur', validateRegisterConfirmPassword);
            }
        });
        
        const privacyCheckbox = document.getElementById('regPrivacy');
        if (privacyCheckbox) {
            privacyCheckbox.addEventListener('change', validateRegisterFields);
        }
        
        // Маска телефона
        const phoneField = document.getElementById('regPhone');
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
    
    function showError(message) {
        const formContainer = document.getElementById('loginForm');
        const existingError = formContainer.querySelector('.error-message');
        if (existingError) existingError.remove();
        
        const errorDiv = document.createElement('div');
        errorDiv.className = 'mb-4 p-3 rounded-lg text-sm error-message';
        errorDiv.innerHTML = '<i class="fas fa-exclamation-circle mr-2"></i> ' + message;
        formContainer.insertBefore(errorDiv, formContainer.firstChild);
        
        setTimeout(() => {
            if (errorDiv.parentElement) errorDiv.remove();
        }, 5000);
    }
    
    function showRegisterError(message) {
        const registerContainer = document.getElementById('registerForm');
        const existingError = registerContainer.querySelector('.error-message');
        if (existingError) existingError.remove();
        
        const errorDiv = document.createElement('div');
        errorDiv.className = 'mb-4 p-3 rounded-lg text-sm error-message';
        errorDiv.innerHTML = '<i class="fas fa-exclamation-circle mr-2"></i> ' + message;
        registerContainer.insertBefore(errorDiv, registerContainer.firstChild);
        
        setTimeout(() => {
            if (errorDiv.parentElement) errorDiv.remove();
        }, 5000);
    }
    
    // ========== ОТПРАВКА ФОРМЫ ВХОДА ==========
    document.getElementById('loginFormSubmit').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        if (!validateLoginFields()) {
            return;
        }
        
        const formData = new FormData(this);
        const submitBtn = document.getElementById('loginSubmitBtn');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="loading-spinner"></span> Вход...';
        submitBtn.disabled = true;
        
        try {
            const response = await fetch(window.location.href, {
                method: 'POST',
                body: formData
            });
            const result = await response.text();
            
            if (result.includes('заблокирована')) {
                showError('❌ Ваша учётная запись заблокирована. Обратитесь к администратору.');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            } else if (result.includes('Неверный пароль')) {
                showError('Неверный пароль');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            } else if (result.includes('Пользователь с таким email не найден')) {
                showError('Пользователь с таким email не найден');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            } else if (result.includes('index.php') || result.includes('Location:')) {
                window.location.href = '/urst/index.php';
            } else {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        } catch (error) {
            console.error('Error:', error);
            showError('Ошибка при входе. Попробуйте позже.');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });
    
    // ========== ОТПРАВКА ФОРМЫ РЕГИСТРАЦИИ (AJAX на ajax_register.php) ==========
    document.getElementById('registerFormSubmit').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        if (!validateRegisterFields()) {
            return;
        }
        
        const formData = new FormData(this);
        const submitBtn = document.getElementById('registerSubmitBtn');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="loading-spinner"></span> Регистрация...';
        submitBtn.disabled = true;
        
        try {
            const response = await fetch('/urst/ajax_register.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            
            if (result.success) {
                // Успешная регистрация - переключаем на вкладку входа
                switchTab('login');
                const successDiv = document.createElement('div');
                successDiv.className = 'mb-4 p-3 rounded-lg text-sm success-message';
                successDiv.innerHTML = '<i class="fas fa-check-circle mr-2"></i> ' + result.message + ' Теперь вы можете войти.';
                const loginContainer = document.getElementById('loginForm');
                const existingSuccess = loginContainer.querySelector('.success-message');
                if (existingSuccess) existingSuccess.remove();
                loginContainer.insertBefore(successDiv, loginContainer.firstChild);
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                
                // Очищаем форму регистрации
                document.getElementById('registerFormSubmit').reset();
                
                // Сбрасываем классы валидации
                const fields = ['regFullname', 'regEmail', 'regPhone', 'regPassword', 'regConfirmPassword'];
                fields.forEach(fieldId => {
                    const field = document.getElementById(fieldId);
                    if (field) {
                        field.classList.remove('error', 'success');
                    }
                });
                document.getElementById('regPrivacy').checked = false;
                
                setTimeout(() => successDiv.remove(), 5000);
            } else {
                // Ошибка
                let errorMessage = result.message;
                if (result.errors) {
                    errorMessage = Object.values(result.errors).join(', ');
                }
                showRegisterError(errorMessage);
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                
                // Подсвечиваем поле email если ошибка связана с ним
                if (errorMessage.includes('email') || errorMessage.includes('заблокирован')) {
                    document.getElementById('regEmail').classList.add('error');
                    document.getElementById('regEmail').focus();
                }
            }
        } catch (error) {
            console.error('Error:', error);
            showRegisterError('Ошибка при регистрации. Попробуйте позже.');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });
    
    // ========== ЗАКРЫТИЕ ПО КЛИКУ НА OVERLAY ==========
    document.querySelector('#authModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeModal();
    });
    
    document.querySelector('#privacyModal')?.addEventListener('click', function(e) {
        if (e.target === this) closePrivacyModal();
    });
    
    // ========== ЗАКРЫТИЕ ПО ESCAPE ==========
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (document.getElementById('privacyModal')?.style.display === 'flex') closePrivacyModal();
        }
    });
    
    // ========== ИНИЦИАЛИЗАЦИЯ ==========
    initLoginValidation();
    initRegisterValidation();
    
    // ========== СТИЛЬ ДЛЯ СПИННЕРА ==========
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