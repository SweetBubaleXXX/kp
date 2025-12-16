<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();

$stmt = $conn->prepare("SELECT b.*, m.name, m.description, m.price, m.image, m.is_available, c.name as category_name
                       FROM bookmarks b
                       JOIN menu_items m ON b.menu_item_id = m.id
                       LEFT JOIN categories c ON m.category_id = c.id
                       WHERE b.user_id = ?
                       ORDER BY b.created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$bookmarks = $stmt->fetchAll();

$pageTitle = 'Мои закладки';
include __DIR__ . '/../includes/header.php';
?>

<h1 class="mb-4">Мои закладки</h1>

<?php if (empty($bookmarks)): ?>
    <div class="alert alert-info">
        <h4>У вас пока нет закладок</h4>
        <p>Добавляйте понравившиеся блюда в закладки из меню.</p>
        <a href="/index.php" class="btn btn-primary">Перейти в меню</a>
    </div>
<?php else: ?>
    <div class="row">
        <?php foreach ($bookmarks as $bookmark): ?>
            <div class="col-md-4 mb-4">
                <div class="card menu-item-card h-100">
                    <?php if ($bookmark['image']): ?>
                        <img src="<?php echo htmlspecialchars($bookmark['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($bookmark['name']); ?>">
                    <?php else: ?>
                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                            <i class="bi bi-image" style="font-size: 3rem; color: #ccc;"></i>
                        </div>
                    <?php endif; ?>
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($bookmark['name']); ?></h5>
                        <?php if ($bookmark['category_name']): ?>
                            <span class="badge bg-secondary"><?php echo htmlspecialchars($bookmark['category_name']); ?></span>
                        <?php endif; ?>
                        <p class="card-text text-muted"><?php echo htmlspecialchars($bookmark['description'] ?? ''); ?></p>
                        <p class="card-text">
                            <strong class="text-primary"><?php echo number_format($bookmark['price'], 2, '.', ' '); ?> руб.</strong>
                        </p>
                        <?php if ($bookmark['is_available']): ?>
                            <div class="btn-group w-100" role="group">
                                <button class="btn btn-primary btn-sm" onclick="addToCart(<?php echo $bookmark['menu_item_id']; ?>)">
                                    <i class="bi bi-cart-plus"></i> В корзину
                                </button>
                                <button class="btn btn-outline-danger btn-sm" onclick="removeBookmark(<?php echo $bookmark['menu_item_id']; ?>)">
                                    <i class="bi bi-bookmark-fill"></i> Удалить
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning mb-0">Товар временно недоступен</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
function addToCart(itemId) {
    fetch('/api/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ action: 'add', item_id: itemId, quantity: 1 })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Товар добавлен в корзину');
        } else {
            alert('Ошибка: ' + (data.message || 'Не удалось добавить товар'));
        }
    });
}

function removeBookmark(itemId) {
    if (confirm('Удалить из закладок?')) {
        fetch('/api/bookmarks.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ item_id: itemId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Ошибка: ' + (data.message || 'Не удалось удалить закладку'));
            }
        });
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

