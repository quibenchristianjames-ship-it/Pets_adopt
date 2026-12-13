<?php
// Enable CORS headers for all origins and methods
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Handle preflight OPTIONS requests immediately
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

header("Content-Type: application/json; charset=UTF-8");

function sendJsonResponse($statusCode, $body) {
    http_response_code($statusCode);
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit();
}

require_once __DIR__ . "/../Class/Database.php";
require_once __DIR__ . "/../Class/User.php";

$method = $_SERVER["REQUEST_METHOD"];

try {
    if ($method !== "POST") {
        sendJsonResponse(405, ["success" => false, "error" => "Method not allowed."]);
    }

    $rawBody = file_get_contents("php://input");
    $data = json_decode($rawBody);

    if (!is_object($data)) {
        sendJsonResponse(400, ["success" => false, "error" => "Invalid JSON payload."]);
    }

    $database = new Database();
    $db = $database->getConnection();
    if (!$db) {
        sendJsonResponse(500, ["success" => false, "error" => "Database connection failed."]);
    }

    $user = new User($db);
    $action = $data->action ?? 'login';

    if ($action === 'register') {
        if (!empty($data->name) && !empty($data->email) && !empty($data->password)) {
            $result = $user->register($data->name, $data->email, $data->password);
            sendJsonResponse(!empty($result['success']) ? 200 : 400, $result);
        } else {
            sendJsonResponse(400, ["success" => false, "error" => "Incomplete data provided."]);
        }
    } else {
        if (!empty($data->email) && !empty($data->password)) {
            $result = $user->login($data->email, $data->password);
            sendJsonResponse(!empty($result['success']) ? 200 : 401, $result);
        } else {
            sendJsonResponse(400, ["success" => false, "error" => "Incomplete data provided."]);
        }
    }
} catch (Throwable $exception) {
    error_log("user.php error: " . $exception->getMessage());
    sendJsonResponse(500, ["success" => false, "error" => "An internal server error occurred."]);
}
?>