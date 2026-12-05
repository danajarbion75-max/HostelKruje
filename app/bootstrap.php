<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Tirane');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; img-src 'self'; style-src 'self'; script-src 'self'; frame-src https://www.google.com https://maps.google.com; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");

function config(): array
{
    static $config;
    return $config ??= is_file(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : [];
}

function db(): PDO
{
    static $pdo;
    $settings = config();
    return $pdo ??= new PDO(
        $settings['dsn'] ?? throw new RuntimeException('Missing database configuration'),
        $settings['user'],
        $settings['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
}

function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function transaction(callable $action): mixed
{
    db()->beginTransaction();
    try {
        query('SELECT id FROM inventory_lock WHERE id = 1 FOR UPDATE');
        $result = $action();
        db()->commit();
        return $result;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sessionReady(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function csrf(): string
{
    sessionReady();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function checkCsrf(): bool
{
    sessionReady();
    return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], input('csrf'));
}

function input(string $key, array $source = []): string
{
    $source = func_num_args() === 1 ? $_POST : $source;
    return is_string($source[$key] ?? null) ? trim($source[$key]) : '';
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function dateValid(string $date): bool
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $parsed && $parsed->format('Y-m-d') === $date;
}

function nights(string $start, string $end): iterable
{
    return new DatePeriod(new DateTimeImmutable($start), new DateInterval('P1D'), new DateTimeImmutable($end));
}

function length(string $value): int
{
    return mb_strlen($value, 'UTF-8');
}

function positive(string $value, int $max = 100): int
{
    return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]]) ?: 0;
}

function money(string $value): bool
{
    return preg_match('/^\d{1,7}(?:\.\d{1,2})?$/D', $value) === 1;
}

function httpsUrl(string $url): bool
{
    return filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https';
}

function mapEmbed(string $url): bool
{
    return httpsUrl($url) && in_array(parse_url($url, PHP_URL_HOST), ['www.google.com', 'maps.google.com'], true)
        && parse_url($url, PHP_URL_PATH) === '/maps/embed';
}

function photos(): array
{
    $root = dirname(__DIR__);
    $paths = [];
    foreach (['img', 'uploads'] as $directory) {
        if (!is_dir("$root/$directory")) {
            continue;
        }
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$directory", FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->isFile() && preg_match('/\.(?:jpe?g|png|webp|avif)$/iD', $file->getFilename())) {
                $paths[] = substr($file->getPathname(), strlen($root) + 1);
            }
        }
    }
    natcasesort($paths);
    return array_values($paths);
}

function imageUrl(string $path): string
{
    return '/' . implode('/', array_map('rawurlencode', explode('/', $path)));
}

function roomTypes(bool $admin = false): array
{
    return $admin
        ? ['female' => 'Dhomë e përbashkët për gra', 'male' => 'Dhomë e përbashkët për burra', 'private' => 'Dhomë private']
        : ['female' => 'Female Dormitory', 'male' => 'Male Dormitory', 'private' => 'Private Rooms'];
}

require __DIR__ . '/inventory.php';
require __DIR__ . "/content.php";
require __DIR__ . '/views.php';
