<?php
class Pet {
    private $conn;
    private $table_name = "pets";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Fetch all pets for the home feed
    public function getAll() {
        $query = "SELECT id, name, type, breed, age, city, sex, image, user_id
                  FROM " . $this->table_name . "
                  ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Fetch posts belonging only to a specific user ID
    public function getByUser($user_id) {
        $query = "SELECT id, name, type, breed, age, city, sex, image, user_id
                  FROM " . $this->table_name . "
                  WHERE user_id = :user_id
                  ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $uid = (int) $user_id;
        $stmt->bindParam(":user_id", $uid, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Add a new pet linked to a user ID
    public function createPet($name, $type, $breed, $age, $city, $sex, $image, $user_id) {
        $query = "INSERT INTO " . $this->table_name . "
                    (name, type, breed, age, city, sex, image, user_id)
                  VALUES
                    (:name, :type, :breed, :age, :city, :sex, :image, :user_id)";
        $stmt = $this->conn->prepare($query);

        $cleanName = trim((string) $name);
        $cleanType = trim((string) $type);
        $cleanBreed = trim((string) $breed);
        $cleanAge = trim((string) $age);
        $cleanCity = trim((string) $city);
        $cleanSex = trim((string) $sex);
        if ($cleanSex === '') {
            $cleanSex = 'Unknown';
        }
        $cleanImage = (string) $image;

        $stmt->bindParam(":name", $cleanName);
        $stmt->bindParam(":type", $cleanType);
        $stmt->bindParam(":breed", $cleanBreed);
        $stmt->bindParam(":age", $cleanAge);
        $stmt->bindParam(":city", $cleanCity);
        $stmt->bindParam(":sex", $cleanSex);
        $stmt->bindParam(":image", $cleanImage);

        if ($user_id === null || $user_id === '') {
            $stmt->bindValue(":user_id", null, PDO::PARAM_NULL);
        } else {
            $uid = (int) $user_id;
            $stmt->bindParam(":user_id", $uid, PDO::PARAM_INT);
        }

        return $stmt->execute();
    }

    // Delete a pet post (scoped to user_id if provided)
    public function deletePet($id, $user_id = 0) {
        $id = (int) $id;
        $user_id = (int) $user_id;
        if ($user_id > 0) {
            $query = "DELETE FROM " . $this->table_name . " WHERE id = :id AND user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id, PDO::PARAM_INT);
            $stmt->bindParam(":user_id", $user_id, PDO::PARAM_INT);
        } else {
            $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}
?>
