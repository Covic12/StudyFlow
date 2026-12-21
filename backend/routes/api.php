<?php
declare(strict_types=1);
require_once __DIR__ . '/../services/ServiceFactory.php';
require_once __DIR__ . '/../services/OpenLibraryService.php';
require_once __DIR__ . '/../services/ApiLogger.php';
require_once __DIR__ . '/../services/AuthService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

function apiBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) return [];
    $decoded = json_decode($raw);
    if (!is_object($decoded)) throw new InvalidArgumentException('Request body must be a valid JSON object.');
    return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
}
function apiRespond(callable $action): void
{
    try { $action(); }
    catch (InvalidArgumentException $e) { Flight::json(['error' => 'validation_error', 'message' => $e->getMessage()], 400); }
    catch (AuthException $e) { Flight::json(['error' => 'unauthorized', 'message' => $e->getMessage()], 401); }
    catch (DomainException $e) { Flight::json(['error' => 'request_rejected', 'message' => $e->getMessage()], 409); }
    catch (PDOException $e) {
        ApiLogger::error('Database exception', ['code' => $e->getCode(), 'message' => $e->getMessage()]);
        Flight::json(['error' => 'database_error', 'message' => 'The request could not be completed.'], 500);
    }
    catch (Throwable $e) {
        ApiLogger::error('Unhandled API exception', ['message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]);
        Flight::json(['error' => 'server_error', 'message' => 'An unexpected server error occurred.'], 500);
    }
}

Flight::route('POST /api/v1/auth/register', function () {
    apiRespond(function () { $result = (new AuthService())->register(apiBody()); Flight::json(['message' => 'Account created.', 'data' => $result], 201); });
});
Flight::route('POST /api/v1/auth/login', function () {
    apiRespond(function () { $result = (new AuthService())->login(apiBody()); ApiLogger::info('User signed in', ['user_id' => $result['user']['user_id']]); Flight::json(['message' => 'Signed in successfully.', 'data' => $result]); });
});
Flight::route('GET /api/v1/auth/me', function () {
    apiRespond(function () {
        $claims = AuthMiddleware::user();
        $user = ServiceFactory::users()->get((int)$claims['user_id']);
        if (!$user) { Flight::json(['error' => 'unauthorized', 'message' => 'Account no longer exists.'], 401); return; }
        Flight::json(['data' => $user]);
    });
});
Flight::route('PATCH /api/v1/auth/profile', function () {
    apiRespond(function () {
        $claims = AuthMiddleware::user();
        $updated = (new AuthService())->updateProfile((int)$claims['user_id'], apiBody());
        Flight::json(['message' => 'Profile updated.', 'data' => $updated]);
    });
});
Flight::route('POST /api/v1/auth/logout', function () {
    apiRespond(function () {
        $user = AuthMiddleware::user();
        ApiLogger::info('User signed out', ['user_id' => $user['user_id']]);
        // JWTs are stateless; the client must discard the token. Expiration bounds its remaining validity.
        Flight::json(['message' => 'Signed out. Discard the access token on this device.']);
    });
});

$resources = [
    'users' => ['service' => fn() => ServiceFactory::users(), 'key' => 'user_id', 'admin' => true],
    'courses' => ['service' => fn() => ServiceFactory::courses(), 'key' => 'course_id'],
    'assignments' => ['service' => fn() => ServiceFactory::assignments(), 'key' => 'assignment_id'],
    'study-sessions' => ['service' => fn() => ServiceFactory::studySessions(), 'key' => 'session_id'],
    'notes' => ['service' => fn() => ServiceFactory::notes(), 'key' => 'note_id'],
    'categories' => ['service' => fn() => ServiceFactory::categories(), 'key' => 'category_id'],
];
foreach ($resources as $path => $definition) {
    $serviceFactory = $definition['service'];
    $isAdminResource = (bool)($definition['admin'] ?? false);
    $guard = static function () use ($isAdminResource): array {
        $user = AuthMiddleware::user();
        if ($isAdminResource) AuthMiddleware::requireRole($user, 'admin');
        return $user;
    };
    Flight::route('GET /api/v1/' . $path, function () use ($serviceFactory, $guard, $isAdminResource) {
        apiRespond(function () use ($serviceFactory, $guard, $isAdminResource) {
            $user = $guard();
            Flight::json(['data' => $serviceFactory()->all($isAdminResource ? null : (int)$user['user_id'])]);
        });
    });
    Flight::route('GET /api/v1/' . $path . '/@id:[0-9]+', function ($id) use ($serviceFactory, $guard, $isAdminResource) {
        apiRespond(function () use ($serviceFactory, $guard, $isAdminResource, $id) {
            $user = $guard(); $row = $serviceFactory()->get((int)$id, $isAdminResource ? null : (int)$user['user_id']);
            if (!$row) { Flight::json(['error' => 'not_found', 'message' => 'Resource not found.'], 404); return; }
            Flight::json(['data' => $row]);
        });
    });
    Flight::route('POST /api/v1/' . $path, function () use ($serviceFactory, $guard, $isAdminResource) {
        apiRespond(function () use ($serviceFactory, $guard, $isAdminResource) {
            $user = $guard(); $data = apiBody();
            if (!$isAdminResource) $data['user_id'] = (int)$user['user_id'];
            $id = $serviceFactory()->create($data); Flight::json(['message' => 'Resource created.', 'id' => $id], 201);
        });
    });
    foreach (['PUT', 'PATCH'] as $method) Flight::route($method . ' /api/v1/' . $path . '/@id:[0-9]+', function ($id) use ($serviceFactory, $guard, $isAdminResource) {
        apiRespond(function () use ($serviceFactory, $guard, $isAdminResource, $id) {
            $user = $guard(); $data = apiBody();
            if (!$isAdminResource) unset($data['user_id'], $data['role'], $data['password_hash']);
            $updated = $serviceFactory()->update((int)$id, $data, $isAdminResource ? null : (int)$user['user_id']);
            if (!$updated) { Flight::json(['error' => 'not_found', 'message' => 'Resource not found or no values changed.'], 404); return; }
            Flight::json(['message' => 'Resource updated.']);
        });
    });
    Flight::route('DELETE /api/v1/' . $path . '/@id:[0-9]+', function ($id) use ($serviceFactory, $guard, $isAdminResource) {
        apiRespond(function () use ($serviceFactory, $guard, $isAdminResource, $id) {
            $user = $guard();
            if (!$serviceFactory()->delete((int)$id, $isAdminResource ? null : (int)$user['user_id'])) { Flight::json(['error' => 'not_found', 'message' => 'Resource not found.'], 404); return; }
            Flight::json(['message' => 'Resource deleted.']);
        });
    });
}

Flight::route('GET /api/v1/resources/search', function () {
    apiRespond(function () {
        AuthMiddleware::user();
        $configFile = __DIR__ . '/../config/config.php'; $config = is_file($configFile) ? require $configFile : [];
        $base = $config['external_api']['open_library_base_url'] ?? 'https://openlibrary.org';
        $query = trim((string)($_GET['q'] ?? '')); $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        try { Flight::json(['data' => (new OpenLibraryService($base))->search($query, $limit)]); }
        catch (InvalidArgumentException $e) { Flight::json(['error' => 'validation_error', 'message' => $e->getMessage()], 400); }
        catch (Throwable $e) { ApiLogger::error('Open Library failure', ['message' => $e->getMessage()]); Flight::json(['error' => 'external_api_unavailable', 'message' => 'Learning resources are temporarily unavailable.'], 502); }
    });
});
