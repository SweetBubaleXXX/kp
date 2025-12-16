<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();

$stmt = $conn->prepare("SELECT c.*, m.name, m.price, m.image, m.description 
                       FROM cart c 
                       JOIN menu_items m ON c.menu_item_id = m.id 
                       WHERE c.user_id = ? AND m.is_available = 1
                       ORDER BY c.created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll();

$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

$restaurants = $conn->query("SELECT * FROM restaurants WHERE is_active = 1 ORDER BY name")->fetchAll();

$pageTitle = 'Корзина';
include __DIR__ . '/../includes/header.php';
?>

<h1 class="mb-4">Корзина</h1>

<?php if (empty($cart_items)): ?>
    <div class="alert alert-info">
        <h4>Корзина пуста</h4>
        <p>Добавьте товары из меню, чтобы сделать заказ.</p>
        <a href="/index.php" class="btn btn-primary">Перейти в меню</a>
    </div>
<?php else: ?>
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Товары в корзине</h5>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Товар</th>
                                <th>Цена</th>
                                <th>Количество</th>
                                <th>Сумма</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart_items as $item): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                        <?php if ($item['description']): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($item['description']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo number_format($item['price'], 2, '.', ' '); ?> руб.</td>
                                    <td>
                                        <div class="input-group" style="width: 120px;">
                                            <button class="btn btn-sm btn-outline-secondary" onclick="updateQuantity(<?php echo $item['menu_item_id']; ?>, <?php echo $item['quantity'] - 1; ?>)">-</button>
                                            <input type="number" class="form-control form-control-sm text-center" value="<?php echo $item['quantity']; ?>" min="1" id="qty-<?php echo $item['menu_item_id']; ?>" readonly>
                                            <button class="btn btn-sm btn-outline-secondary" onclick="updateQuantity(<?php echo $item['menu_item_id']; ?>, <?php echo $item['quantity'] + 1; ?>)">+</button>
                                        </div>
                                    </td>
                                    <td><strong><?php echo number_format($item['price'] * $item['quantity'], 2, '.', ' '); ?> руб.</strong></td>
                                    <td>
                                        <button class="btn btn-sm btn-danger" onclick="removeItem(<?php echo $item['menu_item_id']; ?>)">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Оформление заказа</h5>
                    <div class="mb-3">
                        <label class="form-label">Тип заказа</label>
                        <select class="form-select" id="orderType" onchange="toggleDeliveryAddress()">
                            <option value="pickup">Самовывоз</option>
                            <option value="delivery">Доставка</option>
                        </select>
                    </div>
                    <div class="mb-3" id="restaurantSelect">
                        <label class="form-label">Ресторан для самовывоза</label>
                        <select class="form-select" id="restaurantId">
                            <?php foreach ($restaurants as $restaurant): ?>
                                <option value="<?php echo $restaurant['id']; ?>">
                                    <?php echo htmlspecialchars($restaurant['name']); ?> - <?php echo htmlspecialchars($restaurant['address']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3" id="deliveryAddress" style="display: none;">
                        <label class="form-label">Адрес доставки</label>
                        <textarea class="form-control" id="address" rows="3" placeholder="Введите адрес доставки"></textarea>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-3">
                        <strong>Итого:</strong>
                        <strong class="text-primary" id="totalPrice"><?php echo number_format($total, 2, '.', ' '); ?> руб.</strong>
                    </div>
                    <button class="btn btn-primary w-100" onclick="placeOrder()">Оформить заказ</button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
function toggleDeliveryAddress() {
    const orderType = document.getElementById('orderType').value;
    const restaurantSelect = document.getElementById('restaurantSelect');
    const deliveryAddress = document.getElementById('deliveryAddress');
    
    if (orderType === 'delivery') {
        restaurantSelect.style.display = 'none';
        deliveryAddress.style.display = 'block';
    } else {
        restaurantSelect.style.display = 'block';
        deliveryAddress.style.display = 'none';
    }
}

function updateQuantity(itemId, newQuantity) {
    if (newQuantity < 1) {
        removeItem(itemId);
        return;
    }
    
    fetch('/api/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ action: 'update', item_id: itemId, quantity: newQuantity })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Ошибка: ' + (data.message || 'Не удалось обновить количество'));
        }
    });
}

function removeItem(itemId) {
    if (confirm('Удалить товар из корзины?')) {
        fetch('/api/cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ action: 'remove', item_id: itemId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Ошибка: ' + (data.message || 'Не удалось удалить товар'));
            }
        });
    }
}

function placeOrder() {
    const orderType = document.getElementById('orderType').value;
    const restaurantId = orderType === 'pickup' ? document.getElementById('restaurantId').value : null;
    const address = orderType === 'delivery' ? document.getElementById('address').value : null;
    
    if (orderType === 'delivery' && !address) {
        alert('Введите адрес доставки');
        return;
    }
    
    fetch('/api/order.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            order_type: orderType,
            restaurant_id: restaurantId,
            delivery_address: address
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Заказ успешно оформлен!');
            window.location.href = '/user/orders.php';
        } else {
            alert('Ошибка: ' + (data.message || 'Не удалось оформить заказ'));
        }
    });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

