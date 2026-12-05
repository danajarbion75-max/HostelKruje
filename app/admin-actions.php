<?php
declare(strict_types=1);

function statusLabels(): array
{
    return ['pending' => 'Në pritje', 'confirmed' => 'E konfirmuar', 'rejected' => 'E refuzuar',
        'cancelled' => 'E anuluar', 'checked-in' => 'Ka mbërritur', 'checked-out' => 'Është larguar'];
}

function statusOptions(string $status): array
{
    $transitions = [
        'pending' => ['pending','confirmed','rejected','cancelled'],
        'confirmed' => ['confirmed','checked-in','cancelled'],
        'checked-in' => ['checked-in','checked-out','cancelled'],
        'checked-out' => ['checked-out'],
        'rejected' => ['rejected','pending'],
        'cancelled' => ['cancelled','pending'],
    ];
    return array_intersect_key(statusLabels(), array_flip($transitions[$status] ?? ['pending', 'confirmed']));
}

function recordId(string $key = 'id'): int
{
    return positive(input($key), PHP_INT_MAX);
}

function manageBooking(string $action): string
{
    $id = recordId();
    $id = transaction(static function () use ($id, $action) {
        $existing = $id ? query('SELECT * FROM bookings WHERE id = ?', [$id])->fetch() : null;
        if (($id || $action === 'status') && !$existing) {
            throw new DomainException('Rezervimi nuk u gjet.');
        }
        $status = input('status');
        if (!isset(statusOptions($existing['status'] ?? '')[$status])) {
            throw new DomainException('Ky ndryshim i statusit nuk lejohet.');
        }
        $booking = $action === 'status' ? $existing : bookingData(true);
        $cash = $action === 'status' ? $existing['cash_paid'] : (input('cash_paid') ?: '0');
        if (!money((string) $cash)) {
            throw new DomainException('Shuma e pagesës nuk është e vlefshme.');
        }

        if (in_array($status, ['confirmed','checked-in'], true)) {
            $room = availableRoom($booking, $id);
            if (!$room && $existing && $existing['room_id'] && $booking['room_id'] == $existing['room_id']
                && in_array($existing['status'], ['confirmed','checked-in'], true)
                && $booking['check_in'] === $existing['check_in'] && $booking['check_out'] === $existing['check_out']
                && (int) $booking['guests'] === (int) $existing['guests']) {
                $room = query('SELECT * FROM rooms WHERE id = ?', [$existing['room_id']])->fetch();
            }
            if (!$room) {
                throw new DomainException('Nuk ka vende të lira gjatë gjithë periudhës. Ndryshoni dhomën, datat ose numrin e vizitorëve.');
            }
            $booking['room_id'] = $room['id'];
        }
        $id = saveBooking([...$booking, 'status' => $status, 'cash_paid' => $cash], $id);
        query('UPDATE bookings SET seen_at = COALESCE(seen_at, NOW()) WHERE id = ?', [$id]);
        return $id;
    });
    return '/admin/rezervimet?edit=' . $id;
}

function dateRange(): array
{
    $start = input('start_date');
    $end = input('end_date');
    if (!dateValid($start) || !dateValid($end) || $start < '2000-01-01' || $end > '2099-12-31' || $end <= $start
        || (new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days > 366) {
        throw new DomainException('Zgjidhni një periudhë të vlefshme deri në 366 net.');
    }
    return [$start, $end];
}

function roomRecord(int $id): array
{
    return query('SELECT * FROM rooms WHERE id = ?', [$id])->fetch() ?: throw new DomainException('Dhoma nuk u gjet.');
}

function maintainCapacity(array $room, int $capacity, string $type): void
{
    $id = $room['id'];
    if ($type !== $room['type']) {
        if (query('SELECT id FROM bookings WHERE room_id = ? LIMIT 1', [$id])->fetch()
            || query('SELECT id FROM availability_blocks WHERE room_id = ? LIMIT 1', [$id])->fetch()) {
            throw new DomainException('Lloji i një dhome me rezervime ose bllokime ekzistuese nuk mund të ndryshohet.');
        }
    }
    if ($capacity >= $room['capacity']) {
        return;
    }
    $today = date('Y-m-d');
    if (query('SELECT id FROM bookings WHERE room_id = ? AND check_out > ? AND guests > ? AND status IN ' . OCCUPIED . ' LIMIT 1',
        [$id, $today, $capacity])->fetch()) {
        throw new DomainException('Kapaciteti është më i vogël se një rezervim ekzistues.');
    }
    if ($type === 'private') {
        return;
    }
    $events = [];
    $reservations = query('SELECT check_in AS starts, check_out AS ends, guests AS units FROM bookings
        WHERE room_id = ? AND check_out > ? AND status IN ' . OCCUPIED, [$id, $today])->fetchAll();
    $blocks = query('SELECT start_date AS starts,end_date AS ends,units FROM availability_blocks
        WHERE room_id = ? AND end_date > ?', [$id, $today])->fetchAll();
    foreach ([...$reservations, ...$blocks] as $entry) {
        $start = max($entry['starts'], $today);
        $units = $entry['units'] ?? $capacity;
        $events[$start] = ($events[$start] ?? 0) + $units;
        $events[$entry['ends']] = ($events[$entry['ends']] ?? 0) - $units;
    }
    ksort($events);
    $used = 0;
    foreach ($events as $change) {
        $used += $change;
        if ($used > $capacity) {
            throw new DomainException('Kapaciteti përplaset me rezervimet ose bllokimet ekzistuese.');
        }
    }
}

function manageRoom(string $action): string
{
    $id = recordId();
    if ($action === 'room') {
        $name = input('name');
        $type = input('type');
        $description = input('description');
        $amenities = input('amenities');
        $capacity = positive(input('capacity'));
        $rate = input('nightly_rate');
        if ($name === '' || length($name) > 100 || !isset(roomTypes()[$type]) || !$capacity
            || length($description) > 2000 || length($amenities) > 2000 || ($rate !== '' && !money($rate))) {
            throw new DomainException('Kontrolloni emrin, tipin, kapacitetin, përshkrimet dhe çmimin.');
        }
        $values = [$type, $name, $description, $capacity, $rate === '' ? null : $rate, $amenities, (int) (input('active') === '1')];
        $id = transaction(static function () use ($id, $capacity, $type, $values) {
            if ($id) {
                maintainCapacity(roomRecord($id), $capacity, $type);
                query('UPDATE rooms SET type=?,name=?,description=?,capacity=?,nightly_rate=?,amenities=?,active=? WHERE id=?', [...$values, $id]);
                return $id;
            }
            query('INSERT INTO rooms (type,name,description,capacity,nightly_rate,amenities,active) VALUES (?,?,?,?,?,?,?)', $values);
            return (int) db()->lastInsertId();
        });
    } elseif (in_array($action, ['room-image','room-image-cover','room-image-remove'], true)) {
        roomRecord($id);
        if ($action === 'room-image-remove') {
            query('DELETE FROM room_images WHERE id=? AND room_id=?', [recordId('image_id'), $id]);
        } elseif ($action === 'room-image-cover') {
            $photoId = recordId('image_id');
            if (!query('SELECT id FROM room_images WHERE id=? AND room_id=?', [$photoId, $id])->fetch()) {
                throw new DomainException('Fotografia nuk u gjet.');
            }
            query('UPDATE room_images SET is_cover=(id=?) WHERE room_id=?', [$photoId, $id]);
        } else {
            $alt = input('alt');
            if ($alt === '' || length($alt) > 200) {
                throw new DomainException('Vendosni një përshkrim të fotografisë deri në 200 karaktere.');
            }
            $path = input('photo');
            $upload = $_FILES['image'] ?? null;
            if ($upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $path = uploadPhoto($upload);
            } elseif ($path === '' || !in_array($path, photos(), true)) {
                throw new DomainException('Zgjidhni ose ngarkoni një fotografi.');
            }
            try {
                query('INSERT INTO room_images (room_id,path,alt) VALUES (?,?,?)', [$id, $path, $alt]);
            } catch (Throwable $failure) {
                if ($upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    unlink(dirname(__DIR__) . '/' . $path);
                }
                throw $failure;
            }
        }
    } else {
        transaction(static function () use ($id, $action) {
            $room = roomRecord($id);
            if ($action === 'block-remove') {
                query('DELETE FROM availability_blocks WHERE id=? AND room_id=?', [recordId('block_id'), $id]);
                return;
            }
            [$start, $end] = dateRange();
            $units = input('units') === '' ? null : positive(input('units'), capacityUnits($room));
            $reason = input('reason');
            if ($units === 0 || length($reason) > 200 || ($room['type'] === 'private' && $units !== null)) {
                throw new DomainException('Kontrolloni numrin e shtretërve dhe arsyen e bllokimit.');
            }
            $used = roomUsage($room, $start, $end);
            if (max($used) + ($units ?? capacityUnits($room)) > capacityUnits($room)) {
                throw new DomainException('Bllokimi mbivendoset me vende të rezervuara ose të bllokuara.');
            }
            query('INSERT INTO availability_blocks (room_id,start_date,end_date,units,reason) VALUES (?,?,?,?,?)', [$id, $start, $end, $units, $reason]);
        });
    }
    return '/admin/dhomat?edit=' . $id;
}

function uploadPhoto(array $upload): string
{
    $temp = $upload['tmp_name'] ?? '';
    if (($upload['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($temp) || !is_uploaded_file($temp) || filesize($temp) > 8 * 1024 * 1024) {
        throw new DomainException('Ngarkoni një fotografi deri në 8 MB.');
    }
    $info = @getimagesize($temp);
    $formats = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $extension = $formats[$info[2] ?? 0] ?? null;
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temp);
    if (!$extension || $mime !== $info['mime'] || !$info[0] || !$info[1] || $info[0] * $info[1] > 20000000) {
        throw new DomainException('Fotografia duhet të jetë JPG, PNG ose WebP, deri në 20 megapikselë.');
    }
    $path = 'uploads/' . bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($temp, dirname(__DIR__) . '/' . $path)) {
        throw new DomainException('Fotografia nuk mund të ruhej. Kontrolloni dosjen e ngarkimeve.');
    }
    chmod(dirname(__DIR__) . '/' . $path, 0644);
    return $path;
}

function managePricing(string $action): string
{
    if ($action === 'price-remove') {
        query('DELETE FROM seasonal_prices WHERE id = ?', [recordId()]);
    } else {
        $room = roomRecord(recordId('room_id'));
        $rate = input('nightly_rate');
        if (input('kind') === 'base') {
            if ($rate !== '' && !money($rate)) {
                throw new DomainException('Çmimi nuk është i vlefshëm.');
            }
            query('UPDATE rooms SET nightly_rate = ? WHERE id = ?', [$rate === '' ? null : $rate, $room['id']]);
        } else {
            [$start, $end] = dateRange();
            if (!money($rate)) {
                throw new DomainException('Çmimi nuk është i vlefshëm.');
            }
            $id = recordId();
            if ($id) {
                query('UPDATE seasonal_prices SET room_id=?,start_date=?,end_date=?,nightly_rate=? WHERE id=?', [$room['id'], $start, $end, $rate, $id]);
            } else {
                query('INSERT INTO seasonal_prices (room_id,start_date,end_date,nightly_rate) VALUES (?,?,?,?)', [$room['id'], $start, $end, $rate]);
            }
        }
    }
    return '/admin/cmimet';
}

function contentGroups(): array
{
    return ['hero' => 'Kreu', 'rooms' => 'Dhomat', 'amenities' => 'Shërbimet', 'explore' => 'Eksploroni Krujën',
        'gallery' => 'Galeria', 'reviews' => 'Vlerësimet', 'contact' => 'Kontaktet dhe harta',
        'stay' => 'Qëndrimi', 'closing' => 'Pjesa përmbyllëse', 'policies' => 'Politikat'];
}

function manageContent(string $action, string $path): string
{
    if ($action === 'amenity-remove') {
        query('DELETE FROM amenities WHERE id = ?', [recordId()]);
        return '/admin/faqja';
    }
    if ($action === 'amenity') {
        $id = recordId();
        $name = input('name');
        $icon = input('icon');
        $order = filter_var(input('sort_order'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 999]]);
        if ($name === '' || length($name) > 100 || !isset(iconPaths()[$icon]) || $order === false) {
            throw new DomainException('Kontrolloni emrin, ikonën dhe renditjen e shërbimit.');
        }
        $values = [$icon, $name, (int) (input('visible') === '1'), $order];
        if ($id) {
            query('UPDATE amenities SET icon=?,name=?,visible=?,sort_order=? WHERE id=?', [...$values, $id]);
        } else {
            query('INSERT INTO amenities (icon,name,visible,sort_order) VALUES (?,?,?,?)', $values);
        }
        return '/admin/faqja';
    }
    $group = input('group');
    if (!isset(contentGroups()[$group])) {
        throw new DomainException('Pjesa e faqes nuk u gjet.');
    }
    $availablePhotos = photos();
    $values = [];
    foreach (contentFields() as $key => $field) {
        if ($field[0] !== $group || !array_key_exists($key, $_POST)) {
            continue;
        }
        $value = input($key);
        $type = $field[3] ?? 'line';
        $valid = length($value) <= ($type === 'text' ? 8000 : 500);
        if ($valid && $value !== '') {
            $valid = match ($type) {
                'photo' => in_array($value, $availablePhotos, true),
                'url' => httpsUrl($value),
                'embed' => mapEmbed($value),
                'email' => (bool) filter_var($value, FILTER_VALIDATE_EMAIL),
                'rating' => money($value) && (float) $value <= 5,
                'count' => preg_match('/^\d{1,9}$/D', $value) === 1,
                'phone' => preg_match('/^\+?[\d ().-]{6,39}$/D', $value) === 1 && strlen(preg_replace('/\D/', '', $value)) >= 6,
                'time' => preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $value) === 1,
                default => true,
            };
        }
        if (!$valid) {
            throw new DomainException('Vlera nuk është e vlefshme për fushën “' . $field[1] . '”.');
        }
        $values[$key] = $value;
    }
    transaction(static function () use ($values) {
        foreach ($values as $key => $value) {
            query('INSERT INTO website_settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?',
                [$key, $value, $value]);
        }
    });
    return ($path === '/admin/cilesimet' ? '/admin/cilesimet' : '/admin/faqja') . '#' . $group;
}
