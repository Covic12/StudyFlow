<?php
declare(strict_types=1);
final class ApiLogger
{
    private static function write(string $level, string $message, array $context = []): void
    {
        $directory = __DIR__ . '/../logs';
        if (!is_dir($directory)) @mkdir($directory, 0775, true);
        $safe = preg_replace('/[\r\n]+/', ' ', $message);
        $line = json_encode(['time' => date(DATE_ATOM), 'level' => $level, 'message' => $safe, 'context' => $context], JSON_UNESCAPED_SLASHES) . PHP_EOL;
        @file_put_contents($directory . '/' . strtolower($level) . '.log', $line, FILE_APPEND | LOCK_EX);
    }
    public static function info(string $message, array $context = []): void { self::write('INFO', $message, $context); }
    public static function warning(string $message, array $context = []): void { self::write('WARNING', $message, $context); }
    public static function error(string $message, array $context = []): void { self::write('ERROR', $message, $context); }
}
