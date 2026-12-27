<?php
// staff.php - staff and admin only.
require_once __DIR__ . '/../src/auth.php';
require_role(['staff', 'admin']);

page_header('Staff');
?>
<div class="staff-card">
  <div class="welcome"><small>STAFF WORKSPACE</small><h2>Staff workspace</h2><p>Welcome to your authorized area.</p></div>
  <section class="card dashboard-permissions">
  <h3>Your permissions</h3>
  <div class="permission-row"><span>Staff access</span><strong class="ok">Allowed</strong></div>
  <div class="permission-row"><span>Administrator access</span><strong class="<?= current_role() === 'admin' ? 'ok' : 'error' ?>"><?= current_role() === 'admin' ? 'Allowed' : 'Restricted' ?></strong></div>
  </section>
  <section class="card staff-content"><h3>Staff resources</h3>
  <p>Only staff and admin can see this page.</p>
  <p>Example content: class lists, grading notes, internal announcements.</p>
  </section>
</div>
<?php page_footer();
