<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/', '/') ?: '/';
$admin = $path === '/admin' || str_starts_with($path, '/admin/');
if ($admin) {
    header('X-Robots-Tag: noindex');
    header('Cache-Control: no-store');
}

try {
    if ($admin) {
        require __DIR__ . '/app/admin.php';
    } else {
        require __DIR__ . '/app/public.php';
    }
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    echo $admin ? 'Ndodhi një gabim. Provoni përsëri më vonë.' : 'Something went wrong. Please try again later.';
}
