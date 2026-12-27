<?php
// logout.php - ends the session. POST only, with a CSRF token.
require_once __DIR__ . '/../src/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    logout_user();
}
header('Location: login.php');
exit;
