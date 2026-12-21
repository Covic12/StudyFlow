<?php
declare(strict_types=1);
require_once __DIR__ . '/../dao/DAOFactory.php';
require_once __DIR__ . '/ServiceFactory.php';
require_once __DIR__ . '/JwtService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

final class AuthException extends RuntimeException {}

final class AuthService
{
    public function register(array $input): array
    {
        $name = trim((string)($input['full_name'] ?? ''));
        $email = strtolower(trim((string)($input['email'] ?? '')));
        $password = (string)($input['password'] ?? '');
        if ($name === '' || (function_exists('mb_strlen') ? mb_strlen($name) : strlen($name)) > 120) throw new InvalidArgumentException('Full name is required and must be at most 120 characters.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) throw new InvalidArgumentException('A valid email address is required.');
        if (strlen($password) < 8) throw new InvalidArgumentException('Password must contain at least 8 characters.');
        if (DAOFactory::users()->findByEmail($email)) throw new DomainException('An account with this email already exists.');
        // Public registration always creates students. Admin privileges are assigned out-of-band.
        $id = DAOFactory::users()->create(['full_name' => $name, 'email' => $email, 'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => 'student']);
        return $this->sessionForUser(DAOFactory::users()->findByEmail($email) ?? ['user_id' => $id, 'full_name' => $name, 'email' => $email, 'role' => 'student']);
    }

    public function login(array $input): array
    {
        $email = strtolower(trim((string)($input['email'] ?? '')));
        $password = (string)($input['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') throw new InvalidArgumentException('Email and password are required.');
        $user = DAOFactory::users()->findByEmail($email);
        if (!$user || !password_verify($password, (string)$user['password_hash'])) throw new AuthException('The email or password is incorrect.');
        if (password_needs_rehash((string)$user['password_hash'], PASSWORD_DEFAULT)) {
            $stmt = Database::connection()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
            $stmt->execute([password_hash($password, PASSWORD_DEFAULT), (int)$user['user_id']]);
        }
        return $this->sessionForUser($user);
    }

    public function updateProfile(int $userId, array $input): array
    {
        $name = trim((string)($input['full_name'] ?? ''));
        $email = strtolower(trim((string)($input['email'] ?? '')));
        if ($name === '' || (function_exists('mb_strlen') ? mb_strlen($name) : strlen($name)) > 120) throw new InvalidArgumentException('Full name is required and must be at most 120 characters.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) throw new InvalidArgumentException('A valid email address is required.');
        $existing = DAOFactory::users()->findByEmail($email);
        if ($existing && (int)$existing['user_id'] !== $userId) throw new DomainException('That email address is already in use.');
        DAOFactory::users()->update($userId, ['full_name' => $name, 'email' => $email]);
        return ServiceFactory::users()->get($userId) ?? throw new RuntimeException('User account could not be reloaded.');
    }

    private function sessionForUser(array $user): array
    {
        $config = AuthMiddleware::config();
        $token = JwtService::issue($user, (string)$config['jwt']['secret'], (int)($config['jwt']['ttl'] ?? 3600));
        unset($user['password_hash']);
        return ['token' => $token, 'token_type' => 'Bearer', 'expires_in' => (int)($config['jwt']['ttl'] ?? 3600), 'user' => $user];
    }
}
