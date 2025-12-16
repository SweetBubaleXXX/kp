<?php
if (!isset($encoding_set)) {
    require_once __DIR__ . "/../config/encoding.php";
    $encoding_set = true;
}

if (!headers_sent()) {
    header("Content-Type: text/html; charset=UTF-8");
    header("X-Content-Type-Options: nosniff");
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle : "Заказ еды"; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        html, body {
            height: 100%;
        }

        body {
            display: flex;
            flex-direction: column;
        }

        .main-content {
            flex: 1 0 auto;
        }

        .navbar-brand {
            font-weight: bold;
        }

        .menu-item-card {
            transition: transform 0.2s;
        }

        .menu-item-card:hover {
            transform: translateY(-5px);
        }

        .cart-badge {
            position: absolute;
            top: -5px;
            right: -5px;
        }

        .category-filter-wrapper {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
            margin: 0 -15px;
            padding: 0 15px;
        }

        .category-filter-group {
            display: inline-flex;
            flex-wrap: nowrap;
            white-space: nowrap;
        }

        .category-filter-group .btn {
            flex-shrink: 0;
            white-space: nowrap;
        }

        @media (min-width: 768px) {
            .category-filter-wrapper {
                margin: 0;
                padding: 0;
            }
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="/index.php">Заказ еды</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/index.php">Меню</a>
                    </li>
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/user/bookmarks.php">Закладки</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link position-relative" href="/user/cart.php">
                                Корзина
                                <?php if (isLoggedIn()) {
                                    require_once __DIR__ .
                                        "/../config/database.php";
                                    $db = new Database();
                                    $conn = $db->getConnection();
                                    if ($conn) {
                                        $stmt = $conn->prepare(
                                            "SELECT SUM(quantity) as total FROM cart WHERE user_id = ?",
                                        );
                                        $stmt->execute([$_SESSION["user_id"]]);
                                        $cart = $stmt->fetch();
                                        if ($cart && $cart["total"] > 0) {
                                            echo '<span class="badge bg-danger cart-badge">' .
                                                $cart["total"] .
                                                "</span>";
                                        }
                                    }
                                } ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/user/orders.php">Мои заказы</a>
                        </li>
                        <?php if (isManager()): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                    Управление
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="/manager/menu.php">Управление меню</a></li>
                                    <li><a class="dropdown-item" href="/manager/restaurants.php">Рестораны</a></li>
                                    <li><a class="dropdown-item" href="/manager/orders.php">Заказы</a></li>
                                </ul>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item">
                            <span class="nav-link"><?php echo htmlspecialchars(
                                $_SESSION["username"],
                            ); ?></span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/logout.php">Выход</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/login.php">Вход</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/register.php">Регистрация</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <div class="main-content">
        <div class="container mt-4">
