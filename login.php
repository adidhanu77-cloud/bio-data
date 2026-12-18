<?php
require_once __DIR__ . '/includes/functions.php';
guest_only();
$error = ''; $email = '';
if (!empty($_GET['out'])) flash('success', 'You have been logged out.');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? '')); $pw = $_POST['password'] ?? '';
    $lock = $_SESSION['lock_until'] ?? 0;
    if ($lock > time()) {
        $error = 'Too many failed attempts. Try again in ' . ($lock - time()) . ' seconds.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pw === '') {
        $error = 'Enter a valid email and password.';
    } else {
        $s = db()->prepare('SELECT * FROM users WHERE email=?'); $s->execute([$email]); $u = $s->fetch();
        if ($u && password_verify($pw, $u['password'])) {
            session_regenerate_id(true);
            unset($_SESSION['fails'], $_SESSION['lock_until']);
            db()->prepare('UPDATE users SET previous_login=last_login, last_login=NOW() WHERE id=?')->execute([$u['id']]);
            $_SESSION['user_id'] = (int)$u['id']; $_SESSION['user_name'] = $u['full_name']; $_SESSION['user_email'] = $u['email'];
            $_SESSION['user_photo'] = $u['profile_photo']; $_SESSION['previous_login'] = $u['last_login'];
            log_activity((int)$u['id'], 'Logged in');
            flash('success', 'Welcome back, ' . $u['full_name'] . '!');
            redirect('dashboard.php');
        }
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 60; $_SESSION['fails'] = 0; }
        $error = 'Incorrect email or password.';
    }
}
$layout = 'auth'; $pageTitle = 'Log in';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <aside class="auth-side">
    <a href="index.php" class="brand light"><span class="brand-mark"><i class="bi bi-person-vcard"></i></span> BioCraft</a>
    <h2>Welcome back.</h2><p>Log in to view, update and download your saved bio-data.</p>
    <ul class="tick-list"><li>Edit anytime</li><li>Switch templates instantly</li><li>Download print-ready PDFs</li></ul>
  </aside>
  <main class="auth-main">
    <form id="loginForm" class="auth-card js-loading" method="post" novalidate>
      <?= csrf_field() ?>
      <h1>Log in</h1><p class="muted">Enter your credentials to continue.</p>
      <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
      <div class="field mb-3"><label>Email Address</label>
        <input type="email" name="email" class="form-control" value="<?= e($email) ?>" data-required data-type="email" placeholder="you@example.com"><div class="invalid-feedback"></div></div>
      <div class="field mb-2"><label>Password</label>
        <div class="pw-wrap"><input type="password" name="password" class="form-control" data-required placeholder="Your password"><button type="button" class="pw-toggle"><i class="bi bi-eye"></i></button></div><div class="invalid-feedback"></div></div>
      <div class="text-end mb-4"><a href="forgot_password.php" class="small">Forgot password?</a></div>
      <button class="btn btn-bc w-100 btn-lg" type="submit"><span class="btn-label">Log in</span></button>
      <p class="text-center mt-3 mb-0 muted">New to BioCraft? <a href="register.php">Create an account</a></p>
    </form>
  </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
