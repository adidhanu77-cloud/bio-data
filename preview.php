<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/render.php';
require_login();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$data = load_full(get_owned_biodata($id));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {     // "Save" button
    csrf_check();
    db()->prepare("UPDATE biodata SET status='saved' WHERE id=? AND user_id=?")->execute([$id, $_SESSION['user_id']]);
    log_activity((int)$_SESSION['user_id'], 'Saved bio-data “' . $data['title'] . '”');
    flash('success', 'Bio-data saved.'); redirect('my_biodata.php');
}
$comp = completeness($data);
$layout = 'app'; $active = 'my'; $pageTitle = 'Preview';
include __DIR__ . '/includes/header.php';
?>
<div class="preview-bar no-print">
  <div><h3 class="mb-0 h5"><?= e($data['title']) ?></h3><span class="tiny muted"><?= e(TEMPLATES[$data['custom']['template_name']][0]) ?> · <?= $comp['pct'] ?>% complete</span></div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="create_biodata.php?id=<?= $id ?>" class="btn btn-bc-outline btn-sm"><i class="bi bi-pencil"></i> Edit</a>
    <a href="customize.php?id=<?= $id ?>" class="btn btn-bc-outline btn-sm"><i class="bi bi-palette"></i> Customise</a>
    <button class="btn btn-bc-outline btn-sm" id="printBtn" type="button"><i class="bi bi-printer"></i> Print</button>
    <form method="post" class="d-inline js-loading"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-success btn-sm"><span class="btn-label"><i class="bi bi-check2-circle"></i> Save</span></button></form>
    <a href="download_pdf.php?id=<?= $id ?>" class="btn btn-bc btn-sm"><i class="bi bi-download"></i> Download PDF</a>
  </div>
</div>
<?php if ($comp['missing']): ?><div class="alert alert-warning py-2 no-print small"><i class="bi bi-lightbulb"></i> Missing: <?= e(implode(', ', $comp['missing'])) ?>. <a href="create_biodata.php?id=<?= $id ?>">Complete it</a> for a stronger bio-data.</div><?php endif; ?>
<div class="paper-wrap"><?= render_biodata($data, $data['custom']) ?></div>
<?php $extraJs = ['biodata.js']; include __DIR__ . '/includes/footer.php'; ?>
