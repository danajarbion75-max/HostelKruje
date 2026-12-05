<?php
declare(strict_types=1);

const OCCUPIED = "('confirmed','checked-in')";

function roomUsage(array $room, string $start, string $end, int $skipBooking = 0): array
{
    $params = [$room['id'], $end, $start];
    $bookings = query('SELECT check_in AS starts, check_out AS ends, guests AS units FROM bookings
        WHERE room_id = ? AND check_in < ? AND check_out > ? AND status IN ' . OCCUPIED . ' AND id <> ?',
        [...$params, $skipBooking])->fetchAll();
    $blocks = query('SELECT start_date AS starts, end_date AS ends, units FROM availability_blocks
        WHERE room_id = ? AND start_date < ? AND end_date > ?', $params)->fetchAll();
    $usage = [];
    foreach (nights($start, $end) as $night) {
        $day = $night->format('Y-m-d');
        $usage[$day] = 0;
        foreach ([...$bookings, ...$blocks] as $entry) {
            if ($entry['starts'] <= $day && $day < $entry['ends']) {
                $usage[$day] += $entry['units'] === null || $room['type'] === 'private' ? capacityUnits($room) : (int) $entry['units'];
            }
        }
    }
    return $usage;
}

function capacityUnits(array $room): int
{
    return $room['type'] === 'private' ? 1 : (int) $room['capacity'];
}

function roomFits(array $room, array $booking, int $skip = 0): bool
{
    if ($room['capacity'] < $booking['guests']) {
        return false;
    }
    $used = roomUsage($room, $booking['check_in'], $booking['check_out'], $skip);
    $units = $room['type'] === 'private' ? 1 : $booking['guests'];
    return max($used) + $units <= capacityUnits($room);
}

function availableRoom(array $booking, int $skip = 0): ?array
{
    $rooms = query('SELECT * FROM rooms WHERE active = 1 AND type = ? ORDER BY id', [$booking['type']])->fetchAll();
    foreach ($rooms as $room) {
        if (($booking['room_id'] === null || $booking['room_id'] == $room['id']) && roomFits($room, $booking, $skip)) {
            return $room;
        }
    }
    return null;
}

function bookingData(bool $admin = false): array
{
    $fields = ['check_in', 'check_out', 'full_name', 'phone', 'email', 'notes'];
    $values = [];
    foreach ($fields as $field) {
        $values[$field] = input($field);
    }
    $roomInput = $admin ? input('room_id') : input('accommodation');
    $values['type'] = $admin ? input('type') : $roomInput;
    $values['room_id'] = null;
    if (($admin && $roomInput !== '') || (!$admin && str_starts_with($roomInput, 'room-'))) {
        $roomId = positive($admin ? $roomInput : substr($roomInput, 5), PHP_INT_MAX);
        $room = query('SELECT * FROM rooms WHERE id = ?', [$roomId])->fetch();
        if (!$room || (!$admin && !$room['active'])) {
            throw new DomainException($admin ? 'Dhoma nuk u gjet.' : 'Please choose an available accommodation type.');
        }
        $values['type'] = $room['type'];
        $values['room_id'] = $roomId;
    }

    $values['guests'] = positive(input('guests'));
    $start = $values['check_in'];
    $end = $values['check_out'];
    if (!dateValid($start) || !dateValid($end) || $start < '2000-01-01' || $end > '2099-12-31'
        || $end <= $start || (!$admin && $start < date('Y-m-d'))
        || (new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days > 366) {
        throw new DomainException($admin ? 'Zgjidhni data të vlefshme për një qëndrim deri në 366 net.' : 'Choose a valid future stay of up to 366 nights.');
    }
    if (!isset(roomTypes()[$values['type']]) || !$values['guests']) {
        throw new DomainException($admin ? 'Zgjidhni llojin e dhomës dhe numrin e vizitorëve.' : 'Choose an accommodation type and a valid guest count.');
    }
    if ($values['full_name'] === '' || length($values['full_name']) > 120
        || !preg_match('/^\+?[\d ().-]{6,39}$/D', $values['phone'])
        || !preg_match('/^\d{6,18}$/D', preg_replace('/\D/', '', $values['phone']))) {
        throw new DomainException($admin ? 'Vendosni emrin dhe një numër telefoni të vlefshëm.' : 'Enter your full name and a valid phone or WhatsApp number.');
    }
    if (($values['email'] !== '' && (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || length($values['email']) > 254))
        || length($values['notes']) > 2000) {
        throw new DomainException($admin ? 'Kontrolloni adresën e emailit dhe gjatësinë e shënimeve.' : 'Check the email address and keep special requests under 2,000 characters.');
    }
    return $values;
}

function saveBooking(array $booking, int $id = 0): int
{
    $columns = ['type','room_id','check_in','check_out','guests','full_name','phone','email','notes','status','cash_paid'];
    $params = [];
    foreach ($columns as $key) {
        $params[] = $booking[$key];
    }
    if ($id) {
        query('UPDATE bookings SET ' . implode(' = ?, ', $columns) . ' = ? WHERE id = ?', [...$params, $id]);
        return $id;
    }
    query('INSERT INTO bookings (' . implode(',', $columns) . ') VALUES (' . implode(',', array_fill(0, count($columns), '?')) . ')', $params);
    return (int) db()->lastInsertId();
}

function stayPrice(array $booking): ?float
{
    if (!$booking['room_id']) {
        return null;
    }
    $room = query('SELECT * FROM rooms WHERE id = ?', [$booking['room_id']])->fetch();
    $prices = query('SELECT * FROM seasonal_prices WHERE room_id = ? AND start_date < ? AND end_date > ? ORDER BY id DESC',
        [$room['id'], $booking['check_out'], $booking['check_in']])->fetchAll();
    $total = 0;
    foreach (nights($booking['check_in'], $booking['check_out']) as $night) {
        $day = $night->format('Y-m-d');
        $rate = $room['nightly_rate'];
        foreach ($prices as $price) {
            if ($price['start_date'] <= $day && $day < $price['end_date']) {
                $rate = $price['nightly_rate'];
                break;
            }
        }
        if ($rate === null) {
            return null;
        }
        $total += (float) $rate;
    }
    return $total * ($room['type'] === 'private' ? 1 : $booking['guests']);
}
