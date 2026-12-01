<?php
// Configure matching weights and maximum distance (FR7, NFR5)
require __DIR__ . '/_init.php';
$admin = require_role('admin');
$db = db();
$factors = ['distance' => 'Distance', 'rating' => 'Rating', 'experience' => 'Experience', 'qualification' => 'Qualification'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vals = [];
    foreach ($factors as $k => $label) $vals[$k] = (float)($_POST[$k] ?? -1);
    $maxd = (float)($_POST['max_distance'] ?? 0);
    if (min($vals) < 0 || max($vals) > 1 || array_sum($vals) <= 0) { flash('error', 'Each weight must be between 0 and 1, and at least one must be above 0.'); redirect('admin_weights.php'); }
    if ($maxd < 1 || $maxd > 100) { flash('error', 'Maximum distance must be between 1 and 100 km.'); redirect('admin_weights.php'); }
    $sum = array_sum($vals);
    $st = $db->prepare('REPLACE INTO match_weights (factor, weight, updated_by, updated_at) VALUES (?, ?, ?, NOW())');
    foreach ($vals as $k => $v) $st->execute([$k, round($v / $sum, 2), $admin['user_id']]);
    $st->execute(['max_distance', $maxd, $admin['user_id']]);
    flash('success', abs($sum - 1) > 0.001 ? 'Weights saved. They did not add up to 1, so they were scaled proportionally.' : 'Weights saved.');
    redirect('admin_weights.php');
}
$w = (new MatchingService($db))->weights();
$upd = $db->query('SELECT MAX(updated_at) FROM match_weights')->fetchColumn();
render_header('Matching weights');
?>
<h1>Matching Weights</h1>
<form method="post" class="card narrow"><?= csrf_field() ?>
  <p class="muted">Match score = 100 × (distance × D + rating × R + experience × E + qualification × Q). Weights are scaled to add up to 1.</p>
  <?php foreach ($factors as $k => $label): ?><label><?= $label ?> weight<input type="number" step="0.05" min="0" max="1" name="<?= $k ?>" value="<?= number_format($w[$k], 2) ?>"></label><?php endforeach; ?>
  <label>Maximum distance (km)<input type="number" step="1" min="1" max="100" name="max_distance" value="<?= (int)$w['max_distance'] ?>"></label>
  <button class="btn primary">Save weights</button>
  <p class="small muted">Last changed: <?= e((string)$upd) ?></p>
</form>
<?php render_footer();
