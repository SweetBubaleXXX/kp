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
$item_id = $data['item_id'] ?? $_POST['item_id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $item_id) {
    $stmt = $conn->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND menu_item_id = ?");
    $stmt->execute([$_SESSION['user_id'], $item_id]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        $stmt = $conn->prepare("DELETE FROM bookmarks WHERE id = ?");
        $stmt->execute([$existing['id']]);
        echo json_encode(['success' => true, 'bookmarked' => false], JSON_UNESCAPED_UNICODE);
    } else {
        $stmt = $conn->prepare("INSERT INTO bookmarks (user_id, menu_item_id) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], $item_id]);
        echo json_encode(['success' => true, 'bookmarked' => true], JSON_UNESCAPED_UNICODE);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Неверные параметры'], JSON_UNESCAPED_UNICODE);
}
?>

