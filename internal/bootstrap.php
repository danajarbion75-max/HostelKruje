<?php
declare(strict_types=1);

ini_set('display_errors', '0');

function config(): array
{
    static $config;
    if ($config !== null) {
        return $config;
    }
    $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $app = dirname(__DIR__);
    $path = realpath(getenv('HOSTEL_CONFIG_PATH') ?: dirname($app) . '/hostelkruje-private/config.php');
    if (!$root || !$path || str_starts_with($path, $root . DIRECTORY_SEPARATOR)
        || str_starts_with($path, $app . DIRECTORY_SEPARATOR) || !is_readable($path)) {
        throw new RuntimeException('Private configuration unavailable.');
    }
    $values = require $path;
    if (!is_array($values) || !preg_match('/^[a-f0-9]{64}$/D', $values['app_secret'] ?? '')) {
        throw new RuntimeException('Private configuration incomplete.');
    }
    return $config = $values;
}

function db(): PDO
{
    static $pdo;
    if ($pdo === null) {
        $cfg = config();
        $pdo = new PDO($cfg['dsn'], $cfg['db_user'], $cfg['db_password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+00:00'");
    }
    return $pdo;
}

function httpsRequest(): bool
{
    return !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off';
}

function localServer(): bool
{
    return PHP_SAPI === 'cli-server' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

function protectedIp(): string
{
    // Trust the address supplied by the web server, never request headers.
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

function takeRateLimit(PDO $db, string $scope, string $subject, int $limit, int $seconds): bool
{
    $key = hash_hmac('sha256', $scope . "\n" . $subject, config()['app_secret'], true);
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('INSERT INTO rate_limits (bucket, hits, expires_at)
            VALUES (?, 1, TIMESTAMPADD(SECOND, ?, UTC_TIMESTAMP()))
            ON DUPLICATE KEY UPDATE
                hits = IF(expires_at <= UTC_TIMESTAMP(), 1, LEAST(hits + 1, ?)),
                expires_at = IF(expires_at <= UTC_TIMESTAMP(), VALUES(expires_at), expires_at)');
        $stmt->execute([$key, $seconds, $limit + 1]);
        $stmt = $db->prepare('SELECT hits FROM rate_limits WHERE bucket = ?');
        $stmt->execute([$key]);
        $allowed = (int) $stmt->fetchColumn() <= $limit;
        $db->commit();
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
    if (random_int(1, 50) === 1) {
        $db->exec('DELETE FROM rate_limits WHERE expires_at < UTC_TIMESTAMP() LIMIT 500');
    }
    return $allowed;
}

function esc(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function euros(string|int|float $amount): string
{
    return '€' . number_format((float) $amount, (float) $amount === floor((float) $amount) ? 0 : 2, '.', ',');
}

function operationalError(string $context, Throwable $error): void
{
    // Exception messages can contain database values, paths or credentials.
    error_log('HostelKruje ' . $context . ' (' . get_class($error) . ')');
}
