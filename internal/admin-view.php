<?php
function icon(string $name): string
{
    $paths = [
        'key' => '<path fill="currentColor" stroke="none" d="M14.5 3a6 6 0 0 0-5.7 7.9L2 17.7V22h4v-2h3v-3h2l2-2a6 6 0 1 0 1.5-12Zm2.4 6.7a1.8 1.8 0 1 1 0-3.6 1.8 1.8 0 0 1 0 3.6Z"/>',
        'logout' => '<path d="M10 4H4v16h6m3-12 4 4-4 4m-5-4h13"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2.5"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 2.7 2.7L16 9"/>',
        'x-circle' => '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/>',
        'check' => '<path d="m4 12 5 5L20 6"/>',
        'x' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'bed' => '<path d="M2 19v-7a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v7M2 16h20M4 10V6a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v4M12 6v4"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18"/>',
        'guests' => '<circle cx="9" cy="8" r="3"/><path d="M2 20v-2a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v2M16 5a3 3 0 0 1 0 6m3 3a4 4 0 0 1 3 4v2"/>',
        'coins' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v13c0 4 16 4 16 0V5M4 11c0 4 16 4 16 0M4 15c0 4 16 4 16 0"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
}

function dateRange(array $booking): string
{
    $months = [1 => 'janar', 'shkurt', 'mars', 'prill', 'maj', 'qershor', 'korrik', 'gusht', 'shtator', 'tetor', 'nëntor', 'dhjetor'];
    $in = new DateTimeImmutable($booking['check_in']);
    $out = new DateTimeImmutable($booking['check_out']);
    $start = $in->format('j');
    if ($in->format('Y-m') !== $out->format('Y-m')) {
        $start .= ' ' . $months[(int) $in->format('n')];
        if ($in->format('Y') !== $out->format('Y')) {
            $start .= ' ' . $in->format('Y');
        }
    }
    $end = $out->format('j') . ' ' . $months[(int) $out->format('n')];
    if ($out->format('Y') !== date('Y')) {
        $end .= ' ' . $out->format('Y');
    }
    return $start . '–' . $end;
}

function bookingLocalTime(?string $utc): string
{
    if ($utc === null) {
        return '—';
    }
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Europe/Tirane'))->format('d.m.Y, H:i');
}

function bookingUrl(string $status, int $page, ?int $id = null, string $confirm = ''): string
{
    return '/admin/?' . http_build_query(array_filter([
        'status' => $status, 'page' => $page > 1 ? $page : null, 'id' => $id, 'confirm' => $confirm,
    ]));
}

function actionLink(string $action, string $status, int $page, int $id): void
{
    $mark = match ($action) { 'accept' => icon('check'), 'reject' => icon('x'), default => '' };
    echo '<a class="button ' . esc($action) . '" href="' . esc(bookingUrl($status, $page, $id, $action)) . '">'
        . $mark . esc(ACTION_LABELS[$action]) . '</a>';
}
?>
<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rezervimet · Hostel Krujë</title>
    <link rel="icon" href="/assets/key.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/admin/dashboard.css">
    <script src="/assets/admin/dashboard.js" defer></script>
</head>
<body>
<div class="shell<?= $isAdmin ? '' : ' login-shell' ?>">
    <header class="masthead">
        <a href="/admin/" class="brand"><span class="brand-icon"><?= icon('key') ?></span><span>Hostel Krujë</span></a>
        <?php if ($isAdmin): ?>
        <div class="account">
            <span class="admin-avatar" aria-hidden="true">A</span>
            <form method="post" action="/admin/">
                <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
                <button type="submit" name="action" value="logout"><?= icon('logout') ?> Dil</button>
            </form>
        </div>
        <?php endif ?>
    </header>
    <?php if (!$isAdmin): ?>
    <main class="login">
        <h1>Hyr në panel</h1>
        <?php if ($error): ?><p class="notice warning" role="alert"><?= esc($error) ?></p><?php endif ?>
        <form method="post" action="/admin/">
            <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
            <label>Emri i përdoruesit <input name="username" autocomplete="username" required maxlength="120"></label>
            <label>Fjalëkalimi <input name="password" type="password" autocomplete="current-password" required maxlength="1024"></label>
            <button class="button primary" type="submit" name="action" value="login">Hyr</button>
        </form>
    </main>
    <?php else: ?>
    <main class="dashboard">
        <div class="intro">
            <h1>Rezervimet</h1>
            <p>Menaxho kërkesat për qëndrim.</p>
        </div>
        <ul class="stats" aria-label="Përmbledhja e rezervimeve">
            <?php foreach (BOOKING_STATUSES as $type => $label): ?>
            <li class="stat <?= esc($type) ?>">
                <span class="stat-icon"><?= icon(['pending' => 'clock', 'accepted' => 'check-circle', 'rejected' => 'x-circle'][$type]) ?></span>
                <span><?= esc($label) ?><strong><?= esc($counts[$type]) ?></strong></span>
            </li>
            <?php endforeach ?>
        </ul>
        <section class="panel requests" aria-label="Kërkesat për qëndrim">
            <nav class="tabs" aria-label="Statusi i rezervimit">
                <?php foreach (BOOKING_STATUSES as $type => $label): ?>
                    <a href="<?= esc(bookingUrl($type, 1)) ?>"<?= $type === $status ? ' aria-current="page"' : '' ?>><?= esc($label) ?> <span>(<?= esc($counts[$type]) ?>)</span></a>
                <?php endforeach ?>
            </nav>
            <?php if (!$bookings): ?>
            <p class="empty">Nuk ka rezervime në këtë status.</p>
            <?php else: ?>
            <table aria-label="<?= esc(BOOKING_STATUSES[$status]) ?>">
                <thead>
                    <tr><th scope="col">Klienti</th><th scope="col">Dhoma</th><th scope="col">Datat</th><th scope="col">Totali</th><th scope="col">Veprime</th></tr>
                </thead>
                <tbody>
                <?php foreach ($bookings as $booking):
                    $id = (int) $booking['id'];
                    $name = $booking['guest_name'];
                    preg_match('/^\X/u', $name, $initial);
                ?>
                <tr>
                    <td class="client">
                        <a class="person" href="<?= esc(bookingUrl($status, $page, $id)) ?>">
                            <span class="avatar tone-<?= $id % 3 ?>" aria-hidden="true"><?= esc($initial[0] ?? '?') ?></span>
                            <strong><?= esc($name) ?></strong>
                        </a>
                    </td>
                    <td class="room"><span><?= icon('bed') ?> <?= esc(ROOM_LABELS[$booking['room_type']] ?? $booking['room_type']) ?></span>
                        <small class="guest-desktop"><?= esc($booking['guest_count']) ?> <?= (int) $booking['guest_count'] === 1 ? 'person' : 'persona' ?></small></td>
                    <td class="dates"><span><?= icon('calendar') ?> <?= esc(dateRange($booking)) ?></span>
                        <small class="guest-mobile"><?= icon('guests') ?> <?= esc($booking['guest_count']) ?> <?= (int) $booking['guest_count'] === 1 ? 'person' : 'persona' ?></small></td>
                    <td class="total"><span><?= icon('coins') ?> <strong><?= esc(euros($booking['total'])) ?></strong></span></td>
                    <td class="actions">
                        <?php foreach (bookingActions($booking) as $action): ?>
                        <?php actionLink($action, $status, $page, $id) ?>
                        <?php endforeach ?>
                        <?php if ($booking['status'] !== 'pending'): ?>
                        <a class="email-state <?= esc($booking['email_status']) ?>" href="<?= esc(bookingUrl($status, $page, $id)) ?>">
                            <?= esc(EMAIL_STATUSES[$booking['email_status']]) ?>
                        </a>
                        <?php endif ?>
                    </td>
                </tr>
                <?php endforeach ?>
                </tbody>
            </table>
            <?php endif ?>
            <?php if ($lastPage > 1): ?>
            <nav class="pagination" aria-label="Faqet e listës">
                <?php if ($page > 1): ?><a href="<?= esc(bookingUrl($status, $page - 1)) ?>">Mbrapa</a><?php endif ?>
                <span>Faqja <?= esc($page) ?> nga <?= esc($lastPage) ?></span>
                <?php if ($page < $lastPage): ?><a href="<?= esc(bookingUrl($status, $page + 1)) ?>">Përpara</a><?php endif ?>
            </nav>
            <?php endif ?>
        </section>
    </main>
    <?php if ($detail):
        $id = (int) $detail['id'];
        $back = bookingUrl($status, $page);
        $return = $confirm ? bookingUrl($status, $page, $id) : $back;
        $actions = bookingActions($detail);
    ?>
    <div class="overlay">
        <dialog open class="detail-dialog" aria-labelledby="detail-title">
            <?php if ($confirm): ?>
            <a class="dismiss" href="<?= esc($return) ?>" aria-label="Mbyll"><?= icon('x') ?></a>
            <h2 id="detail-title"><?= esc(ACTION_LABELS[$confirm]) ?>?</h2>
            <p><?= esc($detail['guest_name']) ?> · <?= esc($detail['reference']) ?></p>
            <?php if (in_array($confirm, ['accept', 'reject'], true)): ?>
            <p>Vendimi do të ruhet dhe klientit do t’i dërgohet një email.</p>
            <?php endif ?>
            <form method="post" action="/admin/">
                <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
                <input type="hidden" name="id" value="<?= esc($id) ?>">
                <input type="hidden" name="attempt" value="<?= esc($detail['email_attempts']) ?>">
                <?php if (str_starts_with($confirm, 'verified-')): ?>
                <p>Kontrollo regjistrin e emailit transaksional në Brevo me referencën <strong><?= esc($detail['reference']) ?></strong> dhe adresën <?= esc($detail['guest_email']) ?>.</p>
                <label class="verify">
                    <input type="checkbox" name="verified" value="yes" required>
                    <?= $confirm === 'verified-retry'
                        ? 'Kontrollova në Brevo dhe verifikova se Brevo nuk e pranoi emailin e mëparshëm.'
                        : 'Kontrollova në Brevo dhe verifikova se Brevo e pranoi emailin.' ?>
                </label>
                <?php endif ?>
                <div class="dialog-buttons">
                    <a class="button" href="<?= esc($return) ?>">Anulo</a>
                    <button class="button <?= esc($confirm) ?>" type="submit" name="action" value="<?= esc($confirm) ?>">
                        <?= esc(ACTION_LABELS[$confirm]) ?>
                    </button>
                </div>
            </form>
            <?php else: ?>
            <a class="dismiss" href="<?= esc($back) ?>" aria-label="Mbyll"><?= icon('x') ?></a>
            <h2 id="detail-title"><?= esc($detail['guest_name']) ?></h2>
            <dl>
            <?php foreach ([
                'Referenca' => $detail['reference'],
                'Emaili' => $detail['guest_email'],
                'Dhoma' => ROOM_LABELS[$detail['room_type']] ?? $detail['room_type'],
                'Persona' => $detail['guest_count'],
                'Mbërritja' => $detail['check_in'], 'Largimi' => $detail['check_out'],
                'Net' => $detail['nights'],
                'Tarifa për natë' => euros($detail['nightly_rate']) . ($detail['room_type'] === 'private' ? ' për dhomë' : ' për shtrat'),
                'Totali' => euros($detail['total']),
                'Statusi' => BOOKING_STATUSES[$detail['status']],
                'Kërkesa u dërgua' => bookingLocalTime($detail['submitted_at']),
                'Vendimi u mor' => bookingLocalTime($detail['decided_at']),
                'Emaili i vendimit' => EMAIL_STATUSES[$detail['email_status']],
                'Tentativa e fundit' => bookingLocalTime($detail['email_attempted_at']),
            ] as $label => $value): ?>
                <dt><?= esc($label) ?></dt><dd><?= esc($value) ?></dd>
            <?php endforeach ?>
            </dl>
            <?php if ($detail['email_status'] === 'submitted'): ?>
                <p class="notice">Pranimi nga Brevo nuk konfirmon dorëzimin te klienti.</p>
            <?php elseif ($detail['email_status'] === 'failed'): ?>
                <p class="notice warning">Vendimi është ruajtur. Kontrollo konfigurimin e Brevo para se të riprovosh dërgimin.</p>
            <?php elseif (in_array('verified-retry', $actions, true)): ?>
                <p class="notice warning">Rezultati i dërgimit nuk dihet. Verifiko në Brevo përpara çdo tentative tjetër.</p>
            <?php endif ?>
            <div class="dialog-buttons">
                <a class="button" href="<?= esc($back) ?>">Mbyll</a>
                <?php foreach ($actions as $action) actionLink($action, $status, $page, $id); ?>
            </div>
            <?php endif ?>
        </dialog>
    </div>
    <?php endif ?>
    <?php endif ?>
</div>
</body>
</html>
