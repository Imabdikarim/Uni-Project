<?php
// dashboard.php - any logged-in user may open this page.
require_once __DIR__ . '/../src/auth.php';
require_login();

page_header('Dashboard');
?>
<div class="card dashboard-card">
  <div class="welcome"><small>YOUR WORKSPACE</small><h2>Welcome, <?= e($_SESSION['username']) ?></h2>
  <p>Your role: <b><?= e(current_role()) ?></b></p></div>
  <h3>Access permissions</h3>
  <div class="table-wrap"><table>
    <tr><th>Page</th><th>Who can open it</th><th>You</th></tr>
    <tr><td>Dashboard</td><td>Any logged-in user</td><td class="ok">allowed</td></tr>
    <tr><td>Staff</td><td>staff, admin</td>
        <td class="<?= in_array(current_role(), ['staff','admin'], true) ? 'ok' : 'error' ?>">
        <?= in_array(current_role(), ['staff','admin'], true) ? 'allowed' : 'denied' ?></td></tr>
    <tr><td>Admin</td><td>admin only</td>
        <td class="<?= current_role() === 'admin' ? 'ok' : 'error' ?>">
        <?= current_role() === 'admin' ? 'allowed' : 'denied' ?></td></tr>
  </table></div>
  <p class="hint">Try typing staff.php or admin.php in the address bar. The server checks your role on every page, not just in the menu.</p>
</div>
<?php page_footer();
