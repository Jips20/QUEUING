<?php
// Public screen: queue numbers only, never names. monitor.php?window=3 shows one window.
require 'includes/bootstrap.php'; require 'includes/layout.php';
$one = (int)($_GET['window'] ?? 0); $today = date('Y-m-d');
$windows = q('SELECT id,name FROM service_windows WHERE is_active=1'.($one ? ' AND id=?' : '').' ORDER BY LENGTH(name),name', $one ? [$one] : [])->fetchAll();
page_start('Live monitor'); ?>
<div id="live"><?php announcements() ?><h1 class="h4">UM queues</h1><div class="row g-3">
<?php foreach ($windows as $w):
$rows = q("SELECT sv.prefix,q.number,t.status FROM queue_transactions t JOIN queues q ON q.id=t.queue_id JOIN services sv ON sv.id=q.service_id JOIN workflow_steps s ON s.id=t.step_id WHERE s.window_id=? AND q.status='active' AND q.queue_date=? AND q.checked_in_at IS NOT NULL ORDER BY t.queued_at,q.number", [$w['id'],$today])->fetchAll();
$list = function (array $st) use ($rows) { $o = []; foreach ($rows as $r) if (in_array($r['status'], $st, true)) $o[] = sprintf('%s-%03d', $r['prefix'], $r['number']); return $o; };
$now = $list(['called','serving']); $waiting = $list(['waiting']); ?>
<div class="col-12 col-md-6 col-xl-4"><div class="panel text-center h-100"><h2 class="h5"><?= e($w['name']) ?></h2>
<div class="display-4 fw-bold"><?= e($now ? implode(', ', $now) : 'None') ?></div><p>Now serving</p>
<p><b>Waiting (<?= count($waiting) ?>):</b> <?= e(implode(', ', array_slice($waiting, 0, 4)) ?: 'None') ?></p>
<?php if ($ready = $list(['ready'])): ?><p><b>Documents ready:</b> <?= e(implode(', ', $ready)) ?></p><?php endif ?></div></div>
<?php endforeach ?></div></div>
<script>
setInterval(async () => {
  try {
    const page = new DOMParser().parseFromString(await (await fetch(location.href)).text(), 'text/html');
    const fresh = page.getElementById('live');
    if (fresh) document.getElementById('live').innerHTML = fresh.innerHTML;
  } catch (e) {}
}, 4000);
</script>
<?php page_end();
