<?php
// login.php - AUTHENTICATION: prove who you are with username + password.
require_once __DIR__ . '/../src/auth.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $stmt = db()->prepare("SELECT id, username, password_hash, role FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // password_verify() compares the typed password with the stored hash.
    if ($user && password_verify($password, $user['password_hash'])) {
        login_user($user);
        header('Location: dashboard.php');
        exit;
    }
    // Same message for "no such user" and "wrong password",
    // so an attacker cannot find out which usernames exist.
    $error = 'Wrong username or password.';
}

page_header('Login');
?>
<div class="auth-layout">
  <aside class="auth-brand"><span class="brand-mark" aria-hidden="true">&#10003;</span><small>OS SECURITY</small><h1>Security starts here.</h1><p>Operating System Security &amp; Access Control</p></aside>
<div class="card login-card">
  <h2>Welcome back</h2>
  <p class="hint">Sign in to your account.</p>
  <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Username <input name="username" required></label>
    <label>Password <input type="password" name="password" required></label>
    <button>Log in</button>
  </form>
  <p class="hint">New user? <a href="register.php">Create account</a></p>
  <p class="hint">Demo accounts: admin / admin123, staff / staff123, student / student123</p>
</div>
</div>
<?php page_footer();
