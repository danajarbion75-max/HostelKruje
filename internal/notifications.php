<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function bookingEmail(array $booking): array
{
    $reference = $booking['reference'];
    $accepted = $booking['status'] === 'accepted';
    $title = $accepted ? 'Your reservation is confirmed' : 'An update on your booking request';
    $intro = $accepted
        ? 'We’ve confirmed your stay at Hostel Krujë. We look forward to welcoming you!'
        : 'We couldn’t accommodate your reservation request for the selected dates. If your plans are flexible, reply to ask us about other dates.';
    $name = $booking['guest_name'];
    $rows = ['Reservation reference' => $reference];
    if ($accepted) {
        $rows += [
            'Room' => ROOMS[$booking['room_type']]['name'] ?? $booking['room_type'],
            'Check-in' => (new DateTimeImmutable($booking['check_in']))->format('j F Y'),
            'Check-out' => (new DateTimeImmutable($booking['check_out']))->format('j F Y'),
            'Guests' => $booking['guest_count'],
            'Total' => euros($booking['total']),
            'Payment' => 'Cash at the hostel',
        ];
    }
    $details = '';
    $plain = "$title\n\nHi $name,\n\n$intro\n\n";
    foreach ($rows as $label => $value) {
        $details .= '<tr><th scope="row" align="left" style="padding:8px 12px 8px 0;font-weight:600">'
            . esc($label) . '</th><td style="padding:8px 0;overflow-wrap:anywhere">' . esc($value) . '</td></tr>';
        $plain .= "$label: $value\n";
    }
    $html = '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<body style="margin:0;background:#f0eafa;color:#24163c;font:16px/1.55 Arial,sans-serif">'
        . '<table role="presentation" width="100%" cellspacing="0" style="background:#f0eafa"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="100%" cellspacing="0" style="max-width:580px;background:#fff;border-radius:16px"><tr>'
        . '<td style="padding:18px 24px;background:#582ba9;color:#fff;border-radius:16px 16px 0 0;font-weight:700">Hostel Krujë</td></tr><tr>'
        . '<td style="padding:24px"><h1 style="margin:0 0 16px;font-size:25px;line-height:1.2">' . esc($title) . '</h1>'
        . '<p>Hi ' . esc($name) . ',</p><p>' . esc($intro) . '</p>'
        . '<table width="100%" cellspacing="0" style="text-align:left;border-top:1px solid #e7dff4">' . $details . '</table>'
        . '<p style="margin:24px 0 0">Hostel Krujë<br>Krujë, Albania<br><a href="mailto:info@hostelkruje.com">info@hostelkruje.com</a></p></td></tr></table></td></tr></table></body></html>';
    return [
        'subject' => "$title · $reference",
        'htmlContent' => $html,
        'to' => [['email' => $booking['guest_email'], 'name' => $name]],
        'tags' => [$reference],
    ];
}

function brevoResult(int $http, string|false $body): array
{
    if ($body !== false && $http === 201) {
        $result = json_decode($body, true);
        $id = $result['messageId'] ?? null;
        if (is_string($id) && $id !== '' && strlen($id) <= 255) {
            return ['submitted', $id];
        }
    }
    if ($body !== false && in_array($http, [400, 401, 403, 404, 405, 413, 415, 422, 429], true)) {
        return ['failed', null];
    }
    return ['uncertain', null];
}

function sendBrevo(array $email): array
{
    $cfg = config();
    $key = $cfg['brevo_api_key'] ?? '';
    $sender = $cfg['sender_email'] ?? '';
    if (!function_exists('curl_init') || !is_string($key) || !preg_match('/^[!-~]+$/D', $key)
        || !filter_var($sender, FILTER_VALIDATE_EMAIL)) {
        error_log('HostelKruje Brevo configuration invalid: check API key, sender and cURL');
        return ['failed', null];
    }
    $email['sender'] = ['name' => $cfg['sender_name'] ?? 'Hostel Krujë', 'email' => $sender];
    $email['replyTo'] = ['name' => 'Hostel Krujë', 'email' => 'info@hostelkruje.com'];
    $curl = curl_init('https://api.brevo.com/v3/smtp/email');
    try {
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($email, JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => ['api-key: ' . $key, 'Accept: application/json', 'Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
        ]);
        $body = curl_exec($curl);
        $http = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $result = brevoResult($http, $body);
        if ($result[0] !== 'submitted') {
            $decoded = is_string($body) ? json_decode($body, true) : null;
            $code = is_array($decoded) ? ($decoded['code'] ?? '') : '';
            $safeCode = is_string($code) && preg_match('/^[a-zA-Z0-9_-]{1,80}$/D', $code) ? $code : 'unknown';
            error_log('HostelKruje Brevo HTTP ' . $http . ' code=' . $safeCode . ' curl_errno=' . curl_errno($curl));
        }
        return $result;
    } finally {
        curl_close($curl);
    }
}

function notifyBooking(PDO $db, int $id, int $attempt, string $action, ?callable $transport): void
{
    // Connection-scoped lock, held through the HTTPS request and the result write.
    $lock = 'hostelkruje-mail:' . substr(hash('sha256', config()['dsn']), 0, 20) . ':' . $id;
    $stmt = $db->prepare('SELECT GET_LOCK(?, 0)');
    $stmt->execute([$lock]);
    if ((int) $stmt->fetchColumn() !== 1) {
        return;
    }
    try {
        $stmt = $db->prepare("UPDATE bookings SET email_status = 'uncertain'
            WHERE id = ? AND email_status = 'sending'
            AND email_attempted_at <= TIMESTAMPADD(SECOND, -120, UTC_TIMESTAMP())");
        $stmt->execute([$id]);

        $expected = match ($action) {
            'send' => 'queued',
            'retry' => 'failed',
            'verified-retry', 'verified-submitted' => 'uncertain',
        };
        if ($action === 'verified-submitted') {
            $stmt = $db->prepare("UPDATE bookings SET email_status = 'submitted'
                WHERE id = ? AND status <> 'pending' AND email_status = ? AND email_attempts = ?");
            $stmt->execute([$id, $expected, $attempt]);
            return;
        }
        $stmt = $db->prepare("UPDATE bookings SET email_status = 'sending',
            email_attempts = email_attempts + 1, email_attempted_at = UTC_TIMESTAMP()
            WHERE id = ? AND status <> 'pending' AND email_status = ? AND email_attempts = ?");
        $stmt->execute([$id, $expected, $attempt]);
        if ($stmt->rowCount() !== 1) {
            return;
        }
        $stmt = $db->prepare('SELECT * FROM bookings WHERE id = ?');
        $stmt->execute([$id]);
        $booking = $stmt->fetch();

        try {
            [$state, $messageId] = ($transport ?? 'sendBrevo')(bookingEmail($booking));
        } catch (Throwable $error) {
            operationalError('email submission', $error);
            [$state, $messageId] = ['uncertain', null];
        }
        $stmt = $db->prepare("UPDATE bookings SET email_status = ?, email_message_id = ?
            WHERE id = ? AND email_status = 'sending' AND email_attempts = ?");
        $stmt->execute([$state, $messageId, $id, $attempt + 1]);
    } finally {
        $stmt = $db->prepare('SELECT RELEASE_LOCK(?)');
        $stmt->execute([$lock]);
    }
}
