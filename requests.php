<?php
declare(strict_types=1);

require_once __DIR__ . '/internal/bootstrap.php';

const INBOX = 'info@hostelkruje.com';
const ROOM_TYPES = [
    'dorm' => ['name' => 'Shared dorms', 'rate' => 12, 'unit' => 'bed', 'capacity' => 6],
    'private' => ['name' => 'Private rooms', 'rate' => 25, 'unit' => 'room', 'capacity' => 2],
];
const ROOMS = [
    'dorm-men' => [...ROOM_TYPES['dorm'], 'name' => 'Men’s shared dorm'],
    'dorm-women' => [...ROOM_TYPES['dorm'], 'name' => 'Women’s shared dorm'],
    'private' => [...ROOM_TYPES['private'], 'name' => 'Private dorm'],
];

function respond(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => $status === 200, 'message' => $message]);
    exit;
}

function field(string $key): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || str_contains($value, "\0")) {
        respond(422, 'Please check your form and try again.');
    }
    return trim($value);
}

function stayDate(string $field): DateTimeImmutable
{
    $value = field($field);
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
    if (!$date || $date->format('Y-m-d') !== $value) {
        respond(422, 'Choose a valid check-in and check-out date.');
    }
    return $date;
}

function bookingDetails(DateTimeImmutable $today): array
{
    $type = field('room');
    $room = ROOMS[$type] ?? null;
    $guests = filter_var(field('guests'), FILTER_VALIDATE_INT);
    if (!$room || !$guests || $guests < 1 || $guests > $room['capacity']) {
        respond(422, 'Check the room type and number of guests.');
    }
    $start = stayDate('check_in');
    $end = stayDate('check_out');
    if ($start < $today || $end <= $start) {
        respond(422, 'Choose a check-in date from today onwards and check out at least one day later.');
    }
    $nights = $start->diff($end)->days;
    return [
        'room_type' => $type,
        'guest_count' => $guests,
        'check_in' => $start->format('Y-m-d'),
        'check_out' => $end->format('Y-m-d'),
        'nights' => $nights,
        'nightly_rate' => $room['rate'],
        'total' => $room['rate'] * $nights * ($room['unit'] === 'bed' ? $guests : 1),
    ];
}

function saveBooking(DateTimeImmutable $today, string $name, string $email): never
{
    $stay = bookingDetails($today);
    try {
        $db = db();
        if (!takeRateLimit($db, 'booking-ip', protectedIp(), 20, 3600)) {
            respond(429, 'Too many requests. Please try again later.');
        }
        $key = hash_hmac('sha256', json_encode([
            strtolower($email), $stay['room_type'], $stay['guest_count'], $stay['check_in'], $stay['check_out'],
        ], JSON_THROW_ON_ERROR), config()['app_secret'], true);
        $owner = hash_hmac('sha256', $_SESSION['csrf'], config()['app_secret'], true);
        $find = $db->prepare('SELECT reference, request_owner FROM bookings WHERE request_key = ?');
        $find->execute([$key]);
        $existing = $find->fetch();
        if (!$existing) {
            if (!takeRateLimit($db, 'booking-email', strtolower($email), 6, 3600)) {
                respond(429, 'Too many requests. Please try again later.');
            }
            $reference = 'HK-' . strtoupper(bin2hex(random_bytes(8)));
            $insert = $db->prepare('INSERT INTO bookings
                (reference, request_key, request_owner, guest_name, guest_email, room_type, guest_count,
                 check_in, check_out, nights, nightly_rate, total, submitted_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())
                ON DUPLICATE KEY UPDATE id = id');
            $insert->execute([$reference, $key, $owner, $name, $email, ...array_values($stay)]);
            $find->execute([$key]);
            $existing = $find->fetch();
        }
        if (!$existing) {
            throw new RuntimeException('Booking insert could not be verified.');
        }
        // Only the submitting browser session receives the reference.
        $receipt = hash_equals($existing['request_owner'], $owner) ? ' Your reference is ' . $existing['reference'] . '.' : '';
        respond(200, 'Request saved.' . $receipt
            . ' A request is not a confirmed reservation. We’ll email you once the hostel has reviewed it.');
    } catch (Throwable $error) {
        operationalError('booking storage', $error);
        respond(503, 'We couldn’t save your request. Please try again.');
    }
}

function handleRequest(DateTimeImmutable $today): never
{
    if (!hash_equals($_SESSION['csrf'] ?? '', field('csrf')) || empty($_SESSION['csrf'])) {
        respond(403, 'Your session has expired. Refresh the page and try again.');
    }
    $kind = field('kind');
    if (!in_array($kind, ['booking', 'contact'], true) || field('website') !== '') {
        respond(400, 'Please check your form and try again.');
    }
    if ($kind === 'contact' && time() - ($_SESSION['sent'][$kind] ?? 0) < 30) {
        respond(429, 'Please wait 30 seconds before sending another request.');
    }

    $name = field('name');
    $email = field('email');
    if (!preg_match('/^[^\x00-\x1f\x7f]{1,100}$/uD', $name)
        || ($kind === 'booking' && strlen($email) > 254)
        || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email)) {
        respond(422, 'Please enter your name and a valid email address.');
    }

    if ($kind === 'booking') {
        if (!httpsRequest() && !localServer()) {
            respond(403, 'Please use the secure HTTPS site to send your request.');
        }
        session_write_close();
        saveBooking($today, $name, $email);
    }

    $subject = 'Hostel Kruje | Contact form';
    $details = field('message');
    if (!preg_match('/^.{1,3000}$/usD', $details)) {
        respond(422, 'Write a message of up to 3,000 characters.');
    }
    $success = 'Thanks for your message! We’ll get back to you as soon as possible.';

    $body = "Name: $name\nEmail: $email\n\n$details";
    $body = preg_replace('/\r\n?|\n/', "\r\n", $body);
    $headers = [
        'From' => 'Hostel Kruje <' . INBOX . '>',
        'Reply-To' => $email,
        'MIME-Version' => '1.0',
        'Content-Type' => 'text/plain; charset=UTF-8',
        'Content-Transfer-Encoding' => 'quoted-printable',
    ];
    if (!function_exists('mail') || !@mail(INBOX, $subject, quoted_printable_encode($body), $headers)) {
        respond(503, 'We couldn’t send your message. Open the email draft below and send it to us. We’ll get back to you as soon as possible.');
    }
    $_SESSION['sent'][$kind] = time();
    respond(200, $success);
}
