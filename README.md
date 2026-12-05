# Hostel Krujë

HostelKruje.com V1 is an English hostel website with booking requests and an Albanian administration panel. It uses PHP, MySQL, compiled Tailwind CSS and vanilla JavaScript. Booking requests require no account. Hostel staff confirm requests manually and record cash payments at the property.

## Shared hosting setup

1. Select PHP 8.1 or newer with PDO MySQL, mbstring and fileinfo. Enable Apache rewrite rules and serve the site over HTTPS.
2. Create a MySQL database and a database user in cPanel. Import `database/schema.sql` and then `database/seed.sql` into the new database. The schema targets MySQL 8+ and MariaDB 10.6+. The application user needs SELECT, INSERT, UPDATE and DELETE after setup.
3. Copy `app/config.example.php` to `app/config.php` and fill in the database settings and a random setup key of at least 32 characters. Use a password manager or a cryptographically secure generator for the setup key.
4. Place `index.php`, `.htaccess`, `app/`, `assets/`, `img/` and `uploads/` in the site's document root, including the hidden Apache files. Give the PHP account write access to `uploads/` only as needed. Set Apache to honor the included rewrite and directory directives. The SQL files are only needed for import.
5. Visit `/admin/aktivizim` over HTTPS and create the first administrator. The activation route closes once an administrator exists. Remove the setup key from the config after activation. Verify that direct requests to `/app/config.php` and `/uploads/.htaccess` return 403.
6. In the admin panel, verify room photos, room capacities, rates, contact details, reviews, check-in and check-out times, hostel rules and policies before accepting live requests. Only enter verified reviews, ratings and counts.

The committed stylesheet is ready for shared hosting. To rebuild it locally, run `npm ci` and `npm run build:css`. The original photographs are retained in `img/`; the homepage uses the smaller WebP derivatives in `img/optimized/`.

## Inventory and rates

A booking holds one private room or the requested number of beds in one shared dorm. Date ranges include check-in and exclude check-out. Pending requests hold no inventory. Confirmed and checked-in bookings hold capacity; the other statuses release it. Confirmation, capacity changes and manual blocks are serialized in a MySQL transaction using one inventory lock row. A manual block can hold an entire room or a number of dorm beds.

Dorm rates are per bed per night and private-room rates are per room per night. Date-specific rates override the base rate. If seasonal dates overlap, the most recently added applicable rate takes precedence. The displayed booking value reflects the current rates and cash received is stored separately.

Seed capacities are provisional (six beds in each dorm and two guests in each private room). Unverified prices, review figures and quotes, phone, email, social links and times start blank. The location uses the address from the design reference and the supplied Google Maps link. The site displays a linked location card unless a Google Maps embed URL is configured.
