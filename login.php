<?php
// User, Authentication and Subscription module: login (FR1)
require __DIR__ . '/_init.php';
$error = '';
$role = $_POST['role'] ?? 'client';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = db()->prepare('SELECT user_id, full_name, email, password_hash, role, account_status FROM users WHERE email = ?');
    $st->execute([trim($_POST['email'] ?? '')]);
    $user = $st->fetch();
    if (!$user || !password_verify($_POST['password'] ?? '', $user['password_hash'])) {
        $error = 'The email or password is incorrect.';
    } elseif ($user['role'] !== $role) {
        $error = 'This account is not registered as a ' . e($role) . '. Choose the correct role.';
    } elseif ($user['account_status'] !== 'active') {
        $error = 'This account has been deactivated. Please contact the administrator.';
    } else {
        session_regenerate_id(true);
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
        redirect('index.php');
    }
}
render_header('Log in');
?>
<div class="login">
  <div class="login-hero"><h1>Find trusted plumbers, electricians, house helps and more – all in one place.</h1>
    <p>Describe the job once and see verified, available providers ranked for you.</p></div>
  <form method="post" class="card narrow" novalidate>
    <?= csrf_field() ?>
    <h2>Log in</h2>
    <?php if ($error): ?><div class="flash error"><?= $error ?></div><?php endif; ?>
    <label>Email<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
    <label>Password<input type="password" name="password" required></label>
    <label>Log in as
      <select name="role">
        <?php foreach (['client' => 'Client', 'provider' => 'Service Provider', 'admin' => 'Administrator'] as $k => $v): ?>
          <option value="<?= $k ?>" <?= $role === $k ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select></label>
    <button class="btn primary" type="submit">Log in</button>
    <p class="muted">New here? <a href="register.php?role=client">Register as a client</a> or <a href="register.php?role=provider">as a service provider</a>.</p>
  </form>
</div>
<?php render_footer();
