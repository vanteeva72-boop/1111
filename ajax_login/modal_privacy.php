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

<style>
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
</style>

<script>
    function openPrivacyModal() {
        document.getElementById('privacyModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function closePrivacyModal() {
        document.getElementById('privacyModal').style.display = 'none';
        document.body.style.overflow = '';
    }
    
    document.getElementById('privacyModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closePrivacyModal();
        }
    });
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('privacyModal');
            if (modal && modal.style.display === 'flex') {
                closePrivacyModal();
            }
        }
    });
</script>