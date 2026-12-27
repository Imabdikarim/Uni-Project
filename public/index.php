<?php
// index.php - sends visitors to the right place.
header('Location: ' . (isset($_COOKIE[session_name()]) ? 'dashboard.php' : 'login.php'));
exit;
