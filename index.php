<?php
require_once __DIR__ . '/includes/functions.php';
$nUsers = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$nDocs  = (int)db()->query('SELECT COUNT(*) FROM biodata')->fetchColumn();
$nSaved = (int)db()->query("SELECT COUNT(*) FROM biodata WHERE status='saved'")->fetchColumn();
$layout = 'public'; $pageTitle = 'Create Your Professional Identity';
include __DIR__ . '/includes/header.php';
$in = is_logged_in();
?>
<nav class="navbar navbar-expand-lg site-nav fixed-top">
  <div class="container">
    <a class="brand" href="index.php"><span class="brand-mark"><i class="bi bi-person-vcard"></i></span> BioCraft</a>
    <button class="navbar-toggler border-0" data-bs-toggle="collapse" data-bs-target="#nav"><i class="bi bi-list fs-2"></i></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav mx-auto gap-lg-3">
        <li class="nav-item"><a class="nav-link" href="#home">Home</a></li><li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
        <li class="nav-item"><a class="nav-link" href="#templates">Templates</a></li><li class="nav-item"><a class="nav-link" href="#about">About</a></li><li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
      </ul>
      <div class="d-flex gap-2 mt-3 mt-lg-0">
        <?php if ($in): ?><a href="dashboard.php" class="btn btn-bc">Go to Dashboard</a>
        <?php else: ?><a href="login.php" class="btn btn-ghost">Login</a><a href="register.php" class="btn btn-bc">Get Started</a><?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<header class="hero" id="home"><div class="container"><div class="row align-items-center g-5">
  <div class="col-lg-6">
    <span class="eyebrow"><i class="bi bi-stars"></i> Smart Bio-data Builder</span>
    <h1>Build Your Professional Bio-data in Minutes.</h1>
    <p class="lead muted">BioCraft turns your details into a polished, print-ready bio-data. Fill a guided form, pick a template, tune fonts and colours with a live preview, then download a PDF.</p>
    <div class="d-flex gap-2 flex-wrap"><a href="<?= $in ? 'create_biodata.php' : 'register.php' ?>" class="btn btn-bc btn-lg">Create My Bio-data</a><a href="#templates" class="btn btn-ghost btn-lg">Explore Templates</a></div>
    <p class="tagline mt-3"><i class="bi bi-quote"></i> Create Your Professional Identity.</p>
  </div>
  <div class="col-lg-6"><div class="mock">
    <div class="mock-bar"><i></i><i></i><i></i></div>
    <div class="mock-body"><div class="mock-side"><b></b><s class="on"></s><s></s><s></s><s></s></div>
      <div class="mock-main"><div class="mock-stats"><span><b>3</b>Documents</span><span><b>92%</b>Complete</span><span><b>PDF</b>Ready</span></div>
        <div class="mock-doc"><?= template_thumb('creative') ?><?= template_thumb('corporate') ?></div></div></div>
  </div></div>
</div></div></header>

<section class="section" id="features"><div class="container">
  <div class="sec-head"><span class="eyebrow">Features</span><h2>Everything you need for a standout bio-data</h2></div>
  <div class="row g-4">
    <?php foreach ([['journal-richtext', 'Guided multi-step form', 'Eight focused sections with validation and a progress indicator.'], ['palette2', 'Deep customisation', 'Fonts, sizes, colours, heading styles and alignment.'], ['eye', 'Live preview', 'See every change instantly before you save or download.'],
      ['file-earmark-pdf', 'Real PDF export', 'Download a multi-page PDF that mirrors your chosen styling.'], ['speedometer2', 'Completeness score', 'Know what is missing and how to strengthen your profile.'], ['shield-check', 'Private & secure', 'Hashed passwords, CSRF protection and per-user access control.']] as [$i, $t, $d]): ?>
      <div class="col-md-6 col-lg-4"><div class="feature"><span class="f-ic"><i class="bi bi-<?= $i ?>"></i></span><h4><?= $t ?></h4><p class="muted mb-0"><?= $d ?></p></div></div>
    <?php endforeach; ?>
  </div>
</div></section>

<section class="section alt" id="templates"><div class="container">
  <div class="sec-head"><span class="eyebrow">Templates</span><h2>Four professional layouts</h2><p class="muted">Switch templates anytime – your content stays the same.</p></div>
  <div class="row g-4">
    <?php foreach (TEMPLATES as $k => $t): ?><div class="col-sm-6 col-lg-3"><div class="tpl-card card-bc h-100"><div class="tpl-big"><?= template_thumb($k) ?></div><h4><?= e($t[0]) ?></h4><p class="muted small mb-0"><?= e($t[1]) ?></p></div></div><?php endforeach; ?>
  </div>
</div></section>

<section class="section" id="about"><div class="container">
  <div class="sec-head"><span class="eyebrow">How it works</span><h2>From blank page to PDF in four steps</h2></div>
  <div class="row g-4">
    <?php foreach ([['Create an account', 'Register with your email in seconds.'], ['Fill your details', 'Education, skills, projects, achievements and more.'], ['Customise & preview', 'Pick a template, fonts and colours with live feedback.'], ['Download', 'Save to your account and export a PDF anytime.']] as $i => [$t, $d]): ?>
      <div class="col-md-6 col-lg-3"><div class="how"><span class="num"><?= $i + 1 ?></span><h4><?= $t ?></h4><p class="muted mb-0"><?= $d ?></p></div></div>
    <?php endforeach; ?>
  </div>
  <p class="text-center muted mt-4 mb-0">BioCraft is a Web Development Laboratory project (24CSL54) built with HTML, CSS, JavaScript, jQuery, PHP and MySQL.</p>
</div></section>

<section class="stats-band"><div class="container"><div class="row text-center g-4">
  <div class="col-6 col-md-3"><b data-count="<?= $nUsers ?>">0</b><span>Registered users</span></div>
  <div class="col-6 col-md-3"><b data-count="<?= $nDocs ?>">0</b><span>Bio-data created</span></div>
  <div class="col-6 col-md-3"><b data-count="<?= $nSaved ?>">0</b><span>Bio-data saved</span></div>
  <div class="col-6 col-md-3"><b data-count="<?= count(TEMPLATES) ?>">0</b><span>Templates</span></div>
</div></div></section>

<section class="section"><div class="container">
  <div class="sec-head"><span class="eyebrow">Testimonials</span><h2>What users say</h2><p class="muted small">Sample testimonials for demonstration purposes – not real customers.</p></div>
  <div class="row g-4">
    <?php foreach ([['Priya S.', 'Final-year student (sample)', 'I had my bio-data ready for campus placements in under ten minutes.'], ['Rahul M.', 'Job seeker (sample)', 'Being able to preview different fonts and colours before downloading is brilliant.'], ['Meera K.', 'Intern (sample)', 'Clean templates and the completeness score told me exactly what to add.']] as [$n, $r, $q]): ?>
      <div class="col-md-4"><div class="card-bc h-100 testi"><div class="stars">★★★★★</div><p>“<?= $q ?>”</p><div class="d-flex align-items-center gap-2"><span class="avatar-sm"><?= $n[0] ?></span><div><div class="fw-semibold small"><?= $n ?></div><div class="tiny muted"><?= $r ?></div></div></div><span class="pill pill-draft mt-2 align-self-start">Sample testimonial</span></div></div>
    <?php endforeach; ?>
  </div>
</div></section>

<footer class="site-foot" id="contact"><div class="container"><div class="row g-4">
  <div class="col-lg-5"><a class="brand light" href="index.php"><span class="brand-mark"><i class="bi bi-person-vcard"></i></span> BioCraft</a><p class="mt-3">Create Your Professional Identity.</p></div>
  <div class="col-6 col-lg-3"><h5>Useful links</h5><a href="#features">Features</a><a href="#templates">Templates</a><a href="register.php">Get Started</a><a href="login.php">Login</a></div>
  <div class="col-6 col-lg-4"><h5>Contact</h5><span><i class="bi bi-envelope"></i> support@biocraft.local</span><span><i class="bi bi-geo-alt"></i> East Point College of Engineering and Technology, Bengaluru</span><span><i class="bi bi-book"></i> Web Development Lab · 24CSL54</span></div>
</div><div class="foot-copy">© <?= date('Y') ?> BioCraft. Academic project.</div></div></footer>
<?php include __DIR__ . '/includes/footer.php'; ?>
