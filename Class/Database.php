<?php
class Database {
    private $conn;

    public function getConnection() {
        $this->conn = null;

        $host = trim((string) getenv('HOST'));
        $port = (int) trim((string) (getenv('PORT') ?: '23407'));
        $db   = trim((string) getenv('DB'));
        $user = trim((string) getenv('USER'));
        $pass = trim((string) getenv('PASS'));

        try {
            $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 10,
            ];

            $caPath = __DIR__ . '/ca.pem';
            if (file_exists($caPath)) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
                if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
                }
            }

            $this->conn = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $exception) {
            if (!headers_sent()) {
                header("Content-Type: application/json; charset=UTF-8");
                http_response_code(500);
            }
            echo json_encode([
                "success" => false,
                "error" => "Connection error: " . $exception->getMessage()
            ]);
            exit();
        }

        return $this->conn;
    }
}
?>