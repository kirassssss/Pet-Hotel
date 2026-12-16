<?php

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-User-Id');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/openapi.yaml') {
    header('Content-Type: application/yaml; charset=UTF-8');
    readfile(__DIR__ . '/../openapi.yaml');
    exit;
}

require_once __DIR__ . '/../src/Response.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Middleware/RateLimit.php';
require_once __DIR__ . '/../src/Middleware/Auth.php';
require_once __DIR__ . '/../src/Models/AccountModel.php';
require_once __DIR__ . '/../src/Models/HotelModel.php';
require_once __DIR__ . '/../src/Controllers/AuthController.php';
require_once __DIR__ . '/../src/Controllers/HotelController.php';

$method = $_SERVER['REQUEST_METHOD'];
$uri = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

try {
    RateLimit::handle(30, 60);

    match ("$method $uri") {
        'GET /api/v1/ping' => Response::json(['status' => 'ok']),

        'POST /api/v1/auth/register'       => AuthController::register(),
        'POST /api/v1/auth/confirm-email'  => AuthController::confirmEmail(),
        'POST /api/v1/auth/login'          => AuthController::login(),
        'POST /api/v1/auth/password-reset' => AuthController::passwordReset(),
        'POST /api/v1/auth/logout'         => AuthController::logout(),
        'GET /api/v1/account'              => AuthController::getAccount(),

        'GET /api/v1/catalog'              => HotelController::getCatalog(),
        'GET /api/v1/pets'                 => HotelController::getPets(),
        'POST /api/v1/pets'                => HotelController::createPet(),
        'POST /api/v1/rooms'               => HotelController::createRoom(),

        default => Response::error(404, 'NOT_FOUND', 'Эндпоинт не найден'),
    };
} catch (Throwable $e) {
    Response::error(500, 'INTERNAL_ERROR', 'Внутренняя ошибка сервера: ' . $e->getMessage());
}
