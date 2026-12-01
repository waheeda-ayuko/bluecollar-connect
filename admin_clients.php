<?php
// Administration module: manage client accounts (FR7)
require __DIR__ . '/_init.php';
require_role('admin');
$db = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db->prepare("UPDATE users SET account_status = IF(account_status = 'active', 'deactivated', 'active') WHERE user_id = ? AND role = 'client'")->execute([(int)$_POST['user_id']]);
    flash('success', 'Account status changed.');
    redirect('admin_clients.php');
}
$rows = $db->query("SELECT u.user_id, u.full_name, u.email, u.phone, u.account_status, a.area_name, u.created_at,
   (SELECT COUNT(*) FROM service_requests r JOIN clients c ON c.client_id = r.client_id WHERE c.user_id = u.user_id) AS requests
   FROM users u LEFT JOIN areas a ON a.area_id = u.area_id WHERE u.role = 'client' ORDER BY u.full_name LIMIT 100")->fetchAll();
render_header('Clients');
echo '<h1>Clients</h1><table class="list"><tr><th>Name</th><th>Email</th><th>Phone</th><th>Area</th><th>Requests</th><th>Status</th><th></th></tr>';
foreach ($rows as $r) {
    echo '<tr><td>' . e($r['full_name']) . '</td><td>' . e($r['email']) . '</td><td>' . e($r['phone']) . '</td><td>' . e($r['area_name']) . '</td><td>' . (int)$r['requests'] . '</td><td>' . e($r['account_status'])
       . '</td><td><form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="user_id" value="' . $r['user_id'] . '"><button class="btn small">' . ($r['account_status'] === 'active' ? 'Deactivate' : 'Activate') . '</button></form></td></tr>';
}
echo '</table>';
render_footer();
