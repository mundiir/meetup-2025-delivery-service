<?php

declare(strict_types=1);

use App\Application\UseCase\CreateDelivery\CreateDeliveryHandler;
use App\Interfaces\Http\DeliveryController;

$autoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoload)) {
    require $autoload;
} else {
    spl_autoload_register(function (string $class): void {
        if (str_starts_with($class, 'App\\')) {
            $path = __DIR__ . '/../src/' . str_replace('App\\', '', $class);
            $path = str_replace('\\', '/', $path) . '.php';
            if (is_file($path)) {
                require $path;
            }
        }
    });
}

$container = require __DIR__ . '/../src/Infrastructure/DI/container.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

header('Content-Type: application/json');

try {
    if ($method === 'POST' && $path === '/deliveries') {
        $controller = new DeliveryController($container->get(CreateDeliveryHandler::class));
        [$status, $payload] = $controller->create();
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal Server Error', 'message' => $e->getMessage()]);
}

