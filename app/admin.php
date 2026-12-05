<?php
declare(strict_types=1);

sessionReady();
if (!config()) {
    http_response_code(503);
    head('Konfigurimi', '', true);
    ?><main id="main" class="shell inner-page"><h1>Paneli i administrimit</h1><p>Lidhja me bazën e të dhënave duhet konfiguruar.</p></main></body></html><?php
    return;
}

require __DIR__ . '/admin-auth.php';
require __DIR__ . '/admin-actions.php';
require __DIR__ . '/admin-views.php';

$adminUser = signedInAdmin();
if (!$adminUser || in_array($path, ['/admin/hyrje','/admin/aktivizim'], true)) {
    if ($adminUser) {
        redirect('/admin');
    }
    authPage($path);
    return;
}

$routes = [
    '/admin' => 'Paneli kryesor',
    '/admin/rezervimet' => 'Rezervimet',
    '/admin/kalendari' => 'Kalendari',
    '/admin/dhomat' => 'Dhomat',
    '/admin/cmimet' => 'Çmimet',
    '/admin/faqja' => 'Faqja',
    '/admin/cilesimet' => 'Cilësimet',
];
if (!isset($routes[$path])) {
    http_response_code(404);
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($routes[$path])) {
    try {
        if (!checkCsrf()) {
            throw new DomainException('Formulari ka skaduar. Provoni përsëri.');
        }
        $action = input('action');
        $destination = match ($action) {
            'logout' => signOut(),
            'password' => updatePassword($adminUser),
            'booking', 'status' => manageBooking($action),
            'room', 'room-image', 'room-image-cover', 'room-image-remove', 'block', 'block-remove' => manageRoom($action),
            'price', 'price-remove' => managePricing($action),
            'content', 'amenity', 'amenity-remove' => manageContent($action, $path),
            default => throw new DomainException('Veprim i panjohur.'),
        };
        $_SESSION['admin_notice'] = 'Ndryshimet u ruajtën.';
        redirect($destination);
    } catch (DomainException $failure) {
        $error = $failure->getMessage();
        http_response_code(422);
    }
}

$notice = $_SESSION['admin_notice'] ?? '';
unset($_SESSION['admin_notice']);
adminHeader($routes, $path, $routes[$path] ?? 'Faqja nuk u gjet');
if ($notice !== '') {
    ?><p class="notice success" role="status"><?= e($notice) ?></p><?php
}
if ($error !== '') {
    ?><p class="notice error" role="alert"><?= e($error) ?></p><?php
}

match ($path) {
    '/admin' => dashboardPage(),
    '/admin/rezervimet' => bookingsPage(),
    '/admin/kalendari' => calendarPage(),
    '/admin/dhomat' => roomsPage(),
    '/admin/cmimet' => pricesPage(),
    '/admin/faqja', '/admin/cilesimet' => contentPage($path === '/admin/cilesimet'),
    default => null,
};
?></main></body></html>
