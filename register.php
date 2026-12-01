<?php
// Registration for clients and service providers (FR1). Administrators are created by an administrator.
require __DIR__ . '/_init.php';
$role = ($_GET['role'] ?? $_POST['role'] ?? 'client') === 'provider' ? 'provider' : 'client';
$areas = db()->query('SELECT area_id, area_name FROM areas ORDER BY area_name')->fetchAll();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = preg_replace('/\s+/', '', $_POST['phone'] ?? '');
    $pw = $_POST['password'] ?? '';
    if (mb_strlen($name) < 3) $errors[] = 'Enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (!preg_match('/^(\+254|0)[17]\d{8}$/', $phone)) $errors[] = 'Enter a Kenyan phone number such as 0712345678.';
    if (strlen($pw) < 8 || !preg_match('/\d/', $pw) || !preg_match('/[A-Za-z]/', $pw)) $errors[] = 'Use a password of at least 8 characters with letters and numbers.';
    if ($pw !== ($_POST['password2'] ?? '')) $errors[] = 'The two passwords do not match.';
    if (empty($_POST['area_id'])) $errors[] = 'Choose your area.';
    if (empty($_POST['consent'])) $errors[] = 'You must agree to the data protection notice to register.';
    if (!$errors) {
        $chk = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $chk->execute([$email]);
        if ($chk->fetch()) $errors[] = 'An account with this email already exists.';
    }
    if (!$errors) {
        $db = db();
        $db->beginTransaction();
        $db->prepare('INSERT INTO users (full_name, email, phone, password_hash, role, area_id) VALUES (?,?,?,?,?,?)')
           ->execute([$name, $email, $phone, password_hash($pw, PASSWORD_DEFAULT), $role, (int)$_POST['area_id']]);
        $uid = (int)$db->lastInsertId();
        $db->prepare($role === 'client' ? 'INSERT INTO clients (user_id) VALUES (?)' : 'INSERT INTO providers (user_id) VALUES (?)')->execute([$uid]);
        $db->commit();
        flash('success', 'Registration successful. Please log in.' . ($role === 'provider' ? ' Then complete your profile and upload your documents for verification.' : ''));
        redirect('login.php');
    }
}
render_header('Register');
?>
<form method="post" class="card narrow" novalidate>
  <?= csrf_field() ?><input type="hidden" name="role" value="<?= $role ?>">
  <h2>Register as a <?= $role === 'client' ? 'client' : 'service provider' ?></h2>
  <?php if ($errors): ?><div class="flash error"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
  <label>Full name<input name="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>"></label>
  <label>Email<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
  <label>Phone<input name="phone" required placeholder="0712345678" value="<?= e($_POST['phone'] ?? '') ?>"></label>
  <label>Area<select name="area_id" required><option value="">Select your estate or area</option>
    <?php foreach ($areas as $a): ?><option value="<?= $a['area_id'] ?>" <?= (($_POST['area_id'] ?? '') == $a['area_id']) ? 'selected' : '' ?>><?= e($a['area_name']) ?></option><?php endforeach; ?></select></label>
  <label>Password<input type="password" name="password" required minlength="8"></label>
  <label>Confirm password<input type="password" name="password2" required></label>
  <label class="check"><input type="checkbox" name="consent" value="1"> I agree that my details are stored and used only to match clients and providers, in line with the Data Protection Act, 2019.</label>
  <button class="btn primary">Register</button>
  <p class="muted">Already registered? <a href="login.php">Log in</a></p>
</form>
<?php render_footer();
