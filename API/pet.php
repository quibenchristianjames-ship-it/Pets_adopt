<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

header("Content-Type: application/json; charset=UTF-8");

function sendJsonResponse($statusCode, $body) {
    http_response_code($statusCode);
    $encoded = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    echo $encoded !== false ? $encoded : '{"success":false,"error":"JSON encoding failed."}';
    exit();
}

require_once __DIR__ . "/../Class/Database.php";
require_once __DIR__ . "/../Class/Pet.php";

$database = new Database();
$db = $database->getConnection();
if (!$db) {
    sendJsonResponse(500, ["success" => false, "error" => "Database connection failed."]);
}

$pet = new Pet($db);
$method = $_SERVER["REQUEST_METHOD"];

try {
    if ($method === "POST") {
        $data = json_decode(file_get_contents("php://input"));
        if (!is_object($data)) {
            sendJsonResponse(400, ["success" => false, "error" => "Invalid JSON payload."]);
        }
        if (
            !empty($data->name) && !empty($data->breed) &&
            isset($data->age) && $data->age !== '' && !empty($data->city)
        ) {
            $type = !empty($data->type) ? $data->type : 'Pet';
            $sex = isset($data->sex) ? trim((string) $data->sex) : 'Unknown';
            if ($sex === '') {
                $sex = 'Unknown';
            }
            $image = !empty($data->image) ? $data->image : '';
            $rawUserId = $data->user_id ?? null;
            $user_id = null;
            if ($rawUserId !== null && $rawUserId !== '') {
                if (!is_int($rawUserId) && !(is_string($rawUserId) && ctype_digit($rawUserId))) {
                    sendJsonResponse(400, ["success" => false, "error" => "Invalid user_id."]);
                }
                $user_id = (int) $rawUserId;
            }
            if ($pet->createPet($data->name, $type, $data->breed, $data->age, $data->city, $sex, $image, $user_id)) {
                sendJsonResponse(200, ["success" => true, "message" => "Pet created successfully."]);
            }
            sendJsonResponse(500, ["success" => false, "error" => "Unable to create pet."]);
        }
        sendJsonResponse(400, ["success" => false, "error" => "Incomplete data provided."]);
    } else if ($method === "GET") {
        $user_id = isset($_GET['user_id']) ? trim((string) $_GET['user_id']) : '';
        $rows = $user_id !== '' ? $pet->getByUser($user_id) : $pet->getAll();
        sendJsonResponse(200, ["success" => true, "data" => $rows]);
    } else if ($method === "DELETE") {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $user_id = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;
        if ($id <= 0) {
            sendJsonResponse(400, ["success" => false, "error" => "Missing or invalid pet id."]);
        }
        if ($pet->deletePet($id, $user_id)) {
            sendJsonResponse(200, ["success" => true, "message" => "Pet deleted successfully."]);
        }
        sendJsonResponse(404, ["success" => false, "error" => "Pet not found."]);
    } else {
        sendJsonResponse(405, ["success" => false, "error" => "Method not allowed."]);
    }
} catch (Throwable $exception) {
    error_log("pet.php error: " . $exception->getMessage());
    sendJsonResponse(500, ["success" => false, "error" => "Internal error."]);
}
?>
