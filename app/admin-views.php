<?php
declare(strict_types=1);

function adminHeader(array $routes, string $active, string $title): void
{
    head($title, '', true); ?>
    <header class="admin-header"><div class="shell admin-top">
        <a class="brand" href="/admin"><img src="/assets/logo.svg" width="40" height="40" alt=""><span>Hostel Krujë</span></a>
        <form action="/admin" method="post"><?= csrf() ?><button name="action" value="logout" class="button button-outline">Dil</button></form>
    </div><nav class="shell admin-nav" aria-label="Menuja e administrimit">
        <?php foreach ($routes as $url => $label): ?><a href="<?= e($url) ?>" <?= $url === $active ? 'aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach; ?>
    </nav></header>
    <main id="main" class="shell admin-page"><h1><?= e($title) ?></h1>
    <?php
}

function actionFields(string $action, int $id = 0): void
{
    echo csrf(); ?>
    <input type="hidden" name="action" value="<?= e($action) ?>">
    <?php if ($id): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif;
}

function statusTag(string $status): void
{
    ?><span class="status status-<?= e($status) ?>"><?= e(statusLabels()[$status]) ?></span><?php
}

function adminBookingList(array $rows): void
{
    if (!$rows) {
        ?><p class="muted">Nuk ka rezervime.</p><?php
        return;
    }
    ?><ul class="booking-list">
        <?php foreach ($rows as $row): ?>
        <li>
            <div><a class="text-link" href="/admin/rezervimet?edit=<?= e($row['id']) ?>"><?= e($row['full_name']) ?></a>
            <p><?= e($row['room_name'] ?? roomTypes(true)[$row['type']]) ?> · <?= e($row['guests']) ?> vizitorë</p></div>
            <div><?= e($row['check_in']) ?> – <?= e($row['check_out']) ?></div>
            <div><?php statusTag($row['status']); ?></div>
        </li>
        <?php endforeach; ?>
    </ul><?php
}

function dashboardPage(): void
{
    $today = date('Y-m-d');
    $statistics = [
        'Rezervime në pritje' => query("SELECT COUNT(*) FROM bookings WHERE status='pending'")->fetchColumn(),
        'Mbërritje sot' => query('SELECT COUNT(*) FROM bookings WHERE check_in=? AND status IN ' . OCCUPIED, [$today])->fetchColumn(),
        'Largime sot' => query("SELECT COUNT(*) FROM bookings WHERE check_out=? AND status IN ('confirmed','checked-in','checked-out')", [$today])->fetchColumn(),
        'Dhoma aktive' => query('SELECT COUNT(*) FROM rooms WHERE active=1')->fetchColumn(),
        'Rezervime gjithsej' => query('SELECT COUNT(*) FROM bookings')->fetchColumn(),
    ];
    $new = query('SELECT * FROM bookings WHERE seen_at IS NULL ORDER BY id DESC LIMIT 20')->fetchAll();
    ?>
    <div class="stats-grid"><?php foreach ($statistics as $label => $total): ?><div class="admin-card"><span><?= e($label) ?></span><strong><?= e($total) ?></strong></div><?php endforeach; ?></div>
    <section class="admin-card"><h2>Njoftimet për rezervimet e reja</h2>
        <?php if ($new): ?><p class="muted">Hapni një rezervim për ta shënuar si të parë.</p><?php endif; ?>
        <?php adminBookingList($new); ?>
    </section>
    <div class="admin-two">
        <section class="admin-card"><h2>Mbërritjet e sotme</h2><?php adminBookingList(query('SELECT * FROM bookings WHERE check_in=? AND status IN ' . OCCUPIED . ' ORDER BY id', [$today])->fetchAll()); ?></section>
        <section class="admin-card"><h2>Largimet e sotme</h2><?php adminBookingList(query("SELECT * FROM bookings WHERE check_out=? AND status IN ('confirmed','checked-in','checked-out') ORDER BY id", [$today])->fetchAll()); ?></section>
    </div><?php
}

function bookingsPage(): void
{
    $edit = positive(input('edit', $_GET), PHP_INT_MAX);
    $creating = isset($_GET['new']);
    if ($edit || $creating) {
        bookingEditor($edit);
        return;
    }
    $filter = input('status', $_GET);
    $page = positive(input('page', $_GET), 1000000) ?: 1;
    $offset = ($page - 1) * 35;
    $sql = 'SELECT b.*, r.name AS room_name FROM bookings b LEFT JOIN rooms r ON r.id = b.room_id';
    $params = [];
    if (isset(statusLabels()[$filter])) {
        $sql .= ' WHERE b.status=?';
        $params[] = $filter;
    } else {
        $filter = '';
    }
    $rows = query($sql . " ORDER BY b.id DESC LIMIT 36 OFFSET $offset", $params)->fetchAll();
    ?>
    <div class="admin-tools">
        <form class="inline-form" method="get"><?php selectField('Statusi', 'status', ['' => 'Të gjitha', ...statusLabels()], $filter); ?><button class="button button-outline">Filtro</button></form>
        <a class="button button-green" href="/admin/rezervimet?new=1">Shto rezervim</a>
    </div>
    <section class="admin-card">
        <?php adminBookingList(array_slice($rows, 0, 35)); ?>
        <nav class="admin-tools" aria-label="Faqet e rezervimeve">
            <?php if ($page > 1): ?><a class="text-link" href="?status=<?= e($filter) ?>&amp;page=<?= $page - 1 ?>">Faqja e mëparshme</a><?php endif; ?>
            <?php if (count($rows) > 35): ?><a class="text-link" href="?status=<?= e($filter) ?>&amp;page=<?= $page + 1 ?>">Faqja tjetër</a><?php endif; ?>
        </nav>
    </section><?php
}

function bookingEditor(int $edit): void
{
    $existing = $edit ? query('SELECT * FROM bookings WHERE id = ?', [$edit])->fetch() : null;
    if ($edit && !$existing) {
        ?><p>Rezervimi nuk u gjet.</p><?php
        return;
    }
    if ($existing && $_SERVER['REQUEST_METHOD'] === 'GET' && $existing['seen_at'] === null) {
        query('UPDATE bookings SET seen_at = NOW() WHERE id=? AND seen_at IS NULL', [$edit]);
    }
    $booking = $existing ?: ['type' => 'private','status' => 'pending','guests' => '1','cash_paid' => '0'];
    if (input('action') === 'booking') {
        foreach (['type','room_id','check_in','check_out','guests','full_name','phone','email','notes','status','cash_paid'] as $key) {
            $booking[$key] = input($key);
        }
    }
    $options = ['' => 'Cakto automatikisht sipas llojit'];
    foreach (query('SELECT * FROM rooms ORDER BY active DESC,id')->fetchAll() as $room) {
        $options[$room['id']] = adminRoomName($room) . ($room['active'] ? '' : ' (joaktive)');
    }
    $total = $existing ? stayPrice($existing) : null;
    ?>
    <a href="/admin/rezervimet" class="text-link">Kthehu te rezervimet</a>
    <div class="admin-two editor-grid">
    <section class="admin-card">
        <h2><?= $edit ? 'Rezervimi nr. ' . $edit : 'Rezervim manual' ?></h2>
        <form method="post" class="form-stack"><?php actionFields('booking', $edit); ?>
            <div class="grid gap-4 sm:grid-cols-2">
                <?php selectField('Lloji', 'type', roomTypes(true), $booking['type']);
                selectField('Dhoma', 'room_id', $options, (string) ($booking['room_id'] ?? ''));
                field('Data e mbërritjes', 'check_in', (string) ($booking['check_in'] ?? ''), 'date', 'required');
                field('Data e largimit', 'check_out', (string) ($booking['check_out'] ?? ''), 'date', 'required');
                field('Numri i vizitorëve', 'guests', (string) $booking['guests'], 'number', 'required min="1" max="100"');
                selectField('Statusi', 'status', statusOptions($existing['status'] ?? ''), $booking['status']);
                field('Emri i plotë', 'full_name', (string) ($booking['full_name'] ?? ''), 'text', 'required maxlength="120"');
                field('Telefoni / WhatsApp', 'phone', (string) ($booking['phone'] ?? ''), 'tel', 'required maxlength="40"');
                field('Emaili (opsional)', 'email', (string) ($booking['email'] ?? ''), 'email', 'maxlength="254"');
                field('Pagesa e marrë në dorë (€)', 'cash_paid', (string) $booking['cash_paid'], 'number', 'min="0" step="0.01"'); ?>
            </div>
            <?php textarea('Kërkesat dhe shënimet', 'notes', (string) ($booking['notes'] ?? '')); ?>
            <button class="button button-green">Ruaj rezervimin</button>
        </form>
    </section>
    <?php if ($existing): ?><aside class="admin-card">
        <h2>Veprime të shpejta</h2><?php statusTag($existing['status']); ?>
        <?php if ($total !== null): ?><p>Vlera sipas tarifave aktuale: <?= e(number_format($total, 2)) ?> €</p><?php endif; ?>
        <p>Pagesa e regjistruar: <?= e(number_format((float) $existing['cash_paid'], 2)) ?> €</p>
        <div class="quick-links"><a class="button button-outline" href="tel:<?= e(preg_replace('/[^+\d]/', '', $existing['phone'])) ?>">Telefono</a>
        <?php external('https://wa.me/' . preg_replace('/\D/', '', $existing['phone']), 'WhatsApp', 'button button-outline'); ?></div>
        <?php $labels = ['pending' => 'Kthe në pritje', 'confirmed' => 'Prano', 'rejected' => 'Refuzo', 'cancelled' => 'Anulo', 'checked-in' => 'Shëno mbërritjen', 'checked-out' => 'Shëno largimin']; ?>
        <form class="quick-links" method="post"><?php actionFields('status', $edit); ?>
            <?php foreach (statusOptions($existing['status']) as $value => $label): if ($value !== $existing['status']): ?>
                <button class="button <?= $value === 'confirmed' ? 'button-green' : 'button-outline' ?>" name="status" value="<?= e($value) ?>"><?= e($labels[$value]) ?></button>
            <?php endif; endforeach; ?>
        </form>
    </aside><?php endif; ?>
    </div><?php
}

function calendarPage(): void
{
    $start = input('start', $_GET);
    if (!dateValid($start) || $start < '2000-01-01' || $start > '2099-12-01') {
        $start = date('Y-m-d');
    }
    $first = new DateTimeImmutable($start);
    $end = $first->modify('+14 days')->format('Y-m-d');
    $days = iterator_to_array(nights($start, $end));
    $rooms = query('SELECT * FROM rooms ORDER BY active DESC,id')->fetchAll();
    ?>
    <div class="admin-tools">
        <form method="get" class="inline-form"><?php field('Data e fillimit', 'start', $start, 'date'); ?><button class="button button-outline">Shfaq</button></form>
        <div class="quick-links"><a class="button button-outline" href="?start=<?= $first->modify('-14 days')->format('Y-m-d') ?>">14 ditë më parë</a><a class="button button-outline" href="?start=<?= e($end) ?>">14 ditët e ardhshme</a></div>
    </div>
    <section class="admin-card"><h2>Vendet e lira për natë</h2><p class="muted">Për dhomat private numërohet dhoma e plotë. Për dhomat e përbashkëta numërohen shtretërit.</p>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Tabela e disponueshmërisë"><table class="calendar-table">
            <thead><tr><th scope="col">Dhoma</th><?php foreach ($days as $day): ?><th scope="col"><?= $day->format('d/m') ?></th><?php endforeach; ?></tr></thead>
            <tbody><?php foreach ($rooms as $room):
                $usage = roomUsage($room, $start, $end); ?><tr>
                <th scope="row"><?= e(adminRoomName($room)) ?><?= $room['active'] ? '' : ' (joaktive)' ?></th>
                <?php foreach ($usage as $used): $free = (int) $room['active'] * max(0, capacityUnits($room) - $used); ?>
                    <td class="<?= $free ? 'calendar-free' : 'calendar-full' ?>"><?= $free ?></td>
                <?php endforeach; ?></tr><?php endforeach; ?></tbody>
        </table></div>
    </section>
    <section class="admin-card"><h2>Rezervimet në këtë periudhë</h2>
        <?php adminBookingList(query('SELECT b.*, r.name AS room_name FROM bookings b LEFT JOIN rooms r ON r.id=b.room_id
            WHERE check_in < ? AND check_out > ? AND status IN ' . OCCUPIED . ' ORDER BY check_in,id', [$end, $start])->fetchAll()); ?>
    </section><?php
}

function adminRoomName(array $room): string
{
    return match ($room['name']) {
        'Female Dormitory' => 'Dhoma e përbashkët për gra',
        'Male Dormitory' => 'Dhoma e përbashkët për burra',
        'Private Room 1' => 'Dhoma private 1',
        'Private Room 2' => 'Dhoma private 2',
        'Private Room 3' => 'Dhoma private 3',
        default => $room['name'],
    };
}

function photoOptions(): array
{
    $options = ['' => 'Pa fotografi'];
    foreach (photos() as $path) {
        $options[$path] = $path;
    }
    return $options;
}

function roomsPage(): void
{
    $edit = positive(input('edit', $_GET), PHP_INT_MAX);
    $creating = isset($_GET['new']);
    if (!$edit && !$creating) {
        ?><div class="admin-tools"><a class="button button-green" href="?new=1">Shto dhomë</a></div>
        <section class="admin-card"><ul class="booking-list">
        <?php foreach (query('SELECT * FROM rooms ORDER BY id')->fetchAll() as $room): ?><li>
            <div><a class="text-link" href="?edit=<?= e($room['id']) ?>"><?= e(adminRoomName($room)) ?></a><p><?= e(roomTypes(true)[$room['type']]) ?></p></div>
            <span>Kapaciteti: <?= e($room['capacity']) ?></span><span><?= $room['active'] ? 'Aktive' : 'Joaktive' ?></span>
        </li><?php endforeach; ?></ul></section><?php
        return;
    }
    $room = $edit ? query('SELECT * FROM rooms WHERE id=?', [$edit])->fetch() : ['name' => '', 'type' => 'private', 'capacity' => 1, 'description' => '', 'amenities' => '', 'nightly_rate' => '', 'active' => 1];
    if (!$room) {
        ?><p>Dhoma nuk u gjet.</p><?php
        return;
    }
    if (input('action') === 'room') {
        foreach (array_keys($room) as $key) {
            if (isset($_POST[$key]) || $key === 'active') {
                $room[$key] = input($key);
            }
        }
    }
    ?><a href="/admin/dhomat" class="text-link">Kthehu te dhomat</a>
    <div class="admin-two editor-grid">
        <section class="admin-card"><h2><?= $edit ? 'Modifiko dhomën' : 'Dhomë e re' ?></h2>
            <form method="post" class="form-stack"><?php actionFields('room', $edit); ?>
                <?php field('Emri publik në anglisht', 'name', $room['name'], 'text', 'required maxlength="100"');
                selectField('Lloji', 'type', roomTypes(true), $room['type']); ?>
                <div class="grid gap-4 sm:grid-cols-2">
                    <?php field('Kapaciteti', 'capacity', (string) $room['capacity'], 'number', 'required min="1" max="100"');
                    field('Çmimi bazë për natë (€)', 'nightly_rate', (string) $room['nightly_rate'], 'number', 'min="0" step="0.01"'); ?>
                </div>
                <?php textarea('Përshkrimi publik në anglisht', 'description', $room['description']);
                textarea('Shërbimet e dhomës në anglisht', 'amenities', $room['amenities']); ?>
                <label class="check-field"><input name="active" type="checkbox" value="1" <?= $room['active'] ? 'checked' : '' ?>> Dhoma është aktive</label>
                <button class="button button-green">Ruaj dhomën</button>
            </form>
        </section>
        <?php if ($edit): ?><div class="form-stack">
        <section class="admin-card"><h2>Fotografitë</h2>
            <p class="muted">Fotografia kryesore përdoret në kartën e dhomës. Fotografitë e ngarkuara mund të përzgjidhen edhe te faqja.</p>
            <ul class="admin-media"><?php foreach (query('SELECT * FROM room_images WHERE room_id=? ORDER BY is_cover DESC,id', [$edit])->fetchAll() as $image): ?>
                <li><?php photo($image['path'], $image['alt']); ?><span><?= e($image['alt']) ?></span>
                <div class="quick-links">
                    <?php if (!$image['is_cover']): ?><form method="post"><?php actionFields('room-image-cover', $edit); ?><input type="hidden" name="image_id" value="<?= e($image['id']) ?>"><button class="button button-outline">Bëje kryesore</button></form>
                    <?php else: ?><span class="status">Kryesore</span><?php endif; ?>
                    <form method="post"><?php actionFields('room-image-remove', $edit); ?><input type="hidden" name="image_id" value="<?= e($image['id']) ?>"><button class="button button-outline">Hiq</button></form>
                </div></li>
            <?php endforeach; ?></ul>
            <form class="form-stack" method="post" enctype="multipart/form-data"><?php actionFields('room-image', $edit); ?>
                <?php selectField('Zgjidh fotografi ekzistuese', 'photo', photoOptions());
                field('Ose ngarko fotografi', 'image', '', 'file', 'accept="image/jpeg,image/png,image/webp"');
                field('Përshkrimi i fotografisë në anglisht', 'alt', '', 'text', 'required maxlength="200"'); ?>
                <button class="button button-green">Shto fotografi</button>
            </form>
        </section>
        <section class="admin-card"><h2>Datat e bllokuara</h2>
            <ul class="compact-list"><?php foreach (query('SELECT * FROM availability_blocks WHERE room_id=? ORDER BY start_date DESC', [$edit])->fetchAll() as $block): ?>
                <li><span><?= e($block['start_date']) ?> – <?= e($block['end_date']) ?> · <?= $block['units'] === null ? 'E gjithë dhoma' : e($block['units']) . ' shtretër' ?> <?= e($block['reason']) ?></span>
                <form method="post"><?php actionFields('block-remove', $edit); ?><input type="hidden" name="block_id" value="<?= e($block['id']) ?>"><button class="button button-outline">Hiq</button></form></li>
            <?php endforeach; ?></ul>
            <form class="form-stack" method="post"><?php actionFields('block', $edit); ?>
                <div class="grid gap-4 sm:grid-cols-2"><?php field('Nga data', 'start_date', input('start_date'), 'date', 'required');
                field('Deri më (pa këtë natë)', 'end_date', input('end_date'), 'date', 'required'); ?></div>
                <?php if ($room['type'] !== 'private'): field('Shtretërit (lëreni bosh për të gjithë)', 'units', input('units'), 'number', 'min="1" max="' . e($room['capacity']) . '"'); endif; ?>
                <?php field('Arsyeja', 'reason', input('reason'), 'text', 'maxlength="200"'); ?><button class="button button-green">Blloko datat</button>
            </form>
        </section></div><?php endif; ?>
    </div><?php
}

function pricesPage(): void
{
    $rooms = query('SELECT * FROM rooms ORDER BY id')->fetchAll();
    $options = [];
    foreach ($rooms as $room) {
        $options[$room['id']] = adminRoomName($room);
    }
    $editing = positive(input('edit', $_GET), PHP_INT_MAX);
    $season = $editing ? query('SELECT * FROM seasonal_prices WHERE id=?', [$editing])->fetch() : null;
    ?>
    <div class="admin-two">
        <section class="admin-card"><h2>Tarifat bazë</h2><p class="muted">Çmimet janë për një shtrat në dhomat e përbashkëta dhe për të gjithë dhomën private.</p>
            <?php foreach ($rooms as $room): ?>
                <form class="inline-form price-row" method="post"><?php actionFields('price'); ?>
                    <input type="hidden" name="kind" value="base"><input type="hidden" name="room_id" value="<?= e($room['id']) ?>">
                    <?php field(adminRoomName($room) . ' (€)', 'nightly_rate', (string) $room['nightly_rate'], 'number', 'min="0" step="0.01"'); ?>
                    <button class="button button-outline">Ruaj</button>
                </form>
            <?php endforeach; ?>
        </section>
        <section class="admin-card"><h2><?= $season ? 'Modifiko tarifën sezonale' : 'Shto tarifë sezonale' ?></h2>
            <p class="muted">Data e fundit përjashtohet. Kur tarifat mbivendosen, zbatohet ajo e shtuar më vonë.</p>
            <form class="form-stack" method="post"><?php actionFields('price', (int) ($season['id'] ?? 0)); ?>
                <?php selectField('Dhoma', 'room_id', $options, input('room_id') ?: (string) ($season['room_id'] ?? ''));
                field('Nga data', 'start_date', input('start_date') ?: ($season['start_date'] ?? ''), 'date', 'required');
                field('Deri më (pa këtë natë)', 'end_date', input('end_date') ?: ($season['end_date'] ?? ''), 'date', 'required');
                field('Çmimi për natë (€)', 'nightly_rate', input('nightly_rate') ?: (string) ($season['nightly_rate'] ?? ''), 'number', 'required min="0" step="0.01"'); ?>
                <button class="button button-green">Ruaj tarifën</button>
            </form>
        </section>
    </div>
    <section class="admin-card"><h2>Tarifat sezonale</h2><ul class="compact-list">
        <?php foreach (query('SELECT * FROM seasonal_prices ORDER BY start_date,id')->fetchAll() as $price): ?><li>
            <span><?= e($options[$price['room_id']]) ?> · <?= e($price['start_date']) ?> – <?= e($price['end_date']) ?> · <?= e($price['nightly_rate']) ?> €</span>
            <div class="quick-links"><a href="?edit=<?= e($price['id']) ?>" class="button button-outline">Modifiko</a>
            <form method="post"><?php actionFields('price-remove', (int) $price['id']); ?><button class="button button-outline">Hiq</button></form></div>
        </li><?php endforeach; ?>
    </ul></section><?php
}

function contentPage(bool $settings): void
{
    $groups = $settings ? ['contact','reviews'] : array_keys(contentGroups());
    $values = content();
    $photos = photoOptions();
    if (!$settings): ?><p class="muted">Shkruani në anglisht përmbajtjen që shfaqet në faqen publike.</p><?php endif; ?>
    <div class="content-links"><?php foreach ($groups as $group): ?><a class="button button-outline" href="#<?= e($group) ?>"><?= e(contentGroups()[$group]) ?></a><?php endforeach; ?></div>
    <?php foreach ($groups as $group): ?>
        <section id="<?= e($group) ?>" class="admin-card"><h2><?= e(contentGroups()[$group]) ?></h2>
            <form method="post" class="form-stack"><?php actionFields('content'); ?>
                <input type="hidden" name="group" value="<?= e($group) ?>">
                <?php foreach (contentFields() as $key => $definition):
                    if ($definition[0] !== $group) { continue; }
                    $value = input('group') === $group && array_key_exists($key, $_POST) ? input($key) : $values[$key];
                    $type = $definition[3] ?? 'line';
                    if ($type === 'photo') {
                        selectField($definition[1], $key, $photos, $value);
                    } elseif ($type === 'text') {
                        textarea($definition[1], $key, $value, 4, 8000);
                    } else {
                        $inputType = match ($type) { 'url', 'embed' => 'url', 'time' => 'time', 'email' => 'email', 'phone' => 'tel', default => 'text' };
                        field($definition[1], $key, $value, $inputType, 'maxlength="500"');
                    }
                endforeach; ?>
                <button class="button button-green">Ruaj pjesën</button>
            </form>
        </section>
        <?php if (!$settings && $group === 'amenities'): amenitiesEditor(); endif; ?>
    <?php endforeach; ?>
    <?php if ($settings): ?><section class="admin-card"><h2>Ndrysho fjalëkalimin</h2>
        <form method="post" class="form-stack"><?php actionFields('password'); ?>
            <?php field('Fjalëkalimi aktual', 'current_password', '', 'password', 'required autocomplete="current-password"');
            field('Fjalëkalimi i ri', 'password', '', 'password', 'required minlength="12" autocomplete="new-password"'); ?>
            <button class="button button-green">Ruaj fjalëkalimin</button>
        </form>
    </section><?php endif;
}

function amenitiesEditor(): void
{
    $icons = ['wifi'=>'Wi-Fi','snow'=>'Kondicioner','lock'=>'Dollap','shower'=>'Dush','sofa'=>'Divan','cup'=>'Bar','kitchen'=>'Kuzhinë','laundry'=>'Lavanderi','check'=>'Shenjë miratimi'];
    $items = query('SELECT * FROM amenities ORDER BY sort_order,id')->fetchAll();
    $items[] = ['id'=>0,'name'=>'','icon'=>'check','sort_order'=>100,'visible'=>1];
    ?><section class="admin-card"><h2>Lista e shërbimeve</h2>
    <?php foreach ($items as $item): ?><div class="amenity-editor">
        <form method="post" class="inline-form"><?php actionFields('amenity', (int) $item['id']); ?>
            <?php field('Emri publik', 'name', $item['name'], 'text', 'required maxlength="100"');
            selectField('Ikona', 'icon', $icons, $item['icon']);
            field('Renditja', 'sort_order', (string) $item['sort_order'], 'number', 'min="0" max="999" required'); ?>
            <label class="check-field"><input type="checkbox" name="visible" value="1" <?= $item['visible'] ? 'checked' : '' ?>> Shfaqe</label>
            <button class="button button-outline"><?= $item['id'] ? 'Ruaj' : 'Shto' ?></button>
        </form>
        <?php if ($item['id']): ?><form method="post"><?php actionFields('amenity-remove', (int) $item['id']); ?><button class="button button-outline">Hiq</button></form><?php endif; ?>
    </div><?php endforeach; ?></section><?php
}
