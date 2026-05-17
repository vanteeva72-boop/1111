<?php
require_once 'includes/db.php';
require_once 'includes/header.php';

// Получаем все опубликованные новости из базы данных
$stmt = $pdo->query("SELECT * FROM news WHERE is_published = 1 ORDER BY created_at DESC");
$news_items = $stmt->fetchAll();

// Функция для получения названия категории на русском
function getCategoryName($category) {
    switch($category) {
        case 'company': return 'Компания';
        case 'projects': return 'Проекты';
        case 'tenders': return 'Тендеры';
        case 'events': return 'События';
        default: return 'Новости';
    }
}
?>

<!-- Hero секция страницы "Новости" -->
<div style="background: #0a0f1e; padding-top: 60px; padding-bottom: 60px;">
    <div class="max-w-7xl mx-auto px-6">
        <div class="chip mb-2" style="display: inline-flex;">Пресс-центр</div>
        <h1 class="mb-1" style="font-family: Inter, sans-serif; font-weight: 800; font-size: clamp(1.8rem, 4vw, 2.5rem); color: #fff; letter-spacing: -0.03em; line-height: 1.1;">Новости</h1>
        <p style="color: rgba(255,255,255,0.5); font-size: 0.9rem; max-width: 520px;">Актуальные события компании и отрасли.</p>
    </div>
</div>

<!-- Секция новостей -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Левая колонка - список новостей -->
            <div class="lg:col-span-2 space-y-4">
                <?php foreach ($news_items as $item): ?>
                <div class="card-lift rounded-2xl overflow-hidden group news-item" style="border: 1px solid #e4e8f0;" data-id="<?= $item['id'] ?>" data-title="<?= htmlspecialchars($item['title']) ?>" data-category="<?= getCategoryName($item['category']) ?>" data-date="<?= date('d.m.Y', strtotime($item['created_at'])) ?>" data-short-text="<?= htmlspecialchars($item['short_text']) ?>" data-full-text="<?= htmlspecialchars($item['full_text']) ?>">
                    <div class="flex">
                        <div style="width: 3px; background: #0066ff; flex-shrink: 0;"></div>
                        <div class="p-6 flex-1 cursor-pointer news-trigger">
                            <div class="flex items-center gap-2 mb-3">
                                <span class="chip"><?= getCategoryName($item['category']) ?></span>
                                <span style="font-size: 0.72rem; color: #6b7896;"><?= date('d.m.Y', strtotime($item['created_at'])) ?></span>
                            </div>
                            <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.95rem; color: #0a0f1e; line-height: 1.45; margin-bottom: 8px;"><?= htmlspecialchars($item['title']) ?></h3>
                            <p style="font-size: 0.85rem; color: #6b7896; line-height: 1.65;"><?= htmlspecialchars(mb_substr($item['short_text'], 0, 150)) ?>…</p>
                            <div class="mt-4 flex items-center gap-1" style="color: #0066ff; font-size: 0.78rem; font-weight: 600; font-family: Inter, sans-serif;">
                                Читать далее <i class="fas fa-arrow-right text-xs"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if (count($news_items) == 0): ?>
                <div class="text-center py-20">
                    <p class="text-gray-500">Новостей пока нет. Добавьте первую новость в админ-панели.</p>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Правая колонка - Пресс-служба -->
            <div class="space-y-4">
                <div class="rounded-2xl p-6" style="background: #0a0f1e;">
                    <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.88rem; color: #fff; margin-bottom: 12px;">Пресс-служба</h3>
                    <div class="space-y-2.5" style="font-size: 0.82rem; color: rgba(255,255,255,0.5);">
                        <div class="flex items-center gap-2">
                            <i class="fas fa-user text-xs"></i>
                            <span>Ксения Белова</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fas fa-phone-alt text-xs"></i>
                            <span>+7 (495) 940-07-03</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fas fa-envelope text-xs"></i>
                            <span>press@ao-urst.ru</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Модальное окно для новости -->
<div id="newsModal" class="modal-overlay" style="display: none;">
    <div class="modal-container">
        <div style="height: 4px; background: #0066ff;"></div>
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="flex items-center gap-2 mb-3">
                        <span class="chip" id="modalCategory"></span>
                        <span style="font-size: 0.72rem; color: #6b7896;" id="modalDate"></span>
                    </div>
                    <h2 id="modalTitle" style="font-family: Inter, sans-serif; font-weight: 800; font-size: 1.2rem; color: #0a0f1e; line-height: 1.4;"></h2>
                </div>
                <button class="modal-close" onclick="closeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="modalBody" style="font-size: 0.9rem; color: #374151; line-height: 1.8;">
            </div>
        </div>
    </div>
</div>

<style>
    .card-lift {
        transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.3s ease;
    }
    
    .card-lift:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 48px rgba(10, 15, 30, 0.1);
    }
    
    /* Стили для модального окна */
    .modal-overlay {
        position: fixed;
        inset: 0;
        z-index: 1000;
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding: 1rem;
        padding-top: 4rem;
        overflow-y: auto;
        background: rgba(10, 15, 30, 0.6);
        backdrop-filter: blur(4px);
    }
    
    .modal-container {
        background: white;
        border-radius: 1rem;
        width: 100%;
        max-width: 48rem;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        overflow: hidden;
    }
    
    .modal-content {
        padding: 2rem;
    }
    
    .modal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .modal-close {
        flex-shrink: 0;
        border-radius: 9999px;
        padding: 0.5rem;
        background: transparent;
        border: none;
        cursor: pointer;
        color: #6b7896;
        transition: background 0.2s;
    }
    
    .modal-close:hover {
        background: #f3f4f6;
    }
    
    .modal-body p {
        margin-bottom: 1rem;
    }
    
    .modal-body p:last-child {
        margin-bottom: 0;
    }
    
    /* Анимация появления модального окна */
    .modal-overlay {
        animation: fadeIn 0.2s ease;
    }
    
    .modal-container {
        animation: slideIn 0.3s cubic-bezier(0.22, 1, 0.36, 1);
    }
    
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    @keyframes slideIn {
        from { opacity: 0; transform: translateY(-20px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('newsModal');
        const modalTitle = document.getElementById('modalTitle');
        const modalCategory = document.getElementById('modalCategory');
        const modalDate = document.getElementById('modalDate');
        const modalBody = document.getElementById('modalBody');
        
        // Функция для открытия модального окна
        window.openModal = function(title, category, date, fullText) {
            modalTitle.textContent = title;
            modalCategory.textContent = category;
            modalDate.textContent = date;
            
            // Форматируем текст с переносами строк
            const formattedText = fullText.replace(/\n/g, '<br>');
            modalBody.innerHTML = formattedText;
            
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        };
        
        // Функция для закрытия модального окна
        window.closeModal = function() {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        };
        
        // Обработчики кликов по новостям
        const newsTriggers = document.querySelectorAll('.news-trigger');
        newsTriggers.forEach(trigger => {
            trigger.addEventListener('click', function() {
                const card = this.closest('.news-item');
                const title = card.getAttribute('data-title');
                const category = card.getAttribute('data-category');
                const date = card.getAttribute('data-date');
                const fullText = card.getAttribute('data-full-text');
                
                openModal(title, category, date, fullText);
            });
        });
        
        // Закрытие по клику на оверлей
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeModal();
            }
        });
        
        // Закрытие по клавише ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.style.display === 'flex') {
                closeModal();
            }
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>