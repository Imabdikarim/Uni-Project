<?php
// staff.php - staff and admin only.
require_once __DIR__ . '/../src/auth.php';
require_role(['staff', 'admin']);

page_header('Staff');
?>
<div class="card staff-card">
  <div class="welcome"><small>STAFF WORKSPACE</small><h2>Staff area</h2></div>
  <p>Only staff and admin can see this page.</p>
  <p>Example content: class lists, grading notes, internal announcements.</p>
</div>
<?php page_footer();
