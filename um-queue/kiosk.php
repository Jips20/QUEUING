<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; require 'includes/queue.php';
// Staff or admin turn a device into a kiosk; they are signed out so students cannot use their account.
if (empty($_SESSION['kiosk'])) {
    $u = require_role('staff','admin');
    handle(function () use ($u) {
        session_regenerate_id(true); unset($_SESSION['uid']);
        $_SESSION['kiosk'] = $u['id']; log_activity($u['id'], 'kiosk_started'); return 'Kiosk mode is on.';
    });
    page_start('Kiosk', $u); ?>
<div class="ticket"><h1 class="h4">Start kiosk mode</h1><p>This signs you out on this device. To stop, close the browser.</p>
<form method="post"><?= csrf() ?><button class="btn btn-primary">Start kiosk</button></form></div>
<?php page_end(); exit; }
$by = (int)$_SESSION['kiosk'];
handle(function () use ($by) {
    $key = post('key'); $today = date('Y-m-d');
    $find = fn() => q("SELECT sv.prefix,sv.name AS service,q.id,q.number,w.title,sw.name AS place FROM queues q JOIN services sv ON sv.id=q.service_id JOIN students s ON s.id=q.student_id JOIN users u ON u.id=s.user_id JOIN queue_transactions t ON t.queue_id=q.id JOIN workflow_steps w ON w.id=t.step_id JOIN service_windows sw ON sw.id=w.window_id
        WHERE (s.student_no=? OR u.email=?) AND u.status='active' AND q.status='active' AND q.queue_date=? ORDER BY t.id DESC LIMIT 1", [$key,$key,$today])->fetch();
    // A student who joined online is checked in; otherwise a ticket is issued.
    if (!$find()) run(fn() => issue_ticket($key, $by, false, (int)post('service')));
    $t = $find(); need((bool)$t, 'Please ask the staff for help.');
    q('UPDATE queues SET checked_in_at=COALESCE(checked_in_at,NOW()) WHERE id=?', [$t['id']]);
    $_SESSION['ticket'] = $t; return 'Please take your number.';
});
$t = $_SESSION['ticket'] ?? null; unset($_SESSION['ticket']);
page_start('Kiosk'); ?>
<div class="ticket text-center"><?php flash() ?>
<?php if ($t): ?><p><?= e($t['service']) ?>, <?= e(date('M j, Y g:i A')) ?></p><div class="display-2 fw-bold"><?= e(sprintf('%s-%03d', $t['prefix'], $t['number'])) ?></div>
<p><?= e($t['title']) ?><br><b><?= e($t['place']) ?></b></p>
<div class="d-print-none"><button class="btn btn-lg btn-outline-primary" onclick="print()">Print ticket</button> <a class="btn btn-lg btn-primary" href="kiosk.php">Done</a></div>
<script>setTimeout(() => location.href = 'kiosk.php', 30000);</script>
<?php else: ?><h1 class="h3">Get your queue number</h1>
<form method="post" class="d-grid gap-3"><?= csrf() ?><input class="form-control form-control-lg text-center" name="key" placeholder="Student number or email" autocomplete="off" required><select class="form-select form-select-lg" name="service"><?= options(q("SELECT id,name FROM services WHERE status='open' ORDER BY id")->fetchAll(PDO::FETCH_KEY_PAIR)) ?></select><button class="btn btn-lg btn-primary">Get my number</button></form>
<script>setTimeout(() => location.reload(), 600000);</script><?php endif ?></div>
<?php page_end();
