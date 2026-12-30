<?php
require '../includes/bootstrap.php'; require '../includes/layout.php';
$u = require_role('admin');
handle(function () use ($u) {
    $do = post('do'); $id = (int)post('id');
    if ($do === 'add') {
        $name = post('name'); $prefix = strtoupper(post('prefix')); $win = (int)post('window');
        need($name !== '' && strlen($name) <= 100 && preg_match('/^[A-Z]{2,5}$/', $prefix), 'Enter a name and a 2 to 5 letter prefix.');
        db()->beginTransaction();
        q('INSERT INTO services (name,prefix) VALUES (?,?)', [$name,$prefix]); $sid = db()->lastInsertId();
        foreach (['old','new','transferee'] as $type) q('INSERT INTO workflow_steps (service_id,student_type,step_no,title,window_id) VALUES (?,?,1,?,?)', [$sid,$type,$name,$win]);
        db()->commit();
    } elseif ($do === 'window') q('UPDATE workflow_steps SET window_id=? WHERE service_id=? AND service_id<>1', [(int)post('window'),$id]);
    else { need(in_array($do, ['open','paused','closed'], true), 'Unknown action.'); q('UPDATE services SET status=? WHERE id=?', [$do,$id]); }
    log_activity($u['id'], "service_$do", (string)$id);
});
$windows = q('SELECT id,name FROM service_windows WHERE is_active=1 ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
page_start('Services', $u); ?>
<div class="panel"><h1 class="h4">Services and queues</h1><?php flash() ?>
<?php foreach (q('SELECT s.*, (SELECT MIN(window_id) FROM workflow_steps w WHERE w.service_id=s.id) AS win FROM services s ORDER BY s.id') as $r): ?>
<form method="post" class="d-flex flex-wrap align-items-center gap-2 mb-2"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><b><?= e($r['name'].' ('.$r['prefix'].'): '.$r['status']) ?></b>
<?php foreach (['open'=>'Open','paused'=>'Pause','closed'=>'Close'] as $k=>$v): ?><button class="btn btn-sm btn-outline-primary" name="do" value="<?= $k ?>"><?= $v ?></button><?php endforeach ?>
<?php if ($r['id'] != 1): ?><select class="form-select form-select-sm w-auto" name="window"><?= options($windows, $r['win']) ?></select><button class="btn btn-sm btn-outline-secondary" name="do" value="window">Set window</button><?php endif ?></form><?php endforeach ?>
<hr><form method="post" class="d-flex flex-wrap gap-2"><?= csrf() ?><input class="form-control w-auto" name="name" placeholder="Service, e.g. Registrar"><input class="form-control w-auto" name="prefix" placeholder="Prefix, e.g. REG" maxlength="5"><select class="form-select w-auto" name="window"><?= options($windows) ?></select><button class="btn btn-primary" name="do" value="add">Add service</button></form></div>
<?php page_end();
