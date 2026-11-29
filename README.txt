UniTrace V4 — University Lost & Found Portal (PHP + MySQL, XAMPP)
=================================================================

INSTALL (fresh)
1. Copy this folder into C:\xampp\htdocs\ (e.g. htdocs\unitrace). Keep .htaccess files.
2. Start Apache and MySQL in XAMPP. Make sure mod_rewrite is on (it is by default).
3. phpMyAdmin -> Import -> database.sql  (creates the `unitrace` database).
4. Open http://localhost/unitrace/
5. Register, then make yourself admin (phpMyAdmin SQL tab):
      UPDATE users SET role='admin', is_verified=1 WHERE email='your@email';
   (The very first account can't be verified by email on a PC with no mail server, so
   use is_verified=1 here, or set REQUIRE_EMAIL_VERIFICATION to false in config.php.)

UPGRADE from v2.1 (keep your data)
   Import migration_v3.sql once into the existing `unitrace` database.
   (Needs migration.sql and migration_images.sql applied before, as in v2.1.)

WHAT IS NEW IN v3 (mapped to the SRS)
   FR-01a / US-00  Only university emails (config ALLOWED_EMAIL_DOMAINS) or a CMS ID can register.
                   A CMS ID such as 72196 becomes 72196@student.buitms.edu.pk (CMS_EMAIL_DOMAIN).
                   Login works with email or CMS ID. Accounts are activated through an emailed link,
                   or by an admin on the Users page.
   FR-03a/03b/NFR-07  Photos: JPG/PNG only, max 2 MB, checked by real content, resized to 1280 px
                   and re-compressed (requires PHP GD; uploads are rejected if processing is unavailable).
   FR-03c          Students can edit or delete their own reports while Open (My Reports page).
   FR-04           Item IDs like ELEC-042 / DOC-007 (search by ID works).
   FR-06           Search by keyword/ID, category, location, date range, type.
   FR-08a/FR-09a   In-app alerts (bell in the menu) + emails when a claim is approved/rejected,
                   an item's status changes, or someone claims your found item.
   FR-09           Admin can set an item to Open / Claimed / Returned (Manage Items).
   FR-10           Nothing is really deleted: items are soft-deleted and every change is logged
                   (Manage Items -> History).
   FR-11 / US-08   Admin -> Reports: top categories, hot-spot locations, status, 6-month trend.
   NFR-08          Emails go into a queue and are retried (5, 15, 60, 360 minutes), then marked failed.
   NFR-09          Every list is paginated.

EMAIL SETUP (important)
   config.php -> MAIL_TRANSPORT
     'mail' : uses PHP mail(). XAMPP needs sendmail configured (php.ini + sendmail.ini with an SMTP
              account) or a real server mail setup.
     'log'  : nothing is sent; each email is appended to includes/mail.log. Good for demos/testing.
   With 'log', messages are written to includes/mail.log and are not sent. With 'mail',
   delivery failures remain queued and are retried; in-app alerts work independently.
   Optional: run  php cron/send_emails.php  from Task Scheduler/cron to retry while the site is quiet.

V4 REFINEMENTS IN THIS PACKAGE
   - Fresh-install database name and all migration scripts consistently use `unitrace`.
   - The v2.1 -> v3 migration builds item codes without truncating IDs above 999.
   - Detailed PHP errors are disabled by default (APP_DEBUG=false).
   - Photo uploads require successful GD re-encoding; the original is never stored as a fallback.
   - An item with an approved claim cannot be changed back to Open until the claim is resolved.
   - PHP sessions use strict mode and cookie-only session IDs.

SERVER REQUIREMENTS
   - Enable PHP extensions: mysqli, mbstring, fileinfo, and GD (exif is recommended for phone-photo rotation).
   - In XAMPP, open php.ini, enable extension=gd if disabled, then restart Apache.
   - If GD is unavailable, item photo uploads are safely rejected rather than stored without compression.

CONFIG TO CHECK (config.php)
   ALLOWED_EMAIL_DOMAINS / CMS_EMAIL_DOMAIN  -> set to your university's real domains
   MAIL_FROM, APP_URL (public address used in email links), APP_DEBUG is false by default; enable it only temporarily on a local development machine.

SECURITY NOTES
   Passwords are securely hashed, forms use CSRF tokens, SQL is parameterised, output is escaped,
   uploads are renamed and script execution in /uploads is blocked, and session IDs are regenerated on login.
