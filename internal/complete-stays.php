<?php
declare(strict_types=1);

// Optional cPanel cron entry. Never expose a web endpoint or accept a supplied date.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__);
require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/operations.php';

try {
    completeDueStays(db(),hostelToday());
} catch (Throwable $error) {
    operationalError('Përfundimi i rezervimeve dështoi', $error);
    exit(1);
}
