<?php
require '../includes/bootstrap.php'; require '../includes/layout.php';
$u = require_role('admin');
handle(function () use ($u) {
    $n = (int)post('ratio'); need($n >= 1 && $n <= 10, 'Choose 1 to 10.');
    q("UPDATE system_settings SET value=? WHERE name='priority_ratio'", [(string)$n]); log_activity($u['id'], 'settings_saved', "ratio $n");
});
page_start('Settings', $u); ?>
<div class="ticket"><h1 class="h4">Settings</h1><?php flash() ?><form method="post" class="d-grid gap-2"><?= csrf() ?>
<label>Regular students served after each priority student <input class="form-control" type="number" name="ratio" min="1" max="10" value="<?= e(q("SELECT value FROM system_settings WHERE name='priority_ratio'")->fetchColumn()) ?>"></label><button class="btn btn-primary">Save</button></form></div>
<?php page_end();
