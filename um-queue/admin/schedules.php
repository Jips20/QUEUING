<?php
require '../includes/bootstrap.php'; require '../includes/layout.php';
$u = require_role('admin');
$sems = ['first'=>'First semester','second'=>'Second semester','summer'=>'Summer'];
handle(function () use ($u, $sems) {
    if (post('do') === 'delete') q('DELETE FROM enrollment_schedules WHERE id=?', [(int)post('id')]);
    else {
        $sy = post('school_year'); $from = strtotime(post('opens')); $to = strtotime(post('closes'));
        need(preg_match('/^(\d{4})-(\d{4})$/', $sy, $m) && $m[2] == $m[1] + 1, 'Write the school year like 2026-2027.');
        need(isset($sems[post('semester')]) && $from && $to && $to > $from, 'Closing must be after opening.');
        q('INSERT INTO enrollment_schedules (school_year,semester,opens_at,closes_at) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE opens_at=VALUES(opens_at), closes_at=VALUES(closes_at)', [$sy, post('semester'), date('Y-m-d H:i:s',$from), date('Y-m-d H:i:s',$to)]);
    }
    log_activity($u['id'], 'schedule_'.post('do'), post('school_year'));
});
page_start('School year', $u); ?>
<div class="panel"><h1 class="h4">School year and enrollment dates</h1><?php flash() ?>
<form method="post" class="row g-2 mb-3"><?= csrf() ?>
<div class="col-md"><label>School year <input class="form-control" name="school_year" placeholder="2026-2027" required></label></div>
<div class="col-md"><label>Semester <select class="form-select" name="semester"><?= options($sems) ?></select></label></div>
<div class="col-md"><label>Opens <input class="form-control" type="datetime-local" name="opens" required></label></div>
<div class="col-md"><label>Closes <input class="form-control" type="datetime-local" name="closes" required></label></div>
<div class="col-12"><button class="btn btn-primary" name="do" value="save">Save dates</button> <small>Saving the same year and semester updates it.</small></div></form>
<table class="table"><?php foreach (q('SELECT * FROM enrollment_schedules ORDER BY opens_at DESC') as $r): ?><tr><td><?= e($r['school_year'].', '.$sems[$r['semester']]) ?></td><td><?= e($r['opens_at'].' to '.$r['closes_at']) ?></td>
<td><form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-danger" name="do" value="delete">Delete</button></form></td></tr><?php endforeach ?></table></div>
<?php page_end();
