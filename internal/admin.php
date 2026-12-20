<?php
declare(strict_types=1);

require_once __DIR__ . '/../requests.php';
require_once __DIR__ . '/notifications.php';

require_once __DIR__ . '/operations.php';
require_once __DIR__ . '/reports.php';

// Older hosting copies of bootstrap.php may lack these output and logging helpers.
if (!function_exists('esc')) {
    function esc(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
if (!function_exists('euros')) {
    function euros(string|int|float $amount): string
    {
        return '€' . number_format((float) $amount, (float) $amount === floor((float) $amount) ? 0 : 2, '.', ',');
    }
}
if (!function_exists('operationalError')) {
    function operationalError(string $context, Throwable $error): void
    {
        // Exception messages can contain database values, paths or credentials.
        error_log('HostelKruje ' . $context . ' (' . get_class($error) . ')');
    }
}

const SECTIONS = ['dashboard'=>'Dashboard','bookings'=>'Rezervimet','calendar'=>'Kalendari','cash'=>'Financat','stats'=>'Statistikat'];
const BOOKING_STATUSES = ['pending' => 'Në pritje', 'accepted' => 'Pranuar', 'rejected' => 'Refuzuar', 'cancelled'=>'Anuluar','present'=>'Në qëndrim','completed'=>'Përfunduar'];
const ROOM_LABELS = ['dorm-men' => 'Dorm meshkuj', 'dorm-women' => 'Dorm femra', 'private' => 'Dhomë private'];
const EMAIL_STATUSES = [
    'none' => 'Në pritje të vendimit',
    'queued' => 'Në pritje për dërgim',
    'sending' => 'Po dërgohet',
    'submitted' => 'Pranuar nga Brevo',
    'failed' => 'Dërgimi dështoi',
    'uncertain' => 'Kërkon verifikim në Brevo',
];
const ACTION_LABELS = [
    'delete'=>'Fshi rezervimin',
    'edit'=>'Ndrysho', 'arrive'=>'Regjistro mbërritjen', 'depart'=>'Regjistro largimin',
    'pay'=>'Shto pagesë', 'full'=>'Paguaj të gjithë shumën e mbetur', 'cancel'=>'Anulo rezervimin',
    'accept' => 'Prano', 'reject' => 'Refuzo', 'send' => 'Dërgo emailin',
    'retry' => 'Riprovo dërgimin', 'verified-retry' => 'Riprovo pas verifikimit',
    'verified-submitted' => 'Shëno si pranuar nga Brevo',
];

function adminError(int $status, string $message): never
{
    http_response_code($status);
    require __DIR__ . '/admin-error.php';
    exit;
}

function adminRedirect(string $url = '/admin/'): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

function endAdminSession(): void
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600, 'path' => $cookie['path'], 'secure' => $cookie['secure'],
        'httponly' => true, 'samesite' => 'Strict',
    ]);
    session_destroy();
}

function adminString(array $input, string $key): string
{
    return is_string($input[$key] ?? null) ? $input[$key] : '';
}

function positiveId(mixed $value): ?int
{
    $id = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
    return $id === false ? null : $id;
}

function adminBooking(PDO $db, int $id): array
{
    $stmt = $db->prepare('SELECT b.*,'.PAID_SQL.' AS paid FROM bookings b WHERE id = ?');
    $stmt->execute([$id]);
    $booking = $stmt->fetch();
    if (!$booking) {
        adminError(404, 'Kërkesa nuk u gjet.');
    }
    return $booking;
}

function bookingActions(array $booking): array
{
    if ($booking['status'] === 'cancelled') return ['delete'];
    if ($booking['status'] === 'pending') return ['accept','reject','edit','cancel','delete'];
    $actions = [];
    if ($booking['status'] === 'accepted') {
        if (!$booking['arrived_at'] && !$booking['departed_at']) {
            if (!in_array($booking['email_status'],['sending','queued'],true)) {
                $actions = ['edit','cancel'];
            }
            if ($booking['check_in'] <= date('Y-m-d') && date('Y-m-d') < $booking['check_out']) $actions[] = 'arrive';
        } elseif (!$booking['departed_at']) {
            $actions[] = 'depart';
        }
        if ($booking['paid'] < cents($booking['total'])) array_push($actions,'pay','full');
    }
    return array_merge($actions, match ($booking['email_status']) {
        'queued' => ['send'],
        'failed' => ['retry'],
        'uncertain' => ['verified-retry', 'verified-submitted'],
        'sending' => strtotime($booking['email_attempted_at'] . ' UTC') <= time() - 120
            ? ['verified-retry', 'verified-submitted'] : [],
        default => [],
    }, ['delete']);
}

function runAdmin(?callable $transport = null): void
{
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'; object-src 'none'");
    if (!httpsRequest() && !localServer()) {
        adminError(403, 'Hap panelin përmes lidhjes së sigurt HTTPS.');
    }
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        adminError(405, 'Kjo metodë nuk lejohet.');
    }
    date_default_timezone_set('Europe/Tirane');
    session_name('hostelkruje_admin');
    if (!session_start([
        'cookie_path' => '/admin', 'cookie_httponly' => true, 'cookie_secure' => !localServer() || httpsRequest(),
        'cookie_samesite' => 'Strict', 'use_strict_mode' => true, 'use_only_cookies' => true,
    ])) {
        adminError(503, 'Sesioni nuk u hap. Provo përsëri.');
    }

    $now = time();
    if (isset($_SESSION['login_at']) && ($now - $_SESSION['login_at'] >= 28800 || $now - $_SESSION['active_at'] >= 1800)) {
        endAdminSession();
        adminRedirect();
    }
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    $csrf = $_SESSION['csrf'];
    $isAdmin = isset($_SESSION['login_at']);
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    $action = adminString($_POST, 'action');
    $error = '';

    try {
        if (!$isAdmin) {
            if ($post) {
                if ($action !== 'login') {
                    adminError(403, 'Hyr në panel për të vazhduar.');
                }
                if (!hash_equals($csrf, adminString($_POST, 'csrf'))) {
                    adminError(403, 'Sesioni ka skaduar. Rifresko faqen.');
                }
                $cfg = config();
                $hash = $cfg['admin_password_hash'] ?? '';
                $username = $cfg['admin_username'] ?? '';
                if ($username === '' || empty(password_get_info($hash)['algo'])) {
                    adminError(503, 'Paneli nuk është konfiguruar ende.');
                }
                $db = db();
                if (!takeRateLimit($db, 'admin-ip', protectedIp(), 5, 900)
                    || !takeRateLimit($db, 'admin-global', 'single-account', 60, 900)) {
                    http_response_code(429);
                    header('Retry-After: 900');
                    $error = 'Shumë tentativa. Provo përsëri pas 15 minutash.';
                } else {
                    $password = adminString($_POST, 'password');
                    $valid = strlen($password) <= 1024 && password_verify($password, $hash);
                    if ($valid && hash_equals($username, adminString($_POST, 'username'))) {
                        if (!session_regenerate_id(true)) {
                            adminError(503, 'Sesioni nuk u hap. Provo përsëri.');
                        }
                        $_SESSION = ['login_at' => $now, 'active_at' => $now, 'csrf' => bin2hex(random_bytes(32))];
                        adminRedirect();
                    }
                    http_response_code(401);
                    $error = 'Emri i përdoruesit ose fjalëkalimi nuk është i saktë.';
                }
            }
            require __DIR__ . '/admin-view.php';
            return;
        }
        $_SESSION['active_at'] = $now;
        if ($post && !hash_equals($csrf, adminString($_POST, 'csrf'))) {
            adminError(403, 'Sesioni ka skaduar. Rifresko faqen.');
        }
        if ($post && $action === 'logout') {
            endAdminSession();
            adminRedirect();
        }
        $db = db();
        $businessDay = hostelToday();
        completeDueStays($db,$businessDay);
        if ($post && $action === 'delete') {
            $id = positiveId($_POST['id'] ?? null);
            if (!$id || (string)$id !== adminString($_POST,'id')) adminError(400,'Numri i rezervimit nuk është i vlefshëm.');
            $proof = deletionProof($csrf,$id,adminString($_POST,'revision'));
            if (!hash_equals($proof,adminString($_POST,'confirmation'))) {
                adminError(403,'Hap rezervimin dhe konfirmo fshirjen.');
            }
            try {
                changeBooking($db,$id,'delete');
            } catch (DomainException $e) {
                adminError(409,$e->getMessage());
            }
            $_SESSION['deleted'] = true;
            adminRedirect('/admin/?view=bookings');
        }
        $deleted = !empty($_SESSION['deleted']);
        unset($_SESSION['deleted']);
        session_write_close();
        if ($post) {
            $id = positiveId($_POST['id'] ?? null);
            try {
                if ($action === 'expense') {
                    recordCash($db,null);
                    adminRedirect('/admin/?view=cash');
                }
                if (!$id || !isset(ACTION_LABELS[$action])) adminError(400,'Veprim i pavlefshëm.');
                if (in_array($action,['send','retry','verified-retry','verified-submitted'],true)) {
                    $booking = adminBooking($db,$id);
                    $attempt = filter_var($_POST['attempt'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
                    if ($attempt === false || !in_array($action,bookingActions($booking),true)
                        || (str_starts_with($action,'verified-') && adminString($_POST,'verified') !== 'yes')) {
                        adminError(400,'Kontrollo gjendjen e dërgimit në Brevo.');
                    }
                    notifyBooking($db,$id,$attempt,$action,$transport);
                } else {
                    changeBooking($db,$id,$action);
                    if (in_array($action,['accept','reject'],true)) notifyBooking($db,$id,0,'send',$transport);
                }
            } catch (DomainException $e) {
                adminError(409,$e->getMessage());
            }
            adminRedirect('/admin/?view=bookings&id='.$id);
        }
        $view = adminString($_GET,'view');
        if (!isset(SECTIONS[$view])) $view = isset($_GET['id']) || isset($_GET['status']) ? 'bookings' : 'dashboard';
        $day = adminString($_GET,'day');
        if (!validDay($day) || $day<'1001-01-01' || $day>'9998-12-31') $day = date('Y-m-d');
        $date = new DateTimeImmutable($day);
        $pending = (int)$db->query("SELECT COUNT(*) FROM bookings WHERE status='pending'")->fetchColumn();
        $period = adminString($_GET,'period');
        if (!in_array($period,['day','month','year'],true)) $period = 'month';
        if ($view==='bookings') {
            extract(bookingList($db));
            $id = positiveId($_GET['id'] ?? null);
            $detail = $id ? adminBooking($db,$id) : null;
            $confirm = adminString($_GET,'confirm');
            if (!$detail || !in_array($confirm,bookingActions($detail),true)) $confirm = '';
        }
        require __DIR__ . '/admin-view.php';
    } catch (Throwable $error) {
        operationalError('admin operation', $error);
        adminError(503, 'Paneli nuk është i disponueshëm për momentin. Rifresko faqen për të kontrolluar gjendjen e kërkesës.');
    }
}
