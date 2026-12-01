<?php
// Subscription plans (FR2)
require __DIR__ . '/_init.php';
$u = require_role('client');
$db = db();
$cid = (int)$db->query('SELECT client_id FROM clients WHERE user_id = ' . (int)$u['user_id'])->fetchColumn();
$subs = new SubscriptionService($db);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $code = strtoupper(trim($_POST['mpesa'] ?? ''));
        $status = $subs->choose($cid, (int)$_POST['plan_id'], $code ?: null);
        flash('success', $status === 'Active' ? 'Your plan is now active.' : 'Payment code received. Your plan will be active once an administrator confirms the payment.');
    } catch (InvalidArgumentException $ex) { flash('error', $ex->getMessage()); }
    redirect('subscription.php');
}
$current = $subs->current($cid);
$remaining = $subs->requestsRemaining($cid);
$pending = $db->prepare("SELECT COUNT(*) FROM subscriptions WHERE client_id = ? AND subscription_status = 'Pending'");
$pending->execute([$cid]);
$plans = $db->query('SELECT * FROM subscription_plans ORDER BY monthly_fee')->fetchAll();
render_header('Subscription');
?>
<h1>Subscription</h1>
<div class="card"><?php if ($current): ?>
  Current plan: <b><?= e($current['plan_name']) ?></b>, valid until <?= e($current['end_date']) ?>. <?= $remaining === null ? 'Unlimited requests.' : "Requests left: $remaining." ?>
<?php else: ?>You have no active plan.<?php endif; ?>
<?php if ($pending->fetchColumn()): ?><br><span class="pill pending">Premium payment awaiting confirmation</span><?php endif; ?></div>
<div class="grid2">
<?php foreach ($plans as $p): ?>
  <form method="post" class="card">
    <?= csrf_field() ?><input type="hidden" name="plan_id" value="<?= $p['plan_id'] ?>">
    <h3><?= e($p['plan_name']) ?></h3>
    <p class="price"><?= (float)$p['monthly_fee'] == 0 ? 'Free' : 'KSh ' . number_format((float)$p['monthly_fee']) . ' / month' ?></p>
    <p><?= $p['request_limit'] === null ? 'Unlimited service requests' : (int)$p['request_limit'] . ' service requests per month' ?></p>
    <?php if ((float)$p['monthly_fee'] > 0): ?>
      <p class="small muted">Pay KSh <?= number_format((float)$p['monthly_fee']) ?> by M-PESA, then enter the transaction code.</p>
      <label>M-PESA transaction code<input name="mpesa" maxlength="10" placeholder="e.g. QHT4K8M2PL"></label>
    <?php endif; ?>
    <button class="btn primary">Choose <?= e($p['plan_name']) ?></button>
  </form>
<?php endforeach; ?>
</div>
<?php render_footer();
