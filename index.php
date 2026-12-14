<?php
declare(strict_types=1);

if (!in_array(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), ['/', '/index.php'], true)) {
    http_response_code(404);
    exit('Page not found.');
}

require __DIR__ . '/requests.php';

header("Content-Security-Policy: default-src 'self'; base-uri 'none'; form-action 'self'; object-src 'none'; frame-ancestors 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
session_name('hostelkruje');
session_start([
    'cookie_httponly' => true,
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
date_default_timezone_set('Europe/Tirane');
$today = new DateTimeImmutable('today');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handleRequest($today);
}
session_write_close();

const MAP_URL = 'https://maps.app.goo.gl/pGtYwyU7JZwLU7tn9';
const WHATSAPP = 'https://wa.me/355694768749';
$arrow = '<svg class="arrow" aria-hidden="true" viewBox="0 0 24 24"><path d="M4 20 20 4M5 4h15v15"/></svg>';
$key = '<img class="key" src="/assets/key.svg" alt="" width="89" height="115">';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#e6deff">
    <title>Hostel Krujë · Meet your people</title>
    <meta name="description" content="Stay in a shared dorm or a private room at Hostel Krujë, Albania. Enjoy the rooftop bar, a shared kitchen and free Wi-Fi. Ask us about your dates.">
    <link rel="icon" href="/assets/key.svg" type="image/svg+xml">
    <link rel="preload" href="/assets/fonts/outfit.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/site.css">
    <script src="/assets/site.js" defer></script>
</head>
<body id="top">
<?php readfile(__DIR__ . '/assets/clips.svg'); ?>
<header class="frame">
    <div class="masthead">
        <a href="#top" class="logo"><?= $key ?>Hostel Krujë</a>
        <button class="menu" type="button" aria-label="Menu" aria-expanded="false" aria-controls="navigation">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 5h20M2 12h20M2 19h20"/></svg>
        </button>
        <nav id="navigation" aria-label="Main">
            <a href="#rooms">Rooms</a>
            <a href="#hang">Hang out</a>
            <a href="#faq">FAQ</a>
            <a class="mobile-link" href="#find">Find us</a>
            <button class="mobile-link" data-contact>Contact us</button>
            <button class="pill" data-book>Book a stay <?= $arrow ?></button>
        </nav>
    </div>
</header>
<main>
    <div class="frame">
        <div class="hero">
            <div class="intro">
                <h1>Meet your<br>people<span>.</span></h1>
                <p>Dorms, private rooms <br class="desktop-break">and <br class="mobile-break">a rooftop bar in Krujë.</p>
                <a href="#rooms" class="pill primary">Find a room <?= $arrow ?></a>
            </div>
            <figure class="rooftop">
                <img class="photo" src="/img/optimized/terrace.webp" width="800" height="533"
                     alt="Tables on our covered rooftop terrace overlooking the hills at sunset" fetchpriority="high">
                <?= $key ?>
            </figure>
        </div>
    </div>
    <div class="band">
        <div class="frame">
            <ul class="perks">
                <li>Free Wi-Fi</li>
                <li>Rooftop bar</li>
                <li>Shared kitchen</li>
            </ul>
        </div>
    </div>
    <section id="hang">
        <div class="frame">
            <div class="day">
                <h2>A day at<br class="mobile-break"> the hostel</h2>
                <div class="moments">
                    <figure>
                        <img src="/img/optimized/castle.webp" width="1000" height="571" loading="lazy" alt="Steps leading up to Krujë Castle">
                        <figcaption><span>01</span> Morning</figcaption>
                    </figure>
                    <figure>
                        <img src="/img/optimized/terrace.webp" width="800" height="533" loading="lazy" alt="A view of Krujë from the rooftop tables">
                        <figcaption><span>02</span> Afternoon</figcaption>
                    </figure>
                    <figure>
                        <img src="/img/optimized/bar.webp" width="760" height="507" loading="lazy" alt="Four freshly mixed drinks at the hostel bar">
                        <figcaption><span>03</span> Evening</figcaption>
                    </figure>
                </div>
            </div>
        </div>
    </section>
    <section id="rooms">
        <div class="frame">
            <div class="rooms">
                <h2>Your kind<br class="mobile-break"> of room</h2>
                <div class="room-grid">
                    <?php foreach (ROOMS as $id => $room): ?>
                    <article class="room">
                        <?php if ($id === 'dorm'): ?>
                        <img src="/img/optimized/female-dorm.webp" width="850" height="567" loading="lazy" alt="Wooden bunks with privacy curtains in the shared dorm">
                        <?php else: ?>
                        <img src="/img/optimized/private-2.webp" width="850" height="567" loading="lazy" alt="Double bed in a private room">
                        <?php endif; ?>
                        <h3>
                            <button data-book="<?= $id ?>">
                                <span><?= $room['name'] ?><small>€<?= $room['rate'] ?> per <?= $room['unit'] ?> per night</small></span>
                                <span class="circle"><?= $arrow ?></span>
                            </button>
                        </h3>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
    <section id="faq">
        <div class="frame">
            <div class="faq">
                <h2>Good<br class="desktop-break"> to know<?= $key ?></h2>
                <div class="questions">
                    <details>
                        <summary>How do I book?</summary>
                        <p>Choose a room and your dates, then send us an availability request. We’ll reply by email as soon as possible. Your stay is booked once we confirm it.</p>
                    </details>
                    <details>
                        <summary>Can I pay by card?</summary>
                        <p>We only accept cash at the hostel. There’s no online payment.</p>
                    </details>
                    <details>
                        <summary>Where is the hostel?</summary>
                        <p>We’re on Rruga Kala in Krujë, Albania. <a href="<?= MAP_URL ?>" target="_blank" rel="noopener">Open Google Maps</a> for directions.</p>
                    </details>
                </div>
            </div>
        </div>
    </section>
    <section class="band" id="find">
        <div class="frame">
            <div class="find">
                <h2>Find us</h2>
                <p><svg aria-hidden="true" viewBox="0 0 24 30"><path fill="currentColor" fill-rule="evenodd" d="M12 30C10 27 1 18 1 11a11 11 0 0 1 22 0c0 7-9 16-11 19Zm0-14a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z"/></svg>Rruga Kala, Krujë</p>
                <div class="links">
                    <button class="pill" data-contact>Contact us</button>
                    <a class="pill" href="<?= MAP_URL ?>" target="_blank" rel="noopener">Directions <?= $arrow ?></a>
                </div>
            </div>
        </div>
    </section>
</main>
<footer class="frame">
    <a href="#top" class="wordmark"><?= $key ?>Hostel Krujë</a>
    <nav aria-label="Footer">
        <button data-privacy>Privacy</button>
        <a href="<?= MAP_URL ?>" target="_blank" rel="noopener">Reviews</a>
        <button data-book>Booking</button>
    </nav>
</footer>
<noscript>To request a stay, email <a href="mailto:<?= INBOX ?>"><?= INBOX ?></a> with your dates and guest count or <a href="<?= WHATSAPP ?>">message us on WhatsApp</a>.</noscript>
<?php foreach (['booking' => 'Book a stay', 'contact' => 'Contact us'] as $kind => $title): ?>
<dialog id="<?= $kind ?>" aria-labelledby="<?= $kind ?>-title">
    <button class="close" aria-label="Close">×</button>
    <h2 id="<?= $kind ?>-title"><?= $title ?><span>.</span></h2>
    <?php if ($kind === 'contact'): ?>
    <a class="whatsapp" href="<?= WHATSAPP ?>" target="_blank" rel="noopener">WhatsApp <b>+355 69 476 8749</b> <?= $arrow ?></a>
    <a class="email" href="mailto:<?= INBOX ?>"><?= INBOX ?></a>
    <?php endif; ?>
    <form method="post" action="/">
        <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
        <input type="hidden" name="kind" value="<?= $kind ?>">
        <input type="text" name="website" tabindex="-1" autocomplete="off" hidden>
        <?php if ($kind === 'booking'): ?>
        <div class="choice">
            <label>Room
                <select name="room" required>
                    <?php foreach (ROOMS as $value => $option): ?>
                    <option value="<?= $value ?>" data-rate="<?= $option['rate'] ?>" data-unit="<?= $option['unit'] ?>" data-capacity="<?= $option['capacity'] ?>"><?= $option['name'] ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Guests<select name="guests" required></select></label>
        </div>
        <div class="dates">
            <label>Check-in<input type="date" name="check_in" max="9999-12-30" min="<?= $today->format('Y-m-d') ?>" required></label>
            <label>Check-out<input type="date" name="check_out" max="9999-12-31" min="<?= $today->modify('+1 day')->format('Y-m-d') ?>" required></label>
        </div>
        <p class="estimate" aria-live="polite"></p>
        <?php endif; ?>
        <label>Your name<input name="name" autocomplete="name" maxlength="100" required></label>
        <label>Email<input type="email" name="email" autocomplete="email" maxlength="254" required></label>
        <?php if ($kind === 'contact'): ?>
        <label>Message<textarea name="message" rows="4" maxlength="3000" required></textarea></label>
        <?php else: ?>
        <p class="note">We’ll confirm availability by email. Pay in cash at the hostel.</p>
        <?php endif; ?>
        <button type="submit" class="pill primary"><?= $kind === 'booking' ? 'Check availability' : 'Send message' ?> <?= $arrow ?></button>
    </form>
    <div class="feedback" tabindex="-1">
        <p role="status"></p>
        <p role="alert"></p>
        <a class="fallback" href="mailto:<?= INBOX ?>" hidden>Email <?= INBOX ?> <?= $arrow ?></a>
    </div>
</dialog>
<?php endforeach; ?>
<dialog id="privacy" aria-labelledby="privacy-title">
    <button class="close" aria-label="Close">×</button>
    <h2 id="privacy-title">Privacy<span>.</span></h2>
    <p>When you send a form, we receive your name, email address and message or stay details by email so we can reply. The website uses a temporary session cookie to protect the forms and prevent duplicate requests.</p>
    <p>WhatsApp and Google Maps open on their own sites and have their own privacy policies. For questions about your information, email <a href="mailto:<?= INBOX ?>"><?= INBOX ?></a>.</p>
</dialog>
</body>
</html>
