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
            <a href="/urst/profile.php" class="btn-primary" style="display: inline-block; background: #0066ff; color: #fff; padding: 10px 24px; border-radius: 8px; font-weight: 600; text-decoration: none;">Перейти в личный кабинет</a>
        </div>
    </div>
</div>

<style>
    .btn-primary {
        transition: background 0.2s, transform 0.15s;
    }
    .btn-primary:hover {
        background: #0052cc;
        transform: translateY(-1px);
    }
</style>

<script>
    function openConsentRequiredModal() {
        document.getElementById('consentRequiredModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function closeConsentRequiredModal() {
        document.getElementById('consentRequiredModal').style.display = 'none';
        document.body.style.overflow = '';
    }
    
    document.getElementById('consentRequiredModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeConsentRequiredModal();
        }
    });
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('consentRequiredModal');
            if (modal && modal.style.display === 'flex') {
                closeConsentRequiredModal();
            }
        }
    });
</script>