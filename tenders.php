<?php
require_once 'includes/db.php';
require_once 'includes/header.php';

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header('Location: /urst/login.php');
    exit();
}

// Получаем данные пользователя для автозаполнения
$stmt = $pdo->prepare("SELECT username, company_name, inn, contact_person, phone, consent_personal_data, consent_revoked_date FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Проверка согласия на обработку ПД
$has_consent = $user['consent_personal_data'] == 1 && $user['consent_revoked_date'] === null;

// Получаем активные тендеры
$stmt = $pdo->prepare("SELECT * FROM tenders WHERE status = 'active' ORDER BY start_date ASC");
$stmt->execute();
$activeTenders = $stmt->fetchAll();

// Получаем завершённые тендеры
$stmt = $pdo->prepare("SELECT * FROM tenders WHERE status = 'completed' ORDER BY start_date DESC");
$stmt->execute();
$completedTenders = $stmt->fetchAll();
?>

<!-- Hero секция страницы "Тендеры" -->
<div style="background: #0a0f1e; padding-top: 60px; padding-bottom: 60px;">
    <div class="max-w-7xl mx-auto px-6">
        <div class="chip mb-2" style="display: inline-flex;">Закупки</div>
        <h1 class="mb-1" style="font-family: Inter, sans-serif; font-weight: 800; font-size: clamp(1.8rem, 4vw, 2.5rem); color: #fff; letter-spacing: -0.03em; line-height: 1.1;">Тендеры</h1>
        <p style="color: rgba(255,255,255,0.5); font-size: 0.9rem; max-width: 520px;">Актуальные конкурсные процедуры компании.</p>
    </div>
</div>

<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-6">
        <!-- Переключатель Активные / Завершённые -->
        <div class="flex gap-1 p-1 rounded-xl mb-8 w-fit" style="background: #f7f8fc; border: 1px solid #e4e8f0;">
            <button class="px-5 py-2 rounded-lg text-sm font-semibold transition-all active-tender-btn" style="font-family: Inter, sans-serif; background: #fff; color: #0a0f1e; box-shadow: 0 1px 4px rgba(10,15,30,0.08); border: none;">Активные</button>
            <button class="px-5 py-2 rounded-lg text-sm font-semibold transition-all" style="font-family: Inter, sans-serif; background: transparent; color: #6b7896; box-shadow: none; border: none;">Завершённые</button>
        </div>

        <!-- Список активных тендеров -->
        <div class="space-y-3 tenders-list" id="active-tenders">
            <?php if (empty($activeTenders)): ?>
                <div class="text-center py-10" style="color: #6b7896;">
                    <i class="fas fa-info-circle fa-3x mb-3" style="color: #0066ff40;"></i>
                    <p>Активных тендеров нет</p>
                </div>
            <?php else: ?>
                <?php foreach ($activeTenders as $tender): ?>
                <div class="card-lift rounded-2xl p-6 flex flex-col md:flex-row md:items-center justify-between gap-4" style="border: 1px solid #e4e8f0; background: #fff;">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-2 flex-wrap">
                            <span class="chip" style="background: rgba(0,102,255,0.09); color: #0066ff; font-size: 0.6875rem; font-weight: 700; padding: 0.25rem 0.75rem; border-radius: 999px; border: 1px solid rgba(0,102,255,0.15);"><?= htmlspecialchars($tender['type']) ?></span>
                            <span style="font-size: 0.72rem; color: #16a34a; font-weight: 700;">● Активный</span>
                        </div>
                        <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.95rem; color: #0a0f1e; margin-bottom: 8px;"><?= htmlspecialchars($tender['title']) ?></h3>
                        <div class="flex gap-5" style="font-size: 0.82rem; color: #6b7896;">
                            <span class="flex items-center gap-1.5"><i class="far fa-calendar-alt"></i> <?= date('d.m.Y', strtotime($tender['start_date'])) ?></span>
                            <span class="flex items-center gap-1.5"><i class="fas fa-ruble-sign"></i> от <?= number_format($tender['amount'], 0, '', ' ') ?> ₽</span>
                        </div>
                    </div>
                    <div class="flex gap-2 flex-shrink-0 items-center">
                        <?php if (!empty($tender['file_path']) && file_exists($tender['file_path'])): ?>
                            <a href="/urst/<?= htmlspecialchars($tender['file_path']) ?>" class="btn-outline" download style="display: inline-flex; align-items: center; gap: 8px; background: transparent; color: #0066ff; font-weight: 600; font-size: 0.75rem; padding: 0.5rem 1rem; border-radius: 8px; border: 1.5px solid rgba(0,102,255,0.4); cursor: pointer; text-decoration: none;">
                                <i class="fas fa-file-alt"></i> Документы
                            </a>
                        <?php else: ?>
                            <button class="btn-outline" onclick="alert('Документы временно недоступны')" style="display: inline-flex; align-items: center; gap: 8px; background: transparent; color: #0066ff; font-weight: 600; font-size: 0.75rem; padding: 0.5rem 1rem; border-radius: 8px; border: 1.5px solid rgba(0,102,255,0.4); cursor: pointer;">
                                <i class="fas fa-file-alt"></i> Документы
                            </button>
                        <?php endif; ?>
                        <button class="btn-primary apply-bid-btn" data-id="<?= $tender['id'] ?>" data-title="<?= htmlspecialchars(addslashes($tender['title'])) ?>" style="display: inline-flex; align-items: center; gap: 8px; background: #0066ff; color: #fff; font-weight: 600; font-size: 0.75rem; padding: 0.5rem 1rem; border-radius: 8px; border: none; cursor: pointer; box-shadow: 0 4px 16px rgba(0,102,255,0.3);">
                            Подать заявку
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Список завершённых тендеров (скрыт по умолчанию) -->
        <div class="space-y-3 tenders-list" id="completed-tenders" style="display: none;">
            <?php if (empty($completedTenders)): ?>
                <div class="text-center py-10" style="color: #6b7896;">
                    <i class="fas fa-info-circle fa-3x mb-3" style="color: #0066ff40;"></i>
                    <p>Завершённых тендеров нет</p>
                </div>
            <?php else: ?>
                <?php foreach ($completedTenders as $tender): ?>
                <div class="card-lift rounded-2xl p-6 flex flex-col md:flex-row md:items-center justify-between gap-4" style="border: 1px solid #e4e8f0; background: #fff;">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-2 flex-wrap">
                            <span class="chip" style="background: rgba(0,102,255,0.09); color: #0066ff; font-size: 0.6875rem; font-weight: 700; padding: 0.25rem 0.75rem; border-radius: 999px; border: 1px solid rgba(0,102,255,0.15);"><?= htmlspecialchars($tender['type']) ?></span>
                            <span style="font-size: 0.72rem; color: #6b7896; font-weight: 700;">● Завершён</span>
                        </div>
                        <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.95rem; color: #0a0f1e; margin-bottom: 8px;"><?= htmlspecialchars($tender['title']) ?></h3>
                        <div class="flex gap-5" style="font-size: 0.82rem; color: #6b7896;">
                            <span class="flex items-center gap-1.5"><i class="far fa-calendar-alt"></i> <?= date('d.m.Y', strtotime($tender['start_date'])) ?></span>
                            <span class="flex items-center gap-1.5"><i class="fas fa-ruble-sign"></i> от <?= number_format($tender['amount'], 0, '', ' ') ?> ₽</span>
                        </div>
                    </div>
                    <div class="flex gap-2 flex-shrink-0 items-center">
                        <?php if (!empty($tender['file_path']) && file_exists($tender['file_path'])): ?>
                            <a href="/urst/<?= htmlspecialchars($tender['file_path']) ?>" class="btn-outline" download style="display: inline-flex; align-items: center; gap: 8px; background: transparent; color: #0066ff; font-weight: 600; font-size: 0.75rem; padding: 0.5rem 1rem; border-radius: 8px; border: 1.5px solid rgba(0,102,255,0.4); cursor: pointer; text-decoration: none;">
                                <i class="fas fa-file-alt"></i> Документы
                            </a>
                        <?php else: ?>
                            <button class="btn-outline" onclick="alert('Документы временно недоступны')" style="display: inline-flex; align-items: center; gap: 8px; background: transparent; color: #0066ff; font-weight: 600; font-size: 0.75rem; padding: 0.5rem 1rem; border-radius: 8px; border: 1.5px solid rgba(0,102,255,0.4); cursor: pointer;">
                                <i class="fas fa-file-alt"></i> Документы
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Модальное окно для подачи заявки (с динамической валидацией) -->
<div id="applicationModal" class="modal-overlay" style="display: none;">
    <div class="modal-container">
        <div class="modal-header">
            <h3 id="modalTenderTitle">Подача заявки на тендер</h3>
            <button class="modal-close" onclick="closeApplicationModal()">&times;</button>
        </div>
        <form id="applicationForm" enctype="multipart/form-data">
            <input type="hidden" name="tender_id" id="tender_id">
            
            <!-- Поле: Название компании -->
            <div class="form-group">
                <label>Название компании <span class="required">*</span></label>
                <input type="text" name="company_name" id="company_name" class="form-field" value="<?= htmlspecialchars($user['company_name'] ?? '') ?>">
                <small class="form-hint" id="company_name_hint">Должно содержать ООО, ОАО, ЗАО, ПАО, АО или ИП</small>
            </div>
            
            <!-- Поле: ИНН -->
            <div class="form-group">
                <label>ИНН компании <span class="required">*</span></label>
                <input type="text" name="inn" id="inn" class="form-field" value="<?= htmlspecialchars($user['inn'] ?? '') ?>">
                <small class="form-hint" id="inn_hint">10 или 12 цифр</small>
            </div>
            
            <!-- Поле: Контактное лицо -->
            <div class="form-group">
                <label>Контактное лицо <span class="required">*</span></label>
                <input type="text" name="contact_person" id="contact_person" class="form-field" value="<?= htmlspecialchars($user['contact_person'] ?? $user['username'] ?? '') ?>">
                <small class="form-hint" id="contact_person_hint">Имя и фамилия контактного лица</small>
            </div>
            
            <!-- Поле: Телефон -->
            <div class="form-group">
                <label>Контактный телефон <span class="required">*</span></label>
                <input type="tel" name="phone" id="phone" class="form-field" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                <small class="form-hint" id="phone_hint">11 цифр, например: 79123456789</small>
            </div>
            
            <!-- Поле: Сообщение -->
            <div class="form-group">
                <label>Сопроводительное письмо</label>
                <textarea name="message" id="message" class="form-field" rows="4" placeholder="Дополнительная информация по заявке..."></textarea>
                <small class="form-hint" id="message_hint">Необязательное поле</small>
            </div>
            
            <!-- Поле: Файл -->
            <div class="form-group">
                <label>Прикрепить документы</label>
                <input type="file" name="application_file" id="application_file" class="form-field" accept=".pdf,.doc,.docx,.zip,.rar">
                <small class="form-hint" id="file_hint">Поддерживаемые форматы: PDF, DOC, DOCX, ZIP, RAR (макс. 10 МБ)</small>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn-cancel" onclick="closeApplicationModal()">Отмена</button>
                <button type="submit" class="btn-submit" id="submitBtn">Отправить заявку</button>
            </div>
        </form>
        <div id="formMessage" class="form-message"></div>
    </div>
</div>

<!-- Модальное окно "Требуется согласие" -->
<div id="consentRequiredModal" class="modal-overlay" style="display: none;">
    <div class="modal-container" style="max-width: 480px;">
        <div class="modal-header" style="background: #0a0f1e;">
            <div>
                <h3>Требуется согласие</h3>
                <p>на обработку персональных данных</p>
            </div>
            <button class="modal-close" onclick="closeConsentRequiredModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
            </button>
        </div>
        <div class="modal-body" style="text-align: center; padding: 32px 24px;">
            <div style="width: 64px; height: 64px; background: #fef3c7; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <h4 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 1.1rem; color: #0a0f1e; margin-bottom: 12px;">Необходимо согласие на обработку данных</h4>
            <p style="font-size: 0.85rem; color: #6b7896; line-height: 1.5; margin-bottom: 16px;">
                Для подачи заявки на тендер необходимо дать согласие на обработку персональных данных.
            </p>
            <a href="javascript:void(0)" onclick="goToProfile()" class="btn-primary" style="display: inline-block; background: #0066ff; color: #fff; padding: 10px 24px; border-radius: 8px; font-weight: 600; text-decoration: none;">Перейти в личный кабинет</a>
        </div>
    </div>
</div>

<!-- Модальное окно успешной отправки заявки -->
<div id="successModal" class="modal-overlay" style="display: none;">
    <div class="modal-container" style="max-width: 480px;">
        <div class="modal-header" style="background: #16a34a;">
            <div>
                <h3>Заявка отправлена!</h3>
                <p>Тендерная заявка</p>
            </div>
            <button class="modal-close" onclick="closeSuccessModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
            </button>
        </div>
        <div class="modal-body" style="text-align: center; padding: 32px 24px;">
            <div style="width: 64px; height: 64px; background: #d4edda; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path>
                    <path d="m9 12 2 2 4-4"></path>
                </svg>
            </div>
            <h4 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 1.2rem; color: #0a0f1e; margin-bottom: 12px;">Заявка принята!</h4>
            <p style="font-size: 0.9rem; color: #6b7896; line-height: 1.5; margin-bottom: 24px;">
                Ваша заявка на участие в тендере успешно отправлена.<br>
                Пожалуйста, отслеживайте её статус и ответ от компании в <strong>личном кабинете</strong>.
            </p>
            <div class="flex" style="display: flex; gap: 12px; justify-content: center;">
                <button onclick="closeSuccessModalAndGoToProfile()" class="btn-primary" style="background: #0066ff; color: #fff; padding: 10px 24px; border-radius: 8px; font-weight: 600; border: none; cursor: pointer;">
                    Перейти в личный кабинет
                </button>
                <button onclick="closeSuccessModal()" class="btn-outline" style="background: transparent; border: 1.5px solid #0066ff; color: #0066ff; padding: 10px 24px; border-radius: 8px; font-weight: 600; cursor: pointer;">
                    Закрыть
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .max-w-7xl { max-width: 80rem; margin: 0 auto; }
    .py-16 { padding-top: 4rem; padding-bottom: 4rem; }
    .bg-white { background: #fff; }
    .rounded-2xl { border-radius: 1rem; }
    .space-y-3 > :not([hidden]) ~ :not([hidden]) { margin-top: 0.75rem; }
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
    
    .card-lift {
        transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.3s ease;
    }
    .card-lift:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 48px rgba(10, 15, 30, 0.1);
    }
    
    .btn-outline {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: transparent;
        color: #0066ff;
        font-weight: 600;
        font-size: 0.75rem;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        border: 1.5px solid rgba(0, 102, 255, 0.4);
        cursor: pointer;
        transition: background 0.2s, color 0.2s, border-color 0.2s;
        text-decoration: none;
    }
    .btn-outline:hover {
        background: #0066ff;
        color: #fff;
        border-color: #0066ff;
    }
    
    .btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #0066ff;
        color: #fff;
        font-weight: 600;
        font-size: 0.75rem;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
        box-shadow: 0 4px 16px rgba(0, 102, 255, 0.3);
    }
    .btn-primary:hover {
        background: #0052cc;
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgba(0, 102, 255, 0.4);
    }
    
    /* Стили для модального окна */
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
        max-width: 550px;
        max-height: 90vh;
        overflow-y: auto;
        border-radius: 20px;
        box-shadow: 0 32px 80px rgba(5, 9, 26, 0.25);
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
        border-radius: 20px 20px 0 0;
    }
    
    .modal-header h3 {
        font-family: Inter, sans-serif;
        font-weight: 700;
        font-size: 1.1rem;
        color: white;
        margin: 0;
    }
    
    .modal-close {
        background: none;
        border: none;
        color: white;
        font-size: 28px;
        cursor: pointer;
        opacity: 0.7;
        transition: opacity 0.2s;
    }
    
    .modal-close:hover {
        opacity: 1;
    }
    
    .form-group {
        padding: 0 24px;
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        font-weight: 600;
        font-size: 0.85rem;
        margin-bottom: 6px;
        color: #0a0f1e;
    }
    
    .required {
        color: #e74c3c;
    }
    
    .form-field {
        width: 100%;
        padding: 12px 14px;
        border: 1.5px solid #e4e8f0;
        border-radius: 10px;
        font-family: inherit;
        font-size: 0.9rem;
        transition: all 0.2s;
    }
    
    .form-field:focus {
        outline: none;
        border-color: #0066ff;
        box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.1);
    }
    
    .form-field.error {
        border-color: #e74c3c;
        background: #fff5f5;
    }
    
    .form-field.success {
        border-color: #10b981;
        background: #f0fdf4;
    }
    
    textarea.form-field {
        resize: vertical;
    }
    
    .form-hint {
        display: block;
        font-size: 0.7rem;
        margin-top: 5px;
        transition: all 0.2s;
    }
    
    .form-hint.error {
        color: #e74c3c;
    }
    
    .form-hint.success {
        color: #10b981;
    }
    
    .form-hint.default {
        color: #6b7896;
    }
    
    .form-actions {
        padding: 20px 24px;
        display: flex;
        gap: 12px;
        justify-content: flex-end;
        border-top: 1px solid #e4e8f0;
        background: #f7f8fc;
        border-radius: 0 0 20px 20px;
    }
    
    .btn-cancel {
        padding: 10px 20px;
        background: transparent;
        border: 1.5px solid #0066ff;
        color: #0066ff;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .btn-cancel:hover {
        background: #0066ff10;
    }
    
    .btn-submit {
        padding: 10px 24px;
        background: #0066ff;
        border: none;
        color: white;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .btn-submit:hover:not(:disabled) {
        background: #0052cc;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 102, 255, 0.3);
    }
    
    .btn-submit:disabled {
        background: #ccc;
        cursor: not-allowed;
        opacity: 0.6;
    }
    
    .form-message {
        padding: 16px 24px;
        margin: 0 24px 20px 24px;
        border-radius: 10px;
        display: none;
    }
    
    .form-message.success {
        display: block;
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    
    .form-message.error {
        display: block;
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    
    .tenders-list {
        display: flex;
        flex-direction: column;
    }
    
    @media (max-width: 768px) {
        .modal-container {
            max-width: 95%;
            max-height: 95vh;
        }
        .form-group {
            padding: 0 16px;
        }
        .form-actions {
            padding: 16px;
        }
    }
</style>

<script>
    // ========== ДИНАМИЧЕСКАЯ ВАЛИДАЦИЯ ФОРМЫ В РЕАЛЬНОМ ВРЕМЕНИ ==========
    
    // Вспомогательная функция для маски телефона
    function formatPhone(value) {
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
    
    // Функция валидации отдельного поля
    function validateField(fieldId, value = null) {
        const field = document.getElementById(fieldId);
        const hint = document.getElementById(fieldId + '_hint');
        if (!field || !hint) return false;
        
        const val = value !== null ? value : field.value.trim();
        let isValid = false;
        let message = '';
        
        switch(fieldId) {
            case 'company_name':
                const legalForms = ['ООО', 'ОАО', 'ЗАО', 'ПАО', 'АО', 'ИП'];
                let hasLegalForm = false;
                for (let form of legalForms) {
                    if (val.includes(form)) {
                        hasLegalForm = true;
                        break;
                    }
                }
                if (val.length === 0) {
                    message = 'Обязательное поле. Укажите название компании';
                    isValid = false;
                } else if (!hasLegalForm) {
                    message = 'Название должно содержать ООО, ОАО, ЗАО, ПАО, АО или ИП';
                    isValid = false;
                } else if (val.length < 3) {
                    message = 'Название компании слишком короткое';
                    isValid = false;
                } else {
                    message = '✓ Название компании корректно';
                    isValid = true;
                }
                break;
                
            case 'inn':
                if (val.length === 0) {
                    message = 'Обязательное поле. Укажите ИНН';
                    isValid = false;
                } else if (!/^\d{10}$|^\d{12}$/.test(val)) {
                    message = 'ИНН должен содержать 10 или 12 цифр';
                    isValid = false;
                } else {
                    message = '✓ ИНН корректен';
                    isValid = true;
                }
                break;
                
            case 'contact_person':
                const nameParts = val.split(/\s+/);
                if (val.length === 0) {
                    message = 'Обязательное поле. Укажите контактное лицо';
                    isValid = false;
                } else if (nameParts.length < 2) {
                    message = 'Укажите полностью Имя и Фамилию';
                    isValid = false;
                } else if (!/^[а-яА-Яa-zA-Z\s\-]+$/u.test(val)) {
                    message = 'Используйте только буквы, пробелы и дефисы';
                    isValid = false;
                } else {
                    message = '✓ Контактное лицо указано корректно';
                    isValid = true;
                }
                break;
                
            case 'phone':
                const phoneClean = val.replace(/\D/g, '');
                if (val.length === 0) {
                    message = 'Обязательное поле. Укажите телефон';
                    isValid = false;
                } else if (phoneClean.length !== 11) {
                    message = 'Телефон должен содержать 11 цифр';
                    isValid = false;
                } else if (phoneClean[0] !== '7' && phoneClean[0] !== '8') {
                    message = 'Номер должен начинаться с +7 или 8';
                    isValid = false;
                } else {
                    message = '✓ Телефон указан корректно';
                    isValid = true;
                }
                break;
                
            default:
                return true;
        }
        
        // Обновляем стили поля и подсказки
        if (isValid && val.length > 0) {
            field.classList.remove('error');
            field.classList.add('success');
            hint.className = 'form-hint success';
        } else if (!isValid && val.length > 0) {
            field.classList.remove('success');
            field.classList.add('error');
            hint.className = 'form-hint error';
        } else {
            field.classList.remove('success', 'error');
            hint.className = 'form-hint default';
            // Восстанавливаем стандартную подсказку если поле пустое и нет ошибки
            if (fieldId === 'company_name') message = 'Должно содержать ООО, ОАО, ЗАО, ПАО, АО или ИП';
            else if (fieldId === 'inn') message = '10 или 12 цифр';
            else if (fieldId === 'contact_person') message = 'Имя и фамилия контактного лица';
            else if (fieldId === 'phone') message = '11 цифр, например: 79123456789';
        }
        
        hint.innerHTML = message;
        return isValid;
    }
    
    // Общая функция проверки всей формы (возвращает true/false и блокирует кнопку)
    function validateAllFields() {
        const fields = ['company_name', 'inn', 'contact_person', 'phone'];
        let allValid = true;
        
        fields.forEach(fieldId => {
            const isValid = validateField(fieldId);
            if (!isValid) allValid = false;
        });
        
        // Блокируем/разблокируем кнопку отправки
        const submitBtn = document.getElementById('submitBtn');
        if (submitBtn) {
            submitBtn.disabled = !allValid;
        }
        
        return allValid;
    }
    
    // Навешиваем обработчики событий на поля формы
    document.addEventListener('DOMContentLoaded', function() {
        // Переключение между активными и завершёнными тендерами
        const btns = document.querySelectorAll('.flex.gap-1.p-1 button');
        const activeBtn = btns[0];
        const completedBtn = btns[1];
        const activeTenders = document.getElementById('active-tenders');
        const completedTenders = document.getElementById('completed-tenders');
        
        if (activeBtn && completedBtn) {
            activeBtn.addEventListener('click', function() {
                this.style.background = '#fff';
                this.style.color = '#0a0f1e';
                this.style.boxShadow = '0 1px 4px rgba(10,15,30,0.08)';
                completedBtn.style.background = 'transparent';
                completedBtn.style.color = '#6b7896';
                completedBtn.style.boxShadow = 'none';
                activeTenders.style.display = 'flex';
                completedTenders.style.display = 'none';
            });
            
            completedBtn.addEventListener('click', function() {
                this.style.background = '#fff';
                this.style.color = '#0a0f1e';
                this.style.boxShadow = '0 1px 4px rgba(10,15,30,0.08)';
                activeBtn.style.background = 'transparent';
                activeBtn.style.color = '#6b7896';
                activeBtn.style.boxShadow = 'none';
                activeTenders.style.display = 'none';
                completedTenders.style.display = 'flex';
            });
        }
        
        // Добавляем обработчики для кнопок "Подать заявку"
        document.querySelectorAll('.apply-bid-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                var tenderId = this.getAttribute('data-id');
                var tenderTitle = this.getAttribute('data-title');
                checkConsentAndOpenModal(tenderId, tenderTitle);
            });
        });
        
        // Настройка полей формы с динамической валидацией
        const phoneField = document.getElementById('phone');
        if (phoneField) {
            phoneField.addEventListener('input', function(e) {
                let formatted = formatPhone(e.target.value);
                if (e.target.value !== formatted) e.target.value = formatted;
                validateField('phone', formatted);
                validateAllFields();
            });
        }
        
        const companyField = document.getElementById('company_name');
        if (companyField) {
            companyField.addEventListener('input', function() {
                validateField('company_name');
                validateAllFields();
            });
        }
        
        const innField = document.getElementById('inn');
        if (innField) {
            innField.addEventListener('input', function() {
                let val = this.value.replace(/\D/g, '');
                if (val.length > 12) val = val.substring(0, 12);
                this.value = val;
                validateField('inn', val);
                validateAllFields();
            });
        }
        
        const contactField = document.getElementById('contact_person');
        if (contactField) {
            contactField.addEventListener('input', function() {
                validateField('contact_person');
                validateAllFields();
            });
        }
        
        // Валидация файла (необязательное поле, но проверим размер и тип)
        const fileInput = document.getElementById('application_file');
        const fileHint = document.getElementById('file_hint');
        if (fileInput) {
            fileInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const maxSize = 10 * 1024 * 1024; // 10 MB
                    const allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/x-rar-compressed', 'application/vnd.rar'];
                    
                    if (file.size > maxSize) {
                        fileHint.innerHTML = '❌ Файл не должен превышать 10 МБ';
                        fileHint.className = 'form-hint error';
                        fileInput.classList.add('error');
                    } else if (!allowedTypes.includes(file.type) && !file.name.match(/\.(pdf|doc|docx|zip|rar)$/i)) {
                        fileHint.innerHTML = '❌ Неподдерживаемый формат. Используйте PDF, DOC, DOCX, ZIP, RAR';
                        fileHint.className = 'form-hint error';
                        fileInput.classList.add('error');
                    } else {
                        fileHint.innerHTML = '✓ Файл выбран: ' + file.name;
                        fileHint.className = 'form-hint success';
                        fileInput.classList.remove('error');
                        fileInput.classList.add('success');
                    }
                } else {
                    fileHint.innerHTML = 'Поддерживаемые форматы: PDF, DOC, DOCX, ZIP, RAR (макс. 10 МБ)';
                    fileHint.className = 'form-hint default';
                    fileInput.classList.remove('error', 'success');
                }
            });
        }
    });
    
    // Функция проверки согласия и открытия модального окна
    function checkConsentAndOpenModal(tenderId, tenderTitle) {
        fetch('/urst/check_consent.php')
            .then(function(response) {
                return response.json();
            })
            .then(function(data) {
                if (data.has_consent) {
                    openApplicationModal(tenderId, tenderTitle);
                } else {
                    openConsentRequiredModal();
                }
            })
            .catch(function(error) {
                console.error('Ошибка проверки согласия:', error);
                openConsentRequiredModal();
            });
    }
    
    function openApplicationModal(tenderId, tenderTitle) {
        document.getElementById('tender_id').value = tenderId;
        document.getElementById('modalTenderTitle').innerHTML = 'Подача заявки на тендер: ' + tenderTitle;
        document.getElementById('applicationModal').style.display = 'flex';
        document.getElementById('formMessage').style.display = 'none';
        document.getElementById('formMessage').className = 'form-message';
        document.body.style.overflow = 'hidden';
        
        // Сбрасываем стили валидации при открытии
        const fields = ['company_name', 'inn', 'contact_person', 'phone'];
        fields.forEach(fieldId => {
            const field = document.getElementById(fieldId);
            const hint = document.getElementById(fieldId + '_hint');
            if (field && hint) {
                field.classList.remove('error', 'success');
                if (fieldId === 'company_name') hint.innerHTML = 'Должно содержать ООО, ОАО, ЗАО, ПАО, АО или ИП';
                else if (fieldId === 'inn') hint.innerHTML = '10 или 12 цифр';
                else if (fieldId === 'contact_person') hint.innerHTML = 'Имя и фамилия контактного лица';
                else if (fieldId === 'phone') hint.innerHTML = '11 цифр, например: 79123456789';
                hint.className = 'form-hint default';
            }
        });
        
        // Запускаем валидацию всех полей после открытия (кнопка заблокируется если поля не заполнены)
        setTimeout(() => {
            validateAllFields();
        }, 100);
    }
    
    function closeApplicationModal() {
        document.getElementById('applicationModal').style.display = 'none';
        document.getElementById('applicationForm').reset();
        document.body.style.overflow = '';
    }
    
    function openConsentRequiredModal() {
        document.getElementById('consentRequiredModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function closeConsentRequiredModal() {
        document.getElementById('consentRequiredModal').style.display = 'none';
        document.body.style.overflow = '';
    }
    
    function openSuccessModal() {
        document.getElementById('successModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function closeSuccessModal() {
        document.getElementById('successModal').style.display = 'none';
        document.body.style.overflow = '';
    }
    
    function closeSuccessModalAndGoToProfile() {
        closeSuccessModal();
        goToProfile();
    }
    
    function goToProfile() {
        fetch('/urst/get_user_role.php')
            .then(function(response) {
                return response.json();
            })
            .then(function(data) {
                if (data.role === 'admin') {
                    window.location.href = '/urst/admin/profile.php';
                } else if (data.role === 'content_manager') {
                    window.location.href = '/urst/manager/profile.php';
                } else {
                    window.location.href = '/urst/profile.php';
                }
            })
            .catch(function(error) {
                window.location.href = '/urst/profile.php';
            });
    }
    
    // Закрытие модальных окон при клике на overlay
    document.getElementById('consentRequiredModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeConsentRequiredModal();
        }
    });
    
    document.getElementById('applicationModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeApplicationModal();
        }
    });
    
    document.getElementById('successModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeSuccessModal();
        }
    });
    
    // Закрытие по Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (document.getElementById('consentRequiredModal') && document.getElementById('consentRequiredModal').style.display === 'flex') {
                closeConsentRequiredModal();
            }
            if (document.getElementById('applicationModal') && document.getElementById('applicationModal').style.display === 'flex') {
                closeApplicationModal();
            }
            if (document.getElementById('successModal') && document.getElementById('successModal').style.display === 'flex') {
                closeSuccessModal();
            }
        }
    });
    
    // Обработчик отправки формы заявки
    document.getElementById('applicationForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Финальная проверка всех полей перед отправкой
        if (!validateAllFields()) {
            const messageDiv = document.getElementById('formMessage');
            messageDiv.textContent = 'Пожалуйста, заполните все обязательные поля корректно.';
            messageDiv.className = 'form-message error';
            return;
        }
        
        const formData = new FormData(this);
        const messageDiv = document.getElementById('formMessage');
        
        try {
            const response = await fetch('/urst/submit_application.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                closeApplicationModal();
                openSuccessModal();
            } else {
                messageDiv.textContent = result.message;
                messageDiv.className = 'form-message error';
            }
        } catch (error) {
            messageDiv.textContent = 'Ошибка при отправке заявки: ' + error.message;
            messageDiv.className = 'form-message error';
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>