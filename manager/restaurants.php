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
        $name = $_POST['name'] ?? '';
        $address = $_POST['address'] ?? '';
        $latitude = floatval($_POST['latitude'] ?? 0);
        $longitude = floatval($_POST['longitude'] ?? 0);
        $phone = $_POST['phone'] ?? '';
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        if ($name && $address) {
            if ($action === 'add') {
                $stmt = $conn->prepare("INSERT INTO restaurants (name, address, latitude, longitude, phone, is_active) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $address, $latitude, $longitude, $phone, $is_active]);
            } else {
                $stmt = $conn->prepare("UPDATE restaurants SET name = ?, address = ?, latitude = ?, longitude = ?, phone = ?, is_active = ? WHERE id = ?");
                $stmt->execute([$name, $address, $latitude, $longitude, $phone, $is_active, $id]);
            }
            header('Location: /manager/restaurants.php');
            exit;
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? null;
        if ($id) {
            $stmt = $conn->prepare("DELETE FROM restaurants WHERE id = ?");
            $stmt->execute([$id]);
            header('Location: /manager/restaurants.php');
            exit;
        }
    }
}

$restaurants = $conn->query("SELECT * FROM restaurants ORDER BY name")->fetchAll();

$pageTitle = 'Управление ресторанами';
include __DIR__ . '/../includes/header.php';
?>

<h1 class="mb-4">Управление ресторанами</h1>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Добавить/Редактировать ресторан</h5>
            </div>
            <div class="card-body">
                <form method="POST" id="restaurantForm">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="restaurantId">
                    <div class="mb-3">
                        <label class="form-label">Название</label>
                        <input type="text" class="form-control" name="name" id="restaurantName" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Адрес</label>
                        <textarea class="form-control" name="address" id="restaurantAddress" rows="2" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Широта</label>
                        <input type="number" class="form-control" name="latitude" id="restaurantLatitude" step="0.00000001" required>
                        <small class="text-muted">Используйте карту для определения координат</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Долгота</label>
                        <input type="number" class="form-control" name="longitude" id="restaurantLongitude" step="0.00000001" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Телефон</label>
                        <input type="text" class="form-control" name="phone" id="restaurantPhone">
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" name="is_active" id="restaurantActive" checked>
                        <label class="form-check-label" for="restaurantActive">Активен</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Сохранить</button>
                    <button type="button" class="btn btn-secondary w-100 mt-2" onclick="resetForm()">Отмена</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Карта ресторанов</h5>
            </div>
            <div class="card-body">
                <div id="map" style="width: 100%; height: 400px;"></div>
            </div>
        </div>
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Список ресторанов</h5>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Название</th>
                            <th>Адрес</th>
                            <th>Телефон</th>
                            <th>Статус</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($restaurants as $restaurant): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($restaurant['name']); ?></td>
                                <td><?php echo htmlspecialchars($restaurant['address']); ?></td>
                                <td><?php echo htmlspecialchars($restaurant['phone'] ?? '-'); ?></td>
                                <td>
                                    <?php if ($restaurant['is_active']): ?>
                                        <span class="badge bg-success">Активен</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Неактивен</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-primary" onclick="editRestaurant(<?php echo htmlspecialchars(json_encode($restaurant)); ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Удалить ресторан?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $restaurant['id']; ?>">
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

<?php
require_once __DIR__ . '/../config/maps.php';
?>
<script src="https://api-maps.yandex.ru/2.1/?apikey=<?php echo YANDEX_MAPS_API_KEY; ?>&lang=ru_RU" type="text/javascript"></script>
<script>
let map, placemarks = [];

ymaps.ready(function () {
    map = new ymaps.Map('map', {
        center: [53.9045, 27.5615],
        zoom: 10
    });
    
    map.events.add('click', function (e) {
        const coords = e.get('coords');
        document.getElementById('restaurantLatitude').value = coords[0].toFixed(8);
        document.getElementById('restaurantLongitude').value = coords[1].toFixed(8);
    });
    
    loadRestaurants();
});

function loadRestaurants() {
    placemarks.forEach(pm => map.geoObjects.remove(pm));
    placemarks = [];
    
    <?php foreach ($restaurants as $restaurant): ?>
        <?php if ($restaurant['latitude'] && $restaurant['longitude']): ?>
        {
            let placemark = new ymaps.Placemark(
                [<?php echo $restaurant['latitude']; ?>, <?php echo $restaurant['longitude']; ?>],
                {
                    balloonContent: '<strong><?php echo htmlspecialchars($restaurant['name']); ?></strong><br><?php echo htmlspecialchars($restaurant['address']); ?>'
                },
                {
                    preset: 'islands#redDotIcon'
                }
            );
            map.geoObjects.add(placemark);
            placemarks.push(placemark);
        }
        <?php endif; ?>
    <?php endforeach; ?>
}

function editRestaurant(restaurant) {
    document.getElementById('formAction').value = 'edit';
    document.getElementById('restaurantId').value = restaurant.id;
    document.getElementById('restaurantName').value = restaurant.name;
    document.getElementById('restaurantAddress').value = restaurant.address;
    document.getElementById('restaurantLatitude').value = restaurant.latitude || '';
    document.getElementById('restaurantLongitude').value = restaurant.longitude || '';
    document.getElementById('restaurantPhone').value = restaurant.phone || '';
    document.getElementById('restaurantActive').checked = restaurant.is_active == 1;
    document.getElementById('restaurantForm').scrollIntoView({ behavior: 'smooth' });
}

function resetForm() {
    document.getElementById('restaurantForm').reset();
    document.getElementById('formAction').value = 'add';
    document.getElementById('restaurantId').value = '';
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

