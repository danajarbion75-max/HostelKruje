<?php
declare(strict_types=1);

function contentFields(): array
{
    return [
        'hero_eyebrow' => ['hero', 'Mbititulli', 'Krujë, Albania'],
        'hero_title' => ['hero', 'Titulli', 'Wake up in Krujë.'],
        'hero_text' => ['hero', 'Teksti', 'Shared dorms, private rooms and rooftop sunsets.'],
        'hero_photo' => ['hero', 'Fotografia', 'img/optimized/terrace-sunset.webp', 'photo'],
        'hero_alt' => ['hero', 'Përshkrimi i fotografisë', 'Evening light over the hills from the hostel terrace'],
        'hero_highlights' => ['hero', 'Tri veçori, një për rresht', '', 'text'],
        'hero_photo_2' => ['hero', 'Fotografia e dytë', 'img/optimized/dorm-editorial.webp', 'photo'],
        'hero_alt_2' => ['hero', 'Përshkrimi i fotografisë së dytë', 'Bunk beds beside the window in a shared hostel room'],
        'hero_photo_3' => ['hero', 'Fotografia e tretë', 'img/optimized/kruje-hero.webp', 'photo'],
        'hero_alt_3' => ['hero', 'Përshkrimi i fotografisë së tretë', 'Stone walls and steps at Krujë Castle'],
        'intro_title' => ['rooms', 'Titulli i hyrjes', 'Hello!'],
        'intro_text' => ['rooms', 'Teksti i hyrjes', 'Drop your bags, take in the mountain air and make yourself at home. We’re a small hostel in historic Krujë, a welcoming base for exploring the Old Bazaar, the castle and the hills beyond.'],
        'rooms_title' => ['rooms', 'Titulli', 'Find your room'],
        'rooms_text' => ['rooms', 'Teksti', 'Simple, clean and cozy rooms for solo travelers, friends and small groups exploring Albania.'],
        'rooms_photo' => ['rooms', 'Fotografia kryesore', 'img/optimized/dorm-editorial.webp', 'photo'],
        'rooms_alt' => ['rooms', 'Përshkrimi i fotografisë', 'Bunk beds beside the window in a shared hostel room'],
        'amenities_title' => ['amenities', 'Titulli', 'Facilities'],
        'amenities_text' => ['amenities', 'Teksti', 'Cook a meal, catch up with friends or take a seat on the terrace.'],
        'amenities_photo' => ['amenities', 'Fotografia kryesore', 'img/optimized/terrace.webp', 'photo'],
        'amenities_alt' => ['amenities', 'Përshkrimi i fotografisë', 'Hostel seating on the covered terrace at sunset'],
        'explore_title' => ['explore', 'Titulli', 'Explore Krujë'],
        'explore_text' => ['explore', 'Teksti', 'From cobbled streets and local crafts to mountain trails and turquoise water.'],
        'castle_title' => ['explore', 'Titulli për Krujën', 'Krujë Castle & the Old Bazaar'],
        'castle_text' => ['explore', 'Teksti për Krujën', 'Walk the castle walls for views across the plain, then follow cobbled lanes into the Old Bazaar for local crafts and a coffee.'],
        'castle_photo' => ['explore', 'Fotografia për Krujën', 'img/optimized/castle.webp', 'photo'],
        'castle_alt' => ['explore', 'Përshkrimi i fotografisë së Krujës', 'Stone walls and steps at Krujë Castle'],
        'bovilla_title' => ['explore', 'Titulli për Bovillën', 'Lake Bovilla'],
        'bovilla_text' => ['explore', 'Teksti për Bovillën', 'A mountain escape with steep limestone ridges and turquoise water. Bring walking shoes and make time for the view.'],
        'bovilla_photo' => ['explore', 'Fotografia për Bovillën', 'img/optimized/bovilla.webp', 'photo'],
        'bovilla_alt' => ['explore', 'Përshkrimi i fotografisë së Bovillës', 'Turquoise Lake Bovilla surrounded by mountains'],
        'life_title' => ['gallery', 'Titulli i fotove kryesore', 'Life at Hostel Krujë'],
        'life_rooms' => ['gallery', 'Lidhja për dhomat', 'Our rooms'],
        'life_bar' => ['gallery', 'Lidhja për barin', 'Rooftop bar'],
        'gallery_title' => ['gallery', 'Titulli', 'Photogallery'],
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
        'gallery_alt_5' => ['gallery', 'Përshkrimi 5', 'Seating on the hostel’s covered terrace'],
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
        'closing_title' => ['closing', 'Titulli përmbyllës', 'Get in touch'],
        'closing_text' => ['closing', 'Teksti përmbyllës', 'Have a question or need help with your stay? We’re happy to help.'],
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
