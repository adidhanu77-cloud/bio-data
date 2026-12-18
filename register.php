<?php
require_once __DIR__ . '/includes/functions.php';
guest_only();
$errors = []; $v = ['full_name' => '', 'email' => '', 'mobile' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v['full_name'] = trim($_POST['full_name'] ?? ''); $v['email'] = strtolower(trim($_POST['email'] ?? '')); $v['mobile'] = trim($_POST['mobile'] ?? '');
    $pw = $_POST['password'] ?? ''; $cf = $_POST['confirm_password'] ?? '';
    if (!preg_match("/^[A-Za-z .'-]{2,100}$/", $v['full_name'])) $errors['full_name'] = 'Enter a valid name (letters only, min 2 characters).';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 150) $errors['email'] = 'Enter a valid email address.';
    if (!preg_match('/^\+?[0-9]{10,13}$/', $v['mobile'])) $errors['mobile'] = 'Enter a valid mobile number (10–13 digits).';
    if (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/[0-9]/', $pw)) $errors['password'] = 'Password needs 8+ characters with letters and numbers.';
    if ($pw !== $cf) $errors['confirm_password'] = 'Passwords do not match.';
    if (!$errors) {
        $s = db()->prepare('SELECT id FROM users WHERE email=?'); $s->execute([$v['email']]);
        if ($s->fetch()) $errors['email'] = 'An account with this email already exists.';
    }
    if (!$errors) {
        db()->prepare('INSERT INTO users (full_name,email,mobile,password) VALUES (?,?,?,?)')
            ->execute([$v['full_name'], $v['email'], $v['mobile'], password_hash($pw, PASSWORD_DEFAULT)]);
        flash('success', 'Account created! Please log in.');
        redirect('login.php');
    }
}
$layout = 'auth'; $pageTitle = 'Create account';
include __DIR__ . '/includes/header.php';
function fe($errors, $k) { return isset($errors[$k]) ? '<div class="invalid-feedback">' . e($errors[$k]) . '</div>' : '<div class="invalid-feedback"></div>'; }
?>
<div class="auth-wrap">
  <aside class="auth-side">
    <a href="index.php" class="brand light"><span class="brand-mark"><i class="bi bi-person-vcard"></i></span> BioCraft</a>
    <h2>Create Your Professional Identity.</h2>
    <p>Build, customise and download beautiful bio-data documents in minutes.</p>
    <ul class="tick-list"><li>4 professional templates</li><li>Live preview & PDF download</li><li>Your data stays private to you</li></ul>
  </aside>
  <main class="auth-main">
    <form id="registerForm" class="auth-card js-loading" method="post" novalidate>
      <?= csrf_field() ?>
      <h1>Create your account</h1><p class="muted">Start building your bio-data for free.</p>
      <div class="field mb-3"><label>Full Name</label>
        <input name="full_name" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" value="<?= e($v['full_name']) ?>" data-required data-type="name" placeholder="e.g. Ananya Rao"><?= fe($errors, 'full_name') ?></div>
      <div class="field mb-3"><label>Email Address</label>
        <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= e($v['email']) ?>" data-required data-type="email" placeholder="you@example.com"><?= fe($errors, 'email') ?></div>
      <div class="field mb-3"><label>Mobile Number</label>
        <input name="mobile" class="form-control <?= isset($errors['mobile']) ? 'is-invalid' : '' ?>" value="<?= e($v['mobile']) ?>" data-required data-type="mobile" placeholder="10-digit number"><?= fe($errors, 'mobile') ?></div>
      <div class="field mb-3"><label>Password</label>
        <div class="pw-wrap"><input type="password" id="password" name="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" data-required data-type="password" placeholder="Min 8 chars, letters + numbers"><button type="button" class="pw-toggle"><i class="bi bi-eye"></i></button></div>
        <div class="strength"><div class="strength-bar"><span id="strengthFill"></span></div><small id="strengthText" class="muted">Enter a password</small></div><?= fe($errors, 'password') ?></div>
      <div class="field mb-4"><label>Confirm Password</label>
        <input type="password" id="confirm_password" name="confirm_password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" data-required data-type="confirm" placeholder="Re-enter password"><?= fe($errors, 'confirm_password') ?></div>
      <button class="btn btn-bc w-100 btn-lg" type="submit"><span class="btn-label">Create Account</span></button>
      <p class="text-center mt-3 mb-0 muted">Already have an account? <a href="login.php">Log in</a></p>
    </form>
  </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
