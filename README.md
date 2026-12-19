# Hostel Krujë

The public site and Albanian booking dashboard use PHP 8.1+, MySQL or MariaDB, and vanilla JavaScript. Guests request stays from the homepage. The administrator reviews, accepts or rejects requests at `/admin/`. Brevo submits the decision email. The contact form uses PHP mail.

See [Namecheap installation](INSTALL.md) for hosting, database, administrator and Brevo setup.

## Homepage film

The homepage plays `assets/36122.mp4` as a muted loop. The optimized Lake Bovilla photo is the fallback when playback is unavailable or disabled by a visitor's motion preference.

## Booking rules

`requests.php` defines the available rooms, guest limits and rates. The server revalidates each stay and stores the rate and total quoted at submission. Availability is reviewed manually. Reservations use cash payment at the hostel.

`schema.sql` starts with an empty database. Store private configuration outside the website directory. No package manager or build step is required.
