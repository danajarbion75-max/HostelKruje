<?php
declare(strict_types=1);

function contentFields(): array
{
    return [
        'hero_eyebrow' => ['hero', 'Mbititulli', 'Welcome to'],
        'hero_title' => ['hero', 'Titulli', 'Hostel Krujë'],
        'hero_text' => ['hero', 'Teksti', 'A friendly hostel in the heart of Krujë, Albania, with mountain views and a terrace made for good company.'],
        'hero_photo' => ['hero', 'Fotografia', 'img/optimized/terrace-sunset.webp', 'photo'],
        'hero_alt' => ['hero', 'Përshkrimi i fotografisë', 'Hostel Krujë’s covered terrace looking out over the hills at sunset'],
        'hero_highlights' => ['hero', 'Tri veçori, një për rresht', "Great location|Near Krujë Castle\nSocial & friendly|Terrace and bar\nFree Wi-Fi|Throughout the hostel", 'text'],
        'rooms_title' => ['rooms', 'Titulli', 'Rooms for Every Traveler'],
        'rooms_text' => ['rooms', 'Teksti', 'Meet fellow travellers in a shared dorm or slow down in a room of your own.'],
        'amenities_title' => ['amenities', 'Titulli', 'Everything You Need for a Comfortable Stay'],
        'amenities_text' => ['amenities', 'Teksti', 'Everything you need for an easy stay, from a place to cook to a place to unwind.'],
        'explore_title' => ['explore', 'Titulli', 'Discover the Beauty of Krujë'],
        'explore_text' => ['explore', 'Teksti', 'Spend a morning among the lanes of Krujë and an afternoon out in the mountains.'],
        'castle_title' => ['explore', 'Titulli për Krujën', 'Krujë Castle & the Old Bazaar'],
        'castle_text' => ['explore', 'Teksti për Krujën', 'Walk the castle walls for views across the plain, then follow cobbled lanes into the Old Bazaar for local crafts and a coffee.'],
        'castle_photo' => ['explore', 'Fotografia për Krujën', 'img/optimized/castle.webp', 'photo'],
        'castle_alt' => ['explore', 'Përshkrimi i fotografisë së Krujës', 'Stone walls and steps at Krujë Castle'],
        'bovilla_title' => ['explore', 'Titulli për Bovillën', 'Lake Bovilla'],
        'bovilla_text' => ['explore', 'Teksti për Bovillën', 'A mountain escape with steep limestone ridges and turquoise water. Bring walking shoes and make time for the view.'],
        'bovilla_photo' => ['explore', 'Fotografia për Bovillën', 'img/optimized/bovilla.webp', 'photo'],
        'bovilla_alt' => ['explore', 'Përshkrimi i fotografisë së Bovillës', 'Turquoise Lake Bovilla surrounded by mountains'],
        'gallery_title' => ['gallery', 'Titulli', 'Inside Our Hostel'],
        'gallery_text' => ['gallery', 'Teksti', 'A few of the places you’ll get to know while you’re here.'],
        'gallery_1' => ['gallery', 'Fotografia 1', 'img/optimized/female-dorm.webp', 'photo'],
        'gallery_alt_1' => ['gallery', 'Përshkrimi 1', 'Bunk beds in a shared dormitory'],
        'gallery_2' => ['gallery', 'Fotografia 2', 'img/optimized/private-2.webp', 'photo'],
        'gallery_alt_2' => ['gallery', 'Përshkrimi 2', 'A double bed in a private room'],
        'gallery_3' => ['gallery', 'Fotografia 3', 'img/optimized/laundry.webp', 'photo'],
        'gallery_alt_3' => ['gallery', 'Përshkrimi 3', 'Washing machine in the shared laundry area'],
        'gallery_4' => ['gallery', 'Fotografia 4', 'img/optimized/world-map.webp', 'photo'],
        'gallery_alt_4' => ['gallery', 'Përshkrimi 4', 'World map on the hostel hallway wall'],
        'gallery_5' => ['gallery', 'Fotografia 5', 'img/optimized/terrace.webp', 'photo'],
        'gallery_alt_5' => ['gallery', 'Përshkrimi 5', 'Seating on the mountain-view terrace'],
        'gallery_6' => ['gallery', 'Fotografia 6', 'img/optimized/bar.webp', 'photo'],
        'gallery_alt_6' => ['gallery', 'Përshkrimi 6', 'Drinks at the hostel bar'],
        'review_rating' => ['reviews', 'Vlerësimi nga 0 deri në 5', '', 'rating'],
        'review_count' => ['reviews', 'Numri i vlerësimeve', '', 'count'],
        'review_text' => ['reviews', 'Deri në tri përshtypje, një për rresht', '', 'text'],
        'review_url' => ['reviews', 'Lidhja e vlerësimeve', 'https://maps.app.goo.gl/pGtYwyU7JZwLU7tn9', 'url'],
        'address' => ['contact', 'Adresa', 'Rruga Kala, Krujë, Albania'],
        'phone' => ['contact', 'Telefoni', '', 'phone'],
        'whatsapp' => ['contact', 'WhatsApp me prefiks ndërkombëtar', '', 'phone'],
        'contact_email' => ['contact', 'Emaili', '', 'email'],
        'maps_url' => ['contact', 'Lidhja e hartës', 'https://maps.app.goo.gl/pGtYwyU7JZwLU7tn9', 'url'],
        'embed_url' => ['contact', 'Lidhja për hartën e integruar', '', 'embed'],
        'instagram' => ['contact', 'Lidhja e Instagramit', '', 'url'],
        'facebook' => ['contact', 'Lidhja e Facebook-ut', '', 'url'],
        'check_in_time' => ['stay', 'Ora e mbërritjes', '', 'time'],
        'check_out_time' => ['stay', 'Ora e largimit', '', 'time'],
        'rules' => ['stay', 'Rregullat e hostelit', '', 'text'],
        'booking_intro' => ['stay', 'Teksti hyrës i formularit', 'Tell us when you’d like to stay. We’ll check availability and contact you to confirm.'],
        'closing_title' => ['closing', 'Titulli përmbyllës', 'Ready to Visit Krujë?'],
        'closing_text' => ['closing', 'Teksti përmbyllës', 'A bed, a view and a warm welcome in one of Albania’s oldest towns.'],
        'footer_text' => ['closing', 'Përshkrimi në fund të faqes', 'A friendly base in Krujë for mountain views, old town walks and good company.'],
        'booking_policy' => ['policies', 'Politika e rezervimit', "Submitting a request does not guarantee a reservation. Hostel Krujë will contact you directly once your request has been reviewed.\n\nPay in cash at the hostel. No payment is taken through this website.\n\nIf your plans change, contact the hostel as soon as you can.", 'text'],
        'privacy_policy' => ['policies', 'Politika e privatësisë', "We use the information you provide in the booking form to handle your request, manage your stay and contact you about your reservation. Only share details relevant to your stay.\n\nThe site uses a session cookie to protect forms and secure the administration area. External Google Maps and Reviews links are subject to Google’s privacy policy. An embedded map, when enabled, loads from Google.\n\nContact Hostel Krujë using the details on our homepage to ask about your information.", 'text'],
    ];
}

function content(): array
{
    $values = array_map(static fn ($field) => $field[2], contentFields());
    if (config()) {
        $values = array_replace($values, query('SELECT setting_key, setting_value FROM website_settings')->fetchAll(PDO::FETCH_KEY_PAIR));
    }
    return $values;
}
