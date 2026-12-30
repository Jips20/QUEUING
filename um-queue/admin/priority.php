<?php
require '../includes/bootstrap.php'; require '../includes/layout.php';
$u = require_role('admin');
handle(function () use ($u) {
    $status = ['approve'=>'approved','reject'=>'rejected'][post('do')] ?? null; need((bool)$status, 'Unknown action.');
    $id = (int)post('id');
    q('UPDATE priority_requests SET status=?, reviewed_by=? WHERE id=?', [$status,$u['id'],$id]);
    // Apply to the student's ticket that is open now.
    q("UPDATE queues q JOIN priority_requests p ON p.student_id=q.student_id SET q.is_priority=? WHERE p.id=? AND q.status='active'", [$status === 'approved' ? 1 : 0, $id]);
    log_activity($u['id'], "priority_$status", (string)$id);
});
page_start('Priority', $u); ?>
<div class="panel"><h1 class="h4">Priority requests</h1><p>Approve only after checking proof in person.</p><?php flash() ?>
<table class="table"><?php foreach (q("SELECT p.id,p.category,p.status,u.full_name,s.student_no FROM priority_requests p JOIN students s ON s.id=p.student_id JOIN users u ON u.id=s.user_id WHERE p.status<>'rejected' ORDER BY p.status='approved', p.id") as $r): ?>
<tr><td><?= e($r['full_name'].' '.($r['student_no'] ?? '')) ?></td><td><?= e($r['category'].', '.$r['status']) ?></td><td><form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<?php if ($r['status']==='pending'): ?><button class="btn btn-sm btn-success" name="do" value="approve">Approve</button> <?php endif ?><button class="btn btn-sm btn-outline-danger" name="do" value="reject"><?= $r['status']==='pending'?'Reject':'Remove priority' ?></button></form></td></tr><?php endforeach ?></table></div>
<?php page_end();
