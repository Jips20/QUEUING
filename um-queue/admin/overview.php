<?php
require '../includes/bootstrap.php'; require '../includes/layout.php';
$u = require_role('admin');
$n = fn(string $sql, array $a = []) => (int)q($sql, $a)->fetchColumn(); $today = date('Y-m-d');
$cards = ['Registered students'=>$n('SELECT COUNT(*) FROM students'), 'Pending approvals'=>$n("SELECT COUNT(*) FROM users WHERE status='pending'"),
 'Active staff accounts'=>$n("SELECT COUNT(*) FROM users WHERE role='staff' AND status='active'"), 'Active tickets today'=>$n("SELECT COUNT(*) FROM queues WHERE status='active' AND queue_date=?", [$today]),
 'Completed today'=>$n("SELECT COUNT(*) FROM queues WHERE status='completed' AND queue_date=?", [$today])];
page_start('Overview', $u); ?>
<div class="row g-3 mb-3"><?php foreach ($cards as $k=>$v): ?><div class="col-6 col-md"><div class="panel text-center h-100"><div class="display-6"><?= $v ?></div><?= e($k) ?></div></div><?php endforeach ?></div>
<div class="panel"><h1 class="h5">Windows today</h1><table class="table"><tr><th>Window</th><th>Waiting</th><th>Being served</th><th>Staff</th></tr>
<?php foreach (q("SELECT w.name,
 (SELECT COUNT(*) FROM queue_transactions t JOIN queues q ON q.id=t.queue_id JOIN workflow_steps s ON s.id=t.step_id WHERE s.window_id=w.id AND t.status='waiting' AND q.status='active' AND q.queue_date=?) AS waiting,
 (SELECT COUNT(*) FROM queue_transactions t JOIN queues q ON q.id=t.queue_id WHERE t.window_id=w.id AND t.status IN ('called','serving') AND q.status='active' AND q.queue_date=?) AS serving,
 (SELECT COUNT(DISTINCT staff_id) FROM staff_assignments a WHERE a.window_id=w.id AND a.ended_at IS NULL AND a.started_at>=?) AS staff
 FROM service_windows w WHERE w.is_active=1 ORDER BY LENGTH(w.name), w.name", [$today,$today,$today]) as $r): ?>
<tr><td><?= e($r['name']) ?></td><td><?= (int)$r['waiting'] ?></td><td><?= (int)$r['serving'] ?></td><td><?= (int)$r['staff'] ?></td></tr><?php endforeach ?></table></div>
<?php page_end();
