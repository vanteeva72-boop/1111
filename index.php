<?php
require_once 'includes/db.php';
require_once 'includes/header.php';
?>

<!-- Hero секция -->
<section class="hero-bg min-h-screen flex items-center relative">
    <div class="max-w-7xl mx-auto px-6 pb-20 w-full relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center mb-16">
            <div>
                <div class="chip mb-6 animate-fade-up" style="opacity: 0;">13+ лет профессиональной деятельности</div>
                <h1 class="animate-fade-up d-100 text-white" style="opacity: 0; font-family: Inter, sans-serif; font-weight: 900; font-size: clamp(2.2rem, 5vw, 4rem); line-height: 1.2; letter-spacing: 0.03em;">Строим<br><span style="color: rgb(51, 133, 255); letter-spacing: 0.03em;">инфраструктуру</span><br><span style="letter-spacing: 0.03em;">будущего</span></h1>
                <!-- Цвет текста изменён на rgba(255,255,255,0.5) -->
                <p class="animate-fade-up d-200 mt-6 text-base leading-relaxed" style="opacity: 0; color: rgba(255, 255, 255, 0.5); max-width: 520px;">Полный цикл строительства — от проектирования до сдачи объекта. Государственные и коммерческие заказчики.</p>
                <div class="flex gap-3 flex-wrap mt-8 animate-fade-up d-300" style="opacity: 0;">
                    <a href="/urst/projects.php" class="btn-primary">Наши проекты →</a>
                    <a href="/urst/contacts.php" class="btn-outline">Связаться с нами</a>
                </div>
            </div>
            <div class="hidden lg:flex items-center justify-center animate-fade-up d-200" style="opacity: 0;">
                <?php
                // Автоматически ищем картинку в папке images
                $image_dir = $_SERVER['DOCUMENT_ROOT'] . '/urst/assets/images/';
                $image_found = '';
                
                $possible_names = ['hero-image', 'hero', 'hero-bg', 'hero_main'];
                $possible_extensions = ['png', 'jpg', 'jpeg', 'webp', 'PNG', 'JPG', 'JPEG', 'WEBP'];
                
                foreach ($possible_names as $name) {
                    foreach ($possible_extensions as $ext) {
                        if (file_exists($image_dir . $name . '.' . $ext)) {
                            $image_found = '/urst/assets/images/' . $name . '.' . $ext;
                            break 2;
                        }
                    }
                }
                
                if (!$image_found && is_dir($image_dir)) {
                    $files = scandir($image_dir);
                    foreach ($files as $file) {
                        if (strpos(strtolower($file), 'hero') !== false && !is_dir($image_dir . $file)) {
                            $image_found = '/urst/assets/images/' . $file;
                            break;
                        }
                    }
                }
                
                if (!$image_found) {
                    $image_found = 'data:image/svg+xml,' . urlencode('<svg xmlns="http://www.w3.org/2000/svg" width="600" height="500" viewBox="0 0 600 500"><rect width="600" height="500" fill="#1a2a45"/><text x="300" y="250" text-anchor="middle" fill="#3385ff" font-size="20" font-family="Inter">hero-image.png</text><text x="300" y="280" text-anchor="middle" fill="#6b7896" font-size="14" font-family="Inter">Положите картинку в assets/images/</text></svg>');
                }
                ?>
                <div style="border-radius: 20px; overflow: hidden; box-shadow: rgba(0, 0, 0, 0.5) 0px 32px 80px; border: 1px solid rgba(255, 255, 255, 0.08);">
                    <img src="<?= $image_found ?>" alt="Строительство инфраструктуры" style="width: 100%; height: 400px; object-fit: cover;">
                </div>
            </div>
        </div>
        
        <!-- СТАТИСТИКА - стеклянные карточки, цвет подписей изменён на rgba(255,255,255,0.5) -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 animate-fade-up d-400" style="opacity: 0;">
            <div class="glass-card px-6 py-5 rounded-2xl text-left">
                <div style="font-family: Inter, sans-serif; font-weight: 800; font-size: 2rem; color: #fff; letter-spacing: -0.03em;">13+</div>
                <div style="font-size: 0.85rem; color: rgba(255, 255, 255, 0.5); margin-top: 6px;">Лет на рынке</div>
            </div>
            <div class="glass-card px-6 py-5 rounded-2xl text-left">
                <div style="font-family: Inter, sans-serif; font-weight: 800; font-size: 2rem; color: #fff; letter-spacing: -0.03em;">250 млн. руб.</div>
                <div style="font-size: 0.85rem; color: rgba(255, 255, 255, 0.5); margin-top: 6px;">Составляет уставный капитал</div>
            </div>
            <div class="glass-card px-6 py-5 rounded-2xl text-left">
                <div style="font-family: Inter, sans-serif; font-weight: 800; font-size: 2rem; color: #fff; letter-spacing: -0.03em;">350 км</div>
                <div style="font-size: 0.85rem; color: rgba(255, 255, 255, 0.5); margin-top: 6px;">Тоннелей и дорог</div>
            </div>
            <div class="glass-card px-6 py-5 rounded-2xl text-left">
                <div style="font-family: Inter, sans-serif; font-weight: 800; font-size: 2rem; color: #fff; letter-spacing: -0.03em;">9000+</div>
                <div style="font-size: 0.85rem; color: rgba(255, 255, 255, 0.5); margin-top: 6px;">Закупок у поставщиков</div>
            </div>
        </div>
    </div>
    <div class="absolute bottom-0 left-0 right-0 h-32 pointer-events-none" style="background: linear-gradient(transparent, #fff);"></div>
</section>

<!-- Стили для стеклянных карточек и карточек направлений -->
<style>
    .glass-card {
        background: rgba(255, 255, 255, 0.05);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid rgba(255, 255, 255, 0.15);
        transition: all 0.3s ease;
    }
    
    .glass-card:hover {
        background: rgba(255, 255, 255, 0.08);
        border-color: rgba(255, 255, 255, 0.25);
        transform: translateY(-3px);
    }
    
    /* Стили для карточек направлений */
    .direction-card {
        background: #f7f8fc;
        border: 1px solid #e0e4ec;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .direction-card:hover {
        background: #ffffff;
        border-color: #0066ff;
        transform: translateY(-6px);
        box-shadow: 0 12px 24px rgba(0, 102, 255, 0.12);
    }
    
    .direction-card:hover .icon-wrapper {
        background: #0066ff !important;
    }
    
    .direction-card:hover .icon-wrapper i {
        color: white !important;
    }
    
    /* Стили для карточки "Обсудить проект" */
    .discuss-card {
        transition: all 0.3s ease;
        cursor: pointer; /* Добавляем курсор pointer */
    }
    
    .discuss-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 12px 24px rgba(0, 102, 255, 0.3);
        filter: brightness(1.02);
    }
    
    /* Стили для карточек новостей */
    .news-card {
        transition: all 0.3s ease;
        cursor: pointer;
    }
    
    .news-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 16px 32px rgba(0, 0, 0, 0.1);
    }
    
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .line-clamp-3 {
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
</style>

<!-- Секция "Направления" -->
<section class="py-24 bg-white">
    <div class="container-custom">
        <div class="grid md:grid-cols-2 gap-12 items-center mb-14">
            <div>
                <div class="text-blue-600 font-semibold text-sm uppercase tracking-wider mb-2">Направления</div>
                <div class="w-12 h-1 bg-blue-600 mb-4"></div>
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-5">Что мы строим</h2>
                <p class="text-gray-500 text-sm leading-relaxed">Акционерное Общество «Управление Развития Строительных Технологий» выполняет широкий перечень услуг, связанный с разработкой проектов в строительной сфере, проектированием и строительством объектов гражданского назначения.</p>
            </div>
            <div class="hidden lg:block">
                <div style="border-radius: 20px; overflow: hidden; box-shadow: rgba(10,15,30,0.12) 0px 16px 48px;">
                    <img src="/urst/assets/images/construction-about.jpg" alt="Строительство" style="width: 100%; height: 320px; object-fit: cover;" onerror="this.src='https://placehold.co/600x320/e4e8f0/6b7896?text=construction-about.jpg'">
                </div>
            </div>
        </div>
        
        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
            <!-- Метро и тоннели -->
            <div class="direction-card p-6 rounded-2xl transition-all duration-300">
                <div class="icon-wrapper w-11 h-11 bg-blue-100 rounded-xl flex items-center justify-center mb-4 transition-all duration-300">
                    <i class="fas fa-subway text-blue-600 text-xl transition-all duration-300"></i>
                </div>
                <h3 class="font-bold text-gray-800 mb-2">Метро и тоннели</h3>
                <p class="text-sm text-gray-500 leading-relaxed">Строительство и проектирование линий метро (глубокого и мелкого заложения), электродепо, тоннелей.</p>
            </div>
            <!-- Дорожное строительство -->
            <div class="direction-card p-6 rounded-2xl transition-all duration-300">
                <div class="icon-wrapper w-11 h-11 bg-blue-100 rounded-xl flex items-center justify-center mb-4 transition-all duration-300">
                    <i class="fas fa-road text-blue-600 text-xl transition-all duration-300"></i>
                </div>
                <h3 class="font-bold text-gray-800 mb-2">Дорожное строительство</h3>
                <p class="text-sm text-gray-500 leading-relaxed">Строительство автомобильных дорог, автомагистралей и искусственных сооружений (мосты, эстакады).</p>
            </div>
            <!-- ПГС -->
            <div class="direction-card p-6 rounded-2xl transition-all duration-300">
                <div class="icon-wrapper w-11 h-11 bg-blue-100 rounded-xl flex items-center justify-center mb-4 transition-all duration-300">
                    <i class="fas fa-building text-blue-600 text-xl transition-all duration-300"></i>
                </div>
                <h3 class="font-bold text-gray-800 mb-2">ПГС</h3>
                <p class="text-sm text-gray-500 leading-relaxed">Строительство жилых и нежилых зданий, а также объектов инженерной инфраструктуры.</p>
            </div>
            <!-- Инженерная инфраструктура -->
            <div class="direction-card p-6 rounded-2xl transition-all duration-300">
                <div class="icon-wrapper w-11 h-11 bg-blue-100 rounded-xl flex items-center justify-center mb-4 transition-all duration-300">
                    <i class="fas fa-bolt text-blue-600 text-xl transition-all duration-300"></i>
                </div>
                <h3 class="font-bold text-gray-800 mb-2">Инженерная инфраструктура</h3>
                <p class="text-sm text-gray-500 leading-relaxed">Строительство коммуникаций: водоснабжение, водоотведение, газоснабжение, ЛЭП.</p>
            </div>
            <!-- Проектирование -->
            <div class="direction-card p-6 rounded-2xl transition-all duration-300">
                <div class="icon-wrapper w-11 h-11 bg-blue-100 rounded-xl flex items-center justify-center mb-4 transition-all duration-300">
                    <i class="fas fa-file-alt text-blue-600 text-xl transition-all duration-300"></i>
                </div>
                <h3 class="font-bold text-gray-800 mb-2">Проектирование</h3>
                <p class="text-sm text-gray-500 leading-relaxed">Разработка строительных проектов любой сложности.</p>
            </div>
            <!-- Обсудить проект - добавлен onclick для перехода на страницу контактов -->
            <div class="discuss-card p-6 rounded-2xl flex flex-col justify-between cursor-pointer transition-all duration-300" 
                 style="background: linear-gradient(135deg, #0066ff 0%, #0052cc 100%);"
                 onclick="location.href='/urst/contacts.php'">
                <div>
                    <div class="w-11 h-11 bg-white/15 rounded-xl flex items-center justify-center mb-4 transition-all duration-300">
                        <i class="fas fa-comment text-white text-xl"></i>
                    </div>
                    <h3 class="font-bold text-white mb-2">Обсудить проект</h3>
                    <p class="text-sm text-white/70 leading-relaxed">Рассчитаем стоимость в течение одного рабочего дня.</p>
                </div>
                <div class="mt-6 flex items-center gap-2 text-white text-sm font-semibold">Связаться →</div>
            </div>
        </div>
    </div>
</section>

<!-- Секция "Последние новости" -->
<section class="py-24 bg-gray-50">
    <div class="container-custom">
        <div class="flex justify-between items-end mb-12 flex-wrap gap-4">
            <div>
                <div class="text-blue-600 font-semibold text-sm uppercase tracking-wider mb-2">Пресс-центр</div>
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900">Последние новости</h2>
            </div>
            <a href="/urst/news.php" class="text-blue-600 border border-blue-400 px-5 py-2 rounded-lg text-sm font-semibold hover:bg-blue-600 hover:text-white transition">Все новости →</a>
        </div>
        <div class="grid md:grid-cols-3 gap-5">
            <?php
            $stmt = $pdo->query("SELECT * FROM news WHERE is_published = 1 ORDER BY created_at DESC LIMIT 3");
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
            
            foreach ($news_items as $item):
                $categoryName = getCategoryName($item['category']);
            ?>
            <div class="news-card bg-white rounded-2xl overflow-hidden shadow-md transition-all duration-300 group cursor-pointer" onclick="location.href='/urst/news.php'">
                <div class="h-1 bg-blue-600"></div>
                <div class="p-6">
                    <div class="flex items-center gap-2 mb-4 flex-wrap">
                        <span class="chip"><?= $categoryName ?></span>
                        <span class="text-xs text-gray-400"><?= date('d.m.Y', strtotime($item['created_at'])) ?></span>
                    </div>
                    <h3 class="font-bold text-gray-800 mb-2 line-clamp-2"><?= htmlspecialchars($item['title']) ?></h3>
                    <p class="text-sm text-gray-500 leading-relaxed line-clamp-3"><?= htmlspecialchars(mb_substr($item['short_text'], 0, 120)) ?>…</p>
                    <div class="mt-4 flex items-center gap-1 text-blue-600 text-sm font-semibold group-hover:gap-2 transition-all">Читать →</div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (count($news_items) == 0): ?>
                <div class="text-center py-10 text-gray-500 col-span-3">Новостей пока нет. Добавьте первую новость в админ-панели.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Добавляем небольшой JavaScript для обработки кликов (на случай, если нужна аналитика) -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Находим карточку "Обсудить проект"
    const discussCard = document.querySelector('.discuss-card');
    if (discussCard) {
        // Уже есть onclick в HTML, но добавим дополнительную обработку при необходимости
        discussCard.addEventListener('click', function(e) {
            // Можно добавить аналитику или другие действия
            console.log('Переход на страницу контактов для обсуждения проекта');
        });
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>