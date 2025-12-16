CREATE DATABASE IF NOT EXISTS food_order_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE food_order_db;

SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci';
SET CHARACTER SET utf8mb4;
SET character_set_client = 'utf8mb4';
SET character_set_connection = 'utf8mb4';
SET character_set_results = 'utf8mb4';
SET collation_connection = 'utf8mb4_unicode_ci';

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'manager') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    image VARCHAR(255),
    is_available BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bookmarks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    menu_item_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE,
    UNIQUE KEY unique_bookmark (user_id, menu_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    menu_item_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart_item (user_id, menu_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS restaurants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    address TEXT NOT NULL,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    phone VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    restaurant_id INT,
    order_type ENUM('delivery', 'pickup') NOT NULL,
    delivery_address TEXT,
    total_price DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'confirmed', 'preparing', 'ready', 'delivering', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    menu_item_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categories (name, description) VALUES
('Пицца', 'Классическая и авторская пицца'),
('Бургеры', 'Сочные бургеры с различными начинками'),
('Суши', 'Японская кухня'),
('Напитки', 'Холодные и горячие напитки'),
('Десерты', 'Сладкие угождения');

INSERT INTO menu_items (category_id, name, description, price, image) VALUES
(1, 'Сырная', 'Классическая пицца с моцареллой', 20.00, 'https://img-api.yumapos.ru/image/crop/512x512/bc1d1466-3fb5-82a0-e1a4-b6c46bfe2f59.jpg'),
(1, 'Пепперони', 'Пицца с острой колбасой пепперони', 24.00, 'https://img.freepik.com/premium-vector/pixel-art-pizza-with-pepperoni-cheese-bit-game-icon_360488-109.jpg'),
(1, 'Четыре сыра', 'Пицца с четырьмя видами сыра', 26.00, 'https://m.media-amazon.com/images/I/81+bhFwfg-L.png'),
(2, 'Классический бургер', 'Бургер с говяжьей котлетой, овощами и соусом', 16.00, 'https://s1.iconbird.com/ico/2013/9/447/w512h5121380443392.png'),
(2, 'Чизбургер', 'Бургер с сыром и специальным соусом', 18.00, 'https://image.fonwall.ru/o/9o/burger-bulochka-kartoshka-gamburger.jpg?auto=compress&fit=crop&w=512&h=512&domain=img.fonwall.ru'),
(3, 'Ролл Филадельфия', 'Ролл с лососем и сливочным сыром', 22.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTCwDlxh5AYg4CfYSpRTIKU8tnLZYvBr18T2A&s'),
(3, 'Ролл Калифорния', 'Ролл с крабом и авокадо', 20.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRAN0ZwJZNxLhWdsCWu9d3kSLjuBaSCUjKRtw&s'),
(4, 'Кола', 'Газированный напиток', 4.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRYwNlL2xMVEWwtHC1Q3QBIect4EklMGoSLMQ&s'),
(4, 'Сок апельсиновый', 'Свежевыжатый апельсиновый сок', 5.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ_OwsMJ3SFEwFTdRNvv_7iWVkciJ-Qy9J5zQ&s'),
(5, 'Чизкейк', 'Классический чизкейк', 12.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRcYS4L_O8cW0oRB0LuJkxy1CVNjSThrXPqmQ&s'),
(5, 'Тирамису', 'Итальянский десерт', 14.00, 'https://img-api.yumapos.ru/image/crop/512x512/39e17e80-8010-e2de-7afc-59bf4c9ef846.jpg');

INSERT INTO restaurants (name, address, latitude, longitude, phone) VALUES
('Ресторан на проспекте Независимости', 'Минск пр-т Независимости, д. 10', 53.9045, 27.5615, '+375 (17) 123-45-67'),
('Ресторан на Немиге', 'Минск ул. Немига, д. 25', 53.9000, 27.5500, '+375 (17) 234-56-78'),
('Ресторан на Победителей', 'Минск пр-т Победителей, д. 50', 53.9200, 27.5800, '+375 (17) 345-67-89');
