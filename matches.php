<?php
// Matching module: ranked providers with the reasons for each match (FR5); send request (FR6)
require __DIR__ . '/_init.php';
$u = require_role('client');
$db = db();
$cid = (int)$db->query('SELECT client_id FROM clients WHERE user_id = ' . (int)$u['user_id'])->fetchColumn();
$rc = new RequestController($db);
$req = $rc->getRequest((int)($_GET['id'] ?? 0), $cid);
if (!$req) { http_response_code(404); exit('Request not found.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $rc->sendRequest($cid, (int)$req['request_id'], (int)$_POST['provider_id']);
        flash('success', 'Request sent. The provider has been notified and the request is Pending.');
        redirect('my_requests.php');
    } catch (DomainException $ex) { flash('error', $ex->getMessage()); redirect('matches.php?id=' . $req['request_id']); }
}
$t0 = microtime(true);
$matches = $req['request_status'] === 'Open' ? (new MatchingService($db))->findMatches($req) : [];
$ms = (microtime(true) - $t0) * 1000;
render_header('Matched providers');
?>
<h1>Matched Providers – <?= e($req['service_name']) ?></h1>
<p class="muted">Request #<?= $req['request_id'] ?>: <?= e($req['description']) ?> · <?= e($req['area_name']) ?> · <?= e($req['preferred_date']) ?>, <?= e($req['preferred_time']) ?></p>
<?php if ($req['request_status'] !== 'Open'): ?>
  <div class="flash">This request is <?= e($req['request_status']) ?>. <a href="my_requests.php">View my requests</a>.</div>
<?php elseif (!$matches): ?>
  <div class="flash error">No verified provider is available for this date, area and preferences. Try another date or relax your preferences. <a href="request.php">New request</a></div>
<?php else: ?>
  <?php foreach (array_slice($matches, 0, 20) as $i => $m): ?>
  <div class="card match">
    <div class="avatar"><?= e(mb_substr($m['full_name'], 0, 1)) ?></div>
    <div class="grow">
      <strong><?= e($m['full_name']) ?></strong> <span class="tag"><?= e($req['service_name']) ?></span> <span class="tag ok">Available</span> <span class="tag ok">Verified</span>
      <div class="why"><?= stars((float)$m['effective_rating']) ?> <?= $m['rating_count'] >= MatchingService::MIN_RATINGS ? number_format((float)$m['avg_rating'], 1) . ' (' . $m['rating_count'] . ' ratings)' : 'New provider' ?>
        · <?= (int)$m['years_experience'] ?> yrs experience · <?= e($m['qualification_level']) ?> · <?= number_format($m['distance_km'], 1) ?> km away (<?= e($m['area_name']) ?>)</div>
    </div>
    <div class="score"><small>Match score</small><b><?= (int)round($m['score']) ?>%</b></div>
    <div class="actions">
      <a class="btn" href="provider_view.php?id=<?= $m['provider_id'] ?>&amp;r=<?= $req['request_id'] ?>">View profile</a>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="provider_id" value="<?= $m['provider_id'] ?>"><button class="btn primary">Send request</button></form>
    </div>
  </div>
  <?php endforeach; ?>
  <p class="muted small">Providers are ranked by match score (distance, rating, experience and qualification) after filtering by service, verification, availability and your preferences. <?= count($matches) ?> provider(s) matched in <?= number_format($ms, 0) ?> ms.</p>
<?php endif; ?>
<?php render_footer();
