<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; require 'includes/queue.php';
$u = require_role('staff','admin'); $admin = $u['role'] === 'admin';
$staff = q('SELECT * FROM staff WHERE user_id=?', [$u['id']])->fetch();
$mine = $staff ? q('SELECT id,name FROM service_windows WHERE office_id=? AND is_active=1 ORDER BY name', [$staff['office_id']])->fetchAll(PDO::FETCH_KEY_PAIR) : [];
$win = isset($mine[$_SESSION['window'] ?? 0]) ? (int)$_SESSION['window'] : 0;
handle(function () use ($u, $admin, $staff, $mine, $win) {
    $do = post('do');
    if ($do === 'issue') return run(fn() => issue_ticket(post('key'), $u['id'], false, (int)post('service')));
    elseif ($do === 'window') {
        $w = (int)post('window'); need(isset($mine[$w]), 'Choose a window in your office.');
        q('UPDATE staff_assignments SET ended_at=NOW() WHERE staff_id=? AND ended_at IS NULL', [$staff['id']]);
        q('INSERT INTO staff_assignments (staff_id,window_id,started_at) VALUES (?,?,NOW())', [$staff['id'],$w]);
        $_SESSION['window'] = $w;
    } elseif ($do === 'checkin') {
        need($staff && $win, 'Choose your window first.');
        q('UPDATE queues q JOIN queue_transactions t ON t.queue_id=q.id JOIN workflow_steps w ON w.id=t.step_id SET q.checked_in_at=NOW() WHERE t.id=? AND w.window_id=? AND q.checked_in_at IS NULL', [(int)post('id'),$win]);
    } else {
        need($staff && $win, 'Choose your window first.');
        run(fn() => act($do, (int)post('id'), $win, $staff, $u['id'], (int)post('target')));
        log_activity($u['id'], "queue_$do", post('id'));
    }
    return 'Done.';
});
$services = q('SELECT id,name FROM services ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR); $today = date('Y-m-d');
$sql = "SELECT t.id,sv.prefix,q.service_id,q.checked_in_at,t.status,t.staff_id,t.queued_at,q.number,q.is_priority,u.full_name,s.student_no,s.student_type,s.course,w.step_no,w.title,w.window_id,sw.name AS window_name,TIMESTAMPDIFF(MINUTE,t.queued_at,NOW()) AS mins
 FROM queue_transactions t JOIN queues q ON q.id=t.queue_id JOIN services sv ON sv.id=q.service_id JOIN students s ON s.id=q.student_id JOIN users u ON u.id=s.user_id JOIN workflow_steps w ON w.id=t.step_id JOIN service_windows sw ON sw.id=w.window_id
 WHERE q.queue_date=? AND (q.status='active' OR t.status='completed')";
$rows = q($sql.($admin ? '' : ' AND w.window_id='.$win).' ORDER BY q.is_priority DESC, t.queued_at, q.number', [$today])->fetchAll();
function buttons(array $r, array $acts): string {
    $h = '<form method="post" class="d-inline-flex flex-wrap gap-1">'.csrf().'<input type="hidden" name="id" value="'.(int)$r['id'].'">';
    foreach ($acts as $k=>$v) $h .= '<button class="btn btn-sm btn-outline-primary" name="do" value="'.$k.'">'.$v.'</button>';
    return $h.'</form>';
}
function who(array $r): string { return '<b>'.e(sprintf('%s-%03d', $r['prefix'], $r['number'])).'</b>'.($r['is_priority'] ? ' <span class="badge bg-danger">Priority</span>' : '').' '.e($r['full_name']).'<br><small>'.e(($r['student_no'] ?? 'No student no.').', '.$r['student_type'].', '.$r['course']).'. Step '.e($r['step_no'].': '.$r['title']).'</small>'; }
page_start('Queue', $u); ?>
<div class="panel"><h1 class="h4">Queue</h1><?php flash() ?>
<?php if ($admin): ?><p><a href="admin/services.php">Open, pause or close queues</a></p>
<?php else: ?><form method="post" class="d-flex gap-2 mb-2"><?= csrf() ?><select class="form-select" name="window"><?= options($mine, $win) ?></select><button class="btn btn-primary" name="do" value="window">Use this window</button></form><?php endif ?>
<form method="post" class="d-flex gap-2 mb-3"><?= csrf() ?><input class="form-control" name="key" placeholder="Student number or email (walk-in)" required><select class="form-select" name="service"><?= options($services) ?></select><button class="btn btn-primary" name="do" value="issue">Issue ticket</button></form>
<div id="live">
<?php if (!$admin && !$win): ?><p>Choose your window to see its line.</p><?php else:
$group = fn(array $st) => array_filter($rows, fn($r) => in_array($r['status'], $st, true));
$away = array_filter($group(['waiting']), fn($r) => !$r['checked_in_at']);
$waits = array_column(array_filter($group(['waiting']), fn($r) => $r['checked_in_at']), 'mins'); ?>
<p>Today's check-in code (show at school only): <b class="fs-4"><?= e(checkin_code()) ?></b></p>
<p><?= count($waits) ?> waiting. Longest wait: <?= $waits ? (int)max($waits) : 0 ?> min.</p>
<?php if (!$admin): $current = array_filter($group(['called','serving']), fn($r) => $r['staff_id'] == $staff['id']);
if (!$current): ?><form method="post"><?= csrf() ?><button class="btn btn-lg btn-primary mb-3" name="do" value="next">Call next</button></form><?php endif;
foreach ($current as $r): ?><div class="alert alert-warning"><?= who($r) ?><div class="mt-2">
<?= buttons($r, ($r['status']==='called' ? ['recall'=>'Recall','serve'=>'Start serving','skip'=>'Skip'] : []) + ['complete'=>'Complete','processing'=>'Send to processing','hold'=>'Hold','return'=>'Return for correction']) ?>
<form method="post" class="d-flex gap-2 mt-2"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><select class="form-select form-select-sm" name="target"><?= options(q('SELECT id,title FROM workflow_steps WHERE student_type=? AND service_id=? AND window_id IS NOT NULL ORDER BY step_no', [$r['student_type'],$r['service_id']])->fetchAll(PDO::FETCH_KEY_PAIR)) ?></select><button class="btn btn-sm btn-outline-danger" name="do" value="transfer">Transfer</button></form></div></div><?php endforeach; endif;
$lists = ['Waiting'=>[['waiting'],['call'=>'Call']], 'Processing'=>[['processing'],['ready'=>'Mark ready']], 'Ready for release'=>[['ready'],['call'=>'Call']],
 'Held, skipped or returned'=>[['on_hold','skipped','returned'],['call'=>'Call','cancel'=>'Cancel ticket']], 'Completed today'=>[['completed'],[]]];
$lists['Joined online, not yet arrived'] = [['waiting'],['checkin'=>'Check in']];
if ($admin) $lists = ['Being served'=>[['called','serving'],[]]] + $lists;
foreach ($lists as $title=>[$st,$acts]): $list = $group($st); if ($title === 'Waiting') $list = array_filter($list, fn($r) => $r['checked_in_at']); if ($title === 'Joined online, not yet arrived') $list = $away; ?><h2 class="h6 mt-3"><?= $title ?> (<?= count($list) ?>)</h2><ul class="list-group">
<?php foreach ($list as $r): ?><li class="list-group-item d-flex flex-wrap justify-content-between gap-2"><div><?= who($r) ?><?= $admin ? '<br><small>'.e($r['window_name']).'</small>' : '' ?></div><?= !$admin && $acts ? buttons($r, $acts) : '' ?></li><?php endforeach ?></ul>
<?php endforeach; endif ?></div></div>
<script>
// Refresh the lists every 5 seconds, but not while you are using them.
setInterval(async () => {
  const live = document.getElementById('live');
  if (document.hidden || live.contains(document.activeElement)) return;
  try {
    const page = new DOMParser().parseFromString(await (await fetch(location.href)).text(), 'text/html');
    const fresh = page.getElementById('live');
    if (fresh) live.innerHTML = fresh.innerHTML; else location.reload();
  } catch (e) {}
}, 5000);
</script>
<?php page_end();
