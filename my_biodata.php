<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$s = db()->prepare('SELECT b.*, u.profile_photo AS user_photo FROM biodata b JOIN users u ON u.id=b.user_id WHERE b.user_id=? ORDER BY b.updated_at DESC');
$s->execute([$_SESSION['user_id']]); $docs = [];
foreach ($s->fetchAll() as $row) { $f = load_full($row); $f['comp'] = completeness($f); $docs[] = $f; }
$layout = 'app'; $active = 'my'; $pageTitle = 'My Bio-data';
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <p class="muted mb-0">You have <strong><?= count($docs) ?></strong> bio-data document<?= count($docs) === 1 ? '' : 's' ?>.</p>
  <a href="create_biodata.php" class="btn btn-bc"><i class="bi bi-plus-lg"></i> Create Bio-data</a>
</div>
<?php if (!$docs): ?>
  <div class="card-bc empty"><i class="bi bi-folder2-open"></i><h4>Nothing here yet</h4><p class="muted">Your saved bio-data documents will appear here.</p><a href="create_biodata.php" class="btn btn-bc">Create your first bio-data</a></div>
<?php else: ?>
<div class="row g-3">
<?php foreach ($docs as $d): ?>
  <div class="col-md-6 col-xl-4"><div class="card-bc doc-card h-100">
    <div class="doc-thumb"><?= template_thumb($d['custom']['template_name']) ?></div>
    <div class="d-flex justify-content-between align-items-start gap-2">
      <h4 class="text-truncate mb-1"><?= e($d['title']) ?></h4>
      <span class="pill <?= $d['status'] === 'saved' ? 'pill-ok' : 'pill-draft' ?>"><?= $d['status'] === 'saved' ? 'Saved' : 'Draft' ?></span></div>
    <div class="tiny muted mb-1"><i class="bi bi-layout-text-window"></i> <?= e(TEMPLATES[$d['custom']['template_name']][0]) ?></div>
    <div class="tiny muted mb-2"><i class="bi bi-clock"></i> Updated <?= e(fmt_dt($d['updated_at'])) ?></div>
    <div class="progress mb-3" title="Completeness"><div class="progress-bar" style="width:<?= $d['comp']['pct'] ?>%"></div></div>
    <div class="doc-actions">
      <a class="btn btn-bc-outline btn-sm" href="preview.php?id=<?= $d['id'] ?>"><i class="bi bi-eye"></i> Preview</a>
      <a class="btn btn-bc-outline btn-sm" href="create_biodata.php?id=<?= $d['id'] ?>"><i class="bi bi-pencil"></i> Edit</a>
      <a class="btn btn-bc-outline btn-sm" href="customize.php?id=<?= $d['id'] ?>"><i class="bi bi-palette"></i></a>
      <a class="btn btn-bc btn-sm" href="download_pdf.php?id=<?= $d['id'] ?>"><i class="bi bi-download"></i> PDF</a>
      <button class="btn btn-danger-soft btn-sm js-delete" data-id="<?= $d['id'] ?>" data-title="<?= e($d['title']) ?>"><i class="bi bi-trash"></i></button>
    </div>
  </div></div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<div class="modal fade" id="deleteModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" action="delete_biodata.php">
  <?= csrf_field() ?><input type="hidden" name="id" id="delId">
  <div class="modal-body text-center p-4"><div class="del-ic"><i class="bi bi-trash3"></i></div>
    <h4>Delete bio-data?</h4><p class="muted mb-4">“<span id="delTitle"></span>” and its photo will be permanently deleted. This cannot be undone.</p>
    <button type="button" class="btn btn-light me-2" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Yes, delete</button></div>
</form></div></div>
<?php $extraJs = ['biodata.js']; include __DIR__ . '/includes/footer.php'; ?>
