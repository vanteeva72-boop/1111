<!-- Модальное окно отзыва согласия -->
<div id="revokeConsentModal" class="modal-overlay" style="display: none;">
    <div class="modal-container" style="max-width: 480px;">
        <div class="modal-header" style="background: #0a0f1e;">
            <div>
                <h3>Отзыв согласия</h3>
                <p>на обработку персональных данных</p>
            </div>
            <button class="modal-close" onclick="closeRevokeConsentModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
            </button>
        </div>
        <div class="modal-body" style="text-align: center; padding: 32px 24px;">
            <div style="width: 64px; height: 64px; background: #fee2e2; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <h4 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 1.1rem; color: #0a0f1e; margin-bottom: 12px;">Вы уверены, что хотите отозвать согласие?</h4>
            <p style="font-size: 0.85rem; color: #6b7896; line-height: 1.5; margin-bottom: 24px;">
                После отзыва согласия вы не сможете подавать заявки на участие в тендерах. 
                Вы сможете восстановить согласие в любое время в личном кабинете.
            </p>
            <div class="flex" style="display: flex; gap: 12px; justify-content: center;">
                <button onclick="closeRevokeConsentModal()" class="btn-outline" style="padding: 10px 24px;">Отмена</button>
                <button id="confirmRevokeBtn" class="btn-danger" style="background: #ef4444; color: #fff; padding: 10px 24px; border-radius: 8px; font-weight: 600; border: none; cursor: pointer;">Да, отозвать</button>
            </div>
        </div>
    </div>
</div>

<style>
    .btn-danger:hover {
        background: #dc2626;
        transform: translateY(-1px);
    }
</style>

<script>
    let pendingRevokeForm = null;
    
    function openRevokeConsentModal(formElement) {
        pendingRevokeForm = formElement;
        document.getElementById('revokeConsentModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function closeRevokeConsentModal() {
        document.getElementById('revokeConsentModal').style.display = 'none';
        document.body.style.overflow = '';
        pendingRevokeForm = null;
    }
    
    document.getElementById('confirmRevokeBtn')?.addEventListener('click', function() {
        if (pendingRevokeForm) {
            pendingRevokeForm.submit();
        }
        closeRevokeConsentModal();
    });
    
    document.getElementById('revokeConsentModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeRevokeConsentModal();
        }
    });
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('revokeConsentModal');
            if (modal && modal.style.display === 'flex') {
                closeRevokeConsentModal();
            }
        }
    });
</script>