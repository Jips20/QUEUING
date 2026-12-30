<?php
require '../includes/bootstrap.php'; require '../includes/layout.php';
$u = require_role('admin');
$types = ['old'=>'Old students','new'=>'New students','transferee'=>'Transferees'];
$type = is_string($_GET['type'] ?? null) && isset($types[$_GET['type']]) ? $_GET['type'] : 'old';
handle(function () use ($u, $type) {
    $do = post('do'); $id = (int)post('id'); $title = post('title'); $win = (int)post('window') ?: null;
    if ($do === 'add' || $do === 'save') need($title !== '' && strlen($title) <= 150, 'Enter a step title of up to 150 characters.');
    db()->beginTransaction();
    $steps = q('SELECT id,step_no FROM workflow_steps WHERE service_id=1 AND student_type=? ORDER BY step_no FOR UPDATE', [$type])->fetchAll();
    if ($do === 'add') q('INSERT INTO workflow_steps (service_id,student_type,step_no,title,window_id) VALUES (1,?,?,?,?)', [$type, ($steps ? end($steps)['step_no'] : 0) + 1, $title, $win]);
    if ($do === 'save') q('UPDATE workflow_steps SET title=?,window_id=? WHERE id=? AND student_type=?', [$title,$win,$id,$type]);
    if ($do === 'delete') q('DELETE FROM workflow_steps WHERE id=? AND student_type=?', [$id,$type]);
    if ($do === 'up') foreach ($steps as $i=>$s) if ($s['id'] == $id && $i > 0) {
        $prev = $steps[$i-1];
        $set = 'UPDATE workflow_steps SET step_no=? WHERE id=?';
        q($set, [0,$id]); q($set, [$s['step_no'],$prev['id']]); q($set, [$prev['step_no'],$id]);
    }
    // Keep numbers 1, 2, 3 after a delete.
    if ($do === 'delete') { $n = 1; foreach (q('SELECT id FROM workflow_steps WHERE service_id=1 AND student_type=? ORDER BY step_no', [$type])->fetchAll() as $s) q('UPDATE workflow_steps SET step_no=? WHERE id=?', [$n++,$s['id']]); }
    log_activity($u['id'], "workflow_$do", "$type $id");
    db()->commit();
});
$windows = [0=>'No window (student task)'] + q('SELECT id,name FROM service_windows WHERE is_active=1 ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
$steps = q('SELECT * FROM workflow_steps WHERE service_id=1 AND student_type=? ORDER BY step_no', [$type])->fetchAll();
page_start('Workflow', $u); ?>
<div class="panel"><h1 class="h4">Enrollment workflow</h1><?php flash() ?>
<p><?php foreach ($types as $k=>$v): ?><a class="btn btn-sm <?= $k===$type?'btn-primary':'btn-outline-primary' ?>" href="?type=<?= $k ?>"><?= $v ?></a> <?php endforeach ?></p>
<?php if (!$steps): ?><p>No steps yet. Add the first one below.</p><?php endif ?>
<?php foreach ($steps as $i=>$s): ?><form method="post" class="row g-2 mb-2"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
<div class="col-auto pt-2">Step <?= (int)$s['step_no'] ?></div><div class="col-md"><input class="form-control" name="title" value="<?= e($s['title']) ?>" maxlength="150"></div>
<div class="col-md-3"><select class="form-select" name="window"><?= options($windows, $s['window_id'] ?? 0) ?></select></div>
<div class="col-auto"><button class="btn btn-primary" name="do" value="save">Save</button> <button class="btn btn-outline-secondary" name="do" value="up" <?= $i ? '' : 'disabled' ?>>Move up</button> <button class="btn btn-outline-danger" name="do" value="delete">Delete</button></div></form><?php endforeach ?>
<hr><form method="post" class="row g-2"><?= csrf() ?><div class="col-md"><input class="form-control" name="title" placeholder="New step" maxlength="150"></div><div class="col-md-3"><select class="form-select" name="window"><?= options($windows) ?></select></div><div class="col-auto"><button class="btn btn-primary" name="do" value="add">Add step</button></div></form></div>
<?php page_end();
