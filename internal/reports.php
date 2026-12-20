<?php
declare(strict_types=1);

function bookingList(PDO $db): array
{
    $q = trim(adminString($_GET,'q'));
    if (!preg_match('/^.{0,100}$/usD',$q)) $q = '';
    $status = adminString($_GET,'status');
    $room = adminString($_GET,'room');
    $where = ['1=1'];
    $args = [];
    if ($q !== '') {
        $where[] = '(LOCATE(?,guest_name) OR LOCATE(?,guest_email) OR LOCATE(?,reference))';
        $args = [$q,$q,$q];
    }
    if (isset(ROOM_LABELS[$room])) {
        $where[] = 'room_type=?';
        $args[] = $room;
    }
    if (isset(BOOKING_STATUSES[$status])) {
        $where[] = match ($status) {
            'present'=>'arrived_at IS NOT NULL AND departed_at IS NULL',
            'completed'=>'departed_at IS NOT NULL',
            default=>'status=? AND arrived_at IS NULL AND departed_at IS NULL',
        };
        if (!in_array($status,['present','completed'],true)) $args[] = $status;
    }
    $filter = ' FROM bookings b WHERE '.implode(' AND ',$where);
    $count = queryAdmin($db,'SELECT COUNT(*)'.$filter,$args)->fetchColumn();
    $lastPage = max(1,(int)ceil($count/25));
    $page = min($lastPage,positiveId($_GET['page'] ?? null) ?? 1);
    $offset = ($page-1)*25;
    $bookings = queryAdmin($db,'SELECT b.*,'.PAID_SQL.' AS paid'.$filter." ORDER BY submitted_at DESC,id DESC LIMIT 25 OFFSET $offset",$args)->fetchAll();
    return compact('q','room','status','page','lastPage','bookings');
}

function dailyActivity(PDO $db, DateTimeImmutable $today): array
{
    $day = $today->format('Y-m-d');
    $utc = new DateTimeZone('UTC');
    $start = $today->setTimezone($utc)->format('Y-m-d H:i:s');
    $end = $today->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');

    // Use the recorded date for an early departure, never count the stay again.
    $row = queryAdmin($db,"SELECT
        COUNT(CASE WHEN check_in=? THEN 1 END) AS arrivals,
        COUNT(CASE WHEN (departed_at IS NULL AND check_out=?)
            OR (departed_at>=? AND departed_at<?) THEN 1 END) AS departures,
        COALESCE(SUM(CASE WHEN departed_at IS NULL AND check_in<=? AND check_out>?
            THEN IF(room_type='private',1,guest_count) ELSE 0 END),0) AS occupied
        FROM bookings WHERE status='accepted'",[$day,$day,$start,$end,$day,$day])->fetch();
    $row['capacity'] = array_sum(INVENTORY);
    $row['percentage'] = round(100*$row['occupied']/$row['capacity'],1);
    return $row;
}

function bounds(DateTimeImmutable $date, string $period): array
{
    $start = match ($period) {
        'day'=>$date, 'month'=>$date->modify('first day of this month'),
        'year'=>$date->setDate((int)$date->format('Y'),1,1)
    };
    return [$start,$start->modify('+1 '.$period)];
}

function registerTotals(PDO $db, DateTimeImmutable $start, DateTimeImmutable $end): array
{
    $result = [0,0];
    $rows = queryAdmin($db,'SELECT (booking_id IS NULL AND archived_reference IS NULL) AS expense,SUM(cents) AS total FROM cash_entries
        WHERE business_day>=? AND business_day<? GROUP BY (booking_id IS NULL AND archived_reference IS NULL)',[$start->format('Y-m-d'),$end->format('Y-m-d')]);
    foreach ($rows as $r) $result[$r['expense']] = (int)$r['total'];
    return $result;
}

// Group actual receipts by business date, even when the operational stay is gone.
function roomReceipts(PDO $db, DateTimeImmutable $start, DateTimeImmutable $end): array
{
    $rows = queryAdmin($db,'SELECT c.archived_room,b.private_room,b.room_type,SUM(c.cents) AS amount
        FROM cash_entries c LEFT JOIN bookings b ON b.id=c.booking_id
        WHERE c.business_day>=? AND c.business_day<? AND (c.booking_id IS NOT NULL OR c.archived_reference IS NOT NULL)
        GROUP BY c.archived_room,b.private_room,b.room_type',[$start->format('Y-m-d'),$end->format('Y-m-d')]);
    $totals = [];
    foreach ($rows as $row) {
        $key = $row['archived_room'] ?? $row['private_room'] ?? $row['room_type'];
        $totals[$key] = ($totals[$key] ?? 0) + (int)$row['amount'];
    }
    return $totals;
}

function summary(PDO $db, DateTimeImmutable $start, DateTimeImmutable $end): array
{
    $days = $start->diff($end)->days;
    $rooms = array_fill_keys(array_keys(ROOM_NAMES),0);
    $counts = array_fill_keys(array_keys(BOOKING_STATUSES),0);
    $guests = $nights = $accepted = $expected = 0;
    $rows = queryAdmin($db,'SELECT b.status,b.room_type,b.private_room,b.arrived_at,b.departed_at,b.guest_count,b.nights,b.total,
        b.check_in,b.check_out,'.PAID_SQL.' AS paid FROM bookings b
        WHERE check_in<? AND check_out>?',[$end->format('Y-m-d'),$start->format('Y-m-d')]);
    foreach ($rows as $b) {
        $counts[stayState($b)]++;
        if ($b['status'] !== 'accepted') continue;
        $accepted++;
        $guests += $b['guest_count'];
        $nights += $b['nights'];
        $expected += max(0,cents($b['total'])-$b['paid']);
        $key = $b['private_room'] ?: $b['room_type'];
        $first = max($start,new DateTimeImmutable($b['check_in']));
        $last = min($end,new DateTimeImmutable(reservedEnd($b)));
        $span = $last > $first ? $first->diff($last)->days : 0;
        $rooms[$key] = ($rooms[$key] ?? 0)+$span*($b['room_type']==='private'?1:$b['guest_count']);
    }
    $occupancy = round(array_sum($rooms)*100/($days*array_sum(INVENTORY)),1);
    $average = $accepted ? round($nights/$accepted,1) : null;
    $total = array_sum($counts);
    [$cash,$expenses] = registerTotals($db,$start,$end);
    return compact('days','counts','rooms','guests','expected','occupancy','average','total','cash','expenses','accepted');
}

function chartData(PDO $db, DateTimeImmutable $date, string $period): array
{
    [$start,$end] = bounds($date,'month');
    $step = 'month';
    if ($period==='year') [$start,$end] = bounds($date,'year');
    elseif ($period==='month') $start = $start->modify('-5 months');
    else {
        $start = $date->modify('-6 days');
        $end = $date->modify('+1 day');
        $step = 'day';
    }
    $size = $step==='day'?10:7;
    $chart = [];
    for ($d=$start; $d<$end; $d=$d->modify('+1 '.$step)) {
        $chart[substr($d->format('Y-m-d'),0,$size)] = [0,0,$size===10?$d->format('d.m'):MONTHS[$d->format('n')]];
    }
    $rows = queryAdmin($db,"SELECT LEFT(business_day,$size) AS bucket,(booking_id IS NULL AND archived_reference IS NULL) AS expense,SUM(cents) AS total
        FROM cash_entries WHERE business_day>=? AND business_day<? GROUP BY LEFT(business_day,$size),(booking_id IS NULL AND archived_reference IS NULL)",
        [$start->format('Y-m-d'),$end->format('Y-m-d')]);
    foreach ($rows as $r) $chart[$r['bucket']][$r['expense']] = (int)$r['total'];
    return $chart;
}
