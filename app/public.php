<?php
declare(strict_types=1);

$s = content();
$rooms = config() ? query('SELECT r.*, i.path, i.alt FROM rooms r LEFT JOIN room_images i
    ON i.id = (SELECT id FROM room_images WHERE room_id = r.id ORDER BY is_cover DESC,id LIMIT 1) WHERE r.active = 1 ORDER BY r.id')->fetchAll() : [];

if ($path === '/') {
    head('Mountain views and a warm welcome', 'Stay at Hostel Krujë in historic Krujë, Albania. Explore our dorms and private rooms, then request your stay.');
    publicHeader(true); ?>
    <main id="main">
        <section class="hero">
            <?php photo($s['hero_photo'], $s['hero_alt'], 'hero-image', true); ?>
            <div class="shell hero-shell"><div class="hero-content">
                <span class="hero-location"><?= e($s['hero_eyebrow']) ?></span>
                <h1><?= e($s['hero_title']) ?></h1>
                <p><?= e($s['hero_text']) ?></p>
                <ul class="highlights"><?php foreach (array_slice(preg_split('/\R/', $s['hero_highlights'], -1, PREG_SPLIT_NO_EMPTY), 0, 3) as $index => $highlight): [$title, $detail] = array_pad(explode('|', $highlight, 2), 2, ''); ?>
                    <li><?= icon(['pin','sofa','wifi'][$index]) ?><span><strong><?= e($title) ?></strong><?= e($detail) ?></span></li>
                <?php endforeach; ?></ul>
                <a class="button button-gold" href="/booking">Book Your Stay <?= icon('arrow') ?></a>
            </div></div>
        </section>
        <section class="shell section" id="rooms">
            <div class="section-heading rooms-heading"><div><p class="eyebrow">Our accommodation</p><h2><?= e($s['rooms_title']) ?></h2></div><p><?= e($s['rooms_text']) ?></p></div>
            <div class="room-grid">
                <?php foreach (roomTypes() as $type => $label):
                    $matching = array_values(array_filter($rooms, static fn ($room) => $room['type'] === $type));
                    $room = $matching[0] ?? null;
                    if (!$room) { continue; }
                    $tag = ['female' => 'Women only', 'male' => 'Men only', 'private' => 'Private room'][$type];
                    ?>
                    <article class="room-card">
                        <?php photo($room['path'] ?? '', $room['alt'] ?? '', 'room-image'); ?>
                        <div class="room-copy"><?= icon($type === 'private' ? 'bed' : 'people') ?><div><h3><?= e($type === 'private' ? $label : $room['name']) ?></h3><p><?= e($tag) ?> · <?= e($room['description']) ?></p>
                            <a class="text-link" href="/booking?room=<?= e($type) ?>">Request a stay <?= icon('arrow') ?></a></div>
                            <?php $rates = array_column($matching, 'nightly_rate');
                            if (!in_array(null, $rates, true) && $rates): ?><span class="room-rate">from <strong>€<?= e(number_format((float) min($rates), 2)) ?></strong> / night</span><?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <section id="amenities" class="shell section amenities-band">
            <div class="amenities-layout">
                <div class="section-heading"><p class="eyebrow">Facilities &amp; amenities</p><h2><?= e($s['amenities_title']) ?></h2><p><?= e($s['amenities_text']) ?></p></div>
                <ul class="amenities-grid"><?php foreach (config() ? query('SELECT icon,name FROM amenities WHERE visible = 1 ORDER BY sort_order,id')->fetchAll() : [] as $item): ?>
                    <li><span><?= icon($item['icon']) ?></span><?= e($item['name']) ?></li>
                <?php endforeach; ?></ul>
            </div>
        </section>
        <section id="explore" class="shell section explore-layout">
            <div class="section-heading"><p class="eyebrow">Explore Krujë</p><h2><?= e($s['explore_title']) ?></h2><p><?= e($s['explore_text']) ?></p><a class="button button-soft" href="#explore-places">Explore Krujë <?= icon('arrow') ?></a></div>
            <div class="explore-grid" id="explore-places"><?php foreach (['castle', 'bovilla'] as $place): ?>
                <article class="explore-card">
                    <?php photo($s[$place . '_photo'], $s[$place . '_alt']); ?>
                    <div class="explore-copy"><h3><?= icon('pin') ?><?= e($s[$place . '_title']) ?></h3><p><?= e($s[$place . '_text']) ?></p></div>
                </article>
            <?php endforeach; ?></div>
        </section>
        <section class="shell section gallery-section">
            <div class="gallery-heading"><div class="section-heading"><h2><?= e($s['gallery_title']) ?></h2><p><?= e($s['gallery_text']) ?></p></div>
            <div class="gallery-controls" hidden><button type="button" data-gallery="-1" aria-label="Previous photo"><?= icon('left') ?></button><button type="button" data-gallery="1" aria-label="Next photo"><?= icon('right') ?></button></div></div>
            <div class="gallery-grid" tabindex="0" aria-label="Hostel photos"><?php for ($i = 1; $i <= 6; $i++): photo($s['gallery_' . $i], $s['gallery_alt_' . $i]); endfor; ?></div>
        </section>
        <div class="shell section trust-grid">
            <section class="trust-card" id="reviews">
                <h2><span class="trust-icon"><?= icon('star') ?></span> Google Reviews</h2>
                <?php if ($s['review_rating'] !== ''): ?><p class="rating"><strong><?= e($s['review_rating']) ?>/5</strong><?php if ($s['review_count'] !== ''): ?> · <?= e($s['review_count']) ?> reviews<?php endif; ?></p>
                <?php elseif ($s['review_count'] !== ''): ?><p><?= e($s['review_count']) ?> reviews</p><?php endif; ?>
                <?php if ($s['review_text'] === ''): ?><p>See what recent guests share about staying at Hostel Krujë.</p><?php endif; ?>
                <?php foreach (array_slice(preg_split('/\R/', $s['review_text'], -1, PREG_SPLIT_NO_EMPTY), 0, 3) as $review): ?><blockquote><?= e($review) ?></blockquote><?php endforeach; ?>
                <?php external($s['review_url'], 'Read reviews on Google', 'text-link'); ?>
            </section>
            <?php if (mapEmbed($s['embed_url'])): ?><iframe class="map-frame" title="Hostel Krujë on Google Maps" src="<?= e($s['embed_url']) ?>" loading="lazy" referrerpolicy="no-referrer"></iframe>
            <?php else: ?><div class="map-card"><a href="<?= e(httpsUrl($s['maps_url']) ? $s['maps_url'] : '#contact') ?>" aria-label="Hostel Krujë map and directions"><?= icon('pin') ?>Hostel Krujë</a></div><?php endif; ?>
            <section class="contact-card" id="contact">
                <h2>Find Us in Krujë</h2><div class="contact-list"><?php contacts($s); ?></div>
                <?php external($s['maps_url'], 'Open Google Maps', 'button button-outline'); ?>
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
                        field('Check-in', 'check_in', input('check_in'), 'date', 'required min="' . date('Y-m-d') . '"');
                        field('Check-out', 'check_out', input('check_out'), 'date', 'required min="' . date('Y-m-d', strtotime('+1 day')) . '"');
                        selectField('Accommodation', 'accommodation', $options, input('accommodation') ?: input('room', $_GET));
                        field('Guests', 'guests', input('guests') ?: '1', 'number', 'required min="1" max="100"');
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
