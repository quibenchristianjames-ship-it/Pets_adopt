<?php
class User {
    private $conn;
    private $table_name = "users";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function register($name, $email, $password) {
        $cleanName = trim((string) $name);
        $cleanEmail = strtolower(trim((string) $email));

        $check_query = "SELECT id FROM " . $this->table_name . " WHERE LOWER(email) = :email LIMIT 1";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(":email", $cleanEmail);
        $check_stmt->execute();

        if ($check_stmt->rowCount() > 0) {
            return ["success" => false, "error" => "Email is already registered."];
        }

        $query = "INSERT INTO " . $this->table_name . " (name, email, password) VALUES (:name, :email, :password)";
        $stmt = $this->conn->prepare($query);

        $password_hash = password_hash((string) $password, PASSWORD_BCRYPT);

        $stmt->bindParam(":name", $cleanName);
        $stmt->bindParam(":email", $cleanEmail);
        $stmt->bindParam(":password", $password_hash);

        if ($stmt->execute()) {
            $newId = (int) $this->conn->lastInsertId();
            return [
                "success" => true,
                "message" => "Account created successfully.",
                "user" => [
                    "id" => $newId,
                    "name" => $cleanName,
                    "email" => $cleanEmail
                ]
            ];
        }

        return ["success" => false, "error" => "Unable to create account."];
    }

    public function login($email, $password) {
        $cleanEmail = strtolower(trim((string) $email));

        $query = "SELECT id, name, email, password FROM " . $this->table_name . " WHERE LOWER(email) = :email LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $cleanEmail);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (password_verify((string) $password, $row['password'])) {
                return [
                    "success" => true,
                    "message" => "Login successful.",
                    "user" => [
                        "id" => (int) $row['id'],
                        "name" => $row['name'],
                        "email" => $row['email']
                    ]
                ];
            }
        }

        return ["success" => false, "error" => "Invalid email or password."];
    }
}
?>