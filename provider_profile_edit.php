<?php
// Provider Profile and Availability module: profile, services, documents (FR3)
require __DIR__ . '/_init.php';
$u = require_role('provider');
$db = db();
$st = $db->prepare('SELECT * FROM providers WHERE user_id = ?');
$st->execute([$u['user_id']]);
$p = $st->fetch();
$pid = (int)$p['provider_id'];
$services = $db->query('SELECT service_id, service_name FROM services WHERE is_active = 1 ORDER BY service_name')->fetchAll();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sel = array_map('intval', $_POST['services'] ?? []);
    $years = $_POST['years_experience'] ?? '';
    $dob = $_POST['date_of_birth'] ?? '';
    if (!$sel) $errors[] = 'Choose at least one service you offer.';
    if (!ctype_digit((string)$years) || (int)$years > 50) $errors[] = 'Enter your years of experience as a whole number.';
    $age = $dob ? (new DateTime($dob))->diff(new DateTime())->y : 0;
    if (!$dob || $age < 18) $errors[] = 'Enter a valid date of birth (you must be at least 18).';
    if (!in_array($_POST['qualification_level'] ?? '', ['None', 'Certificate', 'Diploma', 'Degree'], true)) $errors[] = 'Choose your qualification level.';
    $newDocs = [];
    try {
        foreach (['cv' => 'CV', 'certificate' => 'Certificate'] as $field => $type) {
            if (!empty($_FILES[$field]['name'])) $newDocs[] = [$type, store_upload($_FILES[$field], ['pdf', 'jpg', 'jpeg', 'png'])];
        }
    } catch (RuntimeException $ex) { $errors[] = $ex->getMessage(); }
    if (!$errors) {
        $db->beginTransaction();
        $db->prepare('UPDATE providers SET date_of_birth = ?, gender = ?, qualification_level = ?, years_experience = ?, bio = ? WHERE provider_id = ?')
           ->execute([$dob, $_POST['gender'] ?: null, $_POST['qualification_level'], (int)$years, trim($_POST['bio'] ?? ''), $pid]);
        $db->prepare('DELETE FROM provider_services WHERE provider_id = ?')->execute([$pid]);
        $ins = $db->prepare('INSERT INTO provider_services (provider_id, service_id) VALUES (?, ?)');
        foreach ($sel as $sid) $ins->execute([$pid, $sid]);
        $doc = $db->prepare('INSERT INTO provider_documents (provider_id, document_type, file_path) VALUES (?, ?, ?)');
        foreach ($newDocs as [$type, $path]) $doc->execute([$pid, $type, $path]);
        $db->commit();
        flash('success', 'Profile saved.' . ($newDocs ? ' Your documents were uploaded for verification.' : ''));
        redirect('provider_profile_edit.php');
    }
}
$mine = $db->prepare('SELECT service_id FROM provider_services WHERE provider_id = ?');
$mine->execute([$pid]);
$mine = array_column($mine->fetchAll(), 'service_id');
$docs = $db->prepare('SELECT document_type, uploaded_at FROM provider_documents WHERE provider_id = ? ORDER BY uploaded_at DESC');
$docs->execute([$pid]);
$v = $_POST ?: $p;
render_header('My profile');
?>
<h1>My Profile</h1>
<p>Verification status: <span class="pill <?= strtolower($p['verification_status']) ?>"><?= e($p['verification_status']) ?></span></p>
<?php if ($errors): ?><div class="flash error"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="grid2" novalidate>
  <?= csrf_field() ?>
  <section class="card">
    <h3>Services I offer</h3>
    <div class="chips"><?php foreach ($services as $s): ?><label class="chip"><input type="checkbox" name="services[]" value="<?= $s['service_id'] ?>" <?= in_array($s['service_id'], $_POST['services'] ?? $mine) ? 'checked' : '' ?>><span><?= e($s['service_name']) ?></span></label><?php endforeach; ?></div>
    <div class="row2">
      <label>Qualification<select name="qualification_level"><?php foreach (['None', 'Certificate', 'Diploma', 'Degree'] as $q): ?><option <?= ($v['qualification_level'] ?? '') === $q ? 'selected' : '' ?>><?= $q ?></option><?php endforeach; ?></select></label>
      <label>Years of experience<input type="number" name="years_experience" min="0" max="50" value="<?= e((string)($v['years_experience'] ?? '')) ?>"></label>
    </div>
    <div class="row2">
      <label>Date of birth<input type="date" name="date_of_birth" value="<?= e($v['date_of_birth'] ?? '') ?>"></label>
      <label>Gender (optional)<select name="gender"><option value="">Prefer not to say</option><?php foreach (['Female', 'Male'] as $g): ?><option <?= ($v['gender'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option><?php endforeach; ?></select></label>
    </div>
    <label>About me<textarea name="bio" rows="3"><?= e($v['bio'] ?? '') ?></textarea></label>
  </section>
  <section class="card">
    <h3>Documents for verification</h3>
    <label>CV (PDF, JPG or PNG, up to 2 MB)<input type="file" name="cv" accept=".pdf,.jpg,.jpeg,.png"></label>
    <label>Certificate (PDF, JPG or PNG, up to 2 MB)<input type="file" name="certificate" accept=".pdf,.jpg,.jpeg,.png"></label>
    <ul><?php foreach ($docs as $d): ?><li><?= e($d['document_type']) ?> uploaded <?= e(substr($d['uploaded_at'], 0, 10)) ?></li><?php endforeach; ?></ul>
  </section>
  <div><button class="btn primary">Save profile</button></div>
</form>
<?php render_footer();
