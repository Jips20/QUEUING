<?php
require 'includes/bootstrap.php'; require 'includes/layout.php';
$u = require_role('student');
$sid = q('SELECT id FROM students WHERE user_id=?', [$u['id']])->fetchColumn();
$cats = ['pwd'=>'Person with disability','pregnant'=>'Pregnant','senior'=>'Senior citizen','other'=>'Other approved category'];
handle(function () use ($sid, $cats) {
    need(isset($cats[post('category')]), 'Choose a category.');
    need(!q("SELECT id FROM priority_requests WHERE student_id=? AND status<>'rejected'", [$sid])->fetch(), 'You already have a request.');
    q('INSERT INTO priority_requests (student_id,category) VALUES (?,?)', [$sid,post('category')]);
    return 'Request sent. Bring your proof to the office.';
});
$last = q('SELECT status FROM priority_requests WHERE student_id=? ORDER BY id DESC LIMIT 1', [$sid])->fetchColumn();
page_start('Priority lane', $u); ?>
<div class="ticket"><h1 class="h4">Priority lane</h1><?php flash() ?>
<p>Priority starts only after an admin checks your proof. Your request: <b><?= e($last ?: 'none') ?></b>.</p>
<form method="post" class="d-grid gap-2"><?= csrf() ?><select class="form-select" name="category"><?= options($cats) ?></select><button class="btn btn-primary">Request priority</button><a href="dashboard.php">Back</a></form></div>
<?php page_end();
