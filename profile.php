<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$uid = (int)$_SESSION['user_id']; $errors = []; $form = $_POST['form'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $u = current_user();
    if ($form === 'account') {
        $name = trim($_POST['full_name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $mobile = trim($_POST['mobile'] ?? '');
        if (!preg_match("/^[A-Za-z .'-]{2,100}$/", $name)) $errors['full_name'] = 'Enter a valid name.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email.';
        if (!preg_match('/^\+?[0-9]{10,13}$/', $mobile)) $errors['mobile'] = 'Enter a valid mobile number.';
        if (!$errors) { $c = db()->prepare('SELECT id FROM users WHERE email=? AND id<>?'); $c->execute([$email, $uid]); if ($c->fetch()) $errors['email'] = 'That email is already in use.'; }
        $photo = $u['profile_photo'];
        if (!$errors) { try { if ($new = save_upload($_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'user' . $uid)) { delete_upload($photo); $photo = $new; } } catch (RuntimeException $ex) { $errors['photo'] = $ex->getMessage(); } }
        if (!$errors) {
            db()->prepare('UPDATE users SET full_name=?, email=?, mobile=?, profile_photo=? WHERE id=?')->execute([$name, $email, $mobile, $photo, $uid]);
            $_SESSION['user_name'] = $name; $_SESSION['user_email'] = $email; $_SESSION['user_photo'] = $photo;
            log_activity($uid, 'Updated profile'); flash('success', 'Profile updated.'); redirect('profile.php');
        }
    } elseif ($form === 'password') {
        $cur = $_POST['current_password'] ?? ''; $new = $_POST['new_password'] ?? ''; $cf = $_POST['confirm_password'] ?? '';
        if (!password_verify($cur, $u['password'])) $errors['current_password'] = 'Current password is incorrect.';
        if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) $errors['new_password'] = 'Use 8+ characters with letters and numbers.';
        if ($new !== $cf) $errors['confirm_password'] = 'Passwords do not match.';
        if (!$errors) {
            db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            session_regenerate_id(true); log_activity($uid, 'Changed password'); flash('success', 'Password changed successfully.'); redirect('profile.php');
        }
    }
}
$u = current_user();
$v = fn($k) => $form === 'account' ? ($_POST[$k] ?? '') : $u[$k];
function fb($errors, $k) { return '<div class="invalid-feedback">' . e($errors[$k] ?? '') . '</div>'; }
$layout = 'app'; $active = 'profile'; $pageTitle = 'Profile Settings';
include __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-7">
    <form id="profileForm" class="card-bc js-loading" method="post" enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?><input type="hidden" name="form" value="account">
      <div class="card-head"><h3>Account information</h3></div>
      <div class="d-flex align-items-center gap-3 mb-3">
        <div class="avatar-lg" id="avatarBox"><?php if ($u['profile_photo']): ?><img src="<?= e($u['profile_photo']) ?>" id="photoPreview" alt=""><?php else: ?><img id="photoPreview" alt="" style="display:none"><span id="avatarLetter"><?= e(strtoupper(substr($u['full_name'], 0, 1))) ?></span><?php endif; ?></div>
        <div class="field"><label class="btn btn-bc-outline btn-sm mb-1"><i class="bi bi-camera"></i> <span id="photoBtnText"><?= $u['profile_photo'] ? 'Change photo' : 'Upload photo' ?></span>
          <input type="file" name="photo" id="photoInput" accept="image/jpeg,image/png,image/webp" hidden></label>
          <div class="tiny muted">JPG, PNG or WEBP · max 2 MB</div><div class="invalid-feedback"><?= e($errors['photo'] ?? '') ?></div></div>
      </div>
      <div class="field mb-3"><label>Full Name</label><input name="full_name" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" value="<?= e($v('full_name')) ?>" data-required data-type="name"><?= fb($errors, 'full_name') ?></div>
      <div class="row"><div class="col-md-6 field mb-3"><label>Email</label><input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= e($v('email')) ?>" data-required data-type="email"><?= fb($errors, 'email') ?></div>
      <div class="col-md-6 field mb-3"><label>Mobile</label><input name="mobile" class="form-control <?= isset($errors['mobile']) ? 'is-invalid' : '' ?>" value="<?= e($v('mobile')) ?>" data-required data-type="mobile"><?= fb($errors, 'mobile') ?></div></div>
      <p class="tiny muted">Member since <?= e(fmt_dt($u['created_at'], 'd M Y')) ?> · Last login <?= e(fmt_dt($u['last_login'])) ?></p>
      <button class="btn btn-bc"><span class="btn-label">Save changes</span></button>
    </form>
  </div>
  <div class="col-lg-5">
    <form id="passwordForm" class="card-bc js-loading" method="post" novalidate>
      <?= csrf_field() ?><input type="hidden" name="form" value="password">
      <div class="card-head"><h3 id="password">Change password</h3></div>
      <div class="field mb-3"><label>Current password</label><input type="password" name="current_password" class="form-control <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>" data-required><?= fb($errors, 'current_password') ?></div>
      <div class="field mb-3"><label>New password</label><input type="password" name="new_password" class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>" data-required data-type="password">
        <div class="strength"><div class="strength-bar"><span id="strengthFill"></span></div><small id="strengthText" class="muted">Enter a password</small></div><?= fb($errors, 'new_password') ?></div>
      <div class="field mb-3"><label>Confirm new password</label><input type="password" name="confirm_password" class="form-control <?= isset($errors["confirm_password"]) ? "is-invalid" : "" ?>" data-required data-type="confirm"><?= fb($errors, 'confirm_password') ?></div>
      <button class="btn btn-bc"><span class="btn-label">Update password</span></button>
    </form>
  </div>
</div>
<?php $extraJs = ['biodata.js']; include __DIR__ . '/includes/footer.php'; ?>
