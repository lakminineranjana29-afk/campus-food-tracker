<?php require_once __DIR__ . '/../config/layout.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $s = db()->prepare('SELECT * FROM users WHERE email=?');
    $s->execute([strtolower(trim($_POST['email'] ?? ''))]);
    $u = $s->fetch();
    $mode = $_POST['mode'] ?? 'student';
    $isStaff = $u && in_array($u['role'], ['vendor', 'admin']);
    if (!$u || !password_verify($_POST['password'] ?? '', $u['password_hash'])) $err = 'Incorrect email or password.';
    elseif (($mode === 'vendor') !== $isStaff) $err = $mode === 'vendor' ? 'This is not a vendor/admin account.' : 'Please use the Vendor / Admin tab.';
    else {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'role' => $u['role']];
        header('Location: ' . ($isStaff ? 'dashboard.php' : 'index.php')); exit;
    }
}
page_head('Sign in', 'login'); ?>
<div class="card narrow">
  <h2>Welcome back</h2>
  <?php if ($err): ?><p class="alert"><?= e($err) ?></p><?php endif; ?>
  <form method="post">
    <div class="tabs">
      <label><input type="radio" name="mode" value="student" checked><span>Student / Staff</span></label>
      <label><input type="radio" name="mode" value="vendor"><span>Vendor / Admin</span></label>
    </div>
    <label>Campus email<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
    <label>Password<input type="password" name="password" required></label>
    <button class="btn block">Sign in</button>
  </form>
  <p class="muted center">New here? <a href="register.php">Create an account</a></p>
</div>

<?php page_foot(); ?>
