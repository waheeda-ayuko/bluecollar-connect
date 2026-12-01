<?php
// Job Request Management module: submit a service request (FR4)
require __DIR__ . '/_init.php';
$u = require_role('client');
$db = db();
$cid = (int)$db->query('SELECT client_id FROM clients WHERE user_id = ' . (int)$u['user_id'])->fetchColumn();
$services = $db->query('SELECT service_id, service_name FROM services WHERE is_active = 1 ORDER BY service_name')->fetchAll();
$areas = $db->query('SELECT area_id, area_name FROM areas ORDER BY area_name')->fetchAll();
$subs = new SubscriptionService($db);
$remaining = $subs->requestsRemaining($cid);
$error = '';
$in = $_POST + ['service_id' => '', 'area_id' => '', 'preferred_time' => 'Morning'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!empty($_FILES['photo']['name'])) $in['photo_path'] = store_upload($_FILES['photo'], ['jpg', 'jpeg', 'png']);
        $rid = (new RequestController($db))->submitRequest($cid, $in);
        redirect('matches.php?id=' . $rid);
    } catch (InvalidArgumentException | DomainException | RuntimeException $ex) {
        $error = $ex->getMessage();
    }
}
render_header('Request a service');
?>
<h1>Request a Service</h1>
<?php if ($remaining === 0): ?>
  <div class="flash error">You need an active subscription plan with requests remaining before you can request a service. <a href="subscription.php">Choose a plan</a>.</div>
<?php else: ?>
  <p class="muted"><?= $remaining === null ? 'Premium plan: unlimited requests.' : "Requests left this period: $remaining" ?></p>
<?php endif; ?>
<?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="grid2" novalidate>
  <?= csrf_field() ?>
  <section class="card">
    <h3>1. Select service category</h3>
    <div class="chips">
      <?php foreach ($services as $s): ?>
        <label class="chip"><input type="radio" name="service_id" value="<?= $s['service_id'] ?>" <?= $in['service_id'] == $s['service_id'] ? 'checked' : '' ?>><span><?= e($s['service_name']) ?></span></label>
      <?php endforeach; ?>
    </div>
    <h3>2. Describe the job</h3>
    <textarea name="description" rows="3" placeholder="e.g. Leaking kitchen sink pipe, needs urgent repair"><?= e($in['description'] ?? '') ?></textarea>
    <h3>3. Location and time</h3>
    <div class="row3">
      <label>Area<select name="area_id"><option value="">Select area</option>
        <?php foreach ($areas as $a): ?><option value="<?= $a['area_id'] ?>" <?= $in['area_id'] == $a['area_id'] ? 'selected' : '' ?>><?= e($a['area_name']) ?></option><?php endforeach; ?></select></label>
      <label>Preferred date<input type="date" name="preferred_date" min="<?= date('Y-m-d') ?>" value="<?= e($in['preferred_date'] ?? '') ?>"></label>
      <label>Preferred time<select name="preferred_time"><?php foreach (['Morning', 'Afternoon', 'Evening'] as $t): ?><option <?= $in['preferred_time'] === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></label>
    </div>
    <label>Photo of the problem (optional, JPG or PNG up to 2 MB)<input type="file" name="photo" accept=".jpg,.jpeg,.png"></label>
  </section>
  <section class="card">
    <h3>4. Provider preferences (optional)</h3>
    <label>Minimum qualification<select name="min_qualification"><option value="">Any</option><?php foreach (['Certificate', 'Diploma', 'Degree'] as $q): ?><option <?= ($in['min_qualification'] ?? '') === $q ? 'selected' : '' ?>><?= $q ?></option><?php endforeach; ?></select></label>
    <label>Minimum experience (years)<input type="number" name="min_experience" min="0" max="40" value="<?= e($in['min_experience'] ?? '') ?>"></label>
    <div class="row2">
      <label>Gender<select name="preferred_gender"><option value="">Any</option><option <?= ($in['preferred_gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option><option <?= ($in['preferred_gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option></select></label>
      <label>Age range<span class="row2"><input type="number" name="min_age" min="18" max="80" placeholder="From" value="<?= e($in['min_age'] ?? '') ?>"><input type="number" name="max_age" min="18" max="80" placeholder="To" value="<?= e($in['max_age'] ?? '') ?>"></span></label>
    </div>
    <label>Minimum rating<select name="min_rating"><option value="">Any</option><?php foreach ([3, 3.5, 4, 4.5] as $r): ?><option value="<?= $r ?>" <?= ($in['min_rating'] ?? '') == $r ? 'selected' : '' ?>><?= $r ?> stars and above</option><?php endforeach; ?></select></label>
    <p class="muted small">Only verified providers who are available on your date are shown.</p>
  </section>
  <div><button class="btn primary" <?= $remaining === 0 ? 'disabled' : '' ?>>Find providers</button></div>
</form>
<?php render_footer();
