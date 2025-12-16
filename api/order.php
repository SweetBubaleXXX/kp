<?php
require_once __DIR__ . '/../config/encoding.php';
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация'], JSON_UNESCAPED_UNICODE);
    exit;
}

$db = new Database();
$conn = $db->getConnection();
$data = json_decode(file_get_contents('php://input'), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_type = $data['order_type'] ?? 'pickup';
    $restaurant_id = $data['restaurant_id'] ?? null;
    $delivery_address = $data['delivery_address'] ?? null;
    
    $stmt = $conn->prepare("SELECT c.*, m.price, m.is_available 
                           FROM cart c 
                           JOIN menu_items m ON c.menu_item_id = m.id 
                           WHERE c.user_id = ? AND m.is_available = 1");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_items = $stmt->fetchAll();
    
    if (empty($cart_items)) {
        echo json_encode(['success' => false, 'message' => 'Корзина пуста'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    if ($order_type === 'delivery' && !$delivery_address) {
        echo json_encode(['success' => false, 'message' => 'Укажите адрес доставки'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    if ($order_type === 'pickup' && !$restaurant_id) {
        echo json_encode(['success' => false, 'message' => 'Выберите ресторан для самовывоза'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    $total = 0;
    foreach ($cart_items as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    
    try {
        $conn->beginTransaction();
        
        $stmt = $conn->prepare("INSERT INTO orders (user_id, restaurant_id, order_type, delivery_address, total_price) 
                               VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $restaurant_id, $order_type, $delivery_address, $total]);
        $order_id = $conn->lastInsertId();
        
        $stmt = $conn->prepare("INSERT INTO order_items (order_id, menu_item_id, quantity, price) 
                               VALUES (?, ?, ?, ?)");
        foreach ($cart_items as $item) {
            $stmt->execute([$order_id, $item['menu_item_id'], $item['quantity'], $item['price']]);
        }
        
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        
        $conn->commit();
        echo json_encode(['success' => true, 'order_id' => $order_id], JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode(['success' => false, 'message' => 'Ошибка при создании заказа: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Метод не поддерживается'], JSON_UNESCAPED_UNICODE);
}
?>

