<?php
require '../includes/bootstrap.php'; require '../includes/layout.php';
$u = require_role('admin');
$get = fn(string $k, string $d) => is_string($_GET[$k] ?? null) && preg_match('/^\d{4}-\d\d-\d\d$/', $_GET[$k]) ? $_GET[$k] : $d;
$from = $get('from', date('Y-m-d')); $to = $get('to', date('Y-m-d'));
// Times come from the history, so a recall does not change them.
$base = "FROM queue_transactions t JOIN queues q ON q.id=t.queue_id JOIN services sv ON sv.id=q.service_id
 JOIN workflow_steps s ON s.id=t.step_id LEFT JOIN staff st ON st.id=t.staff_id LEFT JOIN users u ON u.id=st.user_id
 LEFT JOIN (SELECT transaction_id, MIN(IF(status='called',created_at,NULL)) AS called, MIN(IF(status IN ('processing','completed'),created_at,NULL)) AS done FROM queue_history GROUP BY transaction_id) h ON h.transaction_id=t.id
 WHERE q.queue_date BETWEEN ? AND ?";
$stats = "COUNT(*) AS records, SUM(t.status='completed') AS completed, SUM(t.status NOT IN ('completed','cancelled')) AS pending, SUM(t.status='cancelled') AS cancelled,
 ROUND(AVG(TIMESTAMPDIFF(SECOND,GREATEST(t.queued_at,q.checked_in_at),h.called))/60,1) AS avg_wait_min, ROUND(AVG(TIMESTAMPDIFF(SECOND,h.called,h.done))/60,1) AS avg_service_min";
$groups = ['By day'=>'q.queue_date', 'By service and step'=>"CONCAT(sv.name,': ',s.title)", 'By staff member'=>"COALESCE(u.full_name,'Not yet handled')"];
$data = [];
foreach ($groups as $title=>$col) $data[$title] = q("SELECT $col AS label, $stats $base GROUP BY label ORDER BY label", [$from,$to])->fetchAll();
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8'); header("Content-Disposition: attachment; filename=report_{$from}_$to.csv");
    $out = fopen('php://output', 'w');
    foreach ($data as $title=>$rows) {
        fputcsv($out, [$title], ',', '"', '');
        if ($rows) fputcsv($out, array_keys($rows[0]), ',', '"', '');
        // A leading quote stops spreadsheet programs from running text as a formula.
        foreach ($rows as $r) fputcsv($out, array_map(fn($v) => preg_match('/^[=+\-@]/', (string)$v) ? "'$v" : $v, $r), ',', '"', '');
    }
    exit;
}
page_start('Reports', $u); ?>
<div class="panel"><h1 class="h4">Reports</h1>
<p><?php foreach (['Today'=>'today', 'This week'=>'monday this week', 'This month'=>'first day of this month'] as $k=>$v): ?><a class="btn btn-sm btn-outline-primary" href="?from=<?= date('Y-m-d', strtotime($v)) ?>&to=<?= date('Y-m-d') ?>"><?= $k ?></a> <?php endforeach ?></p>
<form class="d-flex flex-wrap gap-2 mb-3"><input type="date" class="form-control w-auto" name="from" value="<?= e($from) ?>"><input type="date" class="form-control w-auto" name="to" value="<?= e($to) ?>"><button class="btn btn-primary">Show</button><button class="btn btn-outline-primary" name="csv" value="1">Download CSV</button></form>
<?php foreach ($data as $title=>$rows): ?><h2 class="h6"><?= $title ?></h2><div class="table-responsive"><table class="table table-sm"><tr><th>Name</th><th>Step records</th><th>Completed</th><th>Pending</th><th>Cancelled</th><th>Avg wait (min)</th><th>Avg service (min)</th></tr>
<?php foreach ($rows as $r): ?><tr><?php foreach ($r as $v): ?><td><?= e($v ?? '-') ?></td><?php endforeach ?></tr><?php endforeach ?></table></div><?php endforeach ?></div>
<?php page_end();
