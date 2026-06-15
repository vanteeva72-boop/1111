<?php
require_once '../includes/db.php';
session_start();

// Проверка прав администратора
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /urst/login.php');
    exit();
}

// Создаём папку для загрузок, если её нет
$uploadDir = '../uploads/tenders/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Обработка добавления тендера
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $stmt = $pdo->prepare("INSERT INTO tenders (title, description, type, status, start_date, amount) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['title'],
            $_POST['description'],
            $_POST['type'],
            $_POST['status'],
            $_POST['start_date'],
            $_POST['amount']
        ]);
        $tenderId = $pdo->lastInsertId();
        
        // Обработка загруженного файла
        if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
            $fileExt = pathinfo($_FILES['document_file']['name'], PATHINFO_EXTENSION);
            $fileName = 'tender_' . $tenderId . '_' . time() . '.' . $fileExt;
            $filePath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['document_file']['tmp_name'], $filePath)) {
                $stmt = $pdo->prepare("UPDATE tenders SET file_path = ? WHERE id = ?");
                $stmt->execute(['uploads/tenders/' . $fileName, $tenderId]);
            }
        }
        
        header('Location: tenders.php');
        exit();
    }
    
    elseif ($_POST['action'] === 'edit') {
        // Получаем старый файл
        $stmt = $pdo->prepare("SELECT file_path FROM tenders WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $oldFile = $stmt->fetchColumn();
        
        $stmt = $pdo->prepare("UPDATE tenders SET title = ?, description = ?, type = ?, status = ?, start_date = ?, amount = ? WHERE id = ?");
        $stmt->execute([
            $_POST['title'],
            $_POST['description'],
            $_POST['type'],
            $_POST['status'],
            $_POST['start_date'],
            $_POST['amount'],
            $_POST['id']
        ]);
        
        // Обработка нового файла
        if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
            // Удаляем старый файл
            if ($oldFile && file_exists('../' . $oldFile)) {
                unlink('../' . $oldFile);
            }
            
            $fileExt = pathinfo($_FILES['document_file']['name'], PATHINFO_EXTENSION);
            $fileName = 'tender_' . $_POST['id'] . '_' . time() . '.' . $fileExt;
            $filePath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['document_file']['tmp_name'], $filePath)) {
                $stmt = $pdo->prepare("UPDATE tenders SET file_path = ? WHERE id = ?");
                $stmt->execute(['uploads/tenders/' . $fileName, $_POST['id']]);
            }
        }
        
        header('Location: tenders.php');
        exit();
    }
    
    elseif ($_POST['action'] === 'delete') {
        // Удаляем файл из папки
        $stmt = $pdo->prepare("SELECT file_path FROM tenders WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $filePath = $stmt->fetchColumn();
        if ($filePath && file_exists('../' . $filePath)) {
            unlink('../' . $filePath);
        }
        
        $stmt = $pdo->prepare("DELETE FROM tenders WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        
        header('Location: tenders.php');
        exit();
    }
}

// Получаем список тендеров
$tenders = $pdo->query("SELECT * FROM tenders ORDER BY start_date DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление тендерами - Админка</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f0f2f5; font-family: 'Inter', sans-serif; }
        .sidebar { background: #0a0f1e; min-height: 100vh; color: white; }
        .sidebar a { color: rgba(255,255,255,0.7); text-decoration: none; padding: 10px 15px; display: block; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: #0066ff; color: white; }
        .content { padding: 20px; }
        .card { border-radius: 12px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .file-info { font-size: 0.75rem; color: #6c757d; margin-top: 5px; }
        .has-file { background: #d4edda; border-radius: 5px; padding: 2px 8px; font-size: 0.7rem; display: inline-block; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 p-0 sidebar">
            <div class="p-4">
                <h4 class="text-white">Админ-панель</h4>
                <div class="small text-white-50">АО УРСТ</div>
            </div>
            <nav>
                <a href="index.php"><i class="fas fa-tachometer-alt me-2"></i> Главная</a>
                <a href="tenders.php" class="active"><i class="fas fa-gavel me-2"></i> Тендеры</a>
                <a href="users.php"><i class="fas fa-users me-2"></i> Пользователи</a>
                <a href="content.php"><i class="fas fa-news me-2"></i> Контент</a>
                <a href="../logout.php" class="mt-3"><i class="fas fa-sign-out-alt me-2"></i> Выйти</a>
            </nav>
        </div>

        <div class="col-md-9 col-lg-10 content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Управление тендерами</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tenderModal" onclick="clearForm()">
                    <i class="fas fa-plus"></i> Добавить тендер
                </button>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Название</th>
                                    <th>Тип</th>
                                    <th>Статус</th>
                                    <th>Дата</th>
                                    <th>Сумма</th>
                                    <th>Документ</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tenders as $tender): ?>
                                <tr>
                                    <td><?= $tender['id'] ?></td>
                                    <td><?= htmlspecialchars($tender['title']) ?></td>
                                    <td><span class="badge bg-info"><?= htmlspecialchars($tender['type']) ?></span></td>
                                    <td>
                                        <span class="badge <?= $tender['status'] == 'active' ? 'bg-success' : 'bg-secondary' ?>">
                                            <?= $tender['status'] == 'active' ? 'Активный' : 'Завершён' ?>
                                        </span>
                                    </td>
                                    <td><?= date('d.m.Y', strtotime($tender['start_date'])) ?></td>
                                    <td><?= number_format($tender['amount'], 0, '', ' ') ?> ₽</td>
                                    <td>
                                        <?php if (!empty($tender['file_path'])): ?>
                                            <span class="has-file"><i class="fas fa-check-circle text-success"></i> Файл загружен</span>
                                        <?php else: ?>
                                            <span class="text-muted">Нет файла</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="editTender(<?= htmlspecialchars(json_encode($tender)) ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteTender(<?= $tender['id'] ?>, '<?= htmlspecialchars($tender['title']) ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Модальное окно для добавления/редактирования -->
<div class="modal fade" id="tenderModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Добавить тендер</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="tenderId">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Название тендера</label>
                            <input type="text" name="title" id="title" class="form-control" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Тип тендера</label>
                            <select name="type" id="type" class="form-select" required>
                                <option value="Открытый конкурс">Открытый конкурс</option>
                                <option value="Запрос котировок">Запрос котировок</option>
                                <option value="Запрос предложений">Запрос предложений</option>
                                <option value="Электронный аукцион">Электронный аукцион</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Описание</label>
                        <textarea name="description" id="description" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Статус</label>
                            <select name="status" id="status" class="form-select" required>
                                <option value="active">Активный</option>
                                <option value="completed">Завершён</option>
                            </select>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Дата начала</label>
                            <input type="date" name="start_date" id="start_date" class="form-control" required>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Сумма (₽)</label>
                            <input type="number" name="amount" id="amount" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Документ тендера (PDF, DOC, DOCX, ZIP)</label>
                        <input type="file" name="document_file" id="document_file" class="form-control" accept=".pdf,.doc,.docx,.zip,.rar">
                        <div class="file-info" id="fileInfo"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Форма для удаления -->
<form method="POST" id="deleteForm" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId">
</form>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function editTender(tender) {
        document.getElementById('modalTitle').innerText = 'Редактировать тендер';
        document.getElementById('formAction').value = 'edit';
        document.getElementById('tenderId').value = tender.id;
        document.getElementById('title').value = tender.title;
        document.getElementById('description').value = tender.description || '';
        document.getElementById('type').value = tender.type;
        document.getElementById('status').value = tender.status;
        document.getElementById('start_date').value = tender.start_date;
        document.getElementById('amount').value = tender.amount;
        
        const fileInfo = document.getElementById('fileInfo');
        if (tender.file_path) {
            fileInfo.innerHTML = '<i class="fas fa-paperclip"></i> Текущий файл: <a href="/urst/' + tender.file_path + '" target="_blank">Скачать</a>';
        } else {
            fileInfo.innerHTML = '';
        }
        
        new bootstrap.Modal(document.getElementById('tenderModal')).show();
    }
    
    function clearForm() {
        document.getElementById('modalTitle').innerText = 'Добавить тендер';
        document.getElementById('formAction').value = 'add';
        document.getElementById('tenderId').value = '';
        document.getElementById('title').value = '';
        document.getElementById('description').value = '';
        document.getElementById('type').value = 'Открытый конкурс';
        document.getElementById('status').value = 'active';
        document.getElementById('start_date').value = '';
        document.getElementById('amount').value = '';
        document.getElementById('fileInfo').innerHTML = '';
        document.getElementById('document_file').value = '';
    }
    
    function deleteTender(id, title) {
        if (confirm(`Вы уверены, что хотите удалить тендер "${title}"?`)) {
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteForm').submit();
        }
    }
</script>
</body>
</html>