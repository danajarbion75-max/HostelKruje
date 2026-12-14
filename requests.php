<?php
declare(strict_types=1);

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

function stayDetails(DateTimeImmutable $today): string
{
    $room = ROOMS[field('room')] ?? null;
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
    $total = $room['rate'] * $nights * ($room['unit'] === 'bed' ? $guests : 1);
    return implode("\n", [
        "Room: {$room['name']}",
        'Check-in: ' . $start->format('Y-m-d'),
        'Check-out: ' . $end->format('Y-m-d'),
        "Guests: $guests",
        "Nights: $nights",
        "Rate: €{$room['rate']} per {$room['unit']} per night",
        "Total: €$total",
        '',
        'Please reply to the guest to confirm availability. No reservation has been made.',
    ]);
}

function handleRequest(DateTimeImmutable $today): never
{
    if (!hash_equals($_SESSION['csrf'], field('csrf'))) {
        respond(403, 'Your session has expired. Refresh the page and try again.');
    }
    $kind = field('kind');
    if (!in_array($kind, ['booking', 'contact'], true) || field('website') !== '') {
        respond(400, 'Please check your form and try again.');
    }
    if (time() - ($_SESSION['sent'][$kind] ?? 0) < 30) {
        respond(429, 'Please wait 30 seconds before sending another request.');
    }

    $name = field('name');
    $email = field('email');
    if (!preg_match('/^[^\x00-\x1f\x7f]{1,100}$/uD', $name)
        || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email)) {
        respond(422, 'Please enter your name and a valid email address.');
    }

    if ($kind === 'booking') {
        $subject = 'Hostel Kruje | Availability request';
        $details = stayDetails($today);
        $success = 'Thanks for your request! We’ll check availability and get back to you as soon as possible. Your stay is only booked once we confirm it.';
    } else {
        $subject = 'Hostel Kruje | Contact form';
        $details = field('message');
        if (!preg_match('/^.{1,3000}$/usD', $details)) {
            respond(422, 'Write a message of up to 3,000 characters.');
        }
        $success = 'Thanks for your message! We’ll get back to you as soon as possible.';
    }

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
