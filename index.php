<?php
require_once 'config/encoding.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'config/helpers.php';

$db = new Database();
$conn = $db->getConnection();

if (!$conn) {
    die("Ошибка: Не удалось подключиться к базе данных. Пожалуйста, подождите несколько секунд и обновите страницу.");
}

$categories = $conn->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$category_id = $_GET['category'] ?? null;
if ($category_id) {
    $stmt = $conn->prepare("SELECT m.*, c.name as category_name FROM menu_items m 
                           LEFT JOIN categories c ON m.category_id = c.id 
                           WHERE m.category_id = ? AND m.is_available = 1 
                           ORDER BY m.name");
    $stmt->execute([$category_id]);
} else {
    $stmt = $conn->query("SELECT m.*, c.name as category_name FROM menu_items m 
                         LEFT JOIN categories c ON m.category_id = c.id 
                         WHERE m.is_available = 1 
                         ORDER BY c.name, m.name");
}
$menu_items = $stmt->fetchAll();

$bookmarks = [];
if (isLoggedIn()) {
    $stmt = $conn->prepare("SELECT menu_item_id FROM bookmarks WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $bookmarks = array_column($stmt->fetchAll(), 'menu_item_id');
}

$pageTitle = 'Меню';
include 'includes/header.php';
?>

<h1 class="mb-4">Меню</h1>

<div class="mb-4">
    <div class="category-filter-wrapper">
        <div class="btn-group category-filter-group" role="group">
            <a href="/index.php" class="btn btn-outline-primary <?php echo !$category_id ? 'active' : ''; ?>">
                Все категории
            </a>
            <?php foreach ($categories as $category): ?>
                <a href="/index.php?category=<?php echo $category['id']; ?>" 
                   class="btn btn-outline-primary <?php echo $category_id == $category['id'] ? 'active' : ''; ?>">
                    <?php echo safeEcho($category['name']); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php if (!$category_id): ?>
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Точки самовывоза</h5>
        </div>
        <div class="card-body">
            <div id="map" style="width: 100%; height: 400px;"></div>
        </div>
    </div>
<?php endif; ?>

<div class="row">
    <?php if (empty($menu_items)): ?>
        <div class="col-12">
            <div class="alert alert-info">В этой категории пока нет позиций</div>
        </div>
    <?php else: ?>
        <?php foreach ($menu_items as $item): ?>
            <div class="col-md-4 mb-4">
                <div class="card menu-item-card h-100">
                    <?php if ($item['image']): ?>
                        <img src="<?php echo htmlspecialchars($item['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($item['name']); ?>">
                    <?php else: ?>
                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                            <i class="bi bi-image" style="font-size: 3rem; color: #ccc;"></i>
                        </div>
                    <?php endif; ?>
                    <div class="card-body">
                        <h5 class="card-title"><?php echo safeEcho($item['name']); ?></h5>
                        <p class="card-text text-muted"><?php echo safeEcho($item['description'] ?? ''); ?></p>
                        <p class="card-text">
                            <strong class="text-primary"><?php echo number_format($item['price'], 2, '.', ' '); ?> руб.</strong>
                        </p>
                        <?php if (isLoggedIn()): ?>
                            <div class="btn-group w-100" role="group">
                                <button class="btn btn-primary btn-sm" onclick="addToCart(<?php echo $item['id']; ?>)">
                                    <i class="bi bi-cart-plus"></i> В корзину
                                </button>
                                <button class="btn btn-outline-secondary btn-sm" onclick="toggleBookmark(<?php echo $item['id']; ?>)">
                                    <i class="bi <?php echo in_array($item['id'], $bookmarks) ? 'bi-bookmark-fill' : 'bi-bookmark'; ?>" id="bookmark-<?php echo $item['id']; ?>"></i>
                                </button>
                            </div>
                        <?php else: ?>
                            <a href="/login.php" class="btn btn-primary btn-sm w-100">Войти для заказа</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/config/maps.php';
?>
<script src="https://api-maps.yandex.ru/2.1/?apikey=<?php echo YANDEX_MAPS_API_KEY; ?>&lang=ru_RU" type="text/javascript"></script>
<script>
    <?php if (!$category_id): ?>
    ymaps.ready(function () {
        var map = new ymaps.Map('map', {
            center: [53.9045, 27.5615],
            zoom: 10
        });
        
        <?php
        $restaurants = $conn->query("SELECT * FROM restaurants WHERE is_active = 1")->fetchAll();
        foreach ($restaurants as $restaurant):
        ?>
            var placemark = new ymaps.Placemark(
                [<?php echo $restaurant['latitude']; ?>, <?php echo $restaurant['longitude']; ?>],
                {
                    balloonContent: '<strong><?php echo htmlspecialchars($restaurant['name']); ?></strong><br><?php echo htmlspecialchars($restaurant['address']); ?>'
                },
                {
                    preset: 'islands#redDotIcon'
                }
            );
            map.geoObjects.add(placemark);
        <?php endforeach; ?>
    });
    <?php endif; ?>
    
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
                location.reload();
            } else {
                alert('Ошибка: ' + (data.message || 'Не удалось добавить товар'));
            }
        });
    }
    
    function toggleBookmark(itemId) {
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
                const icon = document.getElementById('bookmark-' + itemId);
                if (data.bookmarked) {
                    icon.classList.remove('bi-bookmark');
                    icon.classList.add('bi-bookmark-fill');
                } else {
                    icon.classList.remove('bi-bookmark-fill');
                    icon.classList.add('bi-bookmark');
                }
            }
        });
    }
</script>

<?php include 'includes/footer.php'; ?>

