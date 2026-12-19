# Hostel Krujë

The public site and Albanian booking dashboard use PHP 8.1+, MySQL or MariaDB, and vanilla JavaScript. Guests request stays from the homepage. The administrator reviews, accepts or rejects requests at `/admin/`. Brevo submits the decision email. The contact form uses PHP mail.

See [Namecheap installation](INSTALL.md) for hosting, database, administrator and Brevo setup.

## Homepage film

The silent loop in `assets/kruje.mp4` uses four photos from `img/` in order, each with four seconds of screen time. They are `bovilla.webp`, `header.jpg`, `3J5A9595.JPG.jpg` and `3J5A9593.JPG.jpg`. If you replace the film, update the scene names and timing in `assets/site.js`. The optimized Lake Bovilla photo doubles as the fallback when playback is unavailable.

## Booking rules

`requests.php` defines the available rooms, guest limits and rates. The server revalidates each stay and stores the rate and total quoted at submission. Availability is reviewed manually. Reservations use cash payment at the hostel.

`schema.sql` starts with an empty database. Store private configuration outside the website directory. No package manager or build step is required.
