<?php
require_once __DIR__ . '/../lib/admin_auth.php';

// Only ever send people back to a page in this folder, never an outside URL.
$next = basename((string) ($_GET['next'] ?? $_POST['next'] ?? 'index.php'));
if (!preg_match('/^[a-z0-9_]+\.php$/i', $next) || !is_file(__DIR__ . '/' . $next)) {
    $next = 'index.php';
}

$hash = admin_password_hash();
$error = '';
$setupLine = '';

if ($hash === null) {
    // First-time setup: no admin_config.php yet. This only builds the line to
    // paste into that file — it never saves anything, so it's harmless for
    // anyone else to use.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $pw = (string) ($_POST['new_password'] ?? '');
        if (strlen($pw) < 6) {
            $error = 'Use at least 6 characters.';
        } elseif ($pw !== (string) ($_POST['confirm_password'] ?? '')) {
            $error = "The two passwords don't match.";
        } else {
            $setupLine = "<?php\n\$adminPasswordHash = '" . password_hash($pw, PASSWORD_DEFAULT) . "';\n";
        }
    }
} elseif (admin_is_logged_in()) {
    header('Location: ' . $next);
    exit;
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (admin_is_locked_out()) {
        $error = 'Too many wrong passwords. Try again in 15 minutes.';
    } elseif (password_verify((string) ($_POST['password'] ?? ''), $hash)) {
        admin_clear_failures();
        admin_set_login_cookie();
        header('Location: ' . $next);
        exit;
    } else {
        admin_record_failure();
        sleep(1);
        $error = 'Wrong password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Login - Salsa Verde</title>
    <link rel="stylesheet" href="../css/styles.css?v=<?php echo filemtime(dirname(__DIR__) . '/css/styles.css'); ?>">
    <link rel="stylesheet" href="../css/others.css?v=<?php echo filemtime(dirname(__DIR__) . '/css/others.css'); ?>">
</head>
<body class="admin-login-page">
    <main class="admin-login">
        <img src="../images/salsa_verde_logo_tiny.webp" alt="Salsa Verde" class="admin-login__logo">

        <?php if ($hash === null) { ?>
        <h1>Set up the admin password</h1>
        <?php if ($setupLine === '') { ?>
        <p class="admin-login__hint">Choose a password. This page doesn't save it — it gives you one line to put in a file on the server.</p>
        <form method="post">
            <label for="new_password">New password</label>
            <input type="password" id="new_password" name="new_password" autocomplete="new-password" required minlength="6" autofocus>
            <label for="confirm_password">Type it again</label>
            <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required minlength="6">
            <?php if ($error !== '') { ?><p class="admin-login__error"><?php echo htmlspecialchars($error); ?></p><?php } ?>
            <button type="submit">Get the setup line</button>
        </form>
        <?php } else { ?>
        <ol class="admin-login__steps">
            <li>In cPanel File Manager, create a file named <strong>admin_config.php</strong> in the main site folder (next to dbConfig.php).</li>
            <li>Paste exactly this into it and save:</li>
        </ol>
        <textarea class="admin-login__setup" readonly rows="3" onclick="this.select()"><?php echo htmlspecialchars($setupLine); ?></textarea>
        <p class="admin-login__hint">That's a scrambled version of your password, not the password itself. Then <a href="admin_login.php">reload this page</a> and sign in.</p>
        <?php } ?>

        <?php } else { ?>
        <h1>Admin</h1>
        <form method="post">
            <input type="hidden" name="next" value="<?php echo htmlspecialchars($next); ?>">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required autofocus>
            <?php if ($error !== '') { ?><p class="admin-login__error"><?php echo htmlspecialchars($error); ?></p><?php } ?>
            <button type="submit">Sign in</button>
        </form>
        <p class="admin-login__hint">Stays signed in on this device for <?php echo ADMIN_LOGIN_DAYS; ?> days.</p>
        <?php } ?>

        <p class="admin-login__back"><a href="../index.php">&larr; Back to the site</a></p>
    </main>
</body>
</html>
