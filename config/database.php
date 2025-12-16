<?php
class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $conn;

    public function __construct() {
        $this->host = getenv('DB_HOST') ?: 'db';
        $this->db_name = getenv('DB_NAME') ?: 'food_order_db';
        $this->username = getenv('DB_USER') ?: 'food_user';
        $this->password = getenv('DB_PASSWORD') ?: 'food_password';
    }

    public function getConnection() {
        if ($this->conn !== null) {
            return $this->conn;
        }
        
        $max_attempts = 5;
        $attempt = 0;
        
        while ($attempt < $max_attempts) {
            try {
                $this->conn = new PDO(
                    "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                    $this->username,
                    $this->password,
                    [PDO::ATTR_TIMEOUT => 5]
                );
                $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                $this->conn->exec("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'");
                $this->conn->exec("SET CHARACTER SET utf8mb4");
                $this->conn->exec("SET character_set_client = 'utf8mb4'");
                $this->conn->exec("SET character_set_connection = 'utf8mb4'");
                $this->conn->exec("SET character_set_results = 'utf8mb4'");
                $this->conn->exec("SET collation_connection = 'utf8mb4_unicode_ci'");
                return $this->conn;
            } catch(PDOException $e) {
                $attempt++;
                if ($attempt >= $max_attempts) {
                    error_log("Ошибка подключения к БД после $max_attempts попыток: " . $e->getMessage());
                    return null;
                }
                sleep(2);
            }
        }
        
        return null;
    }
}

