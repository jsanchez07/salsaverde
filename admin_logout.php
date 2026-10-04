<?php
require_once __DIR__ . '/admin_auth.php';

admin_clear_login_cookie();
header('Location: admin_login.php');
