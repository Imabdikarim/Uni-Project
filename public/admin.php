<?php
// admin.php - admin only. Lists users and lets the admin change roles.
require_once __DIR__ . '/../src/auth.php';
require_role(['admin']);

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id   = (int) ($_POST['user_id'] ?? 0);
    $role = (string) ($_POST['role'] ?? '');

    if (!in_array($role, ['admin', 'staff', 'student'], true)) {
        $msg = 'Invalid role.';
    } elseif ($id === (int) $_SESSION['user_id']) {
        $msg = 'You cannot change your own role (so the last admin cannot lock themselves out).';
    } else {
        $stmt = db()->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->execute([$role, $id]);
        $msg = 'Role updated.';
    }
}

$users = db()->query("SELECT id, username, role, created_at FROM users ORDER BY id")->fetchAll();

page_header('Admin');
?>
<div class="admin-card">
  <div class="welcome"><small>ADMIN WORKSPACE</small><h2>User management</h2><p>Manage users and access privileges.</p></div>
  <section class="card dashboard-permissions">
  <h3>Manage roles</h3>
  <?php if ($msg): ?><p class="ok"><?= e($msg) ?></p><?php endif; ?>
  <div class="table-wrap"><table>
    <tr><th>ID</th><th>Username</th><th>Role</th><th>Created</th><th>Change role</th></tr>
    <?php foreach ($users as $u): ?>
    <tr>
      <td><?= (int) $u['id'] ?></td>
      <td><?= e($u['username']) ?></td>
      <td><?= e($u['role']) ?></td>
      <td><?= e($u['created_at']) ?></td>
      <td>
        <form method="post" class="inline">
          <?= csrf_field() ?>
          <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
          <select name="role">
            <?php foreach (['student', 'staff', 'admin'] as $r): ?>
              <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= $r ?></option>
            <?php endforeach; ?>
          </select>
          <button>Save</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  </section>
</div>
<?php page_footer();
