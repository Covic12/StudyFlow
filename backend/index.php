<?php
declare(strict_types=1);
$autoload = __DIR__ . '/../vendor/autoload.php';
if (!is_file($autoload)) { http_response_code(500); header('Content-Type: application/json'); echo json_encode(['error' => 'dependency_missing', 'message' => 'Run composer install in the project root.']); exit; }
require $autoload;
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store');
require_once __DIR__ . '/services/ApiLogger.php';

// Same-origin is recommended. Configure an explicit allow-list if the SPA is hosted separately.
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$configFile = __DIR__ . '/config/config.php';
$config = is_file($configFile) ? require $configFile : [];
$allowedOrigins = $config['cors']['allowed_origins'] ?? [];
if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

register_shutdown_function(static function (): void {
    $status = http_response_code() ?: 200;
    ApiLogger::info('HTTP request', ['method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI', 'path' => parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), 'status' => $status, 'ip' => $_SERVER['REMOTE_ADDR'] ?? null]);
});
require __DIR__ . '/routes/api.php';
Flight::route('GET /api/health', fn() => Flight::json(['status' => 'ok', 'application' => 'StudyFlow API', 'version' => '1.1.0']));
Flight::start();
