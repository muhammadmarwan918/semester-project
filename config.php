<?php
/**
 * UniTrace — central configuration
 */

// --- Environment ---
define('APP_DEBUG', false);             // keep detailed errors out of visitor-facing pages by default
define('APP_TIMEZONE', 'Asia/Karachi'); // used for the "no future dates" check and the email retry clock
date_default_timezone_set(APP_TIMEZONE);
define('APP_URL', '');                  // e.g. 'https://lostfound.buitms.edu.pk/unitrace' (used in email links). '' = detect from the request

// --- Database (XAMPP defaults) ---
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'unitrace');     // matches the database created by database.sql

// --- Paths ---
define('ROOT', __DIR__);
define('INCLUDES', ROOT . '/includes');
define('PAGES', ROOT . '/pages');
define('ACTIONS', ROOT . '/actions');
define('UPLOAD_DIR', ROOT . '/uploads');   // item photos (served directly, scripts blocked by uploads/.htaccess)

// --- Item settings ---
define('ITEM_CATEGORIES', ['Electronics', 'Documents', 'Clothing', 'Accessories', 'Other']);
// FR-04: item IDs look like ELEC-042. One prefix per category.
define('ITEM_CODE_PREFIXES', [
    'Electronics' => 'ELEC',
    'Documents'   => 'DOC',
    'Clothing'    => 'CLO',
    'Accessories' => 'ACC',
    'Other'       => 'OTH',
]);
define('PICKUP_POINT', 'the Security Office');   // shown to students when a claim is approved
define('ITEMS_PER_PAGE', 12);                    // NFR-09: pagination size for item lists
define('ROWS_PER_PAGE', 15);                     // NFR-09: pagination size for tables / claims / notifications

// --- Photos (FR-03a / FR-03b / NFR-07) ---
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024);     // max upload size: 2 MB (checked before anything is stored)
define('IMAGE_MAX_DIMENSION', 1280);             // stored photos are shrunk so the longest side is at most this (pixels)
define('IMAGE_JPEG_QUALITY', 82);                // JPEG re-compression quality (0-100)

// --- Registration (FR-01a / US-00) ---
// Only emails on these domains (or their sub-domains) may register.
define('ALLOWED_EMAIL_DOMAINS', ['buitms.edu.pk']);
// A student may type just their CMS ID (e.g. 72196); it is mapped to <cms id>@<this domain>.
define('CMS_EMAIL_DOMAIN', 'student.buitms.edu.pk');
// true  = the account must be activated through the link emailed to the university address (or by an admin).
// false = accounts are active immediately (handy for demos on a PC with no mail server).
define('REQUIRE_EMAIL_VERIFICATION', true);

// --- Login protection ---
define('MAX_LOGIN_ATTEMPTS', 5);                 // failed logins before a short lock
define('LOGIN_LOCK_SECONDS', 300);               // length of that lock (5 minutes)

// --- Email (FR-08a / FR-09a / NFR-08) ---
// 'mail' = PHP mail() (needs a configured mail server / sendmail)
// 'log'  = do not send; append each email to includes/mail.log (for demos and testing)
define('MAIL_TRANSPORT', 'log');
define('MAIL_FROM', 'no-reply@buitms.edu.pk');
define('MAIL_FROM_NAME', 'UniTrace');
// Emails are queued. A failed send is retried after these many minutes (attempt 1, 2, 3, ...); then it is marked failed.
define('MAIL_RETRY_MINUTES', [5, 15, 60, 360]);
