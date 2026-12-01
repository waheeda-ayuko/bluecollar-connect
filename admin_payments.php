<?php
// Confirm Premium subscription payments (FR2, FR7)
require __DIR__ . '/_init.php';
require_role('admin');
$db = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sid = (int)$_POST['subscription_id'];
    $ok = ($_POST['action'] ?? '') === 'confirm';
    $db->prepare($ok ? "UPDATE subscriptions SET subscription_status = 'Active', start_date = CURDATE(), end_date = DATE_ADD(CURDATE(), INTERVAL 1 MONTH) WHERE subscription_id = ? AND subscription_status = 'Pending'"
                     : "UPDATE subscriptions SET subscription_status = 'Expired' WHERE subscription_id = ? AND subscription_status = 'Pending'")->execute([$sid]);
    $u = $db->prepare('SELECT c.user_id FROM subscriptions s JOIN clients c ON c.client_id = s.client_id WHERE s.subscription_id = ?');
    $u->execute([$sid]);
    NotificationService::notify((int)$u->fetchColumn(), $ok ? 'Your Premium payment was confirmed. Your plan is now active.' : 'Your M-PESA code could not be confirmed. Please check it and try again.', 'subscription.php');
    flash('success', $ok ? 'Payment confirmed and plan activated.' : 'Payment rejected.');
    redirect('admin_payments.php');
}
$rows = $db->query("SELECT s.subscription_id, s.payment_reference, s.start_date, p.plan_name, p.monthly_fee, u.full_name, u.phone
   FROM subscriptions s JOIN subscription_plans p ON p.plan_id = s.plan_id JOIN clients c ON c.client_id = s.client_id JOIN users u ON u.user_id = c.user_id
   WHERE s.subscription_status = 'Pending' ORDER BY s.subscription_id")->fetchAll();
render_header('Subscription payments');
echo '<h1>Subscription Payments Awaiting Confirmation</h1><table class="list"><tr><th>Client</th><th>Phone</th><th>Plan</th><th>Amount</th><th>M-PESA code</th><th>Submitted</th><th>Action</th></tr>';
foreach ($rows as $r) {
    echo '<tr><td>' . e($r['full_name']) . '</td><td>' . e($r['phone']) . '</td><td>' . e($r['plan_name']) . '</td><td>KSh ' . number_format((float)$r['monthly_fee']) . '</td><td><code>' . e($r['payment_reference']) . '</code></td><td>' . e($r['start_date'])
       . '</td><td><form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="subscription_id" value="' . $r['subscription_id'] . '"><button class="btn small primary" name="action" value="confirm">Confirm</button> <button class="btn small" name="action" value="reject">Reject</button></form></td></tr>';
}
if (!$rows) echo '<tr><td colspan="7" class="muted">No payments awaiting confirmation.</td></tr>';
echo '</table>';
render_footer();
