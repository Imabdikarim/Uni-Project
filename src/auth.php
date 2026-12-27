<?php
 
require_once __DIR__ . '/db.php';
 
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// ---------- Authentication helpers ----------

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function current_role(): ?string {
    return $_SESSION['role'] ?? null;
}

// Called after a correct password. Starts the logged-in session.
function login_user(array $user): void {
    // New session ID after login stops "session fixation" attacks.
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

 
// Page needs any logged-in user. Others are sent to the login page.
function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

// Page needs one of the listed roles. Wrong role gets HTTP 403 Forbidden.
function require_role(array $allowed): void {
    require_login();
    if (!in_array(current_role(), $allowed, true)) {
        http_response_code(403);
        page_header('Access denied');
        echo '<div class="card error"><h2>403 - Access denied</h2>';
        echo '<p>Your role (<b>' . e(current_role()) . '</b>) is not allowed to open this page.</p>';
        echo '<p><a href="dashboard.php">Back to dashboard</a></p></div>';
        page_footer();
        exit;
    }
}

// ---------- CSRF protection for forms ----------

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void {
    $sent = $_POST['csrf'] ?? '';
    $real = $_SESSION['csrf'] ?? '';
    // Both must be non-empty, otherwise two empty strings would count as "equal".
    if (!is_string($sent) || $sent === '' || $real === '' || !hash_equals($real, $sent)) {
        http_response_code(400);
        exit('Bad request (invalid form token).');
    }
}

// ---------- Small output helpers ----------

// Escapes text before printing it in HTML. Prevents XSS.
function e(?string $s): string {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

function page_header(string $title): void {
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' - OS Security Demo</title>';
    echo '<link rel="stylesheet" href="style.css"></head><body>';
    echo '<nav><b>OS Security Demo</b>';
    if (is_logged_in()) {
        echo '<a href="dashboard.php">Dashboard</a>';
        if (in_array(current_role(), ['staff', 'admin'], true)) echo '<a href="staff.php">Staff</a>';
        if (current_role() === 'admin') echo '<a href="admin.php">Admin</a>';
        echo '<span class="right">' . e($_SESSION['username']) . ' (' . e(current_role()) . ')</span>';
        echo '<form method="post" action="logout.php" class="inline">' . csrf_field() . '<button class="link">Log out</button></form>';
    } else {
        echo '<a href="login.php">Login</a><a href="register.php">Register</a>';
    }
    echo '</nav><main>';
}

function page_footer(): void {
    echo '</main></body></html>';
}
