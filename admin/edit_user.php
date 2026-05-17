<?php
require_once '../includes/db.php';
session_start();

// Проверка авторизации и прав администратора
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /urst/login.php');
    exit();
}

$user_id = $_GET['id'] ?? 0;
if (!$user_id) {
    header('Location: /urst/admin/users.php');
    exit();
}

// Получаем данные пользователя
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: /urst/admin/users.php');
    exit();
}

$error = '';
$success = '';

// Обработка сохранения изменений
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    
    // Валидация
    if (empty($fullname)) {
        $error = 'Пожалуйста, укажите ФИО';
    } elseif (empty($email)) {
        $error = 'Пожалуйста, укажите email';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректный email';
    } else {
        // Обновляем данные
        if (!empty($new_password) && strlen($new_password) >= 6) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, password = ? WHERE id = ?");
            $stmt->execute([$fullname, $email, $hashed_password, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
            $stmt->execute([$fullname, $email, $user_id]);
        }
        
        $success = 'Изменения сохранены';
        // Обновляем данные пользователя
        $user['username'] = $fullname;
        $user['email'] = $email;
    }
}

$firstLetter = mb_strtoupper(mb_substr($user['username'], 0, 1));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>АО УРСТ — Редактирование пользователя</title>
    
    <!-- Google Fonts -->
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
        
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(10, 15, 30, 0.6);
            backdrop-filter: blur(4px);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        
        .modal-container {
            background: white;
            border-radius: 16px;
            width: 100%;
            max-width: 28rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            overflow: hidden;
        }
        
        .modal-header-bar {
            height: 4px;
            background: #0066ff;
        }
        
        .modal-body {
            padding: 1.75rem;
        }
        
        .modal-title {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 1rem;
            color: #0a0f1e;
        }
        
        .close-btn {
            padding: 0.375rem;
            border-radius: 9999px;
            background: transparent;
            border: none;
            cursor: pointer;
            transition: background 0.2s;
            color: #6b7896;
        }
        
        .close-btn:hover {
            background: #f7f8fc;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-label {
            display: block;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.375rem;
            color: #6b7896;
            font-family: 'Inter', sans-serif;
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
        
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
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
            width: 100%;
        }
        
        .btn-primary:hover {
            background: #0052cc;
            transform: translateY(-1px);
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            margin-bottom: 1rem;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            margin-bottom: 1rem;
            border: 1px solid #f5c6cb;
        }
        
        .flex {
            display: flex;
        }
        
        .items-center {
            align-items: center;
        }
        
        .justify-between {
            justify-content: space-between;
        }
        
        .mb-4 {
            margin-bottom: 1rem;
        }
        
        .mb-6 {
            margin-bottom: 1.5rem;
        }
        
        .w-full {
            width: 100%;
        }
        
        .space-y-4 > :not([hidden]) ~ :not([hidden]) {
            margin-top: 1rem;
        }
    </style>
</head>
<body>

<div class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header-bar"></div>
        <div class="modal-body">
            <div class="flex items-center justify-between mb-6">
                <h2 class="modal-title">Редактирование пользователя</h2>
                <button class="close-btn" onclick="window.location.href='/urst/admin/users.php'">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
            
            <?php if ($success): ?>
                <div class="alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" class="space-y-4">
                <div class="form-group">
                    <label class="form-label">ФИО *</label>
                    <input type="text" name="fullname" class="field" value="<?= htmlspecialchars($user['username']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="field" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Новый пароль</label>
                    <input type="password" name="new_password" class="field" placeholder="Оставьте пустым, если не меняете">
                </div>
                
                <button type="submit" class="btn-primary">Сохранить изменения</button>
            </form>
        </div>
    </div>
</div>

</body>
</html>