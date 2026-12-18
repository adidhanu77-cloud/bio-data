<?php
require_once __DIR__ . '/includes/functions.php';
guest_only();
$sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); $sent = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL) !== false; if (!$sent) flash('danger', 'Enter a valid email address.'); }
$layout = 'auth'; $pageTitle = 'Forgot password';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap single"><main class="auth-main">
  <form class="auth-card js-loading" method="post" novalidate>
    <?= csrf_field() ?>
    <h1>Forgot password?</h1>
    <?php if ($sent): ?>
      <div class="alert alert-info">If an account exists for that email, reset instructions would be sent. <strong>Note:</strong> outgoing email is not configured in this local XAMPP build, so no email is actually sent. While logged in you can change your password under <em>Profile Settings</em>.</div>
      <a href="login.php" class="btn btn-bc w-100">Back to login</a>
    <?php else: ?>
      <p class="muted">Enter your account email.</p>
      <div class="field mb-4"><label>Email Address</label><input type="email" name="email" class="form-control" data-required data-type="email"><div class="invalid-feedback"></div></div>
      <button class="btn btn-bc w-100"><span class="btn-label">Request reset</span></button>
      <p class="text-center mt-3 mb-0"><a href="login.php">Back to login</a></p>
    <?php endif; ?>
  </form></main></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
