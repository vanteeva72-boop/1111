<?php
require_once 'includes/db.php';
require_once 'includes/header.php';

// Получаем все проекты из базы данных
$stmt = $pdo->query("SELECT * FROM projects WHERE is_active = 1 ORDER BY sort_order ASC");
$projects = $stmt->fetchAll();
?>

<!-- Hero секция страницы "Проекты" -->
<div style="background: #0a0f1e; padding-top: 60px; padding-bottom: 60px;">
    <div class="max-w-7xl mx-auto px-6">
        <div class="chip mb-2" style="display: inline-flex;">Портфолио</div>
        <h1 class="mb-1" style="font-family: Inter, sans-serif; font-weight: 800; font-size: clamp(1.8rem, 4vw, 2.5rem); color: #fff; letter-spacing: -0.03em; line-height: 1.1;">Проекты</h1>
        <p style="color: rgba(255,255,255,0.5); font-size: 0.9rem; max-width: 520px;"><?= count($projects) ?>+ реализованных объектов по всей России.</p>
    </div>
</div>

<!-- Секция проектов -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-6">
        <!-- Фильтры категорий -->
        <div class="flex flex-wrap gap-2 mb-10">
            <button class="filter-btn active" data-filter="all">Все</button>
            <button class="filter-btn" data-filter="pgs">ПГС</button>
            <button class="filter-btn" data-filter="metro">Метро и тоннели</button>
            <button class="filter-btn" data-filter="road">Дорожное строительство</button>
            <button class="filter-btn" data-filter="infrastructure">Инженерная инфраструктура</button>
        </div>

        <!-- Сетка проектов (динамическая из БД) -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
    <?php foreach ($projects as $project): ?>
    <div class="project-card rounded-2xl overflow-hidden group relative bg-white" data-category="<?= htmlspecialchars($project['category']) ?>" style="border: 1px solid #e4e8f0;">
        <div class="relative overflow-hidden" style="height: 200px;">
            <?php 
            // Определяем путь к изображению
            $image_path = '';
            if (!empty($project['image']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/urst/' . $project['image'])) {
                $image_path = '/urst/' . $project['image'];
            } else {
                // Если картинки нет, используем заглушку с названием проекта
                $image_path = 'https://placehold.co/600x400/1a2a45/3385ff?text=' . urlencode($project['title']);
            }
            ?>
            <img src="<?= $image_path ?>" 
                 alt="<?= htmlspecialchars($project['title']) ?>" 
                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
            <div class="absolute inset-0" style="background: linear-gradient(to top, rgba(5, 9, 26, 0.85), transparent);"></div>
            <div class="absolute bottom-3 left-3 right-3 flex justify-between items-end">
                <span class="chip" style="background: rgba(0, 0, 0, 0.5); border-color: rgba(255, 255, 255, 0.15); color: #fff;"><?= htmlspecialchars($project['category_name']) ?></span>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full" style="font-family: Inter, sans-serif; background: <?= $project['status'] == 'completed' ? 'rgba(34, 197, 94, 0.85)' : 'rgba(0, 102, 255, 0.85)'; ?>; color: #fff;"><?= $project['status'] == 'completed' ? 'Сдан' : 'В процессе'; ?></span>
            </div>
        </div>
        <div class="p-5">
            <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.9rem; color: #0a0f1e; margin-bottom: 10px; line-height: 1.4;"><?= htmlspecialchars($project['title']) ?></h3>
            <div class="flex gap-4" style="font-size: 0.78rem; color: #4a5568;">
                <span class="flex items-center gap-1"><i class="far fa-calendar-alt"></i> <?= htmlspecialchars($project['year']) ?></span>
                <span class="flex items-center gap-1"><i class="fas fa-expand-alt"></i> <?= htmlspecialchars($project['size']) ?></span>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
        
        <?php if (count($projects) == 0): ?>
        <div class="text-center py-20">
            <p class="text-gray-500">Проектов пока нет. Добавьте первый проект в админ-панели.</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Стили для фильтрации и карточек -->
<style>
    /* Эффект приподнимания для карточек проектов - работает всегда */
    .project-card {
        transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.3s ease;
        cursor: pointer;
        will-change: transform;
    }
    
    .project-card:hover {
        transform: translateY(-6px) !important;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1) !important;
    }
    
    /* Базовые стили для кнопок фильтров */
    .filter-btn {
        font-family: Inter, sans-serif;
        font-size: 0.75rem;
        font-weight: 600;
        letter-spacing: 0.02em;
        padding: 0.5rem 1rem;
        border-radius: 9999px;
        border: 1.5px solid #e4e8f0;
        background: #f7f8fc;
        color: #6b7896;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    /* Активная кнопка */
    .filter-btn.active {
        background: #0066ff !important;
        color: #fff !important;
        border-color: #0066ff !important;
    }
    
    /* Неактивная кнопка */
    .filter-btn:not(.active) {
        background: #f7f8fc;
        color: #6b7896;
        border-color: #e4e8f0;
    }
    
    /* Наведение на любую кнопку */
    .filter-btn:hover {
        background: #0066ff;
        color: #fff;
        border-color: #0066ff;
        transform: translateY(-2px);
    }
</style>

<!-- JavaScript для фильтрации - БЕЗ ИЗМЕНЕНИЯ TRANSFORM -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const filterBtns = document.querySelectorAll('.filter-btn');
        const projectCards = document.querySelectorAll('.project-card');
        
        function filterProjects(filterValue) {
            projectCards.forEach(card => {
                if (filterValue === 'all' || card.getAttribute('data-category') === filterValue) {
                    card.style.display = 'block';
                    // НЕ трогаем transform, чтобы не ломался hover-эффект
                    card.style.opacity = '1';
                } else {
                    card.style.display = 'none';
                }
            });
        }
        
        filterBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                // Убираем активный класс у ВСЕХ кнопок
                filterBtns.forEach(b => b.classList.remove('active'));
                // Добавляем активный класс только нажатой кнопке
                this.classList.add('active');
                
                const filterValue = this.getAttribute('data-filter');
                filterProjects(filterValue);
            });
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>