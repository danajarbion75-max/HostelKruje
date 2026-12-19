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
            default=>'status=? AND arrived_at IS NULL',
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
    $rows = queryAdmin($db,'SELECT booking_id IS NULL AS expense,SUM(cents) AS total FROM cash_entries
        WHERE business_day>=? AND business_day<? GROUP BY booking_id IS NULL',[$start->format('Y-m-d'),$end->format('Y-m-d')]);
    foreach ($rows as $r) $result[$r['expense']] = (int)$r['total'];
    return $result;
}

// Decisions are stored in UTC. Use local calendar boundaries even across DST.
// Current totals are authoritative, so edits and cancellations restate the original period.
function acceptedRevenue(PDO $db, DateTimeImmutable $start, DateTimeImmutable $end): PDOStatement
{
    $utc = new DateTimeZone('UTC');
    return queryAdmin($db,"SELECT decided_at, room_type, private_room, total FROM bookings
        WHERE status='accepted' AND decided_at>=? AND decided_at<?",
        [$start->setTimezone($utc)->format('Y-m-d H:i:s'),$end->setTimezone($utc)->format('Y-m-d H:i:s')]);
}

function summary(PDO $db, DateTimeImmutable $start, DateTimeImmutable $end): array
{
    $days = $start->diff($end)->days;
    $rooms = array_fill_keys(array_keys(ROOM_NAMES),0);
    $counts = array_fill_keys(array_keys(BOOKING_STATUSES),0);
    $guests = $nights = $accepted = 0;
    $roomRevenue = $rooms;
    foreach (acceptedRevenue($db,$start,$end) as $booking) {
        $key = $booking['private_room'] ?: $booking['room_type'];
        $roomRevenue[$key] = ($roomRevenue[$key] ?? 0) + cents($booking['total']);
    }
    $revenue = array_sum($roomRevenue);
    $rows = queryAdmin($db,'SELECT b.status,b.room_type,b.private_room,b.arrived_at,b.departed_at,b.guest_count,b.nights,
        b.check_in,b.check_out FROM bookings b
        WHERE check_in<? AND check_out>?',[$end->format('Y-m-d'),$start->format('Y-m-d')]);
    foreach ($rows as $b) {
        $counts[stayState($b)]++;
        if ($b['status'] !== 'accepted') continue;
        $accepted++;
        $guests += $b['guest_count'];
        $nights += $b['nights'];
        $key = $b['private_room'] ?: $b['room_type'];
        $first = max($start,new DateTimeImmutable($b['check_in']));
        $last = min($end,new DateTimeImmutable(reservedEnd($b)));
        $span = $last > $first ? $first->diff($last)->days : 0;
        $rooms[$key] = ($rooms[$key] ?? 0)+$span*($b['room_type']==='private'?1:$b['guest_count']);
    }
    $occupancy = round(array_sum($rooms)*100/($days*array_sum(INVENTORY)),1);
    $average = $accepted ? round($nights/$accepted,1) : null;
    $total = array_sum($counts);
    return compact('days','counts','rooms','guests','roomRevenue','occupancy','average','total','revenue','accepted');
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
    $utc = new DateTimeZone('UTC');
    foreach (acceptedRevenue($db,$start,$end) as $booking) {
        $local = (new DateTimeImmutable($booking['decided_at'],$utc))->setTimezone($start->getTimezone());
        $bucket = $local->format($size===10?'Y-m-d':'Y-m');
        $chart[$bucket][0] += cents($booking['total']);
    }
    $rows = queryAdmin($db,"SELECT LEFT(business_day,$size) AS bucket,SUM(cents) AS total
        FROM cash_entries WHERE booking_id IS NULL AND business_day>=? AND business_day<? GROUP BY LEFT(business_day,$size)",
        [$start->format('Y-m-d'),$end->format('Y-m-d')]);
    foreach ($rows as $r) $chart[$r['bucket']][1] = (int)$r['total'];
    return $chart;
}
