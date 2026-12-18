<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$s = db()->prepare('SELECT id,title FROM biodata WHERE user_id=? ORDER BY updated_at DESC'); $s->execute([$_SESSION['user_id']]); $docs = $s->fetchAll();
$layout = 'app'; $active = 'templates'; $pageTitle = 'Template Library';
include __DIR__ . '/includes/header.php';
?>
<p class="muted">Pick a layout and apply it to one of your bio-data documents. You can fine-tune fonts and colours afterwards.</p>
<div class="row g-3">
<?php foreach (TEMPLATES as $k => $t): ?>
  <div class="col-md-6 col-xl-3"><div class="card-bc h-100 tpl-card">
    <div class="tpl-big"><?= template_thumb($k) ?></div>
    <h4><?= e($t[0]) ?></h4><p class="muted small"><?= e($t[1]) ?></p>
    <?php if ($docs): ?>
      <form method="get" action="customize.php" class="mt-auto">
        <input type="hidden" name="tpl" value="<?= e($k) ?>">
        <select name="id" class="form-select form-select-sm mb-2"><?php foreach ($docs as $d): ?><option value="<?= $d['id'] ?>"><?= e($d['title']) ?></option><?php endforeach; ?></select>
        <button class="btn btn-bc btn-sm w-100">Use this template</button>
      </form>
    <?php else: ?><a href="create_biodata.php" class="btn btn-bc-outline btn-sm mt-auto">Create a bio-data first</a><?php endif; ?>
  </div></div>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
