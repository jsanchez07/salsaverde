<?php

/**
 * Password protection for the admin page and every script that changes
 * data. Include at the very top of each:
 *
 *   require_once __DIR__ . '/../lib/admin_auth.php';
 *   admin_require_login();        // pages/forms: redirects to the login page
 *   admin_require_login(true);    // fetch() JSON endpoints: 401 JSON instead
 *
 * The password itself is never stored — admin_config.php (gitignored, like
 * dbConfig.php, in the main site folder) holds only its hash:
 *   <?php $adminPasswordHash = '$2y$10$...';
 * admin_login.php shows the line to paste when that file doesn't exist yet.
 *
 * Login is a signed cookie (expiry + HMAC keyed off the password hash)
 * rather than a PHP session, because shared hosting clears idle session
 * files within the hour. Changing the password signs everyone out.
 */

const ADMIN_COOKIE = 'sv_admin';
// A year — browsers cap cookies at about 400 days anyway.
const ADMIN_LOGIN_DAYS = 365;

function admin_password_hash(): ?string {
    $path = dirname(__DIR__) . '/admin_config.php';
    if (!is_readable($path)) {
        return null;
    }
    $adminPasswordHash = '';
    require $path;

    return is_string($adminPasswordHash) && $adminPasswordHash !== '' ? $adminPasswordHash : null;
}

function admin_cookie_signature(int $expires, string $hash): string {
    return hash_hmac('sha256', 'salsaverde-admin|' . $expires, $hash);
}

function admin_is_logged_in(): bool {
    $hash = admin_password_hash();
    $cookie = (string) ($_COOKIE[ADMIN_COOKIE] ?? '');
    if ($hash === null || !preg_match('/^(\d+)\.([0-9a-f]{64})$/', $cookie, $m)) {
        return false;
    }
    $expires = (int) $m[1];

    return $expires > time() && hash_equals(admin_cookie_signature($expires, $hash), $m[2]);
}

function admin_set_login_cookie(): void {
    $expires = time() + ADMIN_LOGIN_DAYS * 86400;
    setcookie(ADMIN_COOKIE, $expires . '.' . admin_cookie_signature($expires, (string) admin_password_hash()), [
        'expires' => $expires,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        // Lax: the cookie isn't sent on another site's form posts, so a
        // malicious page can't make your browser submit admin changes.
        'samesite' => 'Lax',
    ]);
}

function admin_clear_login_cookie(): void {
    setcookie(ADMIN_COOKIE, '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

/** Stops the request unless logged in. */
function admin_require_login(bool $json = false): void {
    if (admin_is_logged_in()) {
        return;
    }
    if ($json) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Not logged in — reload the admin page and sign in.']);
        exit;
    }
    $next = basename((string) parse_url($_SERVER['REQUEST_URI'] ?? 'index.php', PHP_URL_PATH));
    // Form posts can't be resumed after logging in, so send those back to the admin page.
    // ("/admin/" itself has no file name, so that's the admin home too.)
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !str_ends_with($next, '.php')) {
        $next = 'index.php';
    }
    header('Location: admin_login.php?next=' . rawurlencode($next));
    exit;
}

// ---- Failed-login throttle: 8 wrong passwords per address per 15 minutes ----

const ADMIN_MAX_FAILURES = 8;
const ADMIN_FAILURE_WINDOW = 15 * 60;

function admin_attempts_path(): string {
    return dirname(__DIR__) . '/data/admin_login_attempts.json';
}

/** @return array<string,list<int>> address hash => failure timestamps (recent only) */
function admin_load_attempts(): array {
    $j = json_decode((string) @file_get_contents(admin_attempts_path()), true);
    $cutoff = time() - ADMIN_FAILURE_WINDOW;
    $out = [];
    foreach (is_array($j) ? $j : [] as $who => $times) {
        $recent = array_values(array_filter((array) $times, static fn($t) => (int) $t > $cutoff));
        if ($recent !== []) {
            $out[$who] = $recent;
        }
    }

    return $out;
}

function admin_client_key(): string {
    return hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
}

function admin_is_locked_out(): bool {
    return count(admin_load_attempts()[admin_client_key()] ?? []) >= ADMIN_MAX_FAILURES;
}

function admin_record_failure(): void {
    $attempts = admin_load_attempts();
    $attempts[admin_client_key()][] = time();
    @file_put_contents(admin_attempts_path(), json_encode($attempts));
}

function admin_clear_failures(): void {
    $attempts = admin_load_attempts();
    unset($attempts[admin_client_key()]);
    @file_put_contents(admin_attempts_path(), json_encode($attempts));
}
