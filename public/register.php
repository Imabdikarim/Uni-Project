<?php
// register.php - create a new account. New users are ALWAYS students.
// Only an admin can give a higher role (see admin.php).
require_once __DIR__ . '/../src/auth.php';

$error = '';
$ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $username)) {
        $error = 'Username must be 3-20 letters, numbers or underscores.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        try {
            // Prepared statement: user input never becomes part of the SQL text.
            $stmt = db()->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, 'student')");
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
            $ok = 'Account created. You can log in now.';
        } catch (PDOException $ex) {
            $error = 'That username is already taken.';
        }
    }
}

page_header('Register');
?>
<div class="auth-layout register-page">
  <aside class="auth-brand"><span class="brand-mark" aria-hidden="true">&#10003;</span><small>OS SECURITY</small><h1>Your secure workspace.</h1><p>Operating System Security &amp; Access Control</p></aside>
<div class="login-card register-card">
  <h2>Create an account</h2>
  <p class="hint">Join the secure workspace.</p>
  <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
  <?php if ($ok): ?><p class="ok"><?= e($ok) ?></p><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Username <input name="username" required></label>
    <label>Password (8+ characters) <input type="password" name="password" required></label>
    <button>Create account</button>
  </form>
  <p class="hint">Already registered? <a href="login.php">Sign in</a></p>
</div>
</div>
<?php page_footer();
