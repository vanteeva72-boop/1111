<?php
require_once 'includes/db.php';
require_once 'includes/header.php';

// Получаем все документы из БД
$stmt = $pdo->query("SELECT * FROM documents ORDER BY category, sort_order ASC, created_at DESC");
$allDocs = $stmt->fetchAll();

// Группируем по категориям (автоматически, без жёсткого массива)
$groupedDocs = [];
foreach ($allDocs as $doc) {
    $cat = $doc['category'];
    if (!isset($groupedDocs[$cat])) {
        $groupedDocs[$cat] = [];
    }
    if ($cat === 'Охрана труда' && !empty($doc['subcategory'])) {
        if (!isset($groupedDocs[$cat]['subcategories'][$doc['subcategory']])) {
            $groupedDocs[$cat]['subcategories'][$doc['subcategory']] = [];
        }
        $groupedDocs[$cat]['subcategories'][$doc['subcategory']][] = $doc;
    } else {
        $groupedDocs[$cat]['documents'][] = $doc;
    }
}

// Функция для получения иконки категории
function getCategoryIcon($categoryName) {
    $icons = [
        'Подрядным организациям' => '<path d="M10 10V5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v5"></path><path d="M14 6a6 6 0 0 1 6 6v3"></path><path d="M4 15v-3a6 6 0 0 1 6-6"></path><rect x="2" y="15" width="20" height="4" rx="1"></rect>',
        'Прайс-лист на услуги техники с экипажем и оборудования' => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"></path><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"></path><path d="M12 17.5v-11"></path>',
        'Сертификаты соответствия ИСМ' => '<path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"></path><path d="m9 12 2 2 4-4"></path>',
        'Положение об обработке и защите персональных данных работников' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path>',
        'Охрана труда' => '<path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"></path>'
    ];
    return $icons[$categoryName] ?? '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path>';
}

// Функция для получения иконки подкатегории
function getSubcategoryIcon($subcategoryName) {
    if (strpos($subcategoryName, 'СОУТ') !== false) {
        return '<path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"></path>';
    } elseif (strpos($subcategoryName, 'Мосинжпроект') !== false) {
        return '<path d="M22 10v6M2 10l10-5 10 5-10 5zM6 12v4c0 2 2 4 6 4s6-2 6-4v-4"></path>';
    } else {
        return '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"></path>';
    }
}
?>

<!-- Hero секция -->
<div style="background: #0a0f1e; padding-top: 60px; padding-bottom: 60px;">
    <div class="max-w-7xl mx-auto px-6">
        <div class="chip mb-2" style="display: inline-flex;">Документы</div>
        <h1 class="mb-1" style="font-family: Inter, sans-serif; font-weight: 800; font-size: clamp(1.8rem, 4vw, 2.5rem); color: #fff; letter-spacing: -0.03em; line-height: 1.1;">Документация</h1>
        <p style="color: rgba(255,255,255,0.5); font-size: 0.95rem; max-width: 520px;">Нормативные, технические и корпоративные документы компании.</p>
    </div>
</div>

<section class="py-16 bg-white">
    <div class="max-w-4xl mx-auto px-6">
        <?php if (empty($groupedDocs)): ?>
            <div class="text-center py-12" style="color: #6b7896;">
                <i class="fas fa-folder-open fa-4x mb-4" style="color: #0066ff40;"></i>
                <p>Документы отсутствуют</p>
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($groupedDocs as $categoryName => $categoryData): ?>
                <?php
                    $iconSvg = getCategoryIcon($categoryName);
                    $iconBgColor = '#f7f8fc';
                    $iconColor = '#6b7896';
                    $btnBgColor = '#fff';
                    $toggleIconPath = '<path d="m6 9 6 6 6-6"></path>';
                    $contentDisplay = 'display: none;';
                    
                    // Сокращаем длинные названия для отображения
                    $shortName = $categoryName;
                    if ($categoryName == 'Прайс-лист на услуги техники с экипажем и оборудования') {
                        $shortName = 'Прайс-лист на услуги техники';
                    }
                    if ($categoryName == 'Положение об обработке и защите персональных данных работников') {
                        $shortName = 'Персональные данные';
                    }
                ?>
                
                <div class="rounded-2xl overflow-hidden" style="border: 1px solid #e4e8f0;">
                    <button class="w-full flex items-center justify-between p-5 text-left transition-all doc-toggle" style="background: <?= $btnBgColor ?>;">
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <div class="icon-container w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0" style="background: <?= $iconBgColor ?>;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: <?= $iconColor ?>;"><?= $iconSvg ?></svg>
                            </div>
                            <span style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.92rem; color: #0a0f1e; line-height: 1.4;"><?= htmlspecialchars($shortName) ?></span>
                        </div>
                        <div class="flex items-center gap-1 ml-3 flex-shrink-0">
                            <svg class="toggle-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #6b7896;">
                                <?= $toggleIconPath ?>
                            </svg>
                        </div>
                    </button>
                    <div class="toggle-content px-5 pb-5" style="border-top: 1px solid #e4e8f0; <?= $contentDisplay ?>">
                        
                        <?php if ($categoryName === 'Охрана труда' && isset($categoryData['subcategories']) && !empty($categoryData['subcategories'])): ?>
                            <?php 
                            $subIndex = 0;
                            foreach ($categoryData['subcategories'] as $subcatName => $subDocs):
                                $subIconSvg = getSubcategoryIcon($subcatName);
                                $subIndex++;
                            ?>
                                <div class="subcategory-block" style="<?= $subIndex > 1 ? 'margin-top: 1.5rem;' : 'margin-top: 0.5rem;' ?>">
                                    <div class="flex items-center gap-2 mb-3 pb-2" style="border-bottom: 2px solid #e4e8f0;">
                                        <div class="w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0" style="background: #e8f0fe;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0066ff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $subIconSvg ?></svg>
                                        </div>
                                        <span style="font-family: Inter, sans-serif; font-weight: 600; font-size: 0.85rem; color: #0066ff;"><?= htmlspecialchars($subcatName) ?></span>
                                    </div>
                                    <div class="space-y-2">
                                        <?php foreach ($subDocs as $doc): ?>
                                        <div class="flex items-center justify-between py-3 px-4 rounded-xl transition-all group" style="border: 1px solid #e4e8f0;">
                                            <div class="flex items-center gap-3 flex-1 min-w-0">
                                                <div class="w-9 h-9 rounded-lg flex items-center justify-center text-xs font-bold flex-shrink-0" style="font-family: Inter, sans-serif; background: rgba(239, 68, 68, 0.08); color: #ef4444;">
                                                    <?= strtoupper(pathinfo($doc['file_name'], PATHINFO_EXTENSION)) ?>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="truncate" style="font-weight: 600; font-size: 0.85rem; color: #0a0f1e; font-family: Inter, sans-serif; line-height: 1.4;"><?= htmlspecialchars($doc['title']) ?></div>
                                                    <div style="font-size: 0.72rem; color: #6b7896; margin-top: 2px;"><?= $doc['file_size'] ?></div>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-1 ml-3 flex-shrink-0">
                                                <a href="/urst/<?= $doc['file_path'] ?>" class="download-btn" download style="display: flex; align-items: center; gap: 6px; background: transparent; border: none; color: #0066ff; font-size: 0.8rem; font-weight: 600; font-family: Inter, sans-serif; cursor: pointer; text-decoration: none;">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" x2="12" y1="15" y2="3"></line></svg>
                                                    Скачать
                                                </a>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <!-- Также выводим документы без подкатегории, если есть -->
                            <?php if (!empty($categoryData['documents'])): ?>
                                <div class="pt-4 space-y-2">
                                    <?php foreach ($categoryData['documents'] as $doc): ?>
                                    <div class="flex items-center justify-between py-3 px-4 rounded-xl transition-all group" style="border: 1px solid #e4e8f0;">
                                        <div class="flex items-center gap-3 flex-1 min-w-0">
                                            <div class="w-9 h-9 rounded-lg flex items-center justify-center text-xs font-bold flex-shrink-0" style="font-family: Inter, sans-serif; background: rgba(239, 68, 68, 0.08); color: #ef4444;">
                                                <?= strtoupper(pathinfo($doc['file_name'], PATHINFO_EXTENSION)) ?>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="truncate" style="font-weight: 600; font-size: 0.85rem; color: #0a0f1e; font-family: Inter, sans-serif; line-height: 1.4;"><?= htmlspecialchars($doc['title']) ?></div>
                                                <div style="font-size: 0.72rem; color: #6b7896; margin-top: 2px;"><?= $doc['file_size'] ?></div>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-1 ml-3 flex-shrink-0">
                                            <a href="/urst/<?= $doc['file_path'] ?>" class="download-btn" download style="display: flex; align-items: center; gap: 6px; background: transparent; border: none; color: #0066ff; font-size: 0.8rem; font-weight: 600; font-family: Inter, sans-serif; cursor: pointer; text-decoration: none;">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" x2="12" y1="15" y2="3"></line></svg>
                                                Скачать
                                            </a>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                        <?php elseif (isset($categoryData['documents']) && !empty($categoryData['documents'])): ?>
                            <div class="pt-4 space-y-2">
                                <?php foreach ($categoryData['documents'] as $doc): ?>
                                <div class="flex items-center justify-between py-3 px-4 rounded-xl transition-all group" style="border: 1px solid #e4e8f0;">
                                    <div class="flex items-center gap-3 flex-1 min-w-0">
                                        <div class="w-9 h-9 rounded-lg flex items-center justify-center text-xs font-bold flex-shrink-0" style="font-family: Inter, sans-serif; background: rgba(239, 68, 68, 0.08); color: #ef4444;">
                                            <?= strtoupper(pathinfo($doc['file_name'], PATHINFO_EXTENSION)) ?>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="truncate" style="font-weight: 600; font-size: 0.85rem; color: #0a0f1e; font-family: Inter, sans-serif; line-height: 1.4;"><?= htmlspecialchars($doc['title']) ?></div>
                                            <div style="font-size: 0.72rem; color: #6b7896; margin-top: 2px;"><?= $doc['file_size'] ?></div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 ml-3 flex-shrink-0">
                                        <a href="/urst/<?= $doc['file_path'] ?>" class="download-btn" download style="display: flex; align-items: center; gap: 6px; background: transparent; border: none; color: #0066ff; font-size: 0.8rem; font-weight: 600; font-family: Inter, sans-serif; cursor: pointer; text-decoration: none;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" x2="12" y1="15" y2="3"></line></svg>
                                            Скачать
                                        </a>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
    document.querySelectorAll('.doc-toggle').forEach(button => {
        function updateBlockState(btn, isOpen) {
            const iconContainer = btn.querySelector('.icon-container');
            const toggleIcon = btn.querySelector('.toggle-icon');
            
            if (isOpen) {
                if (iconContainer) {
                    iconContainer.style.background = '#0066ff';
                    const svg = iconContainer.querySelector('svg');
                    if (svg) svg.style.color = '#fff';
                }
                if (toggleIcon) {
                    toggleIcon.innerHTML = '<path d="m18 15-6-6-6 6"></path>';
                }
                btn.style.background = '#f0f7ff';
            } else {
                if (iconContainer) {
                    iconContainer.style.background = '#f7f8fc';
                    const svg = iconContainer.querySelector('svg');
                    if (svg) svg.style.color = '#6b7896';
                }
                if (toggleIcon) {
                    toggleIcon.innerHTML = '<path d="m6 9 6 6 6-6"></path>';
                }
                btn.style.background = '#fff';
            }
        }
        
        const content = button.nextElementSibling;
        updateBlockState(button, false);
        
        button.addEventListener('click', () => {
            const isOpen = content.style.display !== 'none';
            
            if (isOpen) {
                content.style.display = 'none';
                updateBlockState(button, false);
            } else {
                content.style.display = 'block';
                updateBlockState(button, true);
            }
        });
    });
</script>

<style>
    .max-w-7xl { max-width: 80rem; margin: 0 auto; }
    .max-w-4xl { max-width: 56rem; margin: 0 auto; }
    .py-16 { padding-top: 4rem; padding-bottom: 4rem; }
    .bg-white { background: #fff; }
    .rounded-2xl { border-radius: 1rem; }
    .space-y-3 > :not([hidden]) ~ :not([hidden]) { margin-top: 0.75rem; }
    .space-y-2 > :not([hidden]) ~ :not([hidden]) { margin-top: 0.5rem; }
    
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
    
    .download-btn:hover {
        text-decoration: underline !important;
    }
    
    .doc-toggle {
        transition: background 0.2s ease;
        cursor: pointer;
    }
    
    .icon-container {
        transition: background 0.2s ease;
    }
    
    .icon-container svg {
        transition: color 0.2s ease;
    }
    
    .toggle-icon {
        transition: all 0.2s ease;
    }
    
    .subcategory-block {
        transition: margin 0.2s ease;
    }
</style>

<?php require_once 'includes/footer.php'; ?>