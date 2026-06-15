<?php
require_once '../includes/db.php';

// Проверка авторизации и прав администратора
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /urst/login.php');
    exit();
}

// Обработка сохранения настроек
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $site_name = trim($_POST['site_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $work_hours = trim($_POST['work_hours'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $company_description = trim($_POST['company_description'] ?? '');
    $copyright = trim($_POST['copyright'] ?? '');
    
    // Обновляем настройки в БД (таблица settings)
    try {
        // Проверяем существование таблицы settings
        $stmt = $pdo->query("SHOW TABLES LIKE 'settings'");
        if ($stmt->rowCount() == 0) {
            // Создаём таблицу настроек
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `settings` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `site_name` varchar(255) DEFAULT 'АО УРСТ',
                    `phone` varchar(50) DEFAULT '+7 (495) 940-07-03',
                    `email` varchar(100) DEFAULT 'info@ao-urst.ru',
                    `work_hours` varchar(255) DEFAULT 'Пн–Пт, 9:00–18:00',
                    `address` text DEFAULT NULL,
                    `company_description` text DEFAULT NULL,
                    `copyright` varchar(255) DEFAULT '© 2026 АО «УРСТ». Все права защищены.',
                    `logo_path` varchar(500) DEFAULT NULL,
                    `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $pdo->exec("INSERT INTO settings (id) VALUES (1) ON DUPLICATE KEY UPDATE id=1");
        }
        
        // Обработка загрузки логотипа
        $logo_path = null;
        $logo_uploaded = false;
        
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            // Абсолютный путь к папке загрузки
            $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/urst/uploads/settings/';
            
            // Создаём папку, если её нет
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            // Проверяем расширение файла
            $allowedExt = ['png', 'jpg', 'jpeg', 'svg', 'webp'];
            $fileExt = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
            
            if (!in_array($fileExt, $allowedExt)) {
                $error = 'Неподдерживаемый формат файла. Разрешены: PNG, JPG, SVG, WEBP';
            } else {
                // Генерируем уникальное имя файла
                $fileName = 'logo_' . time() . '_' . rand(1000, 9999) . '.' . $fileExt;
                $fullPath = $uploadDir . $fileName;
                
                // Перемещаем загруженный файл
                if (move_uploaded_file($_FILES['logo']['tmp_name'], $fullPath)) {
                    $logo_path = 'uploads/settings/' . $fileName;
                    $logo_uploaded = true;
                } else {
                    $error = 'Ошибка при загрузке логотипа. Проверьте права на папку uploads/settings/';
                }
            }
        }
        
        // Обновляем настройки в зависимости от того, был ли загружен логотип
        if ($logo_uploaded && $logo_path) {
            $stmt = $pdo->prepare("
                UPDATE settings SET 
                    site_name = ?, 
                    phone = ?, 
                    email = ?, 
                    work_hours = ?, 
                    address = ?, 
                    company_description = ?, 
                    copyright = ?,
                    logo_path = ?
                WHERE id = 1
            ");
            $stmt->execute([$site_name, $phone, $email, $work_hours, $address, $company_description, $copyright, $logo_path]);
            
            // Обновляем переменную $settings для текущей страницы
            $settings['logo_path'] = $logo_path;
            $success = 'Настройки успешно сохранены, логотип загружен';
        } else {
            $stmt = $pdo->prepare("
                UPDATE settings SET 
                    site_name = ?, 
                    phone = ?, 
                    email = ?, 
                    work_hours = ?, 
                    address = ?, 
                    company_description = ?, 
                    copyright = ?
                WHERE id = 1
            ");
            $stmt->execute([$site_name, $phone, $email, $work_hours, $address, $company_description, $copyright]);
            
            if (empty($error)) {
                $success = 'Настройки успешно сохранены';
            }
        }
        
        // Обновляем переменную $settings для отображения на текущей странице
        $settings['site_name'] = $site_name;
        $settings['phone'] = $phone;
        $settings['email'] = $email;
        $settings['work_hours'] = $work_hours;
        $settings['address'] = $address;
        $settings['company_description'] = $company_description;
        $settings['copyright'] = $copyright;
        
    } catch (PDOException $e) {
        $error = 'Ошибка при сохранении настроек: ' . $e->getMessage();
    }
}

// Получаем текущие настройки
$stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
$settings = $stmt->fetch();

if (!$settings) {
    $settings = [
        'site_name' => 'АО УРСТ',
        'phone' => '+7 (495) 940-07-03',
        'email' => 'info@ao-urst.ru',
        'work_hours' => 'Пн–Пт, 9:00–18:00',
        'address' => 'г. Москва, ул. Климашкина 22 с 2',
        'company_description' => 'Полный цикл строительства от проектирования до сдачи объекта.',
        'copyright' => '© 2026 АО «УРСТ». Все права защищены.',
        'logo_path' => null
    ];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>АО УРСТ — Настройки сайта</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Golos+Text:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Golos Text', 'Inter', system-ui, sans-serif;
            background: #f7f8fc;
            color: #0a0f1e;
            -webkit-font-smoothing: antialiased;
        }
        
        .admin-header {
            background: #0a0f1e;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #0066ff;
            color: #fff;
            font-family: "Inter", sans-serif;
            font-weight: 600;
            font-size: 0.8125rem;
            letter-spacing: 0.02em;
            padding: 0.6875rem 1.5rem;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
        }
        
        .btn-primary:hover {
            background: #0052cc;
            transform: translateY(-1px);
            box-shadow: 0 6px 22px rgba(0, 102, 255, 0.4);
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
        
        textarea.field {
            resize: vertical;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        
        /* Карточка настроек */
        .settings-card {
            background: white;
            border: 1px solid #e4e8f0;
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 24px; /* Увеличено расстояние между карточками */
            transition: all 0.2s ease;
        }
        
        .settings-card:last-child {
            margin-bottom: 0;
        }
        
        .settings-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }
        
        .card-title {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 0.88rem;
            color: #0a0f1e;
            margin-bottom: 20px;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        
        .max-w-3xl { max-width: 48rem; margin: 0 auto; }
        .max-w-7xl { max-width: 80rem; margin: 0 auto; }
        .px-6 { padding-left: 1.5rem; padding-right: 1.5rem; }
        .px-4 { padding-left: 1rem; padding-right: 1rem; }
        .py-4 { padding-top: 1rem; padding-bottom: 1rem; }
        .py-8 { padding-top: 2rem; padding-bottom: 2rem; }
        .space-y-6 > :not([hidden]) ~ :not([hidden]) { margin-top: 1.5rem; }
        .space-y-5 > :not([hidden]) ~ :not([hidden]) { margin-top: 1.25rem; }
        .space-y-4 > :not([hidden]) ~ :not([hidden]) { margin-top: 1rem; }
        .mb-1\.5 { margin-bottom: 0.375rem; }
        .mb-3 { margin-bottom: 0.75rem; }
        .mb-4 { margin-bottom: 1rem; }
        .flex { display: flex; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .gap-2 { gap: 0.5rem; }
        .gap-3 { gap: 0.75rem; }
        .gap-4 { gap: 1rem; }
        .gap-5 { gap: 1.25rem; }
        .flex-col { flex-direction: column; }
        .flex-shrink-0 { flex-shrink: 0; }
        .rounded-2xl { border-radius: 1rem; }
        .rounded-xl { border-radius: 0.75rem; }
        .bg-white { background: white; }
        .border { border: 1px solid #e4e8f0; }
        .p-6 { padding: 1.5rem; }
        .mt-4 { margin-top: 1rem; }
        .mt-6 { margin-top: 1.5rem; }
        .text-xs { font-size: 0.75rem; line-height: 1rem; }
        .text-sm { font-size: 0.875rem; line-height: 1.25rem; }
        .font-semibold { font-weight: 600; }
        .font-bold { font-weight: 700; }
        .uppercase { text-transform: uppercase; }
        .tracking-wider { letter-spacing: 0.05em; }
        .block { display: block; }
        .text-gray-500 { color: #6b7896; }
        
        @media (min-width: 640px) {
            .sm\:flex-row { flex-direction: row; }
        }
    </style>
</head>
<body>

<div class="admin-header">
    <div class="px-6 py-4">
        <div class="max-w-7xl mx-auto flex items-center gap-4">
            <a href="/urst/admin/index.php" class="p-2 rounded-xl hover:bg-white/10 transition-all" style="color: rgba(255, 255, 255, 0.6);">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m12 19-7-7 7-7"></path>
                    <path d="M19 12H5"></path>
                </svg>
            </a>
            <div>
                <div style="font-family: Inter, sans-serif; font-weight: 800; font-size: 1.1rem; color: #fff; letter-spacing: -0.02em;">Настройки сайта</div>
                <div style="font-size: 0.78rem; color: rgba(255, 255, 255, 0.4); margin-top: 2px;">Хедер, футер и контактные данные</div>
            </div>
        </div>
    </div>
</div>

<div class="max-w-3xl mx-auto px-6 py-8">
    
    <?php if ($success): ?>
        <div class="alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data" id="settingsForm">
        
        <!-- Основное - карточка 1 -->
        <div class="settings-card">
            <div class="card-title">Основное</div>
            <div class="space-y-5">
                <div>
                    <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Наименование сайта</label>
                    <input type="text" name="site_name" class="field" placeholder="АО УРСТ" value="<?= htmlspecialchars($settings['site_name']) ?>">
                </div>
                
                <div>
                    <label class="block text-xs font-semibold mb-3 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Логотип</label>
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-5">
                        <div class="flex-shrink-0 rounded-xl flex items-center justify-center" style="width: 80px; height: 56px; background: #0a0f1e; border-radius: 10px; overflow: hidden; border: 2px solid #e4e8f0;">
                            <?php 
                            $logo_path = $settings['logo_path'] ?? null;
                            $logo_full_path = $logo_path ? $_SERVER['DOCUMENT_ROOT'] . '/urst/' . $logo_path : null;
                            if ($logo_path && file_exists($logo_full_path)): ?>
                                <img src="/urst/<?= htmlspecialchars($logo_path) ?>" alt="Логотип" style="max-height: 40px; max-width: 70px; object-fit: contain;">
                            <?php else: ?>
                                <span style="color: white; font-size: 0.7rem;">Лого</span>
                            <?php endif; ?>
                        </div>
                        <div class="flex flex-col gap-2">
                            <label class="flex items-center gap-2 px-4 py-2 rounded-xl cursor-pointer transition-all" style="background: rgba(0, 102, 255, 0.07); border: 1.5px solid rgba(0, 102, 255, 0.19); color: #0066ff; font-size: 0.82rem; font-family: Inter, sans-serif; font-weight: 600;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="17 8 12 3 7 8"></polyline>
                                    <line x1="12" x2="12" y1="3" y2="15"></line>
                                </svg>
                                <span id="logoButtonText">Загрузить логотип</span>
                                <input type="file" name="logo" id="logoInput" accept="image/png,image/jpeg,image/svg+xml,image/webp" style="display: none;">
                            </label>
                            <p style="font-size: 0.72rem; color: #6b7896;">PNG, JPG, SVG, WEBP · рекомендуется 200×60px</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Контактная строка в шапке - карточка 2 -->
        <div class="settings-card">
            <div class="card-title">Контактная строка в шапке</div>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Номер телефона</label>
                    <input type="text" name="phone" class="field" placeholder="+7 (495) 940-07-03" value="<?= htmlspecialchars($settings['phone']) ?>">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Email</label>
                    <input type="email" name="email" class="field" placeholder="info@ao-urst.ru" value="<?= htmlspecialchars($settings['email']) ?>">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">График работы</label>
                    <input type="text" name="work_hours" class="field" placeholder="Пн–Пт, 9:00–18:00" value="<?= htmlspecialchars($settings['work_hours']) ?>">
                </div>
            </div>
        </div>
        
        <!-- Футер - карточка 3 -->
        <div class="settings-card">
            <div class="card-title">Футер</div>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Адрес</label>
                    <input type="text" name="address" class="field" placeholder="г. Москва, ул. Климашкина 22 с 2" value="<?= htmlspecialchars($settings['address']) ?>">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Описание компании</label>
                    <textarea name="company_description" class="field" rows="2" placeholder="Полный цикл строительства от проектирования до сдачи объекта."><?= htmlspecialchars($settings['company_description']) ?></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5 uppercase tracking-wider" style="color: #6b7896; font-family: Inter, sans-serif;">Строка копирайта</label>
                    <input type="text" name="copyright" class="field" placeholder="© 2026 АО «УРСТ». Все права защищены." value="<?= htmlspecialchars($settings['copyright']) ?>">
                </div>
            </div>
        </div>
        
        <!-- Кнопка сохранения -->
        <div class="mt-6">
            <button type="submit" class="btn-primary w-full justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"></path>
                    <path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7"></path>
                    <path d="M7 3v4a1 1 0 0 0 1 1h7"></path>
                </svg>
                Сохранить изменения
            </button>
        </div>
    </form>
</div>

<script>
    // Отображение имени выбранного файла для логотипа
    const logoInput = document.getElementById('logoInput');
    const logoButtonText = document.getElementById('logoButtonText');
    
    if (logoInput) {
        logoInput.addEventListener('change', function(e) {
            const fileName = e.target.files[0]?.name;
            if (fileName) {
                logoButtonText.innerHTML = fileName;
                logoButtonText.style.color = '#0066ff';
            } else {
                logoButtonText.innerHTML = 'Загрузить логотип';
                logoButtonText.style.color = '#0066ff';
            }
        });
    }
</script>

</body>
</html>