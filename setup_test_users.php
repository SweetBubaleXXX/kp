<?php

require_once __DIR__ . '/config/database.php';

$db = new Database();
$conn = $db->getConnection();

$user_password = password_hash('user123', PASSWORD_DEFAULT);
$manager_password = password_hash('manager123', PASSWORD_DEFAULT);

$conn->exec("DELETE FROM users WHERE username IN ('user', 'manager')");

$stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
$stmt->execute(['user', 'user@example.com', $user_password, 'user']);
echo "Создан пользователь: user / user123\n";

$stmt->execute(['manager', 'manager@example.com', $manager_password, 'manager']);
echo "Создан менеджер: manager / manager123\n";

?>

