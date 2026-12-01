<?php
// Reports (FR7)
require __DIR__ . '/_init.php';
require_role('admin');
$db = db();
$k = $db->query("SELECT (SELECT COUNT(*) FROM users WHERE role='client'), (SELECT COUNT(*) FROM providers WHERE verification_status='Verified'),
   (SELECT COUNT(*) FROM service_requests), (SELECT COUNT(*) FROM assignments WHERE assignment_status='Completed'),
   (SELECT ROUND(AVG(score),2) FROM ratings), (SELECT COUNT(*) FROM subscriptions WHERE subscription_status='Active')")->fetch(PDO::FETCH_NUM);
$bySvc = $db->query("SELECT s.service_name, COUNT(r.request_id) n, SUM(r.request_status='Completed') done FROM services s LEFT JOIN service_requests r ON r.service_id = s.service_id GROUP BY s.service_id ORDER BY n DESC")->fetchAll();
$byStatus = $db->query("SELECT request_status, COUNT(*) n FROM service_requests GROUP BY request_status")->fetchAll(PDO::FETCH_KEY_PAIR);
$top = $db->query("SELECT u.full_name, p.avg_rating, p.rating_count FROM providers p JOIN users u ON u.user_id = p.user_id WHERE p.rating_count >= 3 ORDER BY p.avg_rating DESC, p.rating_count DESC LIMIT 5")->fetchAll();
render_header('Reports');
?>
<h1>Reports</h1>
<div class="stats">
<?php foreach (['Clients', 'Verified providers', 'Service requests', 'Completed jobs', 'Average rating', 'Active subscriptions'] as $i => $l): ?><div class="card"><b><?= e((string)$k[$i]) ?></b><span><?= $l ?></span></div><?php endforeach; ?>
</div>
<div class="grid2">
<section class="card"><h3>Requests by service</h3><table class="list"><tr><th>Service</th><th>Requests</th><th>Completed</th></tr>
<?php foreach ($bySvc as $r): ?><tr><td><?= e($r['service_name']) ?></td><td><?= (int)$r['n'] ?></td><td><?= (int)$r['done'] ?></td></tr><?php endforeach; ?></table></section>
<section class="card"><h3>Requests by status</h3><table class="list"><?php foreach (['Open', 'Assigned', 'Completed', 'Cancelled'] as $s): ?><tr><td><?= $s ?></td><td><?= (int)($byStatus[$s] ?? 0) ?></td></tr><?php endforeach; ?></table>
<h3>Top-rated providers</h3><table class="list"><?php foreach ($top as $t): ?><tr><td><?= e($t['full_name']) ?></td><td><?= number_format((float)$t['avg_rating'], 2) ?> ★ (<?= (int)$t['rating_count'] ?>)</td></tr><?php endforeach; ?></table></section>
</div>
<?php render_footer();
