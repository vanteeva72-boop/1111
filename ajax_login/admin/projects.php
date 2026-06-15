<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /urst/login.php');
    exit();
}

require_once '../includes/db.php';

// Обработка добавления проекта
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'add') {
        $title = $_POST['title'];
        $category = $_POST['category'];
        $category_name = $_POST['category_name'];
        $year = $_POST['year'];
        $size = $_POST['size'];
        $status = $_POST['status'];
        $description = $_POST['description'];
        $sort_order = $_POST['sort_order'];
        
        // Обработка загрузки изображения
        $image_name = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $filename = $_FILES['image']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $image_name = 'project_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                move_uploaded_file($_FILES['image']['tmp_name'], '../assets/images/' . $image_name);
            }
        }
        
        $stmt = $pdo->prepare("INSERT INTO projects (title, category, category_name, image, year, size, status, description, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $category, $category_name, $image_name, $year, $size, $status, $description, $sort_order]);
        
        header('Location: projects.php?msg=added');
        exit();
    }
    
    if ($_POST['action'] == 'delete') {
        $id = $_POST['id'];
        
        // Получаем имя файла картинки перед удалением
        $stmt = $pdo->prepare("SELECT image FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        $project = $stmt->fetch();
        
        if ($project && $project['image'] && file_exists('../assets/images/' . $project['image'])) {
            unlink('../assets/images/' . $project['image']); // Удаляем файл картинки
        }
        
        $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: projects.php?msg=deleted');
        exit();
    }
}

// Получаем все проекты
$projects = $pdo->query("SELECT * FROM projects ORDER BY sort_order ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление проектами - Админ-панель</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 font-['Inter']">
    <div class="flex">
        <!-- Боковое меню -->
        <aside class="w-64 bg-gray-900 text-white min-h-screen p-6">
            <div class="text-2xl font-bold mb-8">Админ-панель</div>
            <nav class="space-y-2">
                <a href="/urst/admin/" class="block py-2 px-4 rounded hover:bg-gray-800">Главная</a>
                <a href="/urst/admin/projects.php" class="block py-2 px-4 rounded bg-blue-600">Проекты</a>
                <a href="/urst/admin/news.php" class="block py-2 px-4 rounded hover:bg-gray-800">Новости</a>
                <a href="/urst/admin/users.php" class="block py-2 px-4 rounded hover:bg-gray-800">Пользователи</a>
            </nav>
            <div class="absolute bottom-6">
                <a href="/urst/logout.php" class="block py-2 px-4 rounded hover:bg-gray-800">Выйти</a>
            </div>
        </aside>
        
        <!-- Основной контент -->
        <main class="flex-1 p-8">
            <h1 class="text-3xl font-bold mb-6">Управление проектами</h1>
            
            <?php if (isset($_GET['msg'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?= $_GET['msg'] == 'added' ? 'Проект успешно добавлен!' : 'Проект удалён!' ?>
                </div>
            <?php endif; ?>
            
            <!-- Форма добавления проекта -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                <h2 class="text-xl font-semibold mb-4">Добавить новый проект</h2>
                <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <input type="hidden" name="action" value="add">
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Название проекта *</label>
                        <input type="text" name="title" required class="w-full border rounded-lg px-3 py-2">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Категория (код) *</label>
                        <select name="category" required class="w-full border rounded-lg px-3 py-2">
                            <option value="pgs">ПГС</option>
                            <option value="metro">Метро и тоннели</option>
                            <option value="road">Дорожное строительство</option>
                            <option value="infrastructure">Инженерная инфраструктура</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Категория (название) *</label>
                        <input type="text" name="category_name" required class="w-full border rounded-lg px-3 py-2" placeholder="ПГС, Метро и тоннели и т.д.">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Изображение *</label>
                        <input type="file" name="image" accept="image/*" required class="w-full border rounded-lg px-3 py-2">
                        <p class="text-xs text-gray-500 mt-1">Поддерживаемые форматы: JPG, PNG, WEBP</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Год *</label>
                        <input type="text" name="year" required class="w-full border rounded-lg px-3 py-2" placeholder="2018, 2026 и т.д.">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Размер/площадь *</label>
                        <input type="text" name="size" required class="w-full border rounded-lg px-3 py-2" placeholder="83 850 м², 6.4 км">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Статус *</label>
                        <select name="status" required class="w-full border rounded-lg px-3 py-2">
                            <option value="completed">Сдан</option>
                            <option value="in_progress">В процессе</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Порядок сортировки</label>
                        <input type="number" name="sort_order" value="0" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium mb-1">Описание</label>
                        <textarea name="description" rows="3" class="w-full border rounded-lg px-3 py-2"></textarea>
                    </div>
                    
                    <div class="md:col-span-2">
                        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">Добавить проект</button>
                    </div>
                </form>
            </div>
            
            <!-- Список проектов -->
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left">ID</th>
                            <th class="px-4 py-3 text-left">Изображение</th>
                            <th class="px-4 py-3 text-left">Название</th>
                            <th class="px-4 py-3 text-left">Категория</th>
                            <th class="px-4 py-3 text-left">Год</th>
                            <th class="px-4 py-3 text-left">Статус</th>
                            <th class="px-4 py-3 text-left">Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projects as $project): ?>
                        <tr class="border-t">
                            <td class="px-4 py-3"><?= $project['id'] ?></td>
                            <td class="px-4 py-3">
                                <?php if ($project['image'] && file_exists('../assets/images/' . $project['image'])): ?>
                                    <img src="/urst/assets/images/<?= $project['image'] ?>" alt="<?= htmlspecialchars($project['title']) ?>" class="w-12 h-12 object-cover rounded">
                                <?php else: ?>
                                    <div class="w-12 h-12 bg-gray-200 rounded flex items-center justify-center text-gray-400 text-xs">нет</div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3"><?= htmlspecialchars($project['title']) ?></td>
                            <td class="px-4 py-3"><?= htmlspecialchars($project['category_name']) ?></td>
                            <td class="px-4 py-3"><?= htmlspecialchars($project['year']) ?></td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-1 rounded text-xs <?= $project['status'] == 'completed' ? 'bg-green-100 text-green-700' : 'bg-blue-100 text-blue-700' ?>">
                                    <?= $project['status'] == 'completed' ? 'Сдан' : 'В процессе' ?>
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Удалить проект?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $project['id'] ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-800">Удалить</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>