<?php
declare(strict_types=1);

$largestParty = $rooms ? max(array_column($rooms, 'capacity')) : 2;
$scriptSuffix = ' in Krujë.';
$slides = array_values(array_filter([
    [$s['hero_photo'], $s['hero_alt']],
    [$s['hero_photo_2'], $s['hero_alt_2']],
    [$s['hero_photo_3'], $s['hero_alt_3']],
], static fn (array $slide): bool => $slide[0] !== ''));
$gallery = [];
foreach ([5, 1, 2, 4, 6, 3] as $index) {
    if ($s['gallery_' . $index] !== '') {
        $gallery[] = [$s['gallery_' . $index], $s['gallery_alt_' . $index], $index];
    }
}
if ($s['amenities_photo'] !== '' && !in_array($s['amenities_photo'], array_column($gallery, 0), true)) {
    array_splice($gallery, 3, 0, [[$s['amenities_photo'], $s['amenities_alt'], 0]]);
}
$amenities = config() ? query('SELECT icon,name FROM amenities WHERE visible = 1 ORDER BY sort_order,id')->fetchAll() : [];
$facilityNames = [
    'Air Conditioning' => 'Air Conditioning in Every Room',
    'Female Bathroom' => 'Female Shared Bathroom',
    'Male Bathroom' => 'Male Shared Bathroom',
];

$features = [
    ['#rooms', $s['life_rooms'], $s['gallery_1'], $s['gallery_alt_1']],
    ['#rooftop', $s['life_bar'], $s['gallery_6'], $s['gallery_alt_6']],
    ['#explore', $s['explore_title'], $s['castle_photo'], $s['castle_alt']],
];

head('Stay in historic Krujë', 'A friendly hostel in Krujë, Albania. Explore our rooms and shared spaces, then request your stay.');
publicHeader($s, true);
?>
<main id="main" class="home-page">
    <section class="hero" aria-labelledby="hero-heading" data-carousel>
        <?php foreach ($slides as $index => [$imagePath, $alt]): ?>
            <div class="hero-slide <?= $index === 0 ? 'is-active' : '' ?>" data-slide aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>">
                <?php photo($imagePath, $alt, 'hero-image', $index === 0); ?>
            </div>
        <?php endforeach; ?>
        <div class="hero-shell"><div class="hero-content">
            <?php if ($s['hero_eyebrow'] !== ''): ?>
                <p class="eyebrow"><?= icon('pin') ?><?= e($s['hero_eyebrow']) ?></p>
            <?php endif; ?>
            <h1 id="hero-heading">
                <?php if (str_ends_with($s['hero_title'], $scriptSuffix)): ?>
                    <?= e(substr($s['hero_title'], 0, -strlen($scriptSuffix))) ?>
                    <span class="hero-script"><span class="sr-only"><?= e(trim($scriptSuffix)) ?></span></span>
                <?php else: ?>
                    <?= e($s['hero_title']) ?>
                <?php endif; ?>
            </h1>
            <p class="hero-intro"><?= e($s['hero_text']) ?></p>
            <?php if ($s['hero_highlights'] !== ''): ?>
                <ul class="highlights">
                    <?php foreach (array_slice(preg_split('/\R/', $s['hero_highlights'], -1, PREG_SPLIT_NO_EMPTY), 0, 3) as $highlight):
                        [$title, $detail] = array_pad(explode('|', $highlight, 2), 2, ''); ?>
                        <li><strong><?= e($title) ?></strong><?= e($detail) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div></div>
        <?php if (count($slides) > 1): ?>
            <div class="hero-controls" role="group" aria-label="Hero photo controls" data-carousel-controls hidden>
                <button type="button" data-step="-1" aria-label="Previous hero photo"><?= icon('arrow') ?></button>
                <span aria-live="polite" aria-atomic="true"><span data-current>01</span> / <?= sprintf('%02d', count($slides)) ?></span>
                <button type="button" data-step="1" aria-label="Next hero photo"><?= icon('arrow') ?></button>
            </div>
        <?php endif; ?>
    </section>

    <div class="booking-band">
        <form class="stay-search" action="/booking" method="get" aria-label="Plan your stay">
            <?php foreach (['check_in' => 'Check-in', 'check_out' => 'Check-out'] as $name => $label): ?>
                <label>
                    <?= icon('calendar') ?>
                    <span><?= $label ?>
                        <input type="date" name="<?= $name ?>" min="<?= date('Y-m-d', $name === 'check_in' ? time() : strtotime('+1 day')) ?>" required>
                        <span class="date-prompt" aria-hidden="true">Select date</span>
                    </span>
                </label>
            <?php endforeach; ?>
            <label><?= icon('guest') ?><span>Guests<select name="guests">
                <?php for ($guests = 1; $guests <= $largestParty; $guests++): ?>
                    <option value="<?= $guests ?>"<?= $guests === 2 ? ' selected' : '' ?>><?= $guests ?> <?= $guests === 1 ? 'guest' : 'guests' ?></option>
                <?php endfor; ?>
            </select></span></label>
            <button class="button" type="submit">Check availability <?= icon('arrow') ?></button>
        </form>
    </div>

    <section class="hostel-life" aria-labelledby="life-title">
        <div class="life-heading">
            <h2 id="life-title"><?= e($s['life_title']) ?></h2>
            <img src="/assets/skyline.svg" width="679" height="97" alt="">
            <a class="text-link" href="#gallery">View gallery <?= icon('arrow') ?></a>
        </div>
        <div class="life-photos">
            <?php foreach ($features as [$target, $label, $imagePath, $alt]):
                if ($imagePath === '' || $label === '') { continue; } ?>
                <a href="<?= $target ?>">
                    <?php photo($imagePath, $alt); ?>
                    <span><?= e($label) ?> <?= icon('arrow') ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="hostel" class="shell section intro-section">
        <div class="intro-photo"><?php photo($s['rooms_photo'], $s['rooms_alt']); ?></div>
        <div class="intro-copy">
            <h2><?= e($s['intro_title']) ?></h2>
            <p><?= e($s['intro_text']) ?></p>
            <a class="text-link" href="#rooms">Explore our rooms <?= icon('arrow') ?></a>
        </div>
    </section>

    <section id="rooms" class="section room-section">
        <div class="shell">
            <div class="section-heading"><h2><?= e($s['rooms_title']) ?></h2><p><?= e($s['rooms_text']) ?></p></div>
            <?php if ($rooms): ?><div class="room-grid">
                <?php foreach (roomTypes() as $type => $label):
                    $matching = array_filter($rooms, static fn ($room) => $room['type'] === $type);
                    if (!$matching) { continue; } ?>
                    <section class="room-category <?= $type === 'private' ? 'room-private' : '' ?>">
                        <h3><?= e($label) ?></h3>
                        <div class="room-cards">
                            <?php foreach ($matching as $room):
                                $bookingOption = $type === 'private' ? 'room-' . $room['id'] : $type;
                                $occupancy = match ($type) {
                                    'female' => 'Women only',
                                    'male' => 'Men only',
                                    'private' => 'Entire private room',
                                };
                                ?>
                                <article class="room-card">
                                    <?php photo($room['path'] ?? '', $room['alt'] ?? '', 'room-image'); ?>
                                    <div class="room-copy">
                                        <?php if (count($matching) > 1 || $room['name'] !== $label): ?><h4><?= e($room['name']) ?></h4><?php endif; ?>
                                        <p class="room-occupancy"><?= e($occupancy) ?><?php if ((int) $room['capacity'] > 0): ?>
                                            · <?= e($room['capacity']) ?> <?= $type === 'private' ? ((int) $room['capacity'] === 1 ? 'guest' : 'guests') : ((int) $room['capacity'] === 1 ? 'bed' : 'beds') ?>
                                        <?php endif; ?></p>
                                        <p><?= e($room['description']) ?></p>
                                        <?php if ($room['nightly_rate'] !== null): ?>
                                            <p class="room-rate"><strong>€<?= e(number_format((float) $room['nightly_rate'], 2)) ?></strong> <span>/ <?= $type === 'private' ? 'room' : 'bed' ?> per night</span></p>
                                        <?php endif; ?>
                                        <a class="text-link" href="/booking?room=<?= e($bookingOption) ?>" aria-label="Book <?= e($room['name']) ?>">Book room <?= icon('arrow') ?></a>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div><?php endif; ?>
        </div>
    </section>

    <section class="review-section" id="reviews">
        <div class="shell reviews">
            <div class="review-title">
                <h2>Google Reviews</h2>
                <?php if ($s['review_rating'] !== '' || $s['review_count'] !== ''): ?><p class="rating">
                    <?php if ($s['review_rating'] !== ''): ?><strong><?= e($s['review_rating']) ?><small>/5</small></strong><?php endif; ?>
                    <?php if ($s['review_count'] !== ''): ?><span><?= e($s['review_count']) ?> reviews</span><?php endif; ?>
                </p><?php endif; ?>
            </div>
            <div class="review-copy">
                <?php $reviews = array_slice(preg_split('/\R/', $s['review_text'], -1, PREG_SPLIT_NO_EMPTY), 0, 3);
                foreach ($reviews as $review): ?><blockquote><?= e($review) ?></blockquote><?php endforeach; ?>
                <?php if (!$reviews): ?><p>See what travelers say about their stay at Hostel Krujë.</p><?php endif; ?>
                <?php external($s['review_url'], 'Read Reviews on Google', 'text-link'); ?>
            </div>
        </div>
    </section>

    <section id="facilities" class="shell section facilities-section">
        <div class="section-heading"><h2 id="amenities"><?= e($s['amenities_title']) ?></h2><p><?= e($s['amenities_text']) ?></p></div>
        <ul class="amenities-grid">
            <?php foreach ($amenities as $item): ?>
                <li><?= icon($item['icon']) ?><span><?= e($facilityNames[$item['name']] ?? $item['name']) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section id="explore" class="explore-section">
        <?php photo($s['castle_photo'], $s['castle_alt'], 'explore-backdrop'); ?>
        <div class="shell explore-layout">
            <div class="explore-copy">
                <h2><?= e($s['explore_title']) ?></h2>
                <p><?= e($s['explore_text']) ?></p>
                <h3><?= e($s['castle_title']) ?></h3><p><?= e($s['castle_text']) ?></p>
            </div>
            <article class="explore-card">
                <?php photo($s['bovilla_photo'], $s['bovilla_alt']); ?>
                <div><h3><?= e($s['bovilla_title']) ?></h3><p><?= e($s['bovilla_text']) ?></p></div>
            </article>
        </div>
    </section>

    <section class="shell section gallery-section" id="gallery">
        <div class="section-heading"><h2><?= e($s['gallery_title']) ?></h2><p><?= e($s['gallery_text']) ?></p></div>
        <div class="gallery-grid">
            <?php foreach ($gallery as $index => [$imagePath, $alt, $slot]): ?>
                <a href="<?= e(imageUrl($imagePath)) ?>" data-gallery-item <?= $slot === 6 ? 'id="rooftop"' : '' ?> <?= $alt === '' ? 'aria-label="Hostel photo ' . ($index + 1) . '"' : '' ?>>
                    <?php photo($imagePath, $alt); ?>
                </a>
            <?php endforeach; ?>
        </div>
        <?php if ($gallery): ?><dialog class="gallery-dialog" aria-label="Hostel photo gallery">
            <div class="gallery-dialog-controls">
                <button type="button" data-gallery-step="-1" aria-label="Previous photo"><?= icon('left') ?></button>
                <button type="button" data-gallery-step="1" aria-label="Next photo"><?= icon('right') ?></button>
                <form method="dialog"><button type="submit" autofocus>Close</button></form>
            </div>
            <figure><img alt=""><figcaption></figcaption></figure>
        </dialog><?php endif; ?>
    </section>

    <section class="section contact-section" id="contact">
        <div class="shell location-card">
            <div class="contact-card">
                <h2><?= e($s['closing_title']) ?></h2><p><?= e($s['closing_text']) ?></p>
                <div class="contact-list"><?php contacts($s); ?></div>
                <div class="contact-links">
                    <?php external($s['maps_url'], 'Open Google Maps', 'button button-outline');
                    external($s['review_url'], 'Google Reviews', 'text-link');
                    external($s['instagram'], 'Instagram', 'text-link');
                    external($s['facebook'], 'Facebook', 'text-link'); ?>
                </div>
            </div>
            <?php if (mapEmbed($s['embed_url'])): ?>
                <iframe class="map-frame" title="Hostel Krujë on Google Maps" src="<?= e($s['embed_url']) ?>" loading="lazy" referrerpolicy="no-referrer"></iframe>
            <?php else: ?>
                <div class="map-card">
                    <?php if (httpsUrl($s['maps_url'])): ?><a href="<?= e($s['maps_url']) ?>" aria-label="Hostel Krujë map and directions"><?= icon('pin') ?>Hostel Krujë</a>
                    <?php else: ?><span><?= icon('pin') ?>Hostel Krujë</span><?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php footer($s);
