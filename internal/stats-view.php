<?php
$current = summary($db,$from,$until);
$previous = summary($db,$from->modify('-1 '.$period),$from);
$traffic = dailyActivity($db,$businessDay);
$daily = $view==='dashboard';
$occupancy = $daily ? $traffic['percentage'] : $current['occupancy'];
$occupancyText = $occupancy.'%'.($daily ? " — {$traffic['occupied']}/{$traffic['capacity']}" : '');
$chart = chartData($db,$date,$period);
$max = max(...array_merge(array_column($chart,0),array_column($chart,1)));
$scale = max(1,10**(int)floor(log10(max(1,$max/6))));
$ceiling = max(6,ceil($max/6/$scale)*$scale*6);
$cards = [
    ['wallet','Të ardhurat',money($current['cash']),'cash'],
    ['coins','Të ardhura të pritshme',money($current['expected']),null],
    ['calendar','Rezervime totale',$current['total'],'total'],
    ['guests','Vizitorë totalë',$current['guests'],'guests'],
    ['bed',$daily?'Kapaciteti i zënë sot':'Kapaciteti i zënë',$occupancyText,'occupancy'],
    ['bed','Mbërritje sot',$traffic['arrivals'] ?? 0,null],
    ['logout','Largime sot',$traffic['departures'] ?? 0,null],
    ['clock','Qëndrim mesatar',$current['average']===null?'—':$current['average'].' net',null],
];
?>
<div class="cards">
<?php foreach ($cards as [$symbol,$title,$value,$metric]): ?>
    <article class="panel">
        <div class="figure"><span><?= icon($symbol) ?></span><div><?= $title ?><strong><?= $value ?></strong></div></div>
        <?php if ($metric==='occupancy'): ?>
            <progress max="100" value="<?= min(100,$occupancy) ?>"></progress>
        <?php elseif ($metric):
            $delta = $previous[$metric] ? round(100*($current[$metric]/$previous[$metric]-1),1) : null; ?>
            <small><?php if ($delta===null): ?>Pa bazë krahasimi
            <?php else: ?><b class="<?= $delta<0?'negative':'' ?>"><?= $delta<0?'↘ ':'↗ +' ?><?= $delta ?>%</b>
            <?= $metric==='cash'?match($period){'day'=>'nga dje','month'=>'nga muaji i kaluar','year'=>'nga viti i kaluar'}:'' ?>
            <?php endif ?></small>
        <?php endif ?>
    </article>
<?php endforeach ?>
</div>
<div class="charts">
    <section class="panel">
        <h2>Të ardhurat <?= $period==='day'?'ditore':'mujore' ?></h2>
        <?php if (!$max): ?><p class="empty">Nuk ka pagesa ose shpenzime në këtë periudhë.</p><?php else: ?>
        <div class="legend"><i></i>Të ardhura (cash)<i></i>Shpenzime</div>
        <div class="plot">
            <div class="axis"><?php for ($i=6;$i>=0;$i--): ?><span><?= money((int)round($ceiling*$i/6)) ?></span><?php endfor ?></div>
            <div class="bars">
            <?php foreach ($chart as [$cash,$expense,$label]): ?>
                <div><svg viewBox="0 0 100 100" preserveAspectRatio="none" role="img" aria-label="<?= $label ?>, të ardhura <?= money($cash) ?>, shpenzime <?= money($expense) ?>">
                    <title><?= $label ?> · <?= money($cash) ?> / <?= money($expense) ?></title>
                    <?php foreach ([$cash,$expense] as $i=>$amount): $height=$amount*100/$ceiling; ?>
                    <rect x="<?= $i?52:13 ?>" y="<?= 100-$height ?>" width="35" height="<?= $height ?>" rx="3" ry="1" fill="<?= $i?'#d1baff':'#8445e8' ?>"/>
                    <?php endforeach ?>
                </svg><small><?= $label ?></small></div>
            <?php endforeach ?>
            </div>
        </div>
        <?php endif ?>
    </section>
    <section class="panel">
        <h2>Rezervimet sipas statusit</h2>
        <?php if (!$current['total']): ?><p class="empty">Nuk ka rezervime në këtë periudhë.</p><?php else:
        $colors=['accepted'=>'#0ab562','pending'=>'#ffbd13','cancelled'=>'#ff535c','completed'=>'#abb9ce','present'=>'#2682ff','rejected'=>'#7541ce'];
        $offset=0; ?>
        <div class="split">
            <div class="ring"><svg viewBox="0 0 120 120" aria-hidden="true">
                <?php foreach ($colors as $state=>$color):
                    $pct=100*$current['counts'][$state]/$current['total']; if (!$pct) continue; ?>
                    <circle cx="60" cy="60" r="49" stroke="<?= $color ?>" fill="none" stroke-width="20" pathLength="100"
                        stroke-dasharray="<?= $pct ?> 100" stroke-dashoffset="<?= -$offset ?>" transform="rotate(-90 60 60)"/>
                <?php $offset+=$pct; endforeach ?>
            </svg><div><strong><?= $current['total'] ?></strong>Rezervime</div></div>
            <div><?php foreach ($colors as $state=>$color): $n=$current['counts'][$state]; if (!$n) continue; ?>
                <div class="key"><svg width="12" height="12"><rect width="12" height="12" rx="3" fill="<?= $color ?>"/></svg>
                    <?= BOOKING_STATUSES[$state] ?> <b><?= $n ?> (<?= round(100*$n/$current['total']) ?>%)</b></div>
            <?php endforeach ?></div>
        </div>
        <?php endif ?>
    </section>
    <section class="panel">
        <h2>Performanca sipas dhomave</h2>
        <?php foreach ($current['rooms'] as $key=>$units):
            $capacity=$current['days']*(INVENTORY[$key] ?? 1);
            $pct=round(100*$units/$capacity,1); ?>
            <div class="room"><span><?= ROOM_NAMES[$key] ?? 'Pa numër' ?></span>
            <?php if ($key==='private'): ?><b><?= $units ?> net</b>
            <?php else: ?><progress max="100" value="<?= min($pct,100) ?>"></progress><b><?= $pct ?>%</b><?php endif ?></div>
        <?php endforeach ?>
        <?php if (isset($current['rooms']['private'])): ?><small>Netët pa numër përfshihen vetëm në zënien totale.</small><?php endif ?>
    </section>
</div>
<?php if ($view==='stats'): $receipts = roomReceipts($db,$from,$until); ?>
<section class="panel">
    <h2>Zënia dhe arkëtimet sipas dhomave</h2>
    <p>Rezervimet përfshijnë çdo status me qëndrim në periudhë. Vizitorët, mesatarja e netëve dhe detyrimet llogariten për rezervimet e pranuara, përfshirë ato të përfunduara. Arka ndjek datën e pagesës.</p>
    <?php foreach ($current['rooms'] + array_fill_keys(array_keys($receipts),0) as $key=>$units): ?>
    <div class="line"><span><?= ROOM_NAMES[$key] ?? 'Private pa numër' ?></span>
        <b><?= $units ?> <?= $key==='private'?'':' / '.($current['days']*(INVENTORY[$key] ?? 1)) ?>
        <?= str_starts_with((string)$key,'dorm')?'net për shtrat':'net për dhomë' ?></b><b><?= money($receipts[$key] ?? 0) ?></b></div>
    <?php endforeach ?>
</section>
<?php endif ?>
