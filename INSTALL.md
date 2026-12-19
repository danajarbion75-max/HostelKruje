# Install Hostel Krujë on Namecheap shared hosting

Use a cPanel account with PHP 8.1 or newer. Select a currently supported version offered by Namecheap, such as PHP 8.3 or 8.4. Enable `pdo_mysql`, `curl`, `openssl` and `session`. PDO, JSON, filter and hash are also required and may already be built in. Keep PHP `mail()` enabled for the contact form, and confirm the hosting account allows outbound HTTPS to `api.brevo.com` on port 443.

## Upgrade an existing V1 installation to Admin V2

1. In cPanel, back up the document root and export the existing database in phpMyAdmin. Pause administrator changes until the upgrade is complete.
2. Select the existing database in **phpMyAdmin → Import**. Import only `admin-v2.sql` once. Check that `cash_entries` exists and `bookings` has a `revision` column. If an import fails, check which statements succeeded before proceeding. MySQL commits DDL individually.
3. In **File Manager**, upload the V2 patch ZIP to the domain root, usually `public_html`. Extract there, allowing replacement of the included files under `assets/admin/` and `internal/`. Remove the archive. Leave the private configuration, credentials and Brevo settings untouched.
4. Sign in at `/admin/` over HTTPS and hard-refresh. Compare old bookings against the export. Historical payments start unrecorded. Only enter cash received today, since payments and expenses post to the current Tirana business date. Never retry an ambiguous Brevo submission without checking its log first.

Inventory is six beds in each dorm and three two-person private rooms. Historical private stays without a room number count in overall occupancy and are separate in room statistics. Assign a number via editing before arrival or let check-in allocate an available room. Scheduled nights exclude checkout day and early departure releases unused nights without changing the bill. Guest totals, expected balances and average booked stay use accepted bookings overlapping the period. Revenue uses actual receipts, including payments retained on cancellations.

For a fresh installation follow the sections below.

## 1. Prepare the domain and files

- In cPanel **Domains**, locate the document root for `hostelkruje.com`. It is commonly `public_html`. Set up a separate HTTPS subdomain and separate database first if you want to rehearse the installation on Namecheap.
- Back up the current document root, including hidden files, and export any existing database through phpMyAdmin. Keep these backups outside every public document root. Retain the existing website and mail settings until you are ready for an approved cutover. For a replacement site, use a clean document root so existing WordPress rewrite rules and files do not intercept requests.
- From this branch, upload `index.php`, `requests.php`, `.htaccess`, `admin/`, `internal/`, `assets/` and `img/optimized/` into the domain document root. Keep their paths intact and enable **Show Hidden Files** in File Manager so both `.htaccess` files are included. The PHP entry point and the `admin` directory must be direct children of the document root.
- Keep `admin-v2.sql`, `schema.sql`, `config.example.php`, this guide, repository history and backups outside the document root. The original large images directly under `img/` are editing sources. The website uses the optimized images, fonts and the video shipped in the upload folders above.
- In **SSL/TLS Status**, confirm the domain has a valid certificate. Turn on **Force HTTPS Redirect** under **Domains**. In **Select PHP Version** or **MultiPHP INI Editor**, turn off `display_errors` and `display_startup_errors`. Keep PHP error logs outside the document root and rotate them.

## 2. Create the database

1. Open **Database Wizard** or **MySQL Databases**. Create an empty database and a dedicated database user with a strong generated password. Record the complete cPanel-prefixed names.
2. Add that user to the database. For normal operation, grant `SELECT`, `INSERT`, `UPDATE` and `DELETE` on this database. Use the phpMyAdmin account that has schema-creation rights for the import. If you use the app user to import, remove the setup privileges afterwards.
3. Select the new database in **phpMyAdmin**, choose **Import**, and upload `schema.sql`. Then import `admin-v2.sql` once. Confirm the `cash_entries`, `bookings` and `rate_limits` tables exist and are empty. The schema creates InnoDB tables and never connects to or copies data from the old website.
4. Create a private directory next to the domain document root, such as `/home/CPANEL_USER/hostelkruje-private` when the root is `/home/CPANEL_USER/public_html`. Use permissions `0700` for this directory and `0600` for `config.php` when PHP runs under the account owner. The file must be outside every site's document root. If the default sibling directory is unsuitable, configure the web PHP process with an absolute `HOSTEL_CONFIG_PATH` pointing to the private file.

## 3. Configure the administrator and application

Copy `config.example.php` to the private directory as `config.php`. Update the DSN (usually `mysql:host=localhost;dbname=CPANEL_USER_DATABASE;charset=utf8mb4`), database user and password. Set the single administrator's username. Keep the administrator password in a password manager.

On a trusted computer or in cPanel Terminal, generate the password hash. This example uses Bash and PHP CLI. The prompt hides your input and the password is passed via standard input.

```sh
read -r -s -p "Administrator password: " hostel_admin_password
printf '\n'
printf '%s' "$hostel_admin_password" |
  php -r '$p = stream_get_contents(STDIN); if (strlen($p) < 16 || strlen($p) > 72) { fwrite(STDERR, "Use 16 to 72 bytes.\n"); exit(1); } echo password_hash($p, PASSWORD_DEFAULT), PHP_EOL;'
unset hostel_admin_password
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

Paste the password hash into `admin_password_hash` and the 64-character random value into `app_secret` in the private config. Use single-quoted PHP strings. Escape any single quote or backslash in other configuration values. Preserve `app_secret` in private backups. Rotating it resets request matching and rate-limit keys, so coordinate any rotation with hostel staff. Changing the administrator hash or username requires clearing the administrator's existing PHP sessions if immediate access revocation is needed. The session expires after 30 idle minutes or eight hours.

## 4. Set up Brevo

1. In Brevo **Senders, Domains & Dedicated IPs**, add `hostelkruje.com` in **Domains**. Add the DNS records displayed by Brevo at the domain's authoritative DNS provider. Depending on where DNS is hosted, this may be **Zone Editor** in cPanel or **Advanced DNS** in Namecheap. Use the supplied DKIM and verification records and review the existing DMARC policy before editing it. Preserve existing mail routing.
2. Wait for Brevo to show the domain as authenticated. Add and verify `info@hostelkruje.com` as the sender and check that the inbox can receive replies.
3. In **SMTP & API**, create a Brevo API key and place it in private `config.php` under `brevo_api_key`. Use `Hostel Krujë` and `info@hostelkruje.com` as `sender_name` and `sender_email`. The key belongs only in the private config. Use an API key rather than an SMTP password.
4. In the dashboard, **Pranuar nga Brevo** means the API accepted the email. Check **Transactional → Logs** in Brevo for delivery, bounces and blocks. Locate mail by its booking reference tag, recipient, and attempt time. Reply-To uses the configured sender.

The dashboard commits the decision before submitting email. If Brevo returns a definite error, correct it and use **Riprovo dërgimin** in the booking details. If the result is uncertain, including an interrupted send, allow the request to settle and verify the Brevo logs first. Use **Shëno si pranuar nga Brevo** if you find the earlier submission. Use **Riprovo pas verifikimit** only after confirming that Brevo did not accept the earlier message. If the logs are inconclusive, resolve the uncertainty with Brevo support before retrying. A queued decision can be sent from its details if the original request ended before sending began.

## 5. Verify the installation

- Open the HTTPS homepage and check the hero video, Find us section, room prices and three room options. Open `/admin/` in a private browser window and confirm it asks for credentials. Requests for `/schema.sql`, `/config.example.php`, `/internal/admin-view.php` and `/.git/config` should return 403 or 404.
- Submit test booking requests with a mailbox you control. Verify each is stored once, appears under **Në pritje** and displays the same dates, party size and price as the public form. Submitting a matching email, room, dates and guest count again reuses the stored request. The original browser session can see its reference.
- Test **Prano** and **Refuzo** on separate test requests. Confirm the counter and corresponding tab update, the decision timestamp is recorded and the expected email arrives. Verify the email's subject, reference and details. Confirm a contact form message reaches the hostel's inbox using the existing PHP mail setup.
- Only use addresses you control for this manual email test. Remove any staging test requests before opening the production site's new database to guests. Set a retention period for real booking records and apply it to exports and backups as well.
