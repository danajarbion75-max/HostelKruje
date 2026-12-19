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
            <figure class="postcard">
                <div class="reel">
                    <img src="/img/optimized/bovilla.webp" width="1000" height="750" fetchpriority="high"
                         alt="Turquoise Lake Bovilla surrounded by green mountains">
                    <video data-src="/assets/kruje.mp4" muted loop playsinline preload="none" disablepictureinpicture
                           aria-label="Lake Bovilla, Krujë Castle and the hostel rooftop at sunset"></video>
                    <button type="button" hidden aria-label="Pause the film"></button>
                </div>
                <figcaption>
                    <svg viewBox="0 0 24 28" aria-hidden="true">
                        <path fill-rule="evenodd" d="M12 1C5.7 1 1 5.4 1 11.5 1 18 12 27 12 27s11-9 11-15.5C23 5.4 18.3 1 12 1Zm0 6a4.4 4.4 0 1 1 0 8.8A4.4 4.4 0 0 1 12 7Z"/>
                    </svg>
                    <span>Lake Bovilla</span>
                </figcaption>
                <svg class="postmark" viewBox="0 0 208 120" aria-hidden="true">
                    <defs>
                        <path id="city" d="M108 60a40 40 0 0 1 80 0"/>
                        <path id="country" d="M97 60a51 51 0 0 0 102 0"/>
                        <path id="wave" d="M4 60q13-9 26 0t26 0 26 0 26 0"/>
                    </defs>
                    <g fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round">
                        <use href="#wave" y="-14"/>
                        <use href="#wave"/>
                        <use href="#wave" y="14"/>
                        <circle cx="148" cy="60" r="57" fill="#ffe779"/>
                        <circle cx="148" cy="60" r="34" stroke-width="2"/>
                    </g>
                    <circle cx="103" cy="60" r="3"/>
                    <circle cx="193" cy="60" r="3"/>
                    <text><textPath href="#city" startOffset="50%">KRUJË</textPath></text>
                    <text><textPath href="#country" startOffset="50%">ALBANIA</textPath></text>
                    <image href="/assets/key.svg" x="128" y="33" width="41" height="53"/>
                </svg>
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
                        <figcaption>
                            <div class="time"><span>01</span> Morning</div>
                            <h3>Follow the cobbles</h3>
                            <p>Walk through the Old Bazaar and stop for coffee on the way to the castle.</p>
                        </figcaption>
                    </figure>
                    <figure>
                        <img src="/img/optimized/terrace.webp" width="800" height="533" loading="lazy" alt="A view of Krujë from the rooftop tables">
                        <figcaption>
                            <div class="time"><span>02</span> Afternoon</div>
                            <h3>Pull up a chair</h3>
                            <p>Read on the terrace or join a table and trade tips for tomorrow’s hike.</p>
                        </figcaption>
                    </figure>
                    <figure>
                        <img src="/img/optimized/bar.webp" width="760" height="507" loading="lazy" alt="Four freshly mixed drinks at the hostel bar">
                        <figcaption>
                            <div class="time"><span>03</span> Evening</div>
                            <h3>One more sunset</h3>
                            <p>Order a drink and watch the sun dip behind the hills.</p>
                        </figcaption>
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
                    <?php foreach (ROOM_TYPES as $id => $room): ?>
                    <article class="room">
                        <?php if ($id === 'dorm'): ?>
                        <img src="/img/optimized/female-dorm.webp" width="850" height="567" loading="lazy" alt="Wooden bunks with privacy curtains in the shared dorm">
                        <?php else: ?>
                        <img src="/img/optimized/private-2.webp" width="850" height="567" loading="lazy" alt="Double bed in a private room">
                        <?php endif; ?>
                        <h3 id="<?= $id ?>-title"><?= $room['name'] ?></h3>
                        <?php if ($id === 'dorm'): ?>
                        <p>Choose a bed in a women’s or men’s dorm. Keep your things in a personal locker while you’re out exploring.</p>
                        <?php else: ?>
                        <p>A room of your own for one or two. Close the door for a quiet night and meet everyone upstairs tomorrow.</p>
                        <?php endif; ?>
                        <button data-book="<?= $id ?>" aria-labelledby="<?= $id ?>-title <?= $id ?>-rate">
                            <span id="<?= $id ?>-rate"><strong>€<?= $room['rate'] ?></strong> per <?= $room['unit'] ?> per night</span>
                            <span class="circle"><?= $arrow ?></span>
                        </button>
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
                        <summary>How do I book a stay?</summary>
                        <p>Choose your room and dates, then send a request. Our team checks availability and confirms your stay personally. You don’t need an account.</p>
                    </details>
                    <details>
                        <summary>Can I pay when I arrive?</summary>
                        <p>Yes. We take cash at the hostel. There’s no online payment when you request a stay.</p>
                    </details>
                    <details>
                        <summary>Can I cook and do laundry?</summary>
                        <p>Yes, there’s a shared kitchen and a washing machine. Ask us about using them when you arrive.</p>
                    </details>
                    <details>
                        <summary>Where can I meet other guests?</summary>
                        <p>Try the rooftop terrace. The tables are shared, and the bar is a good place to swap travel tips before sunset.</p>
                    </details>
                    <details>
                        <summary>Can I stay in a private room?</summary>
                        <p>Yes, we have private rooms for up to two guests. You’re welcome to use the same common spaces as everyone else.</p>
                    </details>
                </div>
            </div>
        </div>
    </section>
    <section id="find">
        <div class="find">
            <div>
                <h2>Find us.</h2>
                <p>Near BigMarket, Rruga Kryesore, <span>Krujë 1501, Albania</span></p>
                <div class="links">
                    <a class="pill" href="<?= MAP_URL ?>" target="_blank" rel="noopener">Get directions <?= $arrow ?></a>
                    <a class="link" href="<?= MAP_URL ?>" target="_blank" rel="noopener">Google reviews <?= $arrow ?></a>
                </div>
            </div>
            <a class="map" href="<?= MAP_URL ?>" target="_blank" rel="noopener" aria-label="Open Hostel Krujë in Google Maps">
                <?php readfile(__DIR__ . '/assets/map.svg'); ?>
            </a>
        </div>
    </section>
</main>
<footer class="frame">
    <a href="#top" class="wordmark"><?= $key ?>Hostel Krujë</a>
    <nav aria-label="Footer">
        <button data-privacy>Privacy</button>
        <button data-contact>Contact us</button>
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
                    <option value="" selected disabled hidden data-capacity="<?= ROOM_TYPES['dorm']['capacity'] ?>">Choose a room</option>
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
        <p class="estimate" aria-live="polite">€<?= ROOM_TYPES['dorm']['rate'] ?> per bed or €<?= ROOM_TYPES['private']['rate'] ?> per private dorm per night</p>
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
    <p>When you request a stay, we store your name, email address, stay details, prices, request status, and submission and decision times in our booking database. Authorized hostel staff use this information to review your request and keep a record of its outcome.</p>
    <p>We use Brevo to send the decision to your email address. Brevo processes your address and the information in that message. The contact form sends your name, email address and message to us by email. A temporary session cookie and short-lived request limits help protect the forms.</p>
    <p>WhatsApp and Google Maps open on their own sites and have their own privacy policies. For questions about your information, email <a href="mailto:<?= INBOX ?>"><?= INBOX ?></a>.</p>
</dialog>
</body>
</html>
