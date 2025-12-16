<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();

$stmt = $conn->prepare("SELECT o.*, r.name as restaurant_name, r.address as restaurant_address
                       FROM orders o
                       LEFT JOIN restaurants r ON o.restaurant_id = r.id
                       WHERE o.user_id = ?
                       ORDER BY o.created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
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

$statusColors = [
    'pending' => 'warning',
    'confirmed' => 'info',
    'preparing' => 'primary',
    'ready' => 'success',
    'delivering' => 'info',
    'completed' => 'success',
    'cancelled' => 'danger'
];

$pageTitle = 'Мои заказы';
include __DIR__ . '/../includes/header.php';
?>

<h1 class="mb-4">Мои заказы</h1>

<?php if (empty($orders)): ?>
    <div class="alert alert-info">
        <h4>У вас пока нет заказов</h4>
        <p>Оформите первый заказ из корзины.</p>
        <a href="/index.php" class="btn btn-primary">Перейти в меню</a>
    </div>
<?php else: ?>
    <?php foreach ($orders as $order): ?>
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0">Заказ №<?php echo $order['id']; ?></h5>
                    <small class="text-muted"><?php echo date('d.m.Y H:i', strtotime($order['created_at'])); ?></small>
                </div>
                <div>
                    <span class="badge bg-<?php echo $statusColors[$order['status']]; ?>">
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
                <table class="table table-sm">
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
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>

