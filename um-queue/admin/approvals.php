<?php
require '../includes/bootstrap.php'; require '../includes/layout.php';
$u = require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $status = ['approve'=>'active','reject'=>'rejected'][post('do')] ?? null;
    if ($status) {
        $n = q("UPDATE users SET status=? WHERE id=? AND role='student' AND status='pending'", [$status,(int)post('id')])->rowCount();
        if ($n) log_activity($u['id'], "student_$status", 'user '.(int)post('id'));
    }
    go('approvals.php');
}
$rows = q("SELECT u.id,u.full_name,u.email,s.student_no,s.student_type,s.course FROM users u JOIN students s ON s.user_id=u.id WHERE u.status='pending' ORDER BY u.id LIMIT 50")->fetchAll();
page_start('Approvals', $u); ?>
<div class="panel"><h1 class="h4">Students waiting for approval</h1>
<p>Check each one against school records. Shows the oldest 50.</p>
<?php if (!$rows): ?><p>No pending registrations.</p><?php else: ?>
<div class="table-responsive"><table class="table align-middle"><tr><th>Name</th><th>Type</th><th>Student no.</th><th>Course</th><th>Email</th><th>Action</th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['full_name']) ?></td><td><?= e($r['student_type']) ?></td><td><?= e($r['student_no'] ?? 'None') ?></td><td><?= e($r['course']) ?></td><td><?= e($r['email']) ?></td>
<td class="text-nowrap"><form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<button class="btn btn-sm btn-success" name="do" value="approve">Approve</button> <button class="btn btn-sm btn-outline-danger" name="do" value="reject">Reject</button></form></td></tr><?php endforeach ?>
</table></div><?php endif ?></div>
<?php page_end();
