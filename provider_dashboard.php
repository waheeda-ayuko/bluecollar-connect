<?php
// Provider dashboard: availability, respond to requests, complete jobs (FR3, FR6)
require __DIR__ . '/_init.php';
$u = require_role('provider');
$db = db();
$st = $db->prepare('SELECT * FROM providers WHERE user_id = ?');
$st->execute([$u['user_id']]);
$p = $st->fetch();
$pid = (int)$p['provider_id'];
$rc = new RequestController($db);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        switch ($_POST['action'] ?? '') {
            case 'availability':
                $new = $p['availability_status'] === 'Available' ? 'Unavailable' : 'Available';
                $db->prepare('UPDATE providers SET availability_status = ? WHERE provider_id = ?')->execute([$new, $pid]);
                flash('success', "You are now $new for new requests.");
                break;
            case 'accept': $rc->respond($pid, (int)$_POST['assignment_id'], true); flash('success', 'Request accepted. The client has been notified.'); break;
            case 'reject': $rc->respond($pid, (int)$_POST['assignment_id'], false); flash('success', 'Request declined. The client has been notified.'); break;
            case 'complete': $rc->complete($pid, (int)$_POST['assignment_id']); flash('success', 'Job marked as completed.'); break;
        }
    } catch (DomainException $ex) { flash('error', $ex->getMessage()); }
    redirect('provider_dashboard.php');
}
$jobs = $db->prepare('SELECT x.assignment_id, x.assignment_status, x.match_score, r.request_id, r.description, r.preferred_date, r.preferred_time, s.service_name, a.area_name, u.full_name AS client
    FROM assignments x JOIN service_requests r ON r.request_id = x.request_id JOIN services s ON s.service_id = r.service_id
    JOIN areas a ON a.area_id = r.area_id JOIN clients c ON c.client_id = r.client_id JOIN users u ON u.user_id = c.user_id
    WHERE x.provider_id = ? ORDER BY r.preferred_date');
$jobs->execute([$pid]);
$all = $jobs->fetchAll();
$by = fn($s) => array_values(array_filter($all, fn($j) => $j['assignment_status'] === $s));
render_header('Provider dashboard');
?>
<h1>Provider Dashboard</h1>
<?php if ($p['verification_status'] !== 'Verified'): ?><div class="flash">Your profile is <b><?= e($p['verification_status']) ?></b>. Clients will see you once an administrator verifies your documents. <a href="provider_profile_edit.php">Complete your profile</a>.</div><?php endif; ?>
<div class="stats">
  <div class="card"><b><?= count($by('Pending')) ?></b><span>New job requests</span></div>
  <div class="card"><b><?= count($by('Accepted')) ?></b><span>Jobs in progress</span></div>
  <div class="card"><b><?= count($by('Completed')) ?></b><span>Jobs completed</span></div>
  <div class="card"><b><?= number_format((float)$p['avg_rating'], 1) ?> ★</b><span>Average rating (<?= (int)$p['rating_count'] ?>)</span></div>
  <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="availability"><span>Availability</span>
    <button class="toggle <?= $p['availability_status'] === 'Available' ? 'on' : '' ?>"><?= e($p['availability_status']) ?></button></form>
</div>
<h3>New job requests</h3>
<table class="list"><tr><th>#</th><th>Client</th><th>Service / description</th><th>Area</th><th>Date and time</th><th>Action</th></tr>
<?php foreach ($by('Pending') as $j): ?>
  <tr><td><?= $j['request_id'] ?></td><td><?= e($j['client']) ?></td><td><?= e($j['service_name']) ?> – <?= e($j['description']) ?></td><td><?= e($j['area_name']) ?></td><td><?= e($j['preferred_date']) ?>, <?= e($j['preferred_time']) ?></td>
  <td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="assignment_id" value="<?= $j['assignment_id'] ?>"><button class="btn small primary" name="action" value="accept">Accept</button> <button class="btn small" name="action" value="reject">Reject</button></form></td></tr>
<?php endforeach; if (!$by('Pending')): ?><tr><td colspan="6" class="muted">No new requests.</td></tr><?php endif; ?>
</table>
<h3>Jobs in progress</h3>
<table class="list"><tr><th>#</th><th>Client</th><th>Service</th><th>Date</th><th>Action</th></tr>
<?php foreach ($by('Accepted') as $j): ?>
  <tr><td><?= $j['request_id'] ?></td><td><?= e($j['client']) ?></td><td><?= e($j['service_name']) ?> – <?= e($j['description']) ?></td><td><?= e($j['preferred_date']) ?></td>
  <td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="assignment_id" value="<?= $j['assignment_id'] ?>"><button class="btn small primary" name="action" value="complete">Mark as completed</button></form></td></tr>
<?php endforeach; if (!$by('Accepted')): ?><tr><td colspan="5" class="muted">No jobs in progress.</td></tr><?php endif; ?>
</table>
<?php render_footer();
