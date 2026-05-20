<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Router.php';
require_once __DIR__ . '/../app/Controllers/EventController.php';
require_once __DIR__ . '/../app/Controllers/RegistrationController.php';

$router = new Router();
$router->get('/', [EventController::class, 'index']);
$router->get('/dashboard', [EventController::class, 'dashboard']);
$router->get('/api/events', [EventController::class, 'apiEvents']);
$router->get('/api/stats', [EventController::class, 'apiStats']);
$router->post('/events/create', [EventController::class, 'create']);
$router->post('/events/register', [RegistrationController::class, 'register']);
$router->get('/events/unsubscribe', [RegistrationController::class, 'unsubscribe']);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = '/eventhub-pro/public';
if (str_starts_with($path, $base)) {
    $path = substr($path, strlen($base)) ?: '/';
}

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
