<?php
/**
 * UniTrace — front controller (single entry point for every route)
 *
 * All requests are rewritten here by .htaccess. The router resolves the
 * clean URL path, checks access rights (guest / user / admin) and loads
 * the matching page or action.
 */

require __DIR__ . '/config.php';

ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(E_ALL);

// --- Base folder (works in subfolders like /UniTrace_v2/) ---
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');

// --- Session hardening: cookies only, strict IDs, and project-specific cookie scope ---
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
$is_https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('unitrace_sid');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => $base === '' ? '/' : $base . '/',
    'secure'   => $is_https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require INCLUDES . '/functions.php';
require INCLUDES . '/db.php';
require INCLUDES . '/auth.php';
require INCLUDES . '/mailer.php';
require INCLUDES . '/item_service.php';

// --- Never show raw errors to visitors (details go to the PHP error log) ---
set_exception_handler(function (Throwable $ex) {
    error_log('[UniTrace] ' . $ex);
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<h1>Something went wrong</h1><p>Please try again later.</p>';
    if (APP_DEBUG) {
        echo '<pre>' . e($ex->getMessage()) . '</pre>';
    }
});

// --- Basic security headers ---
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

// --- Resolve the clean route from the URL ---
$uri = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
// Strip the base folder only when it matches a whole path segment (not "/app" vs "/application")
if ($base !== '' && (strcasecmp($uri, $base) === 0 || strncasecmp($uri, $base . '/', strlen($base) + 1) === 0)) {
    $uri = substr($uri, strlen($base));
}
$route = '/' . trim($uri, '/');
if ($route === '/' || $route === '/index.php') {
    $route = '/home';
}

// --- Route table: 'route' => [file, access level] ---
// Access levels: guest (anyone), guest_only (logged-out visitors), user (logged in), admin
$routes = [
    // Public pages
    '/home'      => [PAGES . '/home.php',      'guest'],
    '/items'     => [PAGES . '/items.php',     'guest'],
    '/login'     => [PAGES . '/login.php',     'guest_only'],
    '/register'  => [PAGES . '/register.php',  'guest_only'],
    '/verify'    => [ACTIONS . '/verify_email.php', 'guest_only'],      // link from the activation email

    // Student pages (login required)
    '/report'        => [PAGES . '/report.php',        'user'],
    '/my-items'      => [PAGES . '/my_items.php',      'user'],
    '/edit-item'     => [PAGES . '/edit_item.php',     'user'],
    '/claim'         => [PAGES . '/claim.php',         'user'],
    '/my-claims'     => [PAGES . '/my_claims.php',     'user'],
    '/notifications' => [PAGES . '/notifications.php', 'user'],

    // Admin pages
    '/admin'           => [PAGES . '/admin_claims.php',    'admin'],
    '/admin/dashboard' => [PAGES . '/admin_dashboard.php', 'admin'],
    '/admin/items'     => [PAGES . '/admin_items.php',     'admin'],
    '/admin/history'   => [PAGES . '/admin_history.php',   'admin'],
    '/admin/reports'   => [PAGES . '/admin_reports.php',   'admin'],
    '/admin/users'     => [PAGES . '/admin_users.php',     'admin'],

    // Form actions (Post/Redirect/Get — they never render HTML directly)
    '/login/submit'           => [ACTIONS . '/login_process.php',    'guest_only'],
    '/register/submit'        => [ACTIONS . '/register_process.php', 'guest_only'],
    '/logout'                 => [ACTIONS . '/logout.php',           'user'],
    '/report/submit'          => [ACTIONS . '/add_item.php',         'user'],
    '/edit-item/submit'       => [ACTIONS . '/update_item.php',      'user'],
    '/my-items/delete'        => [ACTIONS . '/delete_own_item.php',  'user'],
    '/claim/submit'           => [ACTIONS . '/claim_process.php',    'user'],
    '/notifications/read'     => [ACTIONS . '/notifications_read.php', 'user'],
    '/admin/claim-action'     => [ACTIONS . '/claim_action.php',     'admin'],
    '/admin/item-status'      => [ACTIONS . '/item_status.php',      'admin'],
    '/admin/delete-item'      => [ACTIONS . '/delete_item.php',      'admin'],
    '/admin/verify-user'      => [ACTIONS . '/verify_user.php',      'admin'],
];

// --- Dispatch ---
if (!isset($routes[$route])) {
    http_response_code(404);
    $page_title = 'Page not found';
    include INCLUDES . '/header.php';
    echo '<main class="container">';
    echo '<h1>404 — Page not found</h1>';
    echo '<p>The page you requested does not exist.</p>';
    echo '<a class="button" href="' . url('/home') . '">Go to Home</a>';
    echo '</main>';
    include INCLUDES . '/footer.php';
    exit;
}

[$file, $access] = $routes[$route];

// Access control, handled in one place instead of on every page
if ($access === 'user') {
    require_login();
} elseif ($access === 'admin') {
    require_admin();
} elseif ($access === 'guest_only' && !empty($_SESSION['user_id'])) {
    redirect('/home');
}

// NFR-08: once the response is on its way, send (or retry) any queued emails.
// This runs after redirect()/exit too, so the visitor never waits for the mail server
// when the server supports fastcgi_finish_request().
register_shutdown_function(function () {
    try {
        session_write_close();
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        process_email_queue(5);
    } catch (Throwable $ex) {
        error_log('[UniTrace] email queue: ' . $ex);
    }
});

require $file;
