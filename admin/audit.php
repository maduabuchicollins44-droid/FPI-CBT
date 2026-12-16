<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_login(array('ict_admin'));
$logs = q('SELECT l.id, l.action, l.detail, l.ip_address, l.created_at, u.reg_no
           FROM audit_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 300');
page_header('Audit log');
?>
<h1>Audit Log</h1>
<p class="muted small">Latest 300 events: logins, test starts and submissions, result downloads, resets and user changes.</p>
<div class="tablewrap"><table>
<tr><th>Time</th><th>User</th><th>Action</th><th>Detail</th><th>IP</th></tr>
<?php foreach ($logs as $l) { ?>
<tr><td><?php echo h($l['created_at']); ?></td><td><?php echo h($l['reg_no'] ?: '-'); ?></td><td><?php echo h($l['action']); ?></td><td><?php echo h($l['detail']); ?></td><td><?php echo h($l['ip_address']); ?></td></tr>
<?php } ?>
</table></div>
<?php page_footer(); ?>
