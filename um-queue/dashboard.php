<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; require 'includes/queue.php';
$u = require_role('student','staff','admin');
if ($u['role'] === 'admin') go('admin/overview.php');
if ($u['role'] === 'staff') go('queue.php');
$s = q('SELECT * FROM students WHERE user_id=?', [$u['id']])->fetch(); $today = date('Y-m-d');
// The student's open ticket for today and its latest step.
$find = fn(string $lock = '') => q("SELECT sv.prefix,q.service_id,t.id AS tx,t.status,t.queued_at,t.called_at,t.step_id,q.id AS queue_id,q.number,q.is_priority,q.checked_in_at,w.step_no,w.title,w.window_id,sw.name AS place
  FROM queues q JOIN services sv ON sv.id=q.service_id JOIN queue_transactions t ON t.queue_id=q.id JOIN workflow_steps w ON w.id=t.step_id LEFT JOIN service_windows sw ON sw.id=w.window_id
  WHERE q.student_id=? AND q.status='active' AND q.queue_date=? ORDER BY t.id DESC LIMIT 1 $lock", [$s['id'],$today])->fetch();
handle(function () use ($u, $s, $find) {
    $do = post('do');
    if ($do === 'join') return run(fn() => issue_ticket($u['email'], $u['id'], true, (int)post('service')));
    if ($do === 'checkin') {
        $fails = q("SELECT COUNT(*) FROM activity_logs WHERE action='checkin_failed' AND user_id=? AND created_at > NOW() - INTERVAL 15 MINUTE", [$u['id']])->fetchColumn();
        need($fails < 5, 'Too many wrong codes. Ask the staff to check you in.');
        if (!hash_equals(checkin_code(), post('code'))) { log_activity($u['id'], 'checkin_failed'); need(false, 'Wrong code. Use the code shown at school today.'); }
        q("UPDATE queues SET checked_in_at=NOW() WHERE student_id=? AND status='active' AND queue_date=? AND checked_in_at IS NULL", [$s['id'],date('Y-m-d')]);
        return 'You are checked in.';
    }
    if ($do === 'cancel') return run(function () use ($u, $find) {
        $t = $find('FOR UPDATE');
        need($t && in_array($t['status'], ['waiting','on_hold','skipped','returned'], true), 'This ticket cannot be cancelled now. Please ask the staff.');
        mark((int)$t['tx'], $u['id'], 'cancelled');
        q("UPDATE queues SET status='cancelled' WHERE id=?", [$t['queue_id']]);
        return 'Ticket cancelled. If you join again, you continue from the same step.';
    });
});
$t = $find(); $open = q("SELECT id,name FROM services WHERE status='open' ORDER BY id")->fetchAll(PDO::FETCH_KEY_PAIR);
$ahead = $wait = 0;
if ($t && $t['status'] === 'waiting') {
    // An estimate: priority alternation and late arrivals can change the order.
    $r = q("SELECT q.is_priority, (t.queued_at<? OR (t.queued_at=? AND q.number<?)) AS earlier FROM queue_transactions t JOIN queues q ON q.id=t.queue_id JOIN workflow_steps w ON w.id=t.step_id
        WHERE w.window_id=? AND t.status='waiting' AND q.status='active' AND q.checked_in_at IS NOT NULL AND q.queue_date=? AND q.id<>?", [$t['queued_at'],$t['queued_at'],$t['number'],$t['window_id'],$today,$t['queue_id']])->fetchAll();
    $count = fn($p, $early) => count(array_filter($r, fn($x) => $x['is_priority'] == $p && (!$early || $x['earlier'])));
    $n = max(1, (int)q("SELECT value FROM system_settings WHERE name='priority_ratio'")->fetchColumn());
    $same = $count($t['is_priority'], true);
    $ahead = $same + ($t['is_priority'] ? min($count(0,false), $same * $n) : min($count(1,false), (int)ceil(($same+1)/$n)));
    $avg = q("SELECT AVG(TIMESTAMPDIFF(SECOND,called_at,finished_at))/60 FROM queue_transactions t WHERE window_id=? AND status='completed' AND DATE(finished_at)=? AND NOT EXISTS (SELECT 1 FROM queue_history h WHERE h.transaction_id=t.id AND h.status='processing')", [$t['window_id'],$today])->fetchColumn() ?: 5;
    $servers = max(1, (int)q('SELECT COUNT(DISTINCT staff_id) FROM staff_assignments WHERE window_id=? AND ended_at IS NULL AND started_at>=?', [$t['window_id'],$today])->fetchColumn());
    $wait = (int)ceil($ahead * $avg / $servers);
}
$says = ['waiting'=>'Please wait for your number.','called'=>'It is your turn. Go to the window now.','serving'=>'You are being served.','processing'=>'Your documents are being processed. Please stay seated.','ready'=>'Your documents are ready. Wait to be called.','on_hold'=>'Your ticket is on hold. Ask at the window.','returned'=>'Correct your documents, then return to the window.','skipped'=>'You were skipped. Go to the window.'];
page_start('My queue', $u); ?>
<div id="popup" class="alert alert-success text-center shadow position-fixed top-50 start-50 translate-middle w-75" style="z-index:20" role="alert" hidden><h2 class="h3"></h2><p class="fs-5"></p><button class="btn btn-success">OK</button></div>
<?php announcements() ?>
<div class="ticket text-center"><h1 class="h5">Welcome, <?= e($u['full_name']) ?></h1><?php flash() ?>
<button id="alerts" class="btn btn-sm btn-outline-primary mb-2">Turn on alerts</button>
<div id="live" data-status="<?= e($t['status'] ?? '') ?>" data-checked="<?= empty($t['checked_in_at']) ? 0 : 1 ?>" data-ahead="<?= (int)$ahead ?>" data-call="<?= e(($t['tx'] ?? '').' '.($t['called_at'] ?? '')) ?>" data-num="<?= $t ? e(sprintf('%s-%03d', $t['prefix'], $t['number'])) : '' ?>" data-place="<?= e($t['place'] ?? '') ?>">
<?php if ($t): ?><div class="d-flex justify-content-center"><form method="post" class="d-flex gap-2 my-2"><?= csrf() ?>
<?php if (!$t['checked_in_at']): ?><input class="form-control" name="code" inputmode="numeric" maxlength="6" placeholder="Code at school"><button class="btn btn-primary" name="do" value="checkin">Check in</button><?php endif ?>
<?php if (in_array($t['status'], ['waiting','on_hold','skipped','returned'], true)): ?><button class="btn btn-outline-danger" name="do" value="cancel">Cancel ticket</button><?php endif ?></form></div>
<?php if (!$t['checked_in_at']): ?><p class="alert alert-warning">You cannot be called until you check in at school.</p><?php endif ?>
<?php endif ?>
<?php if ($t): ?><div class="display-3 fw-bold"><?= e(sprintf('%s-%03d', $t['prefix'], $t['number'])) ?></div>
<p>Step <?= (int)$t['step_no'] ?>: <?= e($t['title']) ?><br><b><?= e($t['place']) ?></b></p>
<p class="alert alert-<?= $t['status']==='called'?'success':'info' ?>"><?= e($says[$t['status']] ?? $t['status']) ?></p>
<?php if ($t['status']==='waiting'): ?><p>About <?= $ahead ?> ahead of you. Estimated wait: <?= $wait ?> min.</p><?php endif ?>
<?php else: ?><p>You have no ticket today.</p>
<?php if ($open): ?><form method="post" class="d-grid gap-2"><?= csrf() ?><select class="form-select" name="service"><?= options($open) ?></select><button class="btn btn-lg btn-primary" name="do" value="join">Join queue</button></form>
<?php else: ?><p>No queue is open right now.</p><?php endif ?>
<?php endif ?></div></div>
<div class="panel mt-3"><h2 class="h5">Enrollment steps</h2><ul class="list-group mb-3">
<?php foreach (q('SELECT step_no,title FROM workflow_steps WHERE student_type=? AND service_id=? ORDER BY step_no', [$s['student_type'],$t['service_id'] ?? 1]) as $r): ?><li class="list-group-item <?= $t && $t['step_no']==$r['step_no'] ? 'active' : '' ?>">Step <?= (int)$r['step_no'] ?>: <?= e($r['title']) ?></li><?php endforeach ?></ul>
<h2 class="h5">Queue history</h2><div class="table-responsive"><table class="table"><tr><th>Date</th><th>Ticket</th><th>Step</th><th>Status</th></tr>
<?php foreach (q('SELECT sv.prefix,q.queue_date,q.number,w.title,t.status FROM queues q JOIN services sv ON sv.id=q.service_id JOIN queue_transactions t ON t.queue_id=q.id JOIN workflow_steps w ON w.id=t.step_id WHERE q.student_id=? ORDER BY t.id DESC LIMIT 20', [$s['id']]) as $r): ?>
<tr><td><?= e($r['queue_date']) ?></td><td><?= e(sprintf('%s-%03d', $r['prefix'], $r['number'])) ?></td><td><?= e($r['title']) ?></td><td><?= e(str_replace('_', ' ', $r['status'])) ?></td></tr><?php endforeach ?></table></div></div>
<script src="assets/js/alerts.js"></script>
<?php page_end();
