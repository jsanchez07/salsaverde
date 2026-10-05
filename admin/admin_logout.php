<?php
require_once __DIR__ . '/../lib/admin_auth.php';

admin_clear_login_cookie();
header('Location: admin_login.php');
