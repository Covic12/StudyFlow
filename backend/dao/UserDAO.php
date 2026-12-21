<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseDAO.php';
final class UserDAO extends BaseDAO
{
    protected function table(): string { return 'users'; }
    protected function primaryKey(): string { return 'user_id'; }
    protected function writableColumns(): array { return ['full_name', 'email', 'password_hash', 'role']; }
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }
}
