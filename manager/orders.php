<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
requireManager();

$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'] ?? null;
    $status = $_POST['status'] ?? '';
    
    if ($order_id && $status) {
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$status, $order_id]);
        header('Location: /manager/orders.php');
        exit;
    }
}

$filter = $_GET['filter'] ?? 'active';
if ($filter === 'active') {
    $stmt = $conn->prepare("SELECT o.*, u.username, r.name as restaurant_name, r.address as restaurant_address
                           FROM orders o
                           JOIN users u ON o.user_id = u.id
                           LEFT JOIN restaurants r ON o.restaurant_id = r.id
                           WHERE o.status NOT IN ('completed', 'cancelled')
                           ORDER BY o.created_at DESC");
} else {
    $stmt = $conn->prepare("SELECT o.*, u.username, r.name as restaurant_name, r.address as restaurant_address
                           FROM orders o
                           JOIN users u ON o.user_id = u.id
                           LEFT JOIN restaurants r ON o.restaurant_id = r.id
                           ORDER BY o.created_at DESC");
}
$stmt->execute();
$orders = $stmt->fetchAll();

foreach ($orders as &$order) {
    $stmt = $conn->prepare("SELECT oi.*, m.name, m.price
                           FROM order_items oi
                           JOIN menu_items m ON oi.menu_item_id = m.id
                           WHERE oi.order_id = ?");
    $stmt->execute([$order['id']]);
    $order['items'] = $stmt->fetchAll();
}
unset($order);

$statusLabels = [
    'pending' => 'Ожидает подтверждения',
    'confirmed' => 'Подтвержден',
    'preparing' => 'Готовится',
    'ready' => 'Готов',
    'delivering' => 'Доставляется',
    'completed' => 'Завершен',
    'cancelled' => 'Отменен'
];

$statusOptions = [
    'pending' => ['confirmed', 'cancelled'],
    'confirmed' => ['preparing', 'cancelled'],
    'preparing' => ['ready', 'cancelled'],
    'ready' => ['delivering', 'cancelled'],
    'delivering' => ['completed', 'cancelled'],
    'completed' => [],
    'cancelled' => []
];

$pageTitle = 'Управление заказами';
include __DIR__ . '/../includes/header.php';
?>

<h1 class="mb-4">Управление заказами</h1>

<div class="mb-3">
    <div class="btn-group" role="group">
        <a href="/manager/orders.php?filter=active" 
           class="btn btn-outline-primary <?php echo $filter === 'active' ? 'active' : ''; ?>">
            Активные заказы
        </a>
        <a href="/manager/orders.php?filter=all" 
           class="btn btn-outline-primary <?php echo $filter === 'all' ? 'active' : ''; ?>">
            Все заказы
        </a>
    </div>
</div>

<?php if (empty($orders)): ?>
    <div class="alert alert-info">
        <h4>Заказов нет</h4>
    </div>
<?php else: ?>
    <?php foreach ($orders as $order): ?>
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0">Заказ №<?php echo $order['id']; ?></h5>
                    <small class="text-muted">
                        Пользователь: <?php echo htmlspecialchars($order['username']); ?> | 
                        <?php echo date('d.m.Y H:i', strtotime($order['created_at'])); ?>
                    </small>
                </div>
                <div>
                    <span class="badge bg-<?php 
                        echo $order['status'] === 'completed' ? 'success' : 
                            ($order['status'] === 'cancelled' ? 'danger' : 
                            ($order['status'] === 'pending' ? 'warning' : 'info')); 
                    ?>">
                        <?php echo $statusLabels[$order['status']]; ?>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Тип заказа:</strong> 
                        <?php echo $order['order_type'] === 'delivery' ? 'Доставка' : 'Самовывоз'; ?>
                    </div>
                    <div class="col-md-6">
                        <strong>Сумма:</strong> 
                        <span class="text-primary"><?php echo number_format($order['total_price'], 2, '.', ' '); ?> руб.</span>
                    </div>
                </div>
                <?php if ($order['order_type'] === 'pickup' && $order['restaurant_name']): ?>
                    <div class="mb-2">
                        <strong>Ресторан:</strong> <?php echo htmlspecialchars($order['restaurant_name']); ?><br>
                        <small class="text-muted"><?php echo htmlspecialchars($order['restaurant_address']); ?></small>
                    </div>
                <?php elseif ($order['order_type'] === 'delivery' && $order['delivery_address']): ?>
                    <div class="mb-2">
                        <strong>Адрес доставки:</strong> <?php echo htmlspecialchars($order['delivery_address']); ?>
                    </div>
                <?php endif; ?>
                <hr>
                <h6>Состав заказа:</h6>
                <table class="table table-sm mb-3">
                    <thead>
                        <tr>
                            <th>Товар</th>
                            <th>Количество</th>
                            <th>Цена</th>
                            <th>Сумма</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order['items'] as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td><?php echo number_format($item['price'], 2, '.', ' '); ?> руб.</td>
                                <td><?php echo number_format($item['price'] * $item['quantity'], 2, '.', ' '); ?> руб.</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (!empty($statusOptions[$order['status']])): ?>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                        <div class="input-group" style="max-width: 300px;">
                            <select class="form-select" name="status" required>
                                <option value="">Изменить статус...</option>
                                <?php foreach ($statusOptions[$order['status']] as $nextStatus): ?>
                                    <option value="<?php echo $nextStatus; ?>"><?php echo $statusLabels[$nextStatus]; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" name="update_status" class="btn btn-primary">Обновить</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>

