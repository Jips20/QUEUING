<?php
// Queue engine. Every change runs inside a transaction started by run().
function run(callable $fn) { db()->beginTransaction(); $r = $fn(); db()->commit(); return $r; }
function mark(int $tx, int $user, string $status, ?string $note = null): void {
    q('UPDATE queue_transactions SET status=? WHERE id=?', [$status,$tx]);
    q('INSERT INTO queue_history (transaction_id,user_id,status,note) VALUES (?,?,?,?)', [$tx,$user,$status,$note]);
}
function add_step(int $queue, int $step, int $user): void {
    q('INSERT INTO queue_transactions (queue_id,step_id,queued_at) VALUES (?,?,NOW())', [$queue,$step]);
    mark((int)db()->lastInsertId(), $user, 'waiting');
}
function issue_ticket(string $key, int $user, bool $online = false, int $service = 1): string {
    $sv = q('SELECT * FROM services WHERE id=? FOR UPDATE', [$service])->fetch();
    need($sv && $sv['status'] === 'open', 'That queue is not open.');
    if ($service === 1 && q('SELECT COUNT(*) FROM enrollment_schedules')->fetchColumn())
        need((bool)q('SELECT id FROM enrollment_schedules WHERE ? BETWEEN opens_at AND closes_at', [date('Y-m-d H:i:s')])->fetch(), 'Enrollment is outside the scheduled dates.');
    $s = q("SELECT s.* FROM students s JOIN users u ON u.id=s.user_id WHERE u.status='active' AND (s.student_no=? OR u.email=?) FOR UPDATE", [$key,$key])->fetch();
    need((bool)$s, 'No approved student with that student number or email.');
    $today = date('Y-m-d');
    q("UPDATE queues SET status='expired' WHERE student_id=? AND status='active' AND queue_date<?", [$s['id'],$today]);
    need(!q("SELECT id FROM queues WHERE student_id=? AND status='active'", [$s['id']])->fetch(), 'This student already has an active ticket.');
    // Resume an unfinished ticket from an earlier day, otherwise start at step 1.
    $old = q("SELECT q.status, t.step_id FROM queues q JOIN queue_transactions t ON t.queue_id=q.id WHERE q.student_id=? AND q.service_id=? ORDER BY t.id DESC LIMIT 1", [$s['id'],$service])->fetch();
    $step = $old && in_array($old['status'], ['expired','cancelled'], true) ? $old['step_id']
          : q('SELECT id FROM workflow_steps WHERE service_id=? AND student_type=? AND window_id IS NOT NULL ORDER BY step_no LIMIT 1', [$service,$s['student_type']])->fetchColumn();
    need((bool)$step, 'No workflow is set up for this student type.');
    q('INSERT INTO queue_counters (service_id,queue_date,last_number) VALUES (?,?,1) ON DUPLICATE KEY UPDATE last_number=last_number+1', [$service,$today]);
    $no = (int)q('SELECT last_number FROM queue_counters WHERE service_id=? AND queue_date=?', [$service,$today])->fetchColumn();
    $prio = q("SELECT id FROM priority_requests WHERE student_id=? AND status='approved'", [$s['id']])->fetch() ? 1 : 0;
    q('INSERT INTO queues (student_id,service_id,queue_date,number,is_priority,checked_in_at) VALUES (?,?,?,?,?,?)', [$s['id'],$service,$today,$no,$prio,$online ? null : date('Y-m-d H:i:s')]);
    add_step((int)db()->lastInsertId(), (int)$step, $user);
    return sprintf('Ticket %s-%03d issued.', $sv['prefix'], $no);
}
// Priority alternates: one priority student, then up to N regular (priority_ratio).
function next_waiting(int $window): ?int {
    $n = max(1, (int)q("SELECT value FROM system_settings WHERE name='priority_ratio'")->fetchColumn());
    $recent = q("SELECT q.is_priority FROM queue_transactions t JOIN queues q ON q.id=t.queue_id WHERE t.window_id=? AND q.queue_date=? ORDER BY t.called_at DESC, t.id DESC LIMIT $n", [$window,date('Y-m-d')])->fetchAll(PDO::FETCH_COLUMN);
    $want = in_array(1, $recent) ? 0 : 1;
    $id = q("SELECT t.id FROM queue_transactions t JOIN queues q ON q.id=t.queue_id JOIN workflow_steps w ON w.id=t.step_id WHERE w.window_id=? AND t.status='waiting' AND q.status='active' AND q.checked_in_at IS NOT NULL AND q.queue_date=? ORDER BY q.is_priority=? DESC, t.queued_at, q.number LIMIT 1", [$window,date('Y-m-d'),$want])->fetchColumn();
    return $id ? (int)$id : null;
}
function act(string $do, int $tx, int $window, array $staff, int $user, int $target = 0): void {
    // Locking the window stops two employees from calling the same student.
    q('SELECT id FROM service_windows WHERE id=? FOR UPDATE', [$window]);
    if ($do === 'next') { $tx = next_waiting($window); need((bool)$tx, 'No one is waiting.'); $do = 'call'; }
    $t = q('SELECT t.*, w.window_id AS line, w.step_no, w.student_type, q.checked_in_at, q.service_id FROM queue_transactions t JOIN workflow_steps w ON w.id=t.step_id JOIN queues q ON q.id=t.queue_id WHERE t.id=? AND q.status=\'active\' FOR UPDATE', [$tx])->fetch();
    need($t && (int)$t['line'] === $window, 'That ticket is not in your window.');
    $rules = [ // action => [allowed current statuses, new status]
        'call'=>[['waiting','ready','on_hold','skipped','returned'],'called'], 'recall'=>[['called'],'called'],
        'serve'=>[['called'],'serving'], 'processing'=>[['called','serving'],'processing'], 'ready'=>[['processing'],'ready'],
        'complete'=>[['called','serving'],'completed'], 'transfer'=>[['called','serving'],'completed'], 'skip'=>[['called'],'skipped'],
        'hold'=>[['called','serving'],'on_hold'], 'return'=>[['called','serving'],'returned'], 'cancel'=>[['skipped','on_hold','returned'],'cancelled']];
    need(isset($rules[$do]) && in_array($t['status'], $rules[$do][0], true), 'That ticket already changed. Check the list.');
    if (in_array($t['status'], ['called','serving'], true)) need((int)$t['staff_id'] === (int)$staff['id'], 'Another employee is handling this student.');
    if ($do === 'call') {
        need((bool)$t['checked_in_at'], 'This student has not checked in yet.');
        need(!q("SELECT t.id FROM queue_transactions t JOIN queues q ON q.id=t.queue_id WHERE t.staff_id=? AND t.status IN ('called','serving') AND q.status='active' AND q.queue_date=?", [$staff['id'],date('Y-m-d')])->fetch(), 'Finish your current student first.');
        q('UPDATE queue_transactions SET staff_id=?, window_id=?, called_at=NOW() WHERE id=?', [$staff['id'],$window,$tx]);
    }
    if ($do === 'recall') q('UPDATE queue_transactions SET called_at=NOW() WHERE id=?', [$tx]);
    if ($do === 'serve') q('UPDATE queue_transactions SET started_at=NOW() WHERE id=?', [$tx]);
    if ($do === 'transfer') {
        need((bool)q('SELECT id FROM workflow_steps WHERE id=? AND student_type=? AND service_id=? AND window_id IS NOT NULL', [$target,$t['student_type'],$t['service_id']])->fetch(), 'Choose a step to transfer to.');
    }
    mark($tx, $user, $rules[$do][1], $do === 'transfer' ? 'transferred' : null);
    if ($do === 'cancel') q("UPDATE queues SET status='cancelled' WHERE id=?", [$t['queue_id']]);
    if ($do === 'complete' || $do === 'transfer') {
        q('UPDATE queue_transactions SET finished_at=NOW() WHERE id=?', [$tx]);
        $next = $do === 'transfer' ? $target : q('SELECT id FROM workflow_steps WHERE service_id=? AND student_type=? AND step_no>? AND window_id IS NOT NULL ORDER BY step_no LIMIT 1', [$t['service_id'],$t['student_type'],$t['step_no']])->fetchColumn();
        if ($next) add_step((int)$t['queue_id'], (int)$next, $user);
        else q("UPDATE queues SET status='completed' WHERE id=?", [$t['queue_id']]);
    }
}
// A new 6-digit code each day, shown only at school so students prove they have arrived.
function checkin_code(): string {
    $name = 'code_'.date('Y-m-d');
    q('INSERT IGNORE INTO system_settings (name,value) VALUES (?,?)', [$name, (string)random_int(100000, 999999)]);
    return q('SELECT value FROM system_settings WHERE name=?', [$name])->fetchColumn();
}
