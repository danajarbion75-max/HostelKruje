<?php
declare(strict_types=1);

$s = content();
$rooms = config() ? query('SELECT r.*, i.path, i.alt FROM rooms r LEFT JOIN room_images i
    ON i.id = (SELECT id FROM room_images WHERE room_id = r.id ORDER BY is_cover DESC,id LIMIT 1) WHERE r.active = 1 ORDER BY r.id')->fetchAll() : [];

if ($path === '/') {
    $largestParty = max([1, ...array_column($rooms, 'capacity')]);
    head('Stay in historic Krujë', 'A friendly hostel in Krujë, Albania. Explore our rooms and shared spaces, then request your stay.');
    publicHeader(true); ?>
    <main id="main" class="home-page">
        <section class="hero">
            <?php photo($s['hero_photo'], $s['hero_alt'], 'hero-image', true); ?>
            <div class="shell hero-shell">
                <div class="hero-content">
                    <?php if ($s['hero_eyebrow'] !== ''): ?><p class="eyebrow"><?= e($s['hero_eyebrow']) ?></p><?php endif; ?>
                    <h1><?= e($s['hero_title']) ?></h1>
                    <p class="hero-intro"><?= e($s['hero_text']) ?></p>
                    <?php if ($s['hero_highlights'] !== ''): ?>
                        <ul class="highlights">
                            <?php foreach (array_slice(preg_split('/\R/', $s['hero_highlights'], -1, PREG_SPLIT_NO_EMPTY), 0, 3) as $index => $highlight):
                                [$title, $detail] = array_pad(explode('|', $highlight, 2), 2, ''); ?>
                                <li><?= icon(['pin', 'people', 'wifi'][$index]) ?><span><strong><?= e($title) ?></strong><?= e($detail) ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                <form class="stay-search" action="/booking" method="get" aria-label="Plan your stay">
                    <label><?= icon('calendar') ?><span>Check-in<input type="date" name="check_in" min="<?= date('Y-m-d') ?>" required></span></label>
                    <label><?= icon('calendar') ?><span>Check-out<input type="date" name="check_out" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required></span></label>
                    <label><?= icon('guest') ?><span>Guests<select name="guests">
                        <?php for ($guests = 1; $guests <= $largestParty; $guests++): ?>
                            <option value="<?= $guests ?>"><?= $guests ?> <?= $guests === 1 ? 'guest' : 'guests' ?></option>
                        <?php endfor; ?>
                    </select></span></label>
                    <button class="button button-olive">Check availability <?= icon('arrow') ?></button>
                </form>
            </div>
        </section>

        <section id="rooms" class="story-band">
            <div class="shell story">
                <div class="story-copy">
                    <p class="eyebrow">Stay with us</p>
                    <h2><?= e($s['rooms_title']) ?></h2>
                    <p><?= e($s['rooms_text']) ?></p>
                    <?php if ($rooms): ?><a href="#room-options" class="button button-outline" data-reveal>Our rooms <?= icon('arrow') ?></a>
                    <?php else: ?><a href="/booking" class="button button-outline">Book your stay <?= icon('arrow') ?></a><?php endif; ?>
                </div>
                <?php photo($s['rooms_photo'], $s['rooms_alt'], 'story-image'); ?>
            </div>
            <?php if ($rooms): ?><details id="room-options" class="shell story-details">
                <summary>Room options</summary>
                <div class="room-grid">
                    <?php foreach (roomTypes() as $type => $label):
                        $matching = array_values(array_filter($rooms, static fn ($room) => $room['type'] === $type));
                        $room = $matching[0] ?? null;
                        if (!$room) { continue; }
                        $tag = ['female' => 'Women only', 'male' => 'Men only', 'private' => 'Private room'][$type]; ?>
                        <article class="room-card">
                            <?php photo($room['path'] ?? '', $room['alt'] ?? '', 'room-image'); ?>
                            <div class="room-copy">
                                <h3><?= e($type === 'private' ? $label : $room['name']) ?></h3>
                                <p><?= e($tag) ?> · <?= e($room['description']) ?></p>
                                <?php $rates = array_column($matching, 'nightly_rate');
                                if (!in_array(null, $rates, true) && $rates): ?>
                                    <p class="room-rate">From <strong>€<?= e(number_format((float) min($rates), 2)) ?></strong> / night</p>
                                <?php endif; ?>
                                <a class="text-link" href="/booking?room=<?= e($type) ?>">Request a stay <?= icon('arrow') ?></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </details><?php endif; ?>
        </section>

        <?php
        $amenities = config() ? query('SELECT icon,name FROM amenities WHERE visible = 1 ORDER BY sort_order,id')->fetchAll() : [];
        $featured = [];
        foreach (['wifi', 'sofa', 'kitchen'] as $feature) {
            foreach ($amenities as $amenity) {
                if ($amenity['icon'] === $feature) {
                    $featured[] = $amenity;
                    break;
                }
            }
        } ?>
        <section id="amenities" class="story-band story-shaded">
            <div class="shell story story-reverse">
                <div class="story-copy">
                    <p class="eyebrow">Shared spaces</p>
                    <h2><?= e($s['amenities_title']) ?></h2>
                    <p><?= e($s['amenities_text']) ?></p>
                    <?php if ($featured): ?><ul class="amenities-featured">
                        <?php foreach ($featured as $item): ?><li><?= icon($item['icon']) ?><?= e($item['name']) ?></li><?php endforeach; ?>
                    </ul><?php endif; ?>
                </div>
                <?php photo($s['amenities_photo'], $s['amenities_alt'], 'story-image'); ?>
            </div>
            <?php if ($amenities): ?><details class="shell story-details">
                <summary>All amenities</summary>
                <ul class="amenities-grid">
                    <?php foreach ($amenities as $item): ?><li><?= icon($item['icon']) ?><?= e($item['name']) ?></li><?php endforeach; ?>
                </ul>
            </details><?php endif; ?>
        </section>

        <section id="explore" class="story-band">
            <div class="shell story story-explore">
                <div class="story-copy">
                    <p class="eyebrow">Experience Krujë</p>
                    <h2><?= e($s['explore_title']) ?></h2>
                    <p><?= e($s['explore_text']) ?></p>
                    <a class="button button-outline" href="#explore-places" data-reveal>Things to do in Krujë <?= icon('arrow') ?></a>
                </div>
                <?php photo($s['bovilla_photo'], $s['bovilla_alt'], 'story-image'); ?>
            </div>
            <details id="explore-places" class="shell story-details">
                <summary>Local highlights</summary>
                <div class="explore-grid"><?php foreach (['castle', 'bovilla'] as $place): ?>
                    <article class="explore-card">
                        <?php if ($place === 'castle'): photo($s['castle_photo'], $s['castle_alt']); endif; ?>
                        <div class="explore-copy"><h3><?= icon('pin') ?><?= e($s[$place . '_title']) ?></h3><p><?= e($s[$place . '_text']) ?></p></div>
                    </article>
                <?php endforeach; ?></div>
            </details>
        </section>

        <section class="shell section gallery-section" id="about">
            <div class="gallery-heading">
                <div class="section-heading"><h2><?= e($s['gallery_title']) ?></h2><p><?= e($s['gallery_text']) ?></p></div>
                <div class="gallery-controls" hidden><button type="button" data-gallery="-1" aria-label="Previous photo"><?= icon('left') ?></button><button type="button" data-gallery="1" aria-label="Next photo"><?= icon('right') ?></button></div>
            </div>
            <div class="gallery-grid" tabindex="0" aria-label="Hostel photos">
                <?php foreach ([5, 2, 4, 6, 3, 1] as $i): photo($s['gallery_' . $i], $s['gallery_alt_' . $i]); endforeach; ?>
            </div>
        </section>

        <div class="shell section trust-grid">
            <section class="trust-card" id="reviews">
                <h2><?= icon('star') ?> Google Reviews</h2>
                <?php if ($s['review_rating'] !== ''): ?><p class="rating"><strong><?= e($s['review_rating']) ?>/5</strong><?php if ($s['review_count'] !== ''): ?> · <?= e($s['review_count']) ?> reviews<?php endif; ?></p>
                <?php elseif ($s['review_count'] !== ''): ?><p><?= e($s['review_count']) ?> reviews</p><?php endif; ?>
                <?php foreach (array_slice(preg_split('/\R/', $s['review_text'], -1, PREG_SPLIT_NO_EMPTY), 0, 3) as $review): ?><blockquote><?= e($review) ?></blockquote><?php endforeach; ?>
                <?php external($s['review_url'], 'Read reviews on Google', 'text-link'); ?>
            </section>
            <section class="location-card" id="contact">
                <?php if (mapEmbed($s['embed_url'])): ?>
                    <iframe class="map-frame" title="Hostel Krujë on Google Maps" src="<?= e($s['embed_url']) ?>" loading="lazy" referrerpolicy="no-referrer"></iframe>
                <?php else: ?>
                    <div class="map-card"><a href="<?= e(httpsUrl($s['maps_url']) ? $s['maps_url'] : '#contact') ?>" aria-label="Hostel Krujë map and directions"><?= icon('pin') ?>Hostel Krujë</a></div>
                <?php endif; ?>
                <div class="contact-card">
                    <h2>Find us in Krujë</h2>
                    <div class="contact-list"><?php contacts($s); ?></div>
                    <?php external($s['maps_url'], 'Open Google Maps', 'button button-outline'); ?>
                </div>
            </section>
        </div>
    </main>
    <?php footer($s, true);
    return;
}

if ($path === '/booking') {
    $error = '';
    sessionReady();
    $success = $_SESSION['booking_success'] ?? false;
    unset($_SESSION['booking_success']);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            if (!checkCsrf()) {
                throw new DomainException('This form expired. Please try again.');
            }
            if (!config()) {
                throw new DomainException('Booking requests are temporarily unavailable.');
            }
            transaction(static function () {
                $booking = bookingData();
                if (!availableRoom($booking)) {
                    throw new DomainException('We don’t currently have space for those dates and guests. Please try a different stay.');
                }
                saveBooking([...$booking, 'status' => 'pending', 'cash_paid' => '0']);
            });
            $_SESSION['booking_success'] = true;
            redirect('/booking');
        } catch (DomainException $failure) {
            $error = $failure->getMessage();
            http_response_code(422);
        }
    }
    $options = ['' => 'Choose accommodation'];
    foreach ($rooms as $room) {
        $options[$room['type']] = roomTypes()[$room['type']];
    }
    foreach ($rooms as $room) {
        if ($room['type'] === 'private') {
            $options['room-' . $room['id']] = $room['name'];
        }
    }
    $arrival = input('check_in') ?: input('check_in', $_GET);
    $departure = input('check_out') ?: input('check_out', $_GET);
    $guestCount = input('guests') ?: input('guests', $_GET);
    $arrival = dateValid($arrival) ? $arrival : '';
    $departure = dateValid($departure) ? $departure : '';
    head('Request a stay', 'Request a dorm bed or private room at Hostel Krujë. Pay cash at the hostel after manual confirmation.');
    publicHeader(); ?>
    <main id="main" class="shell inner-page">
        <div class="inner-title"><p class="eyebrow">Booking request</p><h1>Come stay with us.</h1><p><?= e($s['booking_intro']) ?></p></div>
        <div class="booking-grid">
            <section class="form-card" aria-label="Booking details">
                <?php if ($success): ?><div class="notice success" role="status"><h2>Request received</h2><p>Your stay is subject to confirmation. We’ll contact you using the details you provided.</p></div><?php endif; ?>
                <?php if ($error !== ''): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
                <form method="post" class="form-stack">
                    <?= csrf() ?>
                    <div class="grid gap-4 sm:grid-cols-2"><?php
                        field('Check-in', 'check_in', $arrival, 'date', 'required min="' . date('Y-m-d') . '"');
                        field('Check-out', 'check_out', $departure, 'date', 'required min="' . date('Y-m-d', strtotime('+1 day')) . '"');
                        selectField('Accommodation', 'accommodation', $options, input('accommodation') ?: input('room', $_GET));
                        field('Guests', 'guests', (string) (positive($guestCount) ?: 1), 'number', 'required min="1" max="100"');
                        field('Full name', 'full_name', input('full_name'), 'text', 'required maxlength="120" autocomplete="name"');
                        field('Phone / WhatsApp', 'phone', input('phone'), 'tel', 'required maxlength="40" autocomplete="tel"');
                    ?></div>
                    <?php field('Email (optional)', 'email', input('email'), 'email', 'maxlength="254" autocomplete="email"');
                    textarea('Special requests (optional)', 'notes', input('notes')); ?>
                    <p class="form-note">We’ll use your details to handle this request. See our <a href="/privacy-policy">Privacy Policy</a>.</p>
                    <button class="button button-green" type="submit">Send Booking Request <?= icon('arrow') ?></button>
                </form>
            </section>
            <aside class="booking-aside">
                <h2>Before you book</h2><p>We confirm each request personally. Pay in cash at the hostel.</p>
                <?php if ($s['check_in_time'] !== ''): ?><p>Check-in from <?= e($s['check_in_time']) ?></p><?php endif; ?>
                <?php if ($s['check_out_time'] !== ''): ?><p>Check-out by <?= e($s['check_out_time']) ?></p><?php endif; ?>
                <?php paragraphs($s['rules']); ?>
                <a class="text-link" href="/booking-policy">Read the Booking Policy <?= icon('arrow') ?></a>
                <?php if ($rooms): ?>
                    <div class="booking-room-details">
                        <h2>Accommodation details</h2>
                        <?php foreach ($rooms as $room): ?>
                            <details><summary><?= e($room['name']) ?></summary>
                                <p><?= e($room['description']) ?></p>
                                <?php if ($room['amenities'] !== ''): ?><p><?= e($room['amenities']) ?></p><?php endif; ?>
                                <div class="booking-room-photos">
                                    <?php foreach (query('SELECT path,alt FROM room_images WHERE room_id=? ORDER BY is_cover DESC,id LIMIT 6', [$room['id']])->fetchAll() as $image):
                                        photo($image['path'], $image['alt']);
                                    endforeach; ?>
                                </div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </aside>
        </div>
    </main><?php footer($s);
    return;
}

$pages = ['/privacy-policy' => ['Privacy Policy','privacy_policy'], '/booking-policy' => ['Booking Policy','booking_policy']];
$page = $pages[$path] ?? null;
if (!$page) {
    http_response_code(404);
}
$title = $page[0] ?? 'Page not found';
head($title, $title . ' for Hostel Krujë in Albania.');
publicHeader(); ?>
<main id="main" class="shell inner-page"><article class="prose-card"><h1><?= e($title) ?></h1>
<?php if ($page) {
    paragraphs($s[$page[1]]);
    if ($path === '/booking-policy') { paragraphs($s['rules']); }
} else { ?><p><a href="/">Return to the homepage</a></p><?php } ?>
</article></main><?php footer($s); ?>
