<?php
// Track requests, cancel, rate completed jobs (FR6)
require __DIR__ . '/_init.php';
$u = require_role('client');
$db = db();
$cid = (int)$db->query('SELECT client_id FROM clients WHERE user_id = ' . (int)$u['user_id'])->fetchColumn();
$rc = new RequestController($db);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (($_POST['action'] ?? '') === 'cancel') { $rc->cancel($cid, (int)$_POST['request_id']); flash('success', 'Request cancelled.'); }
        if (($_POST['action'] ?? '') === 'rate') { $rc->rate($cid, (int)$_POST['assignment_id'], (int)($_POST['score'] ?? 0), $_POST['comment'] ?? ''); flash('success', 'Thank you. Your rating has been saved.'); }
    } catch (InvalidArgumentException | DomainException $ex) { flash('error', $ex->getMessage()); }
    redirect('my_requests.php');
}
$filter = $_GET['status'] ?? 'All';
$st = $db->prepare('SELECT r.request_id, r.request_status, r.preferred_date, s.service_name, x.assignment_id, x.assignment_status, u.full_name AS provider, g.rating_id
    FROM service_requests r JOIN services s ON s.service_id = r.service_id
    LEFT JOIN assignments x ON x.assignment_id = (SELECT MAX(assignment_id) FROM assignments WHERE request_id = r.request_id)
    LEFT JOIN providers p ON p.provider_id = x.provider_id LEFT JOIN users u ON u.user_id = p.user_id
    LEFT JOIN ratings g ON g.assignment_id = x.assignment_id
    WHERE r.client_id = ? ORDER BY r.request_id DESC');
$st->execute([$cid]);
$rows = [];
foreach ($st as $r) {
    // Status shown to the client: the current assignment's status, or Open/Cancelled (Section 4.3.4)
    $r['shown'] = $r['request_status'] === 'Cancelled' ? 'Cancelled' : ($r['request_status'] === 'Open' ? ($r['assignment_status'] === 'Rejected' ? 'Declined – choose another' : 'Open') : $r['assignment_status']);
    if ($filter === 'All' || str_starts_with($r['shown'], $filter)) $rows[] = $r;
}
$rateId = (int)($_GET['rate'] ?? 0);
render_header('My requests');
?>
<h1>My Requests</h1>
<div class="tabs"><?php foreach (['All', 'Open', 'Pending', 'Accepted', 'Completed', 'Cancelled'] as $f): ?><a class="<?= $f === $filter ? 'on' : '' ?>" href="?status=<?= $f ?>"><?= $f ?></a><?php endforeach; ?></div>
<table class="list">
  <tr><th>#</th><th>Service</th><th>Provider</th><th>Date</th><th>Status</th><th>Action</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr><td><?= $r['request_id'] ?></td><td><?= e($r['service_name']) ?></td><td><?= e($r['provider'] ?? '—') ?></td><td><?= e($r['preferred_date']) ?></td>
    <td><span class="pill <?= strtolower(strtok($r['shown'], ' ')) ?>"><?= e($r['shown']) ?></span></td>
    <td>
      <?php if (in_array($r['shown'], ['Open', 'Pending'], true) || str_starts_with($r['shown'], 'Declined')): ?>
        <?php if ($r['request_status'] === 'Open'): ?><a class="btn small" href="matches.php?id=<?= $r['request_id'] ?>">Choose provider</a><?php endif; ?>
        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="request_id" value="<?= $r['request_id'] ?>"><button class="btn small">Cancel</button></form>
      <?php elseif ($r['shown'] === 'Completed' && !$r['rating_id']): ?>
        <a class="btn small primary" href="?rate=<?= $r['assignment_id'] ?>">Rate</a>
      <?php elseif ($r['rating_id']): ?><span class="muted small">Rated</span><?php endif; ?>
    </td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="muted">No requests yet.</td></tr><?php endif; ?>
</table>
<?php if ($rateId): ?>
<form method="post" class="card narrow">
  <?= csrf_field() ?><input type="hidden" name="action" value="rate"><input type="hidden" name="assignment_id" value="<?= $rateId ?>">
  <h3>Rate the service provider</h3>
  <div class="rate"><?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="s<?= $i ?>" name="score" value="<?= $i ?>"><label for="s<?= $i ?>" title="<?= $i ?> stars">★</label><?php endfor; ?></div>
  <label>Comment (optional)<textarea name="comment" rows="3" placeholder="Share your experience with this provider"></textarea></label>
  <button class="btn primary">Submit rating</button> <a class="btn" href="my_requests.php">Cancel</a>
</form>
<?php endif; ?>
<?php render_footer();
