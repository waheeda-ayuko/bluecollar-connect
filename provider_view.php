<?php
// Client view of a provider profile (Figure 4.10)
require __DIR__ . '/_init.php';
require_role('client', 'admin');
$st = db()->prepare('SELECT p.*, u.full_name, a.area_name, TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE()) AS age FROM providers p
    JOIN users u ON u.user_id = p.user_id JOIN areas a ON a.area_id = u.area_id WHERE p.provider_id = ?');
$st->execute([(int)($_GET['id'] ?? 0)]);
$p = $st->fetch();
if (!$p) { http_response_code(404); exit('Provider not found.'); }
$sv = db()->prepare('SELECT s.service_name FROM provider_services ps JOIN services s ON s.service_id = ps.service_id WHERE ps.provider_id = ?');
$sv->execute([$p['provider_id']]);
$docs = db()->prepare('SELECT document_type, COUNT(*) n FROM provider_documents WHERE provider_id = ? GROUP BY document_type');
$docs->execute([$p['provider_id']]);
$rv = db()->prepare('SELECT g.score, g.comment, g.created_at FROM ratings g JOIN assignments x ON x.assignment_id = g.assignment_id WHERE x.provider_id = ? ORDER BY g.created_at DESC LIMIT 5');
$rv->execute([$p['provider_id']]);
render_header($p['full_name']);
?>
<div class="grid2 profile">
  <div class="card center">
    <div class="avatar big"><?= e(mb_substr($p['full_name'], 0, 1)) ?></div>
    <h2><?= e($p['full_name']) ?></h2>
    <p><?= e(implode(', ', array_column($sv->fetchAll(), 'service_name'))) ?> · <?= e($p['area_name']) ?></p>
    <p><?= stars((float)$p['avg_rating']) ?> <?= number_format((float)$p['avg_rating'], 1) ?> (<?= (int)$p['rating_count'] ?> ratings)</p>
    <p><span class="tag <?= $p['availability_status'] === 'Available' ? 'ok' : '' ?>"><?= e($p['availability_status']) ?></span> <span class="tag <?= $p['verification_status'] === 'Verified' ? 'ok' : '' ?>"><?= e($p['verification_status']) ?></span></p>
    <table class="kv"><tr><th>Experience</th><td><?= (int)$p['years_experience'] ?> years</td></tr><tr><th>Qualification</th><td><?= e($p['qualification_level']) ?></td></tr>
      <tr><th>Age / Gender</th><td><?= e((string)$p['age']) ?> / <?= e($p['gender']) ?></td></tr></table>
    <?php if (!empty($_GET['r'])): ?><a class="btn" href="matches.php?id=<?= (int)$_GET['r'] ?>">Back to matches</a><?php endif; ?>
  </div>
  <div class="card">
    <h3>About</h3><p><?= nl2br(e($p['bio'] ?? '')) ?></p>
    <h3>Documents</h3><p><?php foreach ($docs as $d) echo '<span class="tag">' . e($d['document_type']) . ' × ' . (int)$d['n'] . '</span> '; ?></p>
    <h3>Recent reviews</h3>
    <?php foreach ($rv as $r): ?><p><?= stars((float)$r['score']) ?> “<?= e($r['comment'] ?? '') ?>” <span class="muted small"><?= e(substr($r['created_at'], 0, 10)) ?></span></p><?php endforeach; ?>
  </div>
</div>
<?php render_footer();
