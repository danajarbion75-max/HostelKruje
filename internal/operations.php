<?php
declare(strict_types=1);

const INVENTORY = ['dorm-men'=>6, 'dorm-women'=>6, 'private'=>3];
const ROOM_NAMES = ['dorm-men'=>'Dorm meshkuj','dorm-women'=>'Dorm femra',1=>'Private 1',2=>'Private 2',3=>'Private 3'];
const PAID_SQL = '(SELECT COALESCE(SUM(c.cents),0) FROM cash_entries c WHERE c.booking_id=b.id)';
const MONTHS = [1=>'Jan','Shk','Mar','Pri','Maj','Qer','Kor','Gus','Sht','Tet','Nën','Dhj'];

function queryAdmin(PDO $db, string $sql, array $args=[]): PDOStatement
{
    $stmt = $db->prepare($sql);
    $stmt->execute($args);
    return $stmt;
}

function hostelToday(): DateTimeImmutable
{
    return new DateTimeImmutable('today',new DateTimeZone('Europe/Tirane'));
}

// Preserve the scheduled local departure date when catching up after inactivity.
// Guard every write so concurrent requests cannot overwrite a manual departure.
function completeDueStays(PDO $db, DateTimeImmutable $today): void
{
    $dates = queryAdmin($db,"SELECT DISTINCT check_out FROM bookings
        WHERE status='accepted' AND departed_at IS NULL AND check_out<=? ORDER BY check_out",
        [$today->format('Y-m-d')])->fetchAll(PDO::FETCH_COLUMN);
    if (!$dates) return;

    $utc = new DateTimeZone('UTC');
    $update = $db->prepare("UPDATE bookings SET departed_at=?,revision=revision+1
        WHERE status='accepted' AND departed_at IS NULL AND check_out=?");
    $db->beginTransaction();
    try {
        foreach ($dates as $day) {
            $midnight = new DateTimeImmutable($day,$today->getTimezone());
            $update->execute([$midnight->setTimezone($utc)->format('Y-m-d H:i:s'),$day]);
        }
        $db->commit();
    } finally {
        if ($db->inTransaction()) $db->rollBack();
    }
}

function validDay(string $s): bool
{
    return preg_match('/^[1-9]\d{3}-\d\d-\d\d$/D',$s) && checkdate((int)substr($s,5,2),(int)substr($s,8,2),(int)substr($s,0,4));
}

function cents(string $amount): int
{
    if (!preg_match('/^([0-9]{1,10})(?:[.,]([0-9]{1,2}))?$/D',trim($amount),$m)) {
        throw new DomainException('Shuma duhet të ketë deri në dy shifra pas presjes.');
    }
    return (int)$m[1]*100 + (int)str_pad($m[2] ?? '',2,'0');
}

function money(int $value): string
{
    return euros($value/100);
}

function roomName(array $b): string
{
    return ROOM_NAMES[$b['private_room'] ?: $b['room_type']] ?? 'Private pa numër';
}

function stayState(array $b): string
{
    if ($b['departed_at']) return 'completed';
    if ($b['arrived_at']) return 'present';
    return $b['status'];
}

// A recorded early departure releases subsequent nights without rewriting the invoice.
function reservedEnd(array $b): string
{
    if (!$b['departed_at']) return $b['check_out'];
    $day = (new DateTimeImmutable($b['departed_at'],new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Europe/Tirane'))->format('Y-m-d');
    return min($day,$b['check_out']);
}

// Check the peak on any single night, with departure exclusive. Legacy
// unnumbered private stays still consume one room in the shared inventory.
function availableRoom(PDO $db, array $b, int $preferred): ?int
{
    $type = $b['room_type'];
    $private = $type === 'private';
    $units = $private ? 1 : (int)$b['guest_count'];
    $events = $busy = [];
    $rows = queryAdmin($db,"SELECT check_in,check_out,departed_at,guest_count,private_room FROM bookings
        WHERE room_type=? AND status='accepted' AND id<>? AND check_in<? AND check_out>?",
        [$type,$b['id'],$b['check_out'],$b['check_in']]);
    foreach ($rows as $row) {
        $n = $private ? 1 : (int)$row['guest_count'];
        $start = max($row['check_in'],$b['check_in']);
        $end = reservedEnd($row);
        if ($end <= $start) continue;
        $events[$start] = ($events[$start] ?? 0)+$n;
        $events[$end] = ($events[$end] ?? 0)-$n;
        if ($row['private_room']) $busy[$row['private_room']] = true;
    }
    ksort($events);
    $peak = $units;
    foreach ($events as $change) $peak = max($peak,$units += $change);
    if ($peak <= INVENTORY[$type]) {
        if (!$private) return null;
        foreach (range(1,INVENTORY['private']) as $number) {
            if ((!$preferred || $preferred === $number) && empty($busy[$number])) return $number;
        }
    }
    throw new DomainException('Nuk ka kapacitet të lirë për këtë dhomë dhe këto data.');
}

function editedStay(PDO $db, array $b): void
{
    $name = trim(adminString($_POST,'name'));
    $email = trim(adminString($_POST,'email'));
    $type = adminString($_POST,'room');
    $guests = positiveId($_POST['guests'] ?? null);
    $in = adminString($_POST,'check_in');
    $out = adminString($_POST,'check_out');
    $number = adminString($_POST,'number');
    if (!preg_match('/^[^\x00-\x1f\x7f]{1,100}$/uD',$name)
        || strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)
        || !isset(ROOMS[$type]) || !$guests || $guests>ROOMS[$type]['capacity']
        || !validDay($in) || !validDay($out) || $out <= $in || !in_array($number,['0','1','2','3'],true)) {
        throw new DomainException('Kontrollo emrin, emailin, datat dhe numrin e personave.');
    }
    $nights = (new DateTimeImmutable($in))->diff(new DateTimeImmutable($out))->days;
    $rate = $type === $b['room_type'] ? $b['nightly_rate'] : (string)ROOMS[$type]['rate'];
    $total = cents($rate)*$nights*($type === 'private' ? 1 : $guests);
    if ($total < $b['paid']) throw new DomainException('Totali nuk mund të jetë më i ulët se shuma e paguar.');
    $room = availableRoom($db,array_replace($b,['room_type'=>$type,'guest_count'=>$guests,'check_in'=>$in,'check_out'=>$out]),(int)$number);
    queryAdmin($db,'UPDATE bookings SET guest_name=?,guest_email=?,room_type=?,guest_count=?,check_in=?,check_out=?,
        nights=?,nightly_rate=?,total=?,private_room=? WHERE id=?',
        [$name,$email,$type,$guests,$in,$out,$nights,$rate,number_format($total/100,2,'.',''),$room,$b['id']]);
}

function recordCash(PDO $db, ?array $b, bool $full=false): void
{
    $key = adminString($_POST,'key');
    $note = trim(adminString($_POST,'description'));
    $due = $b ? cents($b['total']) - $b['paid'] : null;
    $amount = $full ? $due : cents(adminString($_POST,'amount'));
    if ($amount <= 0 || ($b && $amount > $due)) throw new DomainException('Kontrollo shumën dhe detyrimin e mbetur.');
    if (!$b && (!preg_match('/^[^\x00-\x1f\x7f]{1,160}$/uD',$note))) throw new DomainException('Plotëso përshkrimin e shpenzimit.');
    if (!preg_match('/^[a-f0-9]{64}$/D',$key)) throw new DomainException('Rifresko formularin.');
    $now = new DateTimeImmutable();
    try {
        queryAdmin($db,'INSERT INTO cash_entries (booking_id,cents,description,recorded_at,business_day,entry_key)
            VALUES (?,?,?,?,?,UNHEX(?))',[$b['id'] ?? null,$amount,$b ? null : $note,gmdate('Y-m-d H:i:s',$now->getTimestamp()),$now->format('Y-m-d'),$key]);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) === 1062) throw new DomainException('Ky veprim është regjistruar më parë.');
        throw $e;
    }
}

function deletionProof(string $csrf, int $id, string $revision): string
{
    return hash_hmac('sha256',"delete:$id:$revision:$csrf",config()['app_secret']);
}

function changeBooking(PDO $db, int $id, string $action): void
{
    // Serialize capacity checks across different reservations before taking a snapshot.
    $lock = 'hk-stay-'.substr(hash('sha256',config()['dsn']),0,32);
    if ((int)queryAdmin($db,'SELECT GET_LOCK(?,5)',[$lock])->fetchColumn() !== 1) {
        throw new DomainException('Po kryhet një ndryshim tjetër. Provo përsëri.');
    }
    try {
        $db->beginTransaction();
        $b = queryAdmin($db,'SELECT b.*,'.PAID_SQL.' AS paid FROM bookings b WHERE id=? FOR UPDATE',[$id])->fetch();
        if (!$b || (string)$b['revision'] !== adminString($_POST,'revision') || !in_array($action,bookingActions($b),true)) {
            throw new DomainException('Rezervimi ka ndryshuar ose veprimi nuk lejohet. Rifresko të dhënat.');
        }
        switch ($action) {
            case 'delete':
                // The row is locked. Do not remove it during a Brevo submission.
                $mailLock = 'hostelkruje-mail:' . substr(hash('sha256',config()['dsn']),0,20) . ':' . $id;
                if (queryAdmin($db,'SELECT IS_USED_LOCK(?)',[$mailLock])->fetchColumn()) {
                    throw new DomainException('Emaili po dërgohet. Provo fshirjen përsëri pas pak.');
                }
                $room = $b['private_room'] ?: $b['room_type'];
                queryAdmin($db,'UPDATE cash_entries SET archived_reference=?,archived_room=?,booking_id=NULL
                    WHERE booking_id=?',[$b['reference'],$room,$id]);
                if (queryAdmin($db,'DELETE FROM bookings WHERE id=?',[$id])->rowCount() !== 1) {
                    throw new DomainException('Rezervimi nuk u fshi. Rifresko faqen.');
                }
                $db->commit();
                return;
            case 'accept':
            case 'reject':
                $room = $action==='accept' ? availableRoom($db,$b,(int)$b['private_room']) : null;
                queryAdmin($db,"UPDATE bookings SET status=?,private_room=?,decided_at=UTC_TIMESTAMP(),email_status='queued' WHERE id=?",
                    [$action==='accept'?'accepted':'rejected',$room,$id]);
                break;
            case 'edit': editedStay($db,$b); break;
            case 'cancel':
                queryAdmin($db,"UPDATE bookings SET status='cancelled',cancelled_at=UTC_TIMESTAMP() WHERE id=?",[$id]);
                break;
            case 'arrive':
                $room = availableRoom($db,$b,(int)$b['private_room']);
                queryAdmin($db,'UPDATE bookings SET arrived_at=UTC_TIMESTAMP(),private_room=? WHERE id=?',[$room,$id]);
                break;
            case 'depart':
                queryAdmin($db,'UPDATE bookings SET departed_at=UTC_TIMESTAMP() WHERE id=?',[$id]);
                break;
            case 'pay':
            case 'full': recordCash($db,$b,$action==='full'); break;
            default: throw new DomainException('Veprim i pavlefshëm.');
        }
        queryAdmin($db,'UPDATE bookings SET revision=revision+1 WHERE id=?',[$id]);
        $db->commit();
    } finally {
        if ($db->inTransaction()) $db->rollBack();
        queryAdmin($db,'SELECT RELEASE_LOCK(?)',[$lock]);
    }
}
