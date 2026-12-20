<?php
function options(array $list, string $selected): void
{
    foreach ($list as $key=>$label) echo '<option value="'.esc($key).'"'.((string)$key===$selected?' selected':'').'>'.esc($label).'</option>';
}

function statusBadge(array $b): string
{
    $state = stayState($b);
    return '<span class="badge state-'.esc($state).'">'.esc(BOOKING_STATUSES[$state]).'</span>';
}

function paymentBadge(array $b): string
{
    $state = !$b['paid'] ? 'unpaid' : ($b['paid'] >= cents($b['total']) ? 'paid' : 'partial');
    $labels = ['unpaid'=>'Pa paguar','paid'=>'Paguar','partial'=>'Pjesërisht paguar'];
    return '<span class="badge state-'.$state.'">'.$labels[$state].'</span>';
}

function icon(string $name): string
{
    $paths = [
        'trash'=>'<path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7"/>',
        'dashboard'=>'<path d="M3 20V10L12 3l9 7v10H3Zm4-4a5 5 0 1 1 10 0M12 16l3-4"/>',
        'bookings'=>'<path d="M12 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h13a2 2 0 0 1 2 2v8M7 8h9M7 12h4"/><circle cx="18" cy="18" r="3"/>',
        'wallet'=>'<path d="M4 7l12-5 3 5M3 7h18v14H3zM21 12h-5a2 2 0 1 0 0 4h5"/>',
        'stats'=>'<path d="M3 3v18h18M6 15l5-5 3 3 7-8m-4 0h4v4"/>',
        'menu'=>'<path d="M3 6h18M3 12h18M3 18h18"/>',
        'bell'=>'<path d="M3 18h18l-2-3V10a7 7 0 0 0-14 0v5zM10 21q2 2 4 0M12 1v2"/>',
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
    return date('d.m.Y',strtotime($booking['check_in'])) . ' – ' . date('d.m.Y',strtotime($booking['check_out']));
}

function detailRows(array $rows): void
{
    echo '<dl>';
    foreach ($rows as $label=>$value) {
        echo '<dt>'.esc($label).'</dt><dd>'.esc($value).'</dd>';
    }
    echo '</dl>';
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
        'view'=>'bookings','q'=>adminString($_GET,'q'),'room'=>adminString($_GET,'room'),'status' => $status, 'page' => $page > 1 ? $page : null, 'id' => $id, 'confirm' => $confirm,
    ]));
}

function actionLink(string $action, string $status, int $page, int $id): void
{
    $mark = match ($action) { 'accept' => icon('check'), 'reject' => icon('x'), 'delete'=>icon('trash'), default => '' };
    echo '<a class="button ' . esc($action) . '" href="' . esc(bookingUrl($status, $page, $id, $action)) . '">'
        . $mark . esc(ACTION_LABELS[$action]) . '</a>';
}
?>
<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Paneli · Hostel Krujë</title>
    <link rel="icon" href="/assets/key.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/admin/dashboard.css?v=4">
    <?php if (!$isAdmin): ?><link rel="stylesheet" href="/assets/admin/login.css?v=1"><?php endif ?>
    <script src="/assets/admin/dashboard.js?v=2" defer></script>
</head>
<body>
<?php if (!$isAdmin): ?>
    <main class="login">
        <div class="login-brand">
            <svg viewBox="0 0 90 43" aria-hidden="true">
                <path fill="currentColor" d="M31 25V2h6v5h5V2h6v5h5V2h6v23L45 13z"/>
                <path stroke="currentColor" stroke-width="3.5" fill="none" d="M2 40l18-15 8 7m-7 7 24-23 24 23m-7-7 8-7 18 15"/>
            </svg>
            Hostel Krujë
        </div>
        <h1>Hyr në panel</h1>
        <?php if ($error): ?><p class="notice warning" role="alert"><?= esc($error) ?></p><?php endif ?>
        <form method="post" action="/admin/">
            <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
            <label>Emri i përdoruesit
                <span class="field">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a7 6 0 0 1 7-6h2a7 6 0 0 1 7 6v1"/></svg>
                    <input name="username" autocomplete="username" autocapitalize="none" required maxlength="120">
                </span>
            </label>
            <label>Fjalëkalimi
                <span class="field">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="12" rx="3"/><path d="M7 10V7a5 5 0 0 1 10 0v3m-5 5v2"/></svg>
                    <input name="password" type="password" autocomplete="current-password" required maxlength="1024">
                </span>
            </label>
            <button class="button primary" type="submit" name="action" value="login">
                Hyr <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h16m-6-6 6 6-6 6"/></svg>
            </button>
        </form>
    </main>
    <?php else: ?>
    <aside id="sidebar">
        <a class="brand" href="/admin/">
            <svg viewBox="0 0 90 43" aria-hidden="true"><path fill="white" d="M31 25V2h6v5h5V2h6v5h5V2h6v23L45 13z"/>
            <path stroke="white" stroke-width="2.5" fill="none" d="M2 40l18-15 8 7m-7 7 24-23 24 23m-7-7 8-7 18 15"/></svg>
            Hostel Krujë
        </a>
        <nav><?php foreach (SECTIONS as $key=>$label): ?>
            <a href="?view=<?= $key ?>" <?= $view===$key?'aria-current="page"':'' ?>><?= icon($key==='cash'?'coins':$key) ?><?= $label ?>
            <?php if ($key==='bookings' && $pending): ?><b><?= $pending ?></b><?php endif ?></a>
        <?php endforeach ?></nav>
        <div class="account"><b>AD</b><div>Administrator<small><?= esc(config()['admin_username']) ?></small></div></div>
    </aside>
    <main class="workspace">
        <header>
            <button id="menu" aria-label="Menuja" aria-controls="sidebar" aria-expanded="true"><?= icon('menu') ?></button>
            <h1><?= SECTIONS[$view] ?></h1>
            <?php if (in_array($view,['dashboard','stats'],true)): ?>
            <details class="period"><summary><?= icon('calendar') ?>
                <?php [$from,$until] = bounds($date,$period); $last = $until->modify('-1 day'); ?>
                <?= match($period){'day'=>$date->format('d.m.Y'),'year'=>'Viti '.$date->format('Y'),
                    default=>($day===date('Y-m-d')?'Ky muaj ':'').'('.'1 – '.$last->format('j').' '.MONTHS[$date->format('n')].', '.$date->format('Y').')'} ?> ⌄
            </summary>
            <form class="panel">
                <input type="hidden" name="view" value="<?= $view ?>">
                <label>Periudha<select name="period"><?php options(['day'=>'Ditë','month'=>'Muaj','year'=>'Vit'],$period) ?></select></label>
                <label>Data<input type="date" name="day" required value="<?= $day ?>"></label>
                <button>Shfaq</button>
            </form></details>
            <?php endif ?>
            <a class="bell" href="?view=bookings&amp;status=pending" aria-label="<?= $pending ?> rezervime në pritje"><?= icon('bell') ?><?= $pending?'<i></i>':'' ?></a>
            <form method="post" action="/admin/">
                <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
                <button name="action" value="logout" title="Dil" aria-label="Dil"><?= icon('logout') ?></button>
            </form>
        </header>
        <div class="content">
        <?php if ($view==='bookings'): ?>
        <section class="panel">
            <?php if ($deleted): ?><p class="notice state-accepted" role="status">Rezervimi u fshi përgjithmonë.</p><?php endif ?>
            <form class="filters">
                <input type="hidden" name="view" value="bookings">
                <label>Kërko<input name="q" maxlength="100" placeholder="Emri, emaili ose referenca" value="<?= esc($q) ?>"></label>
                <label>Statusi<select name="status"><option value="">Të gjitha</option><?php options(BOOKING_STATUSES,$status) ?></select></label>
                <label>Dhoma<select name="room"><option value="">Të gjitha</option><?php options(ROOM_LABELS,$room) ?></select></label>
                <button>Kërko</button>
            </form>
            <?php if (!$bookings): ?><p class="empty">Nuk ka rezervime për këto kritere.</p><?php else: ?>
            <table class="bookings"><thead><tr><th>Klienti</th><th>Dhoma</th><th>Qëndrimi</th><th>Totali</th><th>Statusi</th><th>Veprimet</th></tr></thead>
            <tbody><?php foreach ($bookings as $b): ?>
                <tr>
                    <td class="guest"><strong><?= esc($b['guest_name']) ?></strong><small><?= esc($b['reference']) ?></small></td>
                    <td class="lodging"><span><?= icon('bed') ?><?= esc(roomName($b)) ?></span>
                        <span><?= icon('guests') ?><?= (int)$b['guest_count'] ?> <?= $b['guest_count']==1?'person':'persona' ?></span></td>
                    <td class="stay-dates">
                        <?php foreach (['check_in'=>'Mbërritja','check_out'=>'Largimi'] as $key=>$label): ?>
                        <span><small><?= $label ?></small><time datetime="<?= esc($b[$key]) ?>"><?= date('d.m.Y',strtotime($b[$key])) ?></time></span>
                        <?php endforeach ?>
                    </td>
                    <td class="charge"><strong><?= euros($b['total']) ?></strong><?= paymentBadge($b) ?></td>
                    <td class="state"><?= statusBadge($b) ?>
                        <?php if ($b['status']!=='cancelled' && $b['email_status']!=='none'): ?>
                        <small><?= esc(EMAIL_STATUSES[$b['email_status']]) ?></small>
                        <?php endif ?>
                    </td>
                    <td class="tools"><div>
                        <a class="button" href="<?= esc(bookingUrl($status,$page,$b['id'])) ?>">Hap rezervimin</a>
                        <a class="button delete" aria-label="Fshi rezervimin <?= esc($b['reference']) ?>" title="Fshi rezervimin"
                           href="<?= esc(bookingUrl($status,$page,$b['id'],'delete')) ?>"><?= icon('trash') ?></a>
                    </div></td>
                </tr>
            <?php endforeach ?></tbody></table>
            <div class="filters"><?php if ($page>1): ?><a href="<?= esc(bookingUrl($status,$page-1)) ?>">← Mbrapa</a><?php endif ?>
            <?= $page ?> / <?= $lastPage ?>
            <?php if ($page<$lastPage): ?><a href="<?= esc(bookingUrl($status,$page+1)) ?>">Përpara →</a><?php endif ?></div>
            <?php endif ?>
        </section>
        <?php elseif ($view==='calendar' || $view==='cash'): require __DIR__.'/register-view.php';
        else: require __DIR__.'/stats-view.php'; endif ?>
        </div>
    </main>
    <?php if ($view==="bookings" && $detail):
        $id = (int) $detail['id'];
        $back = bookingUrl($status, $page);
        $return = $confirm ? bookingUrl($status, $page, $id) : $back;
        $actions = bookingActions($detail);
        $due = cents($detail['total']) - $detail['paid'];
    ?>
    <div class="overlay">
        <dialog open class="detail-dialog<?= $confirm ? '' : ' reservation' ?>" aria-labelledby="detail-title">
            <?php if ($confirm): ?>
            <a class="dismiss" href="<?= esc($return) ?>" aria-label="Mbyll"><?= icon('x') ?></a>
            <h2 id="detail-title"><?= esc(ACTION_LABELS[$confirm]) ?>?</h2>
            <p><?= esc($detail['guest_name']) ?> · <?= esc($detail['reference']) ?></p>
            <p><?= roomName($detail) ?> · <?= $detail['guest_count'] ?> veta · <?= dateRange($detail) ?> · <?= euros($detail['total']) ?></p>
            <?php if ($confirm==='delete'): ?>
            <p>Jeni të sigurt që dëshironi ta fshini përgjithmonë këtë rezervim? Ky veprim nuk mund të zhbëhet.</p>
            <?php if ($detail['paid']): ?>
            <p class="notice warning">Të gjitha pagesat e këtij rezervimi (<?= money($detail['paid']) ?>) do të fshihen përgjithmonë nga arka dhe raportet. Ky veprim nuk i kthen para klientit.</p>
            <?php endif ?>
            <?php elseif (in_array($confirm, ['accept', 'reject'], true)): ?>
            <p>Vendimi do të ruhet dhe klientit do t’i dërgohet një email.</p>
            <?php endif ?>
            <form method="post" action="/admin/">
                <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
                <input type="hidden" name="id" value="<?= esc($id) ?>">
                <input type="hidden" name="attempt" value="<?= esc($detail['email_attempts']) ?>">
                <input type="hidden" name="revision" value="<?= $detail['revision'] ?>">
                <?php if ($confirm==='delete'): ?>
                    <input type="hidden" name="confirmation" value="<?= deletionProof($csrf,$id,(string)$detail['revision']) ?>">
                <?php elseif ($confirm==='edit'): ?>
                    <label>Klienti<input name="name" value="<?= esc($detail['guest_name']) ?>" maxlength="100" required></label>
                    <label>Emaili<input name="email" type="email" value="<?= esc($detail['guest_email']) ?>" maxlength="254" required></label>
                    <label>Dhoma<select name="room"><?php options(ROOM_LABELS,$detail['room_type']) ?></select></label>
                    <label>Numri për dhomë private<select name="number"><?php options([0=>'Automatikisht',1=>'1',2=>'2',3=>'3'],(string)$detail['private_room']) ?></select></label>
                    <label>Persona<input name="guests" type="number" min="1" max="6" value="<?= $detail['guest_count'] ?>" required></label>
                    <label>Mbërritja<input name="check_in" type="date" value="<?= $detail['check_in'] ?>" required></label>
                    <label>Largimi<input name="check_out" type="date" value="<?= $detail['check_out'] ?>" required></label>
                    <p>Totali rillogaritet. Ndryshimi nuk dërgon email.</p>
                <?php elseif ($confirm==='pay' || $confirm==='full'): ?>
                    <p>Mbeten <?= money($due) ?>. Konfirmo vetëm paratë e marra në dorë.</p>
                    <input type="hidden" name="key" value="<?= bin2hex(random_bytes(32)) ?>">
                    <?php if ($confirm==='pay'): ?><label>Shuma në euro<input name="amount" inputmode="decimal" required></label><?php endif ?>
                <?php elseif ($confirm==='cancel'): ?>
                    <p>Pagesat e regjistruara ruhen. Anulimi nuk dërgon email.</p>
                <?php endif ?>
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
                        <?= $confirm==='delete'?icon('trash'):'' ?><?= match ($confirm) { 'edit'=>'Ruaj ndryshimet', 'delete'=>$detail['paid']?'Fshi rezervimin dhe pagesat':'Fshi rezervimin', default=>esc(ACTION_LABELS[$confirm]) } ?>
                    </button>
                </div>
            </form>
            <?php else: ?>
            <div class="dialog-top">
                <h2 id="detail-title"><?= esc($detail['reference']) ?></h2>
                <?= statusBadge($detail) ?>
                <a class="dismiss" href="<?= esc($back) ?>" aria-label="Mbyll"><?= icon('x') ?></a>
            </div>
            <div class="detail-grid">
                <section>
                    <h3>Klienti</h3>
                    <?php detailRows(['Emri'=>$detail['guest_name'],'Emaili'=>$detail['guest_email']]); ?>
                </section>
                <section>
                    <h3>Rezervimi</h3>
                    <?php detailRows([
                        'Dhoma'=>roomName($detail), 'Persona'=>$detail['guest_count'],
                        'Mbërritja'=>date('d.m.Y',strtotime($detail['check_in'])),
                        'Largimi'=>date('d.m.Y',strtotime($detail['check_out'])),
                        'Net'=>$detail['nights'],
                        'Tarifa për natë'=>euros($detail['nightly_rate']).($detail['room_type']==='private'?' për dhomë':' për shtrat'),
                    ]); ?>
                </section>
                <section>
                    <h3>Pagesat <?= paymentBadge($detail) ?></h3>
                    <div class="amounts">
                        <div>Totali<b><?= euros($detail['total']) ?></b></div>
                        <div>Paguar<b><?= money($detail['paid']) ?></b></div>
                        <div>Mbeten<b><?= $detail['status']==='accepted'?money($due):'—' ?></b></div>
                    </div>
                    <dl>
                    <?php foreach (queryAdmin($db,'SELECT recorded_at,cents FROM cash_entries WHERE booking_id=? ORDER BY id',[$id]) as $entry): ?>
                        <dt><?= bookingLocalTime($entry['recorded_at']) ?></dt><dd>+ <?= money($entry['cents']) ?></dd>
                    <?php endforeach ?>
                    </dl>
                </section>
                <section>
                    <h3>Historiku i rezervimit</h3>
                    <?php detailRows([
                        'Kërkesa'=>bookingLocalTime($detail['submitted_at']),
                        'Vendimi'=>bookingLocalTime($detail['decided_at']),
                        'Hyrja'=>bookingLocalTime($detail['arrived_at']),
                        'Dalja'=>bookingLocalTime($detail['departed_at']),
                        'Anulimi'=>bookingLocalTime($detail['cancelled_at']),
                        'Emaili i vendimit'=>EMAIL_STATUSES[$detail['email_status']],
                        'Tentativa e fundit'=>bookingLocalTime($detail['email_attempted_at']),
                    ]); ?>
                </section>
            </div>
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
</body>
</html>
