<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
requireManager();

$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $id = $_POST['id'] ?? null;
        $category_id = $_POST['category_id'] ?? null;
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $price = floatval($_POST['price'] ?? 0);
        $is_available = isset($_POST['is_available']) ? 1 : 0;
        
        if ($name && $price > 0) {
            if ($action === 'add') {
                $stmt = $conn->prepare("INSERT INTO menu_items (category_id, name, description, price, is_available) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$category_id, $name, $description, $price, $is_available]);
            } else {
                $stmt = $conn->prepare("UPDATE menu_items SET category_id = ?, name = ?, description = ?, price = ?, is_available = ? WHERE id = ?");
                $stmt->execute([$category_id, $name, $description, $price, $is_available, $id]);
            }
            header('Location: /manager/menu.php');
            exit;
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? null;
        if ($id) {
            $stmt = $conn->prepare("DELETE FROM menu_items WHERE id = ?");
            $stmt->execute([$id]);
            header('Location: /manager/menu.php');
            exit;
        }
    }
}

$categories = $conn->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$menu_items = $conn->query("SELECT m.*, c.name as category_name 
                            FROM menu_items m 
                            LEFT JOIN categories c ON m.category_id = c.id 
                            ORDER BY c.name, m.name")->fetchAll();

$pageTitle = 'Управление меню';
include __DIR__ . '/../includes/header.php';
?>

<h1 class="mb-4">Управление меню</h1>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Добавить/Редактировать позицию</h5>
            </div>
            <div class="card-body">
                <form method="POST" id="menuForm">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="itemId">
                    <div class="mb-3">
                        <label class="form-label">Категория</label>
                        <select class="form-select" name="category_id" id="categoryId">
                            <option value="">Без категории</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Название</label>
                        <input type="text" class="form-control" name="name" id="itemName" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Описание</label>
                        <textarea class="form-control" name="description" id="itemDescription" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Цена (руб.)</label>
                        <input type="number" class="form-control" name="price" id="itemPrice" step="0.01" min="0" required>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" name="is_available" id="itemAvailable" checked>
                        <label class="form-check-label" for="itemAvailable">Доступен</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Сохранить</button>
                    <button type="button" class="btn btn-secondary w-100 mt-2" onclick="resetForm()">Отмена</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Позиции меню</h5>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Название</th>
                            <th>Категория</th>
                            <th>Цена</th>
                            <th>Статус</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($menu_items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td><?php echo htmlspecialchars($item['category_name'] ?? 'Без категории'); ?></td>
                                <td><?php echo number_format($item['price'], 2, '.', ' '); ?> руб.</td>
                                <td>
                                    <?php if ($item['is_available']): ?>
                                        <span class="badge bg-success">Доступен</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Недоступен</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-primary" onclick="editItem(<?php echo htmlspecialchars(json_encode($item)); ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Удалить позицию?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function editItem(item) {
    document.getElementById('formAction').value = 'edit';
    document.getElementById('itemId').value = item.id;
    document.getElementById('categoryId').value = item.category_id || '';
    document.getElementById('itemName').value = item.name;
    document.getElementById('itemDescription').value = item.description || '';
    document.getElementById('itemPrice').value = item.price;
    document.getElementById('itemAvailable').checked = item.is_available == 1;
    document.getElementById('menuForm').scrollIntoView({ behavior: 'smooth' });
}

function resetForm() {
    document.getElementById('menuForm').reset();
    document.getElementById('formAction').value = 'add';
    document.getElementById('itemId').value = '';
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

