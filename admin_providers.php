<?php
// Administration module: add, verify, edit and deactivate providers (FR7)
require __DIR__ . '/_init.php';
$admin = require_role('admin');
$db = db();
$services = $db->query('SELECT service_id, service_name FROM services ORDER BY service_name')->fetchAll();
$areas = $db->query('SELECT area_id, area_name FROM areas ORDER BY area_name')->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid = (int)($_POST['provider_id'] ?? 0);
    switch ($_POST['action'] ?? '') {
        case 'verify': case 'reject':
            $status = $_POST['action'] === 'verify' ? 'Verified' : 'Rejected';
            $db->prepare('UPDATE providers SET verification_status = ? WHERE provider_id = ?')->execute([$status, $pid]);
            $uid = $db->prepare('SELECT user_id FROM providers WHERE provider_id = ?'); $uid->execute([$pid]);
            NotificationService::notify((int)$uid->fetchColumn(), $status === 'Verified' ? 'Your profile has been verified. Clients can now find you.' : 'Your documents could not be verified. Please upload clear copies.', 'provider_profile_edit.php');
            flash('success', "Provider marked $status.");
            break;
        case 'toggle':
            $db->prepare("UPDATE users u JOIN providers p ON p.user_id = u.user_id SET u.account_status = IF(u.account_status = 'active', 'deactivated', 'active') WHERE p.provider_id = ?")->execute([$pid]);
            flash('success', 'Account status changed.');
            break;
        case 'add':
            $email = strtolower(trim($_POST['email'] ?? ''));
            $err = [];
            if (mb_strlen(trim($_POST['full_name'] ?? '')) < 3) $err[] = 'Enter the full name.';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email.';
            if (!preg_match('/^(\+254|0)[17]\d{8}$/', preg_replace('/\s+/', '', $_POST['phone'] ?? ''))) $err[] = 'Enter a valid phone number.';
            if (empty($_POST['service_id']) || empty($_POST['area_id'])) $err[] = 'Choose a service and an area.';
            $c = $db->prepare('SELECT 1 FROM users WHERE email = ?'); $c->execute([$email]);
            if ($c->fetch()) $err[] = 'An account with this email already exists.';
            if ($err) { flash('error', implode(' ', $err)); break; }
            $temp = 'Temp' . random_int(100000, 999999);
            $db->beginTransaction();
            $db->prepare("INSERT INTO users (full_name, email, phone, password_hash, role, area_id) VALUES (?,?,?,?, 'provider', ?)")
               ->execute([trim($_POST['full_name']), $email, preg_replace('/\s+/', '', $_POST['phone']), password_hash($temp, PASSWORD_DEFAULT), (int)$_POST['area_id']]);
            $uid = (int)$db->lastInsertId();
            $db->prepare('INSERT INTO providers (user_id, gender, date_of_birth, qualification_level, years_experience) VALUES (?,?,?,?,?)')
               ->execute([$uid, $_POST['gender'] ?: null, $_POST['date_of_birth'] ?: null, $_POST['qualification_level'] ?? 'None', (int)($_POST['years_experience'] ?? 0)]);
            $db->prepare('INSERT INTO provider_services (provider_id, service_id) VALUES (?, ?)')->execute([(int)$db->lastInsertId(), (int)$_POST['service_id']]);
            $db->commit();
            flash('success', "Provider added. Temporary password: $temp (ask the provider to change it).");
            break;
    }
    redirect('admin_providers.php?' . http_build_query(['q' => $_GET['q'] ?? '', 'status' => $_GET['status'] ?? '']));
}
$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$sql = "SELECT p.provider_id, u.full_name, u.email, u.account_status, p.gender, p.qualification_level, p.verification_status, p.avg_rating,
          TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE()) AS age,
          (SELECT GROUP_CONCAT(s.service_name ORDER BY s.service_name SEPARATOR ', ') FROM provider_services ps JOIN services s ON s.service_id = ps.service_id WHERE ps.provider_id = p.provider_id) AS services,
          (SELECT COUNT(*) FROM provider_documents d WHERE d.provider_id = p.provider_id) AS docs
        FROM providers p JOIN users u ON u.user_id = p.user_id WHERE 1";
$params = [];
if ($q !== '') { $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($status !== '') { $sql .= ' AND p.verification_status = ?'; $params[] = $status; }
$sql .= " ORDER BY FIELD(p.verification_status, 'Pending', 'Verified', 'Rejected'), u.full_name LIMIT 50";
$st = $db->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();
$tot = $db->query("SELECT (SELECT COUNT(*) FROM users WHERE role='client'), (SELECT COUNT(*) FROM providers), (SELECT COUNT(*) FROM providers WHERE verification_status='Pending'), (SELECT COUNT(*) FROM service_requests WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY))")->fetch(PDO::FETCH_NUM);
render_header('Service providers');
?>
<h1>Administration – Service Providers</h1>
<div class="stats">
  <div class="card"><b><?= $tot[0] ?></b><span>Registered clients</span></div><div class="card"><b><?= $tot[1] ?></b><span>Service providers</span></div>
  <div class="card"><b><?= $tot[2] ?></b><span>Pending verification</span></div><div class="card"><b><?= $tot[3] ?></b><span>Requests this week</span></div>
</div>
<form class="toolbar" method="get"><input name="q" placeholder="Search by name or email" value="<?= e($q) ?>">
  <select name="status"><option value="">All statuses</option><?php foreach (['Pending', 'Verified', 'Rejected'] as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
  <button class="btn">Filter</button></form>
<table class="list"><tr><th>Name</th><th>Service</th><th>Age</th><th>Gender</th><th>Education</th><th>Docs</th><th>Status</th><th>Actions</th></tr>
<?php foreach ($rows as $r): ?>
<tr class="<?= $r['account_status'] === 'active' ? '' : 'dim' ?>"><td><a href="provider_view.php?id=<?= $r['provider_id'] ?>"><?= e($r['full_name']) ?></a></td><td><?= e($r['services']) ?></td><td><?= e((string)$r['age']) ?></td><td><?= e($r['gender']) ?></td><td><?= e($r['qualification_level']) ?></td>
  <td><?= $r['docs'] ? '<a href="admin_document.php?provider=' . $r['provider_id'] . '">' . $r['docs'] . ' file(s)</a>' : '—' ?></td>
  <td><span class="pill <?= strtolower($r['verification_status']) ?>"><?= e($r['verification_status']) ?></span><?= $r['account_status'] === 'active' ? '' : ' <span class="pill cancelled">Deactivated</span>' ?></td>
  <td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="provider_id" value="<?= $r['provider_id'] ?>">
    <?php if ($r['verification_status'] !== 'Verified'): ?><button class="btn small primary" name="action" value="verify">Verify</button><?php endif; ?>
    <?php if ($r['verification_status'] === 'Pending'): ?><button class="btn small" name="action" value="reject">Reject</button><?php endif; ?>
    <button class="btn small" name="action" value="toggle"><?= $r['account_status'] === 'active' ? 'Deactivate' : 'Activate' ?></button></form></td></tr>
<?php endforeach; ?>
</table>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <h3>Add / update provider</h3>
  <div class="row4"><input name="full_name" placeholder="Full name"><input name="email" placeholder="Email"><input name="phone" placeholder="Phone">
    <select name="service_id"><option value="">Service</option><?php foreach ($services as $s): ?><option value="<?= $s['service_id'] ?>"><?= e($s['service_name']) ?></option><?php endforeach; ?></select>
    <select name="area_id"><option value="">Area</option><?php foreach ($areas as $a): ?><option value="<?= $a['area_id'] ?>"><?= e($a['area_name']) ?></option><?php endforeach; ?></select>
    <input type="date" name="date_of_birth" title="Date of birth"><select name="gender"><option value="">Gender</option><option>Female</option><option>Male</option></select>
    <select name="qualification_level"><?php foreach (['None', 'Certificate', 'Diploma', 'Degree'] as $ql): ?><option><?= $ql ?></option><?php endforeach; ?></select>
    <input type="number" name="years_experience" min="0" placeholder="Years of experience"></div>
  <button class="btn primary">Save provider</button></form>
<?php render_footer();
