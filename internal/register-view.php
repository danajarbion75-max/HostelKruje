<?php if ($view==='cash'):
$entries = queryAdmin($db,'SELECT c.*,b.reference FROM cash_entries c LEFT JOIN bookings b ON b.id=c.booking_id
    WHERE business_day=? ORDER BY c.id DESC',[$day])->fetchAll();
[$income,$expense] = registerTotals($db,...bounds($date,'day'));
?>
<section class="panel">
    <h2>Arka ditore · Arkëtime në dorë</h2>
    <form class="filters"><input type="hidden" name="view" value="cash">
        <label>Data<input type="date" name="day" required value="<?= $day ?>"></label><button>Shfaq</button></form>
    <div class="metrics">
        <?php foreach (['day'=>'Dita','month'=>'Muaji','year'=>'Viti'] as $unit=>$label): ?>
        <div><?= $label ?><strong><?= money(registerTotals($db,...bounds($date,$unit))[0]) ?></strong></div>
        <?php endforeach ?>
        <div>Shpenzimet ditore<strong><?= money($expense) ?></strong></div>
        <div>Bilanci ditor<strong><?= money($income-$expense) ?></strong></div>
    </div>
    <?php if (!$entries): ?><p class="empty">Nuk ka lëvizje në arkë për këtë ditë.</p><?php endif ?>
    <?php foreach ($entries as $e): ?>
    <div class="line"><span><?= substr(bookingLocalTime($e['recorded_at']),-5) ?></span>
        <?php if ($e['booking_id']): ?><a href="?view=bookings&amp;id=<?= $e['booking_id'] ?>"><?= esc($e['reference']) ?></a>
        <?php elseif ($e['archived_reference'] !== null): ?><span><?= esc($e['archived_reference']) ?> · Rezervim i fshirë</span>
        <?php else: ?><span><?= esc($e['description']) ?></span><?php endif ?>
        <b><?= ($e['booking_id'] || $e['archived_reference'] !== null)?'+':'−' ?><?= money($e['cents']) ?></b></div>
    <?php endforeach ?>
</section>
<section class="panel">
    <h2>Regjistro shpenzim për sot · <?= date('d.m.Y') ?></h2>
    <form method="post" action="/admin/" class="filters">
        <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
        <input type="hidden" name="key" value="<?= bin2hex(random_bytes(32)) ?>">
        <label>Përshkrimi<input name="description" maxlength="160" required></label>
        <label>Shuma në euro<input name="amount" inputmode="decimal" required></label>
        <button name="action" value="expense">Regjistro</button>
    </form>
</section>
<?php else:
$weekly = adminString($_GET,'mode')==='week';
$base = $date->modify($weekly?'monday this week':'first day of this month');
$step = $weekly?'week':'month';
$start = $base->modify('monday this week');
$end = $base->modify('+1 '.$step)->modify('-1 day')->modify('sunday this week')->modify('+1 day');
$stays = queryAdmin($db,"SELECT id,guest_name,room_type,private_room,check_in,check_out,departed_at,status,guest_count FROM bookings
    WHERE status IN ('accepted','pending') AND check_in<? AND check_out>? ORDER BY check_in,id",
    [$end->format('Y-m-d'),$start->format('Y-m-d')])->fetchAll();
?>
<section class="panel">
    <form class="filters">
        <input type="hidden" name="view" value="calendar">
        <a class="button" aria-label="Mbrapa" href="?view=calendar&amp;mode=<?= $step ?>&amp;day=<?= $base->modify('-1 '.$step)->format('Y-m-d') ?>">←</a>
        <input type="date" aria-label="Data" name="day" required value="<?= $day ?>">
        <select name="mode" aria-label="Pamja"><?php options(['week'=>'Java','month'=>'Muaji'],$step) ?></select>
        <button>Shfaq</button>
        <a class="button" aria-label="Përpara" href="?view=calendar&amp;mode=<?= $step ?>&amp;day=<?= $base->modify('+1 '.$step)->format('Y-m-d') ?>">→</a>
    </form>
    <p><span class="accepted">Pranuar</span> · <span class="pending">Në pritje</span> · Netët e qëndrimit</p>
    <?php if (!$stays): ?><p>Nuk ka qëndrime për këtë periudhë.</p><?php endif ?>
    <div class="calendar">
    <?php for ($d=$start;$d<$end;$d=$d->modify('+1 day')): $key=$d->format('Y-m-d'); ?>
        <div class="<?= $key===date('Y-m-d')?'today':'' ?>">
            <b><?= ['Hën','Mar','Mër','Enj','Pre','Sht','Die'][$d->format('N')-1] ?> <?= $d->format('d.m') ?></b>
            <?php foreach ($stays as $b): if ($b['check_in']>$key || reservedEnd($b)<=$key) continue; ?>
                <a class="<?= $b['status'] ?>" href="?view=bookings&amp;id=<?= $b['id'] ?>"><?= esc($b['guest_name']) ?><small><?= roomName($b) ?> · <?= $b['guest_count'] ?></small></a>
            <?php endforeach ?>
        </div>
    <?php endfor ?>
    </div>
</section>
<?php endif ?>
