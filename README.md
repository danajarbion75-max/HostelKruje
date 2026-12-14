# Hostel Krujë

The public site runs on PHP 8.1 or newer, with sessions and PHP mail enabled. It uses local fonts, CSS, JavaScript and the existing WebP files in `img/optimized/`. There is no database, admin panel or build step.

## Homepage film

The silent loop in `assets/kruje.mp4` uses four photos from `img/` in order, each with four seconds of screen time. They are `bovilla.webp`, `header.jpg`, `3J5A9595.JPG.jpg` and `3J5A9593.JPG.jpg`. If you replace the film, update the scene names and timing in `assets/site.js`. The optimized Lake Bovilla photo doubles as the fallback when playback is unavailable.

## Local preview

Run `php -d sendmail_path=/bin/false -S 127.0.0.1:8080` on Linux or macOS from the repository root. Open http://127.0.0.1:8080/. This deliberately disables sending so you can try the email draft fallback. For successful submissions during testing, use a local mail capture tool as the PHP mail transport.

## Email and rates

Configure the host’s PHP mail transport to send from `info@hostelkruje.com`. Check delivery to that mailbox before opening the site to guests. Each valid form sends one message to the hostel with the guest’s email in Reply-To. The on-page acknowledgement means the mail transport accepted the message. Staff confirm availability by replying to the guest.

`requests.php` defines the inbox and room rates. The same rates and guest limits feed the page, the browser estimate and the server calculation. Dates use the Europe/Tirane time zone. The site stores only form protection data and submission times in the PHP session.

Serve the site at the web root over HTTPS. Keep the Git directory outside the public directory and turn off directory listings.
