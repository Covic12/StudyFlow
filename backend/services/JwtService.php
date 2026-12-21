<?php
declare(strict_types=1);

/** Minimal HS256 JWT implementation using PHP's OpenSSL/HMAC primitives. */
final class JwtService
{
    private static function encode(array $value): string
    {
        return rtrim(strtr(base64_encode(json_encode($value, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
    }

    public static function issue(array $user, string $secret, int $ttl = 3600): string
    {
        if (strlen($secret) < 32) throw new RuntimeException('JWT secret must contain at least 32 characters.');
        $now = time();
        $header = self::encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = self::encode(['iss' => 'studyflow', 'sub' => (int)$user['user_id'], 'email' => $user['email'], 'role' => $user['role'], 'iat' => $now, 'exp' => $now + $ttl]);
        $input = $header . '.' . $payload;
        $signature = rtrim(strtr(base64_encode(hash_hmac('sha256', $input, $secret, true)), '+/', '-_'), '=');
        return $input . '.' . $signature;
    }

    public static function verify(string $token, string $secret): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) throw new UnexpectedValueException('Invalid bearer token.');
        [$headerPart, $payloadPart, $signature] = $parts;
        $header = json_decode(base64_decode(strtr($headerPart, '-_', '+/')), true);
        $payload = json_decode(base64_decode(strtr($payloadPart, '-_', '+/')), true);
        if (!is_array($header) || ($header['alg'] ?? '') !== 'HS256' || !is_array($payload)) throw new UnexpectedValueException('Invalid bearer token.');
        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', $headerPart . '.' . $payloadPart, $secret, true)), '+/', '-_'), '=');
        if (!hash_equals($expected, $signature)) throw new UnexpectedValueException('Invalid bearer token.');
        if (($payload['iss'] ?? '') !== 'studyflow' || (int)($payload['sub'] ?? 0) < 1 || (int)($payload['exp'] ?? 0) <= time()) throw new UnexpectedValueException('Expired or invalid bearer token.');
        return $payload;
    }
}
