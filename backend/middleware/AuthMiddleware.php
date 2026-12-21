<?php
declare(strict_types=1);
require_once __DIR__ . '/../services/JwtService.php';

final class AuthMiddleware
{
    public static function config(): array
    {
        $file = __DIR__ . '/../config/config.php';
        $config = is_file($file) ? require $file : [];
        $secret = (string)($config['jwt']['secret'] ?? '');
        if (strlen($secret) < 32 || str_contains($secret, 'replace_with')) throw new RuntimeException('Set a random JWT secret of at least 32 characters in backend/config/config.php.');
        return $config;
    }

    public static function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!$header && function_exists('getallheaders')) {
            $headers = getallheaders();
            $header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        }
        return preg_match('/^Bearer\s+(.+)$/i', trim((string)$header), $m) ? trim($m[1]) : null;
    }

    public static function user(): array
    {
        $token = self::bearerToken();
        if (!$token) { Flight::json(['error' => 'unauthorized', 'message' => 'A valid bearer token is required.'], 401); exit; }
        try {
            $claims = JwtService::verify($token, (string)self::config()['jwt']['secret']);
        } catch (Throwable $e) {
            Flight::json(['error' => 'unauthorized', 'message' => 'The session is invalid or has expired. Please sign in again.'], 401);
            exit;
        }
        require_once __DIR__ . '/../dao/DAOFactory.php';
        // Re-read the account so deleted users or changed roles take effect immediately.
        $account = DAOFactory::users()->findById((int)$claims['sub']);
        if (!$account) { Flight::json(['error' => 'unauthorized', 'message' => 'The account no longer exists.'], 401); exit; }
        return ['user_id' => (int)$account['user_id'], 'email' => (string)$account['email'], 'role' => (string)$account['role']];
    }

    public static function requireRole(array $user, string $role): void
    {
        if (($user['role'] ?? '') !== $role) { Flight::json(['error' => 'forbidden', 'message' => 'You do not have permission to perform this action.'], 403); exit; }
    }
}
