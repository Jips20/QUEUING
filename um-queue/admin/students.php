<?php
require '../includes/bootstrap.php'; require '../includes/layout.php';
$u = require_role('admin');
$types = ['old'=>'Old','new'=>'New','transferee'=>'Transferee'];
handle(function () use ($u, $types) {
    if (post('do') === 'add') {
        need(isset($types[post('type')]) && post('course') !== '', 'Choose a type and enter a course.');
        need(post('type') !== 'old' || post('student_no') !== '', 'Old students need a student number.');
        db()->beginTransaction();
        q('INSERT INTO students (user_id,student_no,student_type,course) VALUES (?,?,?,?)', [new_user('student'), post('student_no') ?: null, post('type'), post('course')]);
        db()->commit();
    } else account_action('student');
    log_activity($u['id'], 'student_'.post('do'), post('id'));
});
$find = is_string($_GET['find'] ?? null) ? $_GET['find'] : ''; $page = max(1, (int)($_GET['page'] ?? 1));
$like = '%'.addcslashes($find, '%_\\').'%';
$rows = q('SELECT u.id,u.full_name,u.email,u.status,s.student_no,s.student_type,s.course FROM users u JOIN students s ON s.user_id=u.id WHERE u.full_name LIKE ? OR u.email LIKE ? OR s.student_no LIKE ? ORDER BY u.full_name, u.id LIMIT 21 OFFSET '.(($page-1)*20), [$like,$like,$like])->fetchAll();
page_start('Students', $u); ?>
<div class="panel"><h1 class="h4">Student accounts</h1><?php flash() ?>
<form method="post" class="row g-2 mb-3"><?= csrf() ?>
<?php foreach (['full_name'=>'Full name','email'=>'Email','password'=>'Temporary password','student_no'=>'Student number','course'=>'Course'] as $k=>$v): ?>
<div class="col-md-4"><input class="form-control" name="<?= $k ?>" type="<?= $k==='password'?'password':'text' ?>" placeholder="<?= $v ?>"></div><?php endforeach ?>
<div class="col-md-2"><select class="form-select" name="type"><?= options($types) ?></select></div>
<div class="col-md-2"><button class="btn btn-primary" name="do" value="add">Add student</button></div></form>
<form class="d-flex gap-2 mb-2"><input class="form-control" name="find" value="<?= e($find) ?>" placeholder="Search name, email or student number"><button class="btn btn-outline-primary">Search</button></form>
<div class="table-responsive"><table class="table"><tr><th>Name</th><th>Details</th><th>Status</th><th>Account</th></tr>
<?php foreach (array_slice($rows, 0, 20) as $r): ?><tr><td><?= e($r['full_name']) ?><br><small><?= e($r['email']) ?></small></td>
<td><?= e($types[$r['student_type']].', '.$r['course']) ?><br><small><?= e($r['student_no'] ?? 'No student number') ?></small></td>
<td><?= e($r['status']) ?></td><td><?= account_buttons($r) ?></td></tr><?php endforeach ?></table></div>
<?php if ($page > 1): ?><a class="me-3" href="?<?= e(http_build_query(['find'=>$find,'page'=>$page-1])) ?>">Previous</a><?php endif ?>
<?php if (count($rows) > 20): ?><a href="?<?= e(http_build_query(['find'=>$find,'page'=>$page+1])) ?>">Next</a><?php endif ?></div>
<?php page_end();
