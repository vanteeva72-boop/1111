<?php
require_once '../includes/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /urst/login.php');
    exit();
}

$uploadDir = '../uploads/documents/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Основные категории
$categories = [
    'Подрядным организациям',
    'Прайс-лист на услуги техники с экипажем и оборудования',
    'Сертификат соответствия ИСМ',
    'Положение об обработке и защите персональных данных работников',
    'Охрана труда'
];

// Подкатегории для "Охрана труда"
$subcategories = [
    'СОУТ - Специальная Оценка Условий Труда',
    'Политики АО "Мосинжпроект" применяемые в АО "УРСТ"',
    'Охрана окружающей среды / Экологические аспекты'
];

// Обработка добавления документа
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_document') {
        if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
            $fileExt = strtolower(pathinfo($_FILES['document_file']['name'], PATHINFO_EXTENSION));
            $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
            if (in_array($fileExt, $allowed)) {
                $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', $_FILES['document_file']['name']);
                $filePath = $uploadDir . $fileName;
                $fileSize = round($_FILES['document_file']['size'] / 1024 / 1024, 1) . ' МБ';
                
                if (move_uploaded_file($_FILES['document_file']['tmp_name'], $filePath)) {
                    $subcategory = ($_POST['category'] === 'Охрана труда' && !empty($_POST['subcategory'])) ? $_POST['subcategory'] : null;
                    $stmt = $pdo->prepare("INSERT INTO documents (title, category, subcategory, file_name, file_path, file_size, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $_POST['title'],
                        $_POST['category'],
                        $subcategory,
                        $_FILES['document_file']['name'],
                        'uploads/documents/' . $fileName,
                        $fileSize,
                        $_POST['sort_order']
                    ]);
                }
            }
        }
        header('Location: documents.php');
        exit();
    }
    
    elseif ($_POST['action'] === 'edit_document') {
        $stmt = $pdo->prepare("SELECT file_path FROM documents WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $oldFile = $stmt->fetchColumn();
        
        $subcategory = ($_POST['category'] === 'Охрана труда' && !empty($_POST['subcategory'])) ? $_POST['subcategory'] : null;
        
        if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
            if ($oldFile && file_exists('../' . $oldFile)) {
                unlink('../' . $oldFile);
            }
            
            $fileExt = strtolower(pathinfo($_FILES['document_file']['name'], PATHINFO_EXTENSION));
            $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
            if (in_array($fileExt, $allowed)) {
                $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', $_FILES['document_file']['name']);
                $filePath = $uploadDir . $fileName;
                $fileSize = round($_FILES['document_file']['size'] / 1024 / 1024, 1) . ' МБ';
                
                if (move_uploaded_file($_FILES['document_file']['tmp_name'], $filePath)) {
                    $stmt = $pdo->prepare("UPDATE documents SET title = ?, category = ?, subcategory = ?, file_name = ?, file_path = ?, file_size = ?, sort_order = ? WHERE id = ?");
                    $stmt->execute([
                        $_POST['title'],
                        $_POST['category'],
                        $subcategory,
                        $_FILES['document_file']['name'],
                        'uploads/documents/' . $fileName,
                        $fileSize,
                        $_POST['sort_order'],
                        $_POST['id']
                    ]);
                }
            }
        } else {
            $stmt = $pdo->prepare("UPDATE documents SET title = ?, category = ?, subcategory = ?, sort_order = ? WHERE id = ?");
            $stmt->execute([$_POST['title'], $_POST['category'], $subcategory, $_POST['sort_order'], $_POST['id']]);
        }
        header('Location: documents.php');
        exit();
    }
    
    elseif ($_POST['action'] === 'delete_document') {
        $stmt = $pdo->prepare("SELECT file_path FROM documents WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $filePath = $stmt->fetchColumn();
        if ($filePath && file_exists('../' . $filePath)) {
            unlink('../' . $filePath);
        }
        $stmt = $pdo->prepare("DELETE FROM documents WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        header('Location: documents.php');
        exit();
    }
}

// Получаем все документы
$documents = $pdo->query("SELECT * FROM documents ORDER BY FIELD(category, 'Подрядным организациям', 'Прайс-лист на услуги техники с экипажем и оборудования', 'Сертификат соответствия ИСМ', 'Положение об обработке и защите персональных данных работников', 'Охрана труда'), sort_order ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление документами - Админка</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f0f2f5; font-family: 'Inter', sans-serif; }
        .sidebar { background: #0a0f1e; min-height: 100vh; color: white; }
        .sidebar a { color: rgba(255,255,255,0.7); text-decoration: none; padding: 10px 15px; display: block; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: #0066ff; color: white; }
        .content { padding: 20px; }
        .card { border-radius: 12px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .badge-subcat { background: #e9ecef; color: #495057; font-size: 0.7rem; }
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
                <a href="tenders.php"><i class="fas fa-gavel me-2"></i> Тендеры</a>
                <a href="documents.php" class="active"><i class="fas fa-folder me-2"></i> Документация</a>
                <a href="users.php"><i class="fas fa-users me-2"></i> Пользователи</a>
                <a href="content.php"><i class="fas fa-news me-2"></i> Контент</a>
                <a href="../logout.php" class="mt-3"><i class="fas fa-sign-out-alt me-2"></i> Выйти</a>
            </nav>
        </div>

        <div class="col-md-9 col-lg-10 content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Управление документами</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#documentModal" onclick="clearDocumentForm()">
                    <i class="fas fa-plus"></i> Добавить документ
                </button>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Категория</th>
                                    <th>Подкатегория</th>
                                    <th>Название</th>
                                    <th>Файл</th>
                                    <th>Размер</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($documents as $doc): ?>
                                <tr>
                                    <td><?= $doc['id'] ?></td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($doc['category']) ?></span></td>
                                    <td>
                                        <?php if ($doc['subcategory']): ?>
                                            <span class="badge-subcat badge"><?= htmlspecialchars($doc['subcategory']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($doc['title']) ?></td>
                                    <td>
                                        <a href="/urst/<?= $doc['file_path'] ?>" class="btn btn-sm btn-outline-success" download>
                                            <i class="fas fa-download"></i>
                                        </a>
                                    </td>
                                    <td><?= $doc['file_size'] ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="editDocument(<?= htmlspecialchars(json_encode($doc)) ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteDocument(<?= $doc['id'] ?>, '<?= htmlspecialchars($doc['title']) ?>')">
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

<!-- Модальное окно для документа -->
<div class="modal fade" id="documentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="documentModalTitle">Добавить документ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="docAction" value="add_document">
                    <input type="hidden" name="id" id="docId">
                    
                    <div class="mb-3">
                        <label class="form-label">Категория</label>
                        <select name="category" id="docCategory" class="form-select" required onchange="toggleSubcategory()">
                            <option value="">Выберите категорию</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3" id="subcategoryBlock" style="display: none;">
                        <label class="form-label">Подкатегория (для Охраны труда)</label>
                        <select name="subcategory" id="docSubcategory" class="form-select">
                            <option value="">-- Выберите подкатегорию --</option>
                            <?php foreach ($subcategories as $sub): ?>
                                <option value="<?= htmlspecialchars($sub) ?>"><?= htmlspecialchars($sub) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Название документа</label>
                        <input type="text" name="title" id="docTitle" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Файл (PDF, DOC, DOCX, XLS, XLSX)</label>
                        <input type="file" name="document_file" id="docFile" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx">
                        <div class="form-text" id="docFileInfo"></div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Порядок сортировки (меньше = выше)</label>
                        <input type="number" name="sort_order" id="docSortOrder" class="form-control" value="0">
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
    <input type="hidden" name="action" value="delete_document">
    <input type="hidden" name="id" id="deleteId">
</form>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleSubcategory() {
        const category = document.getElementById('docCategory').value;
        const subcategoryBlock = document.getElementById('subcategoryBlock');
        if (category === 'Охрана труда') {
            subcategoryBlock.style.display = 'block';
        } else {
            subcategoryBlock.style.display = 'none';
            document.getElementById('docSubcategory').value = '';
        }
    }
    
    function clearDocumentForm() {
        document.getElementById('documentModalTitle').innerText = 'Добавить документ';
        document.getElementById('docAction').value = 'add_document';
        document.getElementById('docId').value = '';
        document.getElementById('docCategory').value = '';
        document.getElementById('docSubcategory').value = '';
        document.getElementById('docTitle').value = '';
        document.getElementById('docSortOrder').value = '0';
        document.getElementById('docFile').value = '';
        document.getElementById('docFileInfo').innerHTML = '';
        document.getElementById('subcategoryBlock').style.display = 'none';
    }
    
    function editDocument(doc) {
        document.getElementById('documentModalTitle').innerText = 'Редактировать документ';
        document.getElementById('docAction').value = 'edit_document';
        document.getElementById('docId').value = doc.id;
        document.getElementById('docCategory').value = doc.category;
        document.getElementById('docTitle').value = doc.title;
        document.getElementById('docSortOrder').value = doc.sort_order;
        document.getElementById('docFileInfo').innerHTML = '<i class="fas fa-paperclip"></i> Текущий файл: ' + doc.file_name;
        
        if (doc.category === 'Охрана труда' && doc.subcategory) {
            document.getElementById('subcategoryBlock').style.display = 'block';
            document.getElementById('docSubcategory').value = doc.subcategory;
        } else {
            document.getElementById('subcategoryBlock').style.display = 'none';
            document.getElementById('docSubcategory').value = '';
        }
        
        new bootstrap.Modal(document.getElementById('documentModal')).show();
    }
    
    function deleteDocument(id, title) {
        if (confirm(`Удалить документ "${title}"?`)) {
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteForm').submit();
        }
    }
</script>
</body>
</html>