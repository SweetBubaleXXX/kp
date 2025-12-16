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
$action = $data['action'] ?? $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add') {
        $item_id = $data['item_id'] ?? $_POST['item_id'] ?? null;
        $quantity = intval($data['quantity'] ?? $_POST['quantity'] ?? 1);
        
        if ($item_id) {
            $stmt = $conn->prepare("SELECT id, price FROM menu_items WHERE id = ? AND is_available = 1");
            $stmt->execute([$item_id]);
            $item = $stmt->fetch();
            
            if ($item) {
                $stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND menu_item_id = ?");
                $stmt->execute([$_SESSION['user_id'], $item_id]);
                $existing = $stmt->fetch();
                
                if ($existing) {
                    $new_quantity = $existing['quantity'] + $quantity;
                    $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
                    $stmt->execute([$new_quantity, $existing['id']]);
                } else {
                    $stmt = $conn->prepare("INSERT INTO cart (user_id, menu_item_id, quantity) VALUES (?, ?, ?)");
                    $stmt->execute([$_SESSION['user_id'], $item_id, $quantity]);
                }
                echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode(['success' => false, 'message' => 'Товар не найден'], JSON_UNESCAPED_UNICODE);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Не указан товар'], JSON_UNESCAPED_UNICODE);
        }
    } elseif ($action === 'update') {
        $item_id = $data['item_id'] ?? $_POST['item_id'] ?? null;
        $quantity = intval($data['quantity'] ?? $_POST['quantity'] ?? 1);
        
        if ($item_id && $quantity > 0) {
            $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND menu_item_id = ?");
            $stmt->execute([$quantity, $_SESSION['user_id'], $item_id]);
            echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        } elseif ($item_id && $quantity <= 0) {
            $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND menu_item_id = ?");
            $stmt->execute([$_SESSION['user_id'], $item_id]);
            echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(['success' => false, 'message' => 'Неверные параметры'], JSON_UNESCAPED_UNICODE);
        }
    } elseif ($action === 'remove') {
        $item_id = $data['item_id'] ?? $_POST['item_id'] ?? null;
        
        if ($item_id) {
            $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND menu_item_id = ?");
            $stmt->execute([$_SESSION['user_id'], $item_id]);
            echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(['success' => false, 'message' => 'Не указан товар'], JSON_UNESCAPED_UNICODE);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Неизвестное действие'], JSON_UNESCAPED_UNICODE);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Метод не поддерживается'], JSON_UNESCAPED_UNICODE);
}
?>

