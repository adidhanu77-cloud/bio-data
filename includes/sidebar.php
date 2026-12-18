<?php
$nav = [
  ['dashboard',  'dashboard.php',       'grid-1x2',        'Dashboard'],
  ['my',         'my_biodata.php',      'folder2-open',    'My Bio-data'],
  ['create',     'create_biodata.php',  'plus-circle',     'Create Bio-data'],
  ['templates',  'templates.php',       'layout-text-window', 'Templates'],
  ['profile',    'profile.php',         'person-gear',     'Profile Settings'],
  ['password',   'profile.php#password','shield-lock',     'Change Password'],
];
?>
<aside class="sidebar" id="sidebar">
  <a href="dashboard.php" class="brand"><span class="brand-mark"><i class="bi bi-person-vcard"></i></span> BioCraft</a>
  <nav class="side-nav">
    <?php foreach ($nav as [$k, $href, $icon, $label]): ?>
      <a href="<?= $href ?>" class="<?= $active === $k ? 'active' : '' ?>"><i class="bi bi-<?= $icon ?>"></i><span><?= $label ?></span></a>
    <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <div class="side-user"><div class="small fw-semibold text-truncate"><?= e($_SESSION['user_name'] ?? '') ?></div><div class="tiny text-truncate"><?= e($_SESSION['user_email'] ?? '') ?></div></div>
    <a href="logout.php" class="logout"><i class="bi bi-box-arrow-left"></i><span>Logout</span></a>
  </div>
</aside>
<div class="side-backdrop" id="sideBackdrop"></div>
