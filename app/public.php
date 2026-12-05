<?php
declare(strict_types=1);

$s = content();
$rooms = config() ? query('SELECT r.*, i.path, i.alt FROM rooms r LEFT JOIN room_images i
    ON i.id = (SELECT id FROM room_images WHERE room_id = r.id ORDER BY is_cover DESC,id LIMIT 1) WHERE r.active = 1 ORDER BY r.id')->fetchAll() : [];

if ($path === '/') {
    require __DIR__ . '/home.php';
    return;
}

if ($path === '/booking') {
    $error = '';
    sessionReady();
    $success = $_SESSION['booking_success'] ?? false;
    unset($_SESSION['booking_success']);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            if (!checkCsrf()) {
                throw new DomainException('This form expired. Please try again.');
            }
            if (!config()) {
                throw new DomainException('Booking requests are temporarily unavailable.');
            }
            transaction(static function () {
                $booking = bookingData();
                if (!availableRoom($booking)) {
                    throw new DomainException('We don’t currently have space for those dates and guests. Please try a different stay.');
                }
                saveBooking([...$booking, 'status' => 'pending', 'cash_paid' => '0']);
            });
            $_SESSION['booking_success'] = true;
            redirect('/booking');
        } catch (DomainException $failure) {
            $error = $failure->getMessage();
            http_response_code(422);
        }
    }
    $options = ['' => 'Choose accommodation'];
    foreach ($rooms as $room) {
        $options[$room['type']] = roomTypes()[$room['type']];
    }
    foreach ($rooms as $room) {
        if ($room['type'] === 'private') {
            $options['room-' . $room['id']] = $room['name'];
        }
    }
    $arrival = input('check_in') ?: input('check_in', $_GET);
    $departure = input('check_out') ?: input('check_out', $_GET);
    $guestCount = input('guests') ?: input('guests', $_GET);
    $arrival = dateValid($arrival) ? $arrival : '';
    $departure = dateValid($departure) ? $departure : '';
    head('Request a stay', 'Request a dorm bed or private room at Hostel Krujë. Pay cash at the hostel after manual confirmation.');
    publicHeader($s); ?>
    <main id="main" class="shell inner-page">
        <div class="inner-title"><p class="eyebrow">Booking request</p><h1>Come stay with us.</h1><p><?= e($s['booking_intro']) ?></p></div>
        <div class="booking-grid">
            <section class="form-card" aria-label="Booking details">
                <?php if ($success): ?><div class="notice success" role="status"><h2>Request received</h2><p>Your stay is subject to confirmation. We’ll contact you using the details you provided.</p></div><?php endif; ?>
                <?php if ($error !== ''): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
                <form method="post" class="form-stack">
                    <?= csrf() ?>
                    <div class="grid gap-4 sm:grid-cols-2"><?php
                        field('Check-in', 'check_in', $arrival, 'date', 'required min="' . date('Y-m-d') . '"');
                        field('Check-out', 'check_out', $departure, 'date', 'required min="' . date('Y-m-d', strtotime('+1 day')) . '"');
                        selectField('Accommodation', 'accommodation', $options, input('accommodation') ?: input('room', $_GET));
                        field('Guests', 'guests', (string) (positive($guestCount) ?: 1), 'number', 'required min="1" max="100"');
                        field('Full name', 'full_name', input('full_name'), 'text', 'required maxlength="120" autocomplete="name"');
                        field('Phone / WhatsApp', 'phone', input('phone'), 'tel', 'required maxlength="40" autocomplete="tel"');
                    ?></div>
                    <?php field('Email (optional)', 'email', input('email'), 'email', 'maxlength="254" autocomplete="email"');
                    textarea('Special requests (optional)', 'notes', input('notes')); ?>
                    <p class="form-note">We’ll use your details to handle this request. See our <a href="/privacy-policy">Privacy Policy</a>.</p>
                    <button class="button button-green" type="submit">Send Booking Request <?= icon('arrow') ?></button>
                </form>
            </section>
            <aside class="booking-aside">
                <h2>Before you book</h2><p>We confirm each request personally. Pay in cash at the hostel.</p>
                <?php if ($s['check_in_time'] !== ''): ?><p>Check-in from <?= e($s['check_in_time']) ?></p><?php endif; ?>
                <?php if ($s['check_out_time'] !== ''): ?><p>Check-out by <?= e($s['check_out_time']) ?></p><?php endif; ?>
                <?php paragraphs($s['rules']); ?>
                <a class="text-link" href="/booking-policy">Read the Booking Policy <?= icon('arrow') ?></a>
                <?php if ($rooms): ?>
                    <div class="booking-room-details">
                        <h2>Accommodation details</h2>
                        <?php foreach ($rooms as $room): ?>
                            <details><summary><?= e($room['name']) ?></summary>
                                <p><?= e($room['description']) ?></p>
                                <?php if ($room['amenities'] !== ''): ?><p><?= e($room['amenities']) ?></p><?php endif; ?>
                                <div class="booking-room-photos">
                                    <?php foreach (query('SELECT path,alt FROM room_images WHERE room_id=? ORDER BY is_cover DESC,id LIMIT 6', [$room['id']])->fetchAll() as $image):
                                        photo($image['path'], $image['alt']);
                                    endforeach; ?>
                                </div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </aside>
        </div>
    </main><?php footer($s);
    return;
}

$pages = ['/privacy-policy' => ['Privacy Policy','privacy_policy'], '/booking-policy' => ['Booking Policy','booking_policy']];
$page = $pages[$path] ?? null;
if (!$page) {
    http_response_code(404);
}
$title = $page[0] ?? 'Page not found';
head($title, $title . ' for Hostel Krujë in Albania.');
publicHeader($s); ?>
<main id="main" class="shell inner-page"><article class="prose-card"><h1><?= e($title) ?></h1>
<?php if ($page) {
    paragraphs($s[$page[1]]);
    if ($path === '/booking-policy') { paragraphs($s['rules']); }
} else { ?><p><a href="/">Return to the homepage</a></p><?php } ?>
</article></main><?php footer($s); ?>
