<?php
declare(strict_types=1);
require_once __DIR__ . '/../backend/services/JwtService.php';

function expect(bool $condition, string $message): void { if (!$condition) { fwrite(STDERR, "FAIL: {$message}\n"); exit(1); } }
$secret = bin2hex(random_bytes(32));
$user = ['user_id' => 42, 'email' => 'student@example.edu', 'role' => 'student'];
$token = JwtService::issue($user, $secret, 60);
$claims = JwtService::verify($token, $secret);
expect((int)$claims['sub'] === 42, 'JWT subject matches user ID');
expect($claims['role'] === 'student', 'JWT role claim is present');
expect($claims['email'] === $user['email'], 'JWT email claim is present');

$rejected = false;
try { JwtService::verify($token, $secret . 'wrong'); } catch (UnexpectedValueException) { $rejected = true; }
expect($rejected, 'JWT signed with another secret is rejected');

$rejected = false;
try { JwtService::verify($token . 'tampered', $secret); } catch (UnexpectedValueException) { $rejected = true; }
expect($rejected, 'Tampered JWT signature is rejected');

$expired = JwtService::issue($user, $secret, -1);
$rejected = false;
try { JwtService::verify($expired, $secret); } catch (UnexpectedValueException) { $rejected = true; }
expect($rejected, 'Expired JWT is rejected');

echo "All authentication token smoke tests passed.\n";
