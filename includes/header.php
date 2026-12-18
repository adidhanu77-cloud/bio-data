<?php
// Expects: $pageTitle, $layout ('public' | 'auth' | 'app'), optional $active (sidebar key)
$layout = $layout ?? 'public'; $pageTitle = $pageTitle ?? 'BioCraft'; $active = $active ?? '';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> · BioCraft</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
<link href="assets/css/dashboard.css" rel="stylesheet">
<link href="assets/css/biodata.css" rel="stylesheet">
</head>
<body class="layout-<?= e($layout) ?>">
<div id="pageLoader"><div class="bc-spinner"></div></div>
<div class="toast-wrap" id="toastWrap"></div>
<?php if ($layout === 'app'): ?>
<?php include __DIR__ . '/sidebar.php'; ?>
<div class="app-main">
  <header class="topbar">
    <button class="icon-btn d-lg-none" id="sidebarToggle" aria-label="Menu"><i class="bi bi-list"></i></button>
    <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
    <div class="ms-auto d-flex align-items-center gap-2">
      <a href="create_biodata.php" class="btn btn-bc btn-sm d-none d-sm-inline-flex"><i class="bi bi-plus-lg"></i> New Bio-data</a>
      <a href="profile.php" class="avatar-sm" title="Profile">
        <?php $tu = $_SESSION['user_photo'] ?? null; if ($tu): ?><img src="<?= e($tu) ?>" alt=""><?php else: ?><?= e(strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1))) ?><?php endif; ?>
      </a>
    </div>
  </header>
  <div class="app-content">
<?php endif; ?>
