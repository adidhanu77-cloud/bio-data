<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$uid = (int)$_SESSION['user_id'];
$s = db()->prepare('SELECT b.*, u.profile_photo AS user_photo FROM biodata b JOIN users u ON u.id=b.user_id WHERE b.user_id=? ORDER BY b.updated_at DESC');
$s->execute([$uid]); $docs = [];
foreach ($s->fetchAll() as $row) { $f = load_full($row); $f['comp'] = completeness($f); $docs[] = $f; }
$total = count($docs);
$saved = count(array_filter($docs, fn($d) => $d['status'] === 'saved'));
$avg = $total ? (int)round(array_sum(array_map(fn($d) => $d['comp']['pct'], $docs)) / $total) : 0;
$latest = $docs[0] ?? null;
$act = db()->prepare('SELECT action, created_at FROM activity_log WHERE user_id=? ORDER BY id DESC LIMIT 6'); $act->execute([$uid]); $acts = $act->fetchAll();
$prev = $_SESSION['previous_login'] ?? null;
$layout = 'app'; $active = 'dashboard'; $pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>
<div class="welcome card-bc">
  <div><h2>Welcome back, <?= e(explode(' ', $_SESSION['user_name'])[0]) ?> 👋</h2>
  <p class="muted mb-0"><i class="bi bi-clock-history"></i> Last login: <?= $prev ? e(fmt_dt($prev)) : 'This is your first login' ?></p></div>
  <a href="create_biodata.php" class="btn btn-bc"><i class="bi bi-plus-lg"></i> Create New Bio-data</a>
</div>

<div class="row g-3 my-1">
  <?php foreach ([
    ['folder2-open', 'Total Bio-data', $total, 'primary'],
    ['check2-circle', 'Saved (completed)', $saved . ' / ' . $total, 'success'],
    ['speedometer2', 'Avg. completeness', $avg . '%', 'warn'],
    ['calendar-check', 'Last modified', $latest ? fmt_dt($latest['updated_at'], 'd M, h:i A') : '—', 'info'],
  ] as [$ic, $lb, $val, $tone]): ?>
  <div class="col-6 col-xl-3"><div class="stat card-bc tone-<?= $tone ?>"><span class="stat-ic"><i class="bi bi-<?= $ic ?>"></i></span><div><div class="stat-v"><?= e($val) ?></div><div class="muted small"><?= $lb ?></div></div></div></div>
  <?php endforeach; ?>
</div>

<div class="row g-3 mt-1">
  <div class="col-lg-8">
    <div class="card-bc">
      <div class="card-head"><h3>Recent bio-data documents</h3><a href="my_biodata.php" class="small">View all</a></div>
      <?php if (!$docs): ?>
        <div class="empty"><i class="bi bi-file-earmark-person"></i><h4>No bio-data yet</h4><p class="muted">Create your first professional bio-data in a few minutes.</p><a href="create_biodata.php" class="btn btn-bc">Create Bio-data</a></div>
      <?php else: foreach (array_slice($docs, 0, 5) as $d): ?>
        <div class="doc-row">
          <div class="doc-ic"><i class="bi bi-file-earmark-text"></i></div>
          <div class="flex-grow-1 min-w-0"><div class="fw-semibold text-truncate"><?= e($d['title']) ?>
            <span class="pill <?= $d['status'] === 'saved' ? 'pill-ok' : 'pill-draft' ?>"><?= $d['status'] === 'saved' ? 'Saved' : 'Draft' ?></span></div>
            <div class="tiny muted"><?= e(TEMPLATES[$d['custom']['template_name']][0]) ?> · Updated <?= e(time_ago($d['updated_at'])) ?></div></div>
          <div class="mini-prog d-none d-sm-block"><div class="progress"><div class="progress-bar" style="width:<?= $d['comp']['pct'] ?>%"></div></div><span class="tiny"><?= $d['comp']['pct'] ?>%</span></div>
          <a class="icon-btn" href="preview.php?id=<?= $d['id'] ?>" title="Preview"><i class="bi bi-eye"></i></a>
          <a class="icon-btn" href="create_biodata.php?id=<?= $d['id'] ?>" title="Edit"><i class="bi bi-pencil"></i></a>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <div class="card-bc mt-3">
      <div class="card-head"><h3>Template previews</h3><a href="templates.php" class="small">Template library</a></div>
      <div class="row g-3">
        <?php foreach (TEMPLATES as $k => $t): ?>
          <div class="col-6 col-md-3"><a href="templates.php" class="tpl-mini"><?= template_thumb($k) ?><span><?= e($t[0]) ?></span></a></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card-bc">
      <div class="card-head"><h3>Completeness</h3></div>
      <?php if ($latest): $cp = $latest['comp']; ?>
        <div class="ring" style="--p:<?= $cp['pct'] ?>"><span><?= $cp['pct'] ?>%</span></div>
        <p class="text-center small muted mt-2">“<?= e($latest['title']) ?>”</p>
        <?php if ($cp['missing']): ?>
          <div class="small fw-semibold mb-1">Missing sections</div>
          <div class="mb-2"><?php foreach ($cp['missing'] as $m): ?><span class="pill pill-draft me-1 mb-1"><?= e($m) ?></span><?php endforeach; ?></div>
          <div class="small fw-semibold mb-1">Suggestions</div>
          <ul class="tips"><?php foreach (array_slice($cp['tips'], 0, 3) as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
          <a href="create_biodata.php?id=<?= $latest['id'] ?>" class="btn btn-bc-outline btn-sm w-100">Improve this bio-data</a>
        <?php else: ?><p class="text-center text-success fw-semibold mb-0"><i class="bi bi-trophy"></i> Fully complete!</p><?php endif; ?>
      <?php else: ?><p class="muted small mb-0">Create a bio-data to see your completion score and suggestions.</p><?php endif; ?>
    </div>
    <div class="card-bc mt-3">
      <div class="card-head"><h3>Recent activity</h3></div>
      <?php if (!$acts): ?><p class="muted small mb-0">No activity yet.</p><?php endif; ?>
      <ul class="timeline"><?php foreach ($acts as $a): ?><li><span><?= e($a['action']) ?></span><small><?= e(time_ago($a['created_at'])) ?></small></li><?php endforeach; ?></ul>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
