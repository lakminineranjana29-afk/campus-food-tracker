<?php require_once __DIR__ . '/../config/layout.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? ''));
    $role = in_array($_POST['role'] ?? '', ['student', 'staff']) ? $_POST['role'] : 'student';
    $pw = $_POST['password'] ?? '';
    $exists = db()->prepare('SELECT 1 FROM users WHERE email=?'); $exists->execute([$email]);
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Enter your name and a valid email.';
    elseif (strlen($pw) < 8) $err = 'Password must be at least 8 characters.';
    elseif ($exists->fetch()) $err = 'That email is already registered.';
    else {
        db()->prepare('INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,?)')->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT), $role]);
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)db()->lastInsertId(), 'name' => $name, 'role' => $role];
        header('Location: index.php'); exit;
    }
}
page_head('Create account', 'register'); ?>
<div class="card narrow">
  <h2>Create your campus account</h2>
  <?php if ($err): ?><p class="alert"><?= e($err) ?></p><?php endif; ?>
  <form method="post">
    <label>Full name<input name="name" required value="<?= e($_POST['name'] ?? '') ?>"></label>
    <label>Campus email<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
    <label>Password (8+ characters)<input type="password" name="password" required minlength="8"></label>
    <label>I am a<select name="role"><option value="student">Student</option><option value="staff">Staff member</option></select></label>
    <button class="btn block">Create account</button>
  </form>
  <p class="muted center">Vendor accounts are created by the campus admin.</p>
</div>

<?php page_foot(); ?>
