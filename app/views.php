<?php
declare(strict_types=1);

function iconPaths(): array
{
    return [
        'calendar' => 'M4 5h16v16H4zm0 5h16M8 3v4m8-4v4',
        'guest' => 'M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2M12 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
        'left' => 'm15 5-7 7 7 7',
        'right' => 'm9 5 7 7-7 7',
        'bed' => 'M3 18V7m18 11V9m0 5H3m4 0v-4h6v4m2-4h3a3 3 0 0 1 3 3',
        'people' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-4M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm7-7a4 4 0 0 1 0 7',
        'wifi' => 'M2 8.5a16 16 0 0 1 20 0M5 12a11 11 0 0 1 14 0M8.5 15.5a5.5 5.5 0 0 1 7 0M12 19h.01',
        'snow' => 'M12 2v20M4 7l16 10M4 17 20 7M9 5l3 3 3-3m-6 14 3-3 3 3',
        'lock' => 'M6 10V7a6 6 0 0 1 12 0v3m-13 0h14v11H5zM12 14v3',
        'shower' => 'M4 21V8a5 5 0 0 1 10 0v2m-4 2a4 4 0 0 1 8 0zm1 4v1m3-1v3m3-3v1',
        'sofa' => 'M5 13V9a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3v4M4 19v2m16-2v2M3 12a2 2 0 0 1 2 2v2h14v-2a2 2 0 0 1 4 0v5H1v-5a2 2 0 0 1 2-2z',
        'cup' => 'M3 4h13v8a6.5 6.5 0 0 1-13 0zm13 2h3a3 3 0 1 1 0 6h-3M2 21h16',
        'kitchen' => 'M4 4h16v16H4zM4 9h16M8 6.5h.01m4 0h.01m4 0h.01M8 13h8v4H8z',
        'laundry' => 'M4 3h16v18H4zM4 7h16M7 5h.01M12 10a4 4 0 1 0 0 8 4 4 0 0 0 0-8z',
        'pin' => 'M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0zM12 7a3 3 0 1 0 0 6 3 3 0 0 0 0-6z',
        'check' => 'm5 12 4 4L19 6',
        'arrow' => 'M4 12h15m-6-6 6 6-6 6',
        'menu' => 'M4 6h16M4 12h16M4 18h16',
        'star' => 'm12 2 3 6 7 .9-5 5 1.2 7.1-6.2-3.3L5.8 21 7 13.9l-5-5L9 8z',
        'mountain' => 'm2 20 7-12 4 7 3-5 6 10H2z',
    ];
}

function icon(string $name): string
{
    $paths = iconPaths();
    return '<svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="' . ($paths[$name] ?? $paths['check']) . '"/></svg>';
}

function logo(): void
{
    ?><a class="public-brand" href="/" aria-label="Hostel Krujë home"><img src="/assets/public-castle.svg" width="126" height="52" alt=""><span>Hostel Krujë</span></a><?php
}

function head(string $title, string $description = '', bool $admin = false): void
{
    ?><!doctype html>
<html lang="<?= $admin ? 'sq' : 'en' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · Hostel Krujë</title>
<meta name="description" content="<?= e($description) ?>">
<link rel="icon" type="image/svg+xml" href="<?= $admin ? '/assets/logo.svg' : '/assets/public-castle.svg' ?>">
<link rel="stylesheet" href="/assets/site.css">
<script src="/assets/site.js" defer></script>
</head>
<body class="<?= $admin ? 'admin-body' : 'public-body' ?>">
<a class="skip" href="#main"><?= $admin ? 'Kalo te përmbajtja' : 'Skip to content' ?></a>
<?php
}

function publicLinks(): array
{
    return ['/' => 'Home', '/#rooms' => 'Rooms', '/#facilities' => 'Facilities', '/#explore' => 'Explore Krujë',
        '/#gallery' => 'Gallery', '/#reviews' => 'Reviews', '/#contact' => 'Contact'];
}

function publicHeader(array $s, bool $home = false): void
{
    $links = ['/#rooms' => 'Rooms', '/#hostel' => 'The hostel', '/#gallery' => 'Gallery',
        '/#explore' => 'Explore Krujë', '/#contact' => 'Location'];
    ?><header class="public-header<?= $home ? ' home-header' : '' ?>">
        <?php if (!$home && ($s['address'] !== '' || $s['phone'] !== '' || $s['contact_email'] !== '' || $s['whatsapp'] !== '')): ?>
            <div class="contact-strip"><div class="shell"><?php contacts($s); ?></div></div>
        <?php endif; ?>
        <div class="header-row">
            <?php logo(); ?>
            <button type="button" class="menu-toggle" aria-expanded="false" aria-controls="public-nav" aria-label="Toggle navigation"><?= icon('menu') ?></button>
            <nav id="public-nav" aria-label="Main navigation">
                <?php foreach ($links as $url => $label): ?>
                    <a href="<?= e($url) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <a class="button button-accent" href="/booking">Book a stay <?= icon('arrow') ?></a>
        </div>
    </header><?php
}

function photo(string $path, string $alt, string $class = '', bool $hero = false): void
{
    if ($path !== '') {
        ?><img class="<?= e($class) ?>" src="<?= e(imageUrl($path)) ?>" alt="<?= e($alt) ?>" <?= $hero ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"' ?>><?php
    }
}

function external(string $url, string $label, string $class = ''): void
{
    if (httpsUrl($url)) {
        ?><a class="<?= e($class) ?>" href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer"><?= e($label) ?> <?= icon('arrow') ?></a><?php
    }
}

function contacts(array $s): void
{
    ?><?php if ($s['address'] !== ''): ?><p><?= e($s['address']) ?></p><?php endif; ?>
    <?php if ($s['phone'] !== ''): ?><a href="tel:<?= e(preg_replace('/[^+\d]/', '', $s['phone'])) ?>"><?= e($s['phone']) ?></a><?php endif; ?>
    <?php if ($s['contact_email'] !== ''): ?><a href="mailto:<?= e($s['contact_email']) ?>"><?= e($s['contact_email']) ?></a><?php endif; ?>
    <?php if ($s['whatsapp'] !== ''): external('https://wa.me/' . preg_replace('/\D/', '', $s['whatsapp']), 'WhatsApp'); endif;
}

function footer(array $s): void
{
    ?><footer class="site-footer">
        <div class="shell footer-main">
            <div class="footer-copy">
                <?php logo(); ?><p><?= e($s['footer_text']) ?></p>
                <a class="button button-accent" href="/booking">Book Your Stay <?= icon('arrow') ?></a>
            </div>
            <nav class="footer-nav" aria-label="Footer navigation">
                <?php foreach (publicLinks() as $url => $label): ?><a href="<?= e($url) ?>"><?= e($label) ?></a><?php endforeach; ?>
            </nav>
            <div class="footer-contact">
                <?php contacts($s);
                external($s['maps_url'], 'Google Maps');
                external($s['instagram'], 'Instagram');
                external($s['facebook'], 'Facebook'); ?>
            </div>
        </div>
        <div class="shell footer-bottom">
            <p>© <?= date('Y') ?> Hostel Krujë</p>
            <nav aria-label="Policies"><a href="/privacy-policy">Privacy Policy</a><a href="/booking-policy">Booking Policy</a></nav>
        </div>
    </footer></body></html><?php
}

function paragraphs(string $body): void
{
    foreach (preg_split('/\R\s*\R/', $body) as $paragraph) {
        if (trim($paragraph) !== '') {
            ?><p><?= nl2br(e(trim($paragraph))) ?></p><?php
        }
    }
}

function field(string $label, string $name, string $value = '', string $type = 'text', string $attributes = ''): void
{
    ?><label class="field"><span><?= e($label) ?></span><input type="<?= e($type) ?>" name="<?= e($name) ?>" value="<?= e($value) ?>" <?= $attributes ?>></label><?php
}

function selectField(string $label, string $name, array $options, string $value = ''): void
{
    ?><label class="field"><span><?= e($label) ?></span><select name="<?= e($name) ?>"><?php foreach ($options as $key => $text): ?>
        <option value="<?= e($key) ?>" <?= (string) $key === $value ? 'selected' : '' ?>><?= e($text) ?></option>
    <?php endforeach; ?></select></label><?php
}

function textarea(string $label, string $name, string $value, int $rows = 4, int $max = 2000): void
{
    ?><label class="field"><span><?= e($label) ?></span><textarea name="<?= e($name) ?>" rows="<?= $rows ?>" maxlength="<?= $max ?>"><?= e($value) ?></textarea></label><?php
}
