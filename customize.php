<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/render.php';
require_login();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$isFragment = isset($_GET['render']);
$data = load_full(get_owned_biodata($id, $isFragment));   // ownership verified here

/* AJAX: render the document fragment with unsaved settings (live preview) */
if ($isFragment) { header('Content-Type: text/html; charset=utf-8'); echo render_biodata($data, sanitize_custom($_GET)); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $c = sanitize_custom($_POST);
    db()->prepare('INSERT INTO customization (biodata_id,template_name,font_family,font_size,font_color,background_color,heading_style,text_alignment) VALUES (?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE template_name=VALUES(template_name),font_family=VALUES(font_family),font_size=VALUES(font_size),font_color=VALUES(font_color),background_color=VALUES(background_color),heading_style=VALUES(heading_style),text_alignment=VALUES(text_alignment)')
        ->execute([$id, $c['template_name'], $c['font_family'], $c['font_size'], $c['font_color'], $c['background_color'], $c['heading_style'], $c['text_alignment']]);
    db()->prepare('UPDATE biodata SET updated_at=NOW() WHERE id=? AND user_id=?')->execute([$id, $_SESSION['user_id']]);
    log_activity((int)$_SESSION['user_id'], 'Customised “' . $data['title'] . '” (' . TEMPLATES[$c['template_name']][0] . ')');
    flash('success', 'Customisation saved.');
    redirect('preview.php?id=' . $id);
}
$c = $data['custom'];
if (isset($_GET['tpl']) && isset(TEMPLATES[$_GET['tpl']])) $c['template_name'] = $_GET['tpl'];   // chosen from the template library
$layout = 'app'; $active = 'my'; $pageTitle = 'Customise Bio-data';
include __DIR__ . '/includes/header.php';
?>
<div class="custom-grid">
  <form id="customForm" class="card-bc custom-panel js-loading" method="post" data-id="<?= $id ?>">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <div class="card-head"><h3><?= e($data['title']) ?></h3></div>

    <div class="opt-label">Layout / Template</div>
    <div class="tpl-pick">
      <?php foreach (TEMPLATES as $k => $t): ?>
        <label class="tpl-opt"><input type="radio" name="template_name" value="<?= $k ?>" <?= $c['template_name'] === $k ? 'checked' : '' ?>><span><?= template_thumb($k) ?><em><?= e($t[0]) ?></em></span></label>
      <?php endforeach; ?>
    </div>

    <div class="row g-3 mt-1">
      <div class="col-7 field"><label class="opt-label">Font style</label><select name="font_family" class="form-select"><?php foreach (FONTS as $n => $_): ?><option <?= $c['font_family'] === $n ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></div>
      <div class="col-5 field"><label class="opt-label">Font size</label><select name="font_size" class="form-select"><?php foreach (SIZES as $n => $_): ?><option value="<?= $n ?>" <?= $c['font_size'] === $n ? 'selected' : '' ?>><?= ucfirst($n) ?></option><?php endforeach; ?></select></div>
      <div class="col-6"><label class="opt-label">Font colour</label><div class="color-in"><input type="color" name="font_color" value="<?= e($c['font_color']) ?>"><code><?= e($c['font_color']) ?></code></div></div>
      <div class="col-6"><label class="opt-label">Background colour</label><div class="color-in"><input type="color" name="background_color" value="<?= e($c['background_color']) ?>"><code><?= e($c['background_color']) ?></code></div></div>
    </div>

    <div class="opt-label mt-3">Heading style</div>
    <div class="seg"><?php foreach (['bold' => 'Bold', 'underlined' => 'Underlined', 'colored' => 'Coloured'] as $k => $l): ?><label><input type="radio" name="heading_style" value="<?= $k ?>" <?= $c['heading_style'] === $k ? 'checked' : '' ?>><span><?= $l ?></span></label><?php endforeach; ?></div>
    <div class="opt-label mt-3">Text alignment</div>
    <div class="seg"><?php foreach (['left' => 'Left', 'center' => 'Center', 'justify' => 'Justified'] as $k => $l): ?><label><input type="radio" name="text_alignment" value="<?= $k ?>" <?= $c['text_alignment'] === $k ? 'checked' : '' ?>><span><?= $l ?></span></label><?php endforeach; ?></div>

    <div class="d-grid gap-2 mt-4">
      <button class="btn btn-bc"><span class="btn-label"><i class="bi bi-check2"></i> Save &amp; Preview</span></button>
      <button type="button" class="btn btn-light" id="resetCustom">Reset to defaults</button>
      <a href="preview.php?id=<?= $id ?>" class="btn btn-link btn-sm">Cancel</a>
    </div>
    <p class="tiny muted mt-2 mb-0">The PDF supports Helvetica/Times-style fonts: Poppins &amp; Roboto fall back to Helvetica in the PDF.</p>
  </form>

  <div class="preview-stage"><div class="stage-bar"><i class="bi bi-eye"></i> Live preview <span class="spin-sm" id="liveSpin"></span></div>
    <div class="paper-wrap"><div id="previewHost"><?= render_biodata($data, $c) ?></div></div></div>
</div>
<?php $extraJs = ['biodata.js']; include __DIR__ . '/includes/footer.php'; ?>
