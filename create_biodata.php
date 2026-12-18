<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$uid = (int)$_SESSION['user_id'];
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];

/* ---------- helpers ---------- */
function rows(array $post, array $keys): array {
    $n = max(array_map(fn($k) => count((array)($post[$k] ?? [])), $keys)); $out = [];
    for ($i = 0; $i < $n; $i++) { $r = []; foreach ($keys as $k) $r[$k] = trim((string)(((array)($post[$k] ?? []))[$i] ?? '')); if (array_filter($r, 'strlen')) $out[] = $r; }
    return $out;
}
function validate_post(array $p, bool $strict, ?array &$errors): array {
    $errors = [];
    $d = [];
    foreach (['title', 'full_name', 'dob', 'gender', 'contact', 'email', 'address', 'nationality', 'marital_status', 'career_objective', 'languages', 'strengths', 'additional_information'] as $k)
        $d[$k] = trim((string)($p[$k] ?? ''));
    if ($d['title'] === '' || mb_strlen($d['title']) > 120) $errors[] = 'Document title is required (max 120 characters).';
    if ($strict || $d['full_name'] !== '') if (!preg_match("/^[A-Za-z .'-]{2,100}$/", $d['full_name'])) $errors[] = 'Enter a valid full name (letters only).';
    if ($strict || $d['dob'] !== '') { $dt = DateTime::createFromFormat('Y-m-d', $d['dob']); if (!$dt || $dt->format('Y-m-d') !== $d['dob'] || $dt > new DateTime('-10 years') || $dt < new DateTime('-100 years')) $errors[] = 'Enter a valid date of birth.'; }
    if ($strict || $d['gender'] !== '') if (!in_array($d['gender'], ['Male', 'Female', 'Other'], true)) $errors[] = 'Select a gender.';
    if ($strict || $d['contact'] !== '') if (!preg_match('/^\+?[0-9]{10,13}$/', $d['contact'])) $errors[] = 'Enter a valid contact number.';
    if ($strict || $d['email'] !== '') if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if ($strict && $d['address'] === '') $errors[] = 'Address is required.';
    if ($strict && $d['nationality'] === '') $errors[] = 'Nationality is required.';
    if ($d['marital_status'] !== '' && !in_array($d['marital_status'], ['Single', 'Married', 'Divorced', 'Widowed'], true)) $errors[] = 'Invalid marital status.';
    if ($strict && $d['marital_status'] === '') $errors[] = 'Select a marital status.';
    foreach (['address' => 500, 'career_objective' => 1500, 'strengths' => 500, 'languages' => 255, 'additional_information' => 1500, 'nationality' => 60] as $k => $max)
        if (mb_strlen($d[$k]) > $max) $errors[] = ucfirst(str_replace('_', ' ', $k)) . " is too long (max $max).";
    $year = (int)date('Y') + 6;
    $d['education'] = []; foreach (rows($p, ['edu_degree', 'edu_institution', 'edu_university', 'edu_year', 'edu_percentage']) as $r) {
        if ($r['edu_degree'] === '') continue;
        if ($r['edu_year'] !== '' && (!ctype_digit($r['edu_year']) || $r['edu_year'] < 1950 || $r['edu_year'] > $year)) { $errors[] = 'Invalid year of passing for ' . $r['edu_degree'] . '.'; continue; }
        if ($r['edu_percentage'] !== '' && (!is_numeric($r['edu_percentage']) || $r['edu_percentage'] < 0 || $r['edu_percentage'] > 100)) { $errors[] = 'Percentage must be between 0 and 100 for ' . $r['edu_degree'] . '.'; continue; }
        $d['education'][] = $r; }
    $d['skills'] = []; foreach (rows($p, ['skill_name', 'skill_level']) as $r) { if ($r['skill_name'] === '') continue;
        if (!in_array($r['skill_level'], ['Beginner', 'Intermediate', 'Advanced'], true)) $r['skill_level'] = 'Intermediate'; $d['skills'][] = $r; }
    $d['projects'] = []; foreach (rows($p, ['proj_title', 'proj_desc', 'proj_tech', 'proj_link']) as $r) { if ($r['proj_title'] === '') continue;
        if ($r['proj_link'] !== '' && (!filter_var($r['proj_link'], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $r['proj_link']))) { $errors[] = 'Project link must start with http:// or https://.'; continue; }
        $d['projects'][] = $r; }
    $d['achievements'] = []; foreach (rows($p, ['ach_title', 'ach_desc', 'ach_year']) as $r) { if ($r['ach_title'] === '') continue;
        if ($r['ach_year'] !== '' && (!ctype_digit($r['ach_year']) || $r['ach_year'] < 1950 || $r['ach_year'] > $year)) { $errors[] = 'Invalid achievement year.'; continue; }
        $d['achievements'][] = $r; }
    $d['hobbies'] = []; foreach ((array)($p['hobby'] ?? []) as $h) { $h = trim((string)$h); if ($h !== '') $d['hobbies'][] = mb_substr($h, 0, 80); }
    return $d;
}

/* ---------- load existing ---------- */
$existing = null;
if ($id) { $existing = load_full(get_owned_biodata($id)); }

/* ---------- save ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'draft';
    $strict = in_array($action, ['save', 'preview'], true);
    $d = validate_post($_POST, $strict, $errors);
    $photo = $existing['photo'] ?? null; $newPhoto = null;
    if (!$errors) { try { $newPhoto = save_upload($_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'bio' . $uid); } catch (RuntimeException $ex) { $errors[] = $ex->getMessage(); } }
    if (!$errors) {
        $pdo = db(); $pdo->beginTransaction();
        try {
            $status = $strict ? 'saved' : ($existing['status'] ?? 'draft');
            if ($newPhoto) $photo = $newPhoto;
            $cols = [$d['title'], $status, $photo, $d['full_name'], $d['dob'] ?: null, $d['gender'], $d['contact'], $d['email'], $d['address'], $d['nationality'], $d['marital_status'], $d['career_objective'], $d['languages'], $d['strengths'], $d['additional_information']];
            if ($existing) {
                $pdo->prepare('UPDATE biodata SET title=?,status=?,photo=?,full_name=?,dob=?,gender=?,contact=?,email=?,address=?,nationality=?,marital_status=?,career_objective=?,languages=?,strengths=?,additional_information=? WHERE id=? AND user_id=?')
                    ->execute(array_merge($cols, [$existing['id'], $uid]));
                $bid = (int)$existing['id'];
                foreach (['education', 'skills', 'projects', 'achievements', 'hobbies'] as $t) $pdo->prepare("DELETE FROM $t WHERE biodata_id=?")->execute([$bid]);
            } else {
                $pdo->prepare('INSERT INTO biodata (title,status,photo,full_name,dob,gender,contact,email,address,nationality,marital_status,career_objective,languages,strengths,additional_information,user_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute(array_merge($cols, [$uid]));
                $bid = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO customization (biodata_id) VALUES (?)')->execute([$bid]);
            }
            $st = $pdo->prepare('INSERT INTO education (biodata_id,degree,institution,university,passing_year,percentage) VALUES (?,?,?,?,?,?)');
            foreach ($d['education'] as $r) $st->execute([$bid, $r['edu_degree'], $r['edu_institution'], $r['edu_university'], $r['edu_year'] ?: null, $r['edu_percentage'] !== '' ? $r['edu_percentage'] : null]);
            $st = $pdo->prepare('INSERT INTO skills (biodata_id,skill_name,skill_level) VALUES (?,?,?)');
            foreach ($d['skills'] as $r) $st->execute([$bid, $r['skill_name'], $r['skill_level']]);
            $st = $pdo->prepare('INSERT INTO projects (biodata_id,project_title,description,technologies,project_link) VALUES (?,?,?,?,?)');
            foreach ($d['projects'] as $r) $st->execute([$bid, $r['proj_title'], $r['proj_desc'], $r['proj_tech'], $r['proj_link'] ?: null]);
            $st = $pdo->prepare('INSERT INTO achievements (biodata_id,title,description,year) VALUES (?,?,?,?)');
            foreach ($d['achievements'] as $r) $st->execute([$bid, $r['ach_title'], $r['ach_desc'], $r['ach_year'] ?: null]);
            $st = $pdo->prepare('INSERT INTO hobbies (biodata_id,hobby_name) VALUES (?,?)');
            foreach ($d['hobbies'] as $h) $st->execute([$bid, $h]);
            $pdo->commit();
        } catch (Throwable $ex) { $pdo->rollBack(); if ($newPhoto) delete_upload($newPhoto); throw $ex; }
        if ($newPhoto && $existing) delete_upload($existing['photo']);
        log_activity($uid, ($existing ? 'Updated' : 'Created') . ' bio-data “' . $d['title'] . '”' . ($strict ? '' : ' (draft)'));
        if ($action === 'preview') redirect('preview.php?id=' . $bid);
        if ($action === 'save') { flash('success', 'Bio-data saved successfully.'); redirect('my_biodata.php'); }
        flash('success', 'Draft saved. You can continue later.'); redirect('create_biodata.php?id=' . $bid);
    }
    // validation failed → redisplay what the user typed
    $form = $d + ['id' => $id, 'photo_path' => $existing['photo_path'] ?? null];
    foreach (['education' => ['degree' => 'edu_degree', 'institution' => 'edu_institution', 'university' => 'edu_university', 'passing_year' => 'edu_year', 'percentage' => 'edu_percentage'],
              'skills' => ['skill_name' => 'skill_name', 'skill_level' => 'skill_level'], 'projects' => ['project_title' => 'proj_title', 'description' => 'proj_desc', 'technologies' => 'proj_tech', 'project_link' => 'proj_link'],
              'achievements' => ['title' => 'ach_title', 'description' => 'ach_desc', 'year' => 'ach_year']] as $t => $map) {
        $form[$t] = array_map(function ($r) use ($map) { $o = []; foreach ($map as $col => $k) $o[$col] = $r[$k]; return $o; }, $d[$t]);
    }
    $form['hobbies'] = array_map(fn($h) => ['hobby_name' => $h], $d['hobbies']);
} else {
    $form = $existing ?: ['title' => 'My Bio-data', 'full_name' => $_SESSION['user_name'] ?? '', 'email' => $_SESSION['user_email'] ?? '', 'dob' => '', 'gender' => '', 'contact' => '', 'address' => '',
        'nationality' => 'Indian', 'marital_status' => '', 'career_objective' => '', 'languages' => '', 'strengths' => '', 'additional_information' => '',
        'education' => [], 'skills' => [], 'projects' => [], 'achievements' => [], 'hobbies' => [], 'photo_path' => null, 'id' => 0];
    if (!$existing) $form['photo_path'] = current_user()['profile_photo'];
}
$f = fn($k) => e($form[$k] ?? '');

/* ---------- row partials ---------- */
function r_edu($r = []) { return '<div class="row-card dyn-row"><button type="button" class="rm" title="Remove"><i class="bi bi-x-lg"></i></button><div class="row g-2">
 <div class="col-md-6 field"><label>Degree / Course</label><input name="edu_degree[]" class="form-control" value="' . e($r['degree'] ?? '') . '" placeholder="B.E. Computer Science"></div>
 <div class="col-md-6 field"><label>Institution</label><input name="edu_institution[]" class="form-control" value="' . e($r['institution'] ?? '') . '"></div>
 <div class="col-md-6 field"><label>University / Board</label><input name="edu_university[]" class="form-control" value="' . e($r['university'] ?? '') . '" placeholder="VTU"></div>
 <div class="col-md-3 field"><label>Year of Passing</label><input name="edu_year[]" class="form-control" data-type="year" value="' . e($r['passing_year'] ?? '') . '" placeholder="2026"></div>
 <div class="col-md-3 field"><label>Percentage / CGPA→%</label><input name="edu_percentage[]" class="form-control edu-pct" data-type="percent" value="' . e(fmt_pct($r['percentage'] ?? '')) . '" placeholder="85.5"></div></div></div>'; }
function r_skill($r = []) { $l = $r['skill_level'] ?? 'Intermediate'; $o = ''; foreach (['Beginner', 'Intermediate', 'Advanced'] as $x) $o .= '<option' . ($x === $l ? ' selected' : '') . '>' . $x . '</option>';
  return '<div class="row-card dyn-row slim"><button type="button" class="rm"><i class="bi bi-x-lg"></i></button><div class="row g-2"><div class="col-7 field"><label>Skill</label><input name="skill_name[]" class="form-control" value="' . e($r['skill_name'] ?? '') . '" placeholder="PHP"></div>
  <div class="col-5 field"><label>Level</label><select name="skill_level[]" class="form-select">' . $o . '</select></div></div></div>'; }
function r_proj($r = []) { return '<div class="row-card dyn-row"><button type="button" class="rm"><i class="bi bi-x-lg"></i></button><div class="row g-2">
 <div class="col-md-6 field"><label>Project Title</label><input name="proj_title[]" class="form-control" value="' . e($r['project_title'] ?? '') . '"></div>
 <div class="col-md-6 field"><label>Technologies Used</label><input name="proj_tech[]" class="form-control" value="' . e($r['technologies'] ?? '') . '" placeholder="PHP, MySQL, jQuery"></div>
 <div class="col-12 field"><label>Description</label><textarea name="proj_desc[]" rows="2" class="form-control">' . e($r['description'] ?? '') . '</textarea></div>
 <div class="col-12 field"><label>Project Link <span class="muted">(optional)</span></label><input name="proj_link[]" class="form-control" data-type="url" value="' . e($r['project_link'] ?? '') . '" placeholder="https://github.com/..."></div></div></div>'; }
function r_ach($r = []) { return '<div class="row-card dyn-row"><button type="button" class="rm"><i class="bi bi-x-lg"></i></button><div class="row g-2">
 <div class="col-md-8 field"><label>Achievement Title</label><input name="ach_title[]" class="form-control" value="' . e($r['title'] ?? '') . '"></div>
 <div class="col-md-4 field"><label>Year</label><input name="ach_year[]" class="form-control" data-type="year" value="' . e($r['year'] ?? '') . '"></div>
 <div class="col-12 field"><label>Description</label><textarea name="ach_desc[]" rows="2" class="form-control">' . e($r['description'] ?? '') . '</textarea></div></div></div>'; }
function r_hobby($r = []) { return '<div class="dyn-row hobby-row"><input name="hobby[]" class="form-control" value="' . e($r['hobby_name'] ?? '') . '" placeholder="e.g. Photography"><button type="button" class="rm-inline" title="Remove"><i class="bi bi-x-lg"></i></button></div>'; }

$steps = ['Personal', 'Objective', 'Education', 'Skills', 'Projects', 'Achievements', 'Hobbies', 'Details'];
$layout = 'app'; $active = 'create'; $pageTitle = $existing ? 'Edit Bio-data' : 'Create Bio-data';
include __DIR__ . '/includes/header.php';
?>
<?php if ($errors): ?><div class="alert alert-danger"><strong>Please fix the following:</strong><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<form id="bioForm" method="post" enctype="multipart/form-data" novalidate class="js-loading">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>"><input type="hidden" name="action" id="actionField" value="draft">
  <div class="card-bc stepper-card">
    <div class="d-flex justify-content-between align-items-center mb-2"><strong id="stepLabel">Step 1 of 8</strong><span class="muted small" id="stepPct">0%</span></div>
    <div class="progress progress-lg"><div class="progress-bar" id="stepBar" style="width:12.5%"></div></div>
    <div class="step-pills"><?php foreach ($steps as $i => $s): ?><button type="button" class="step-pill" data-go="<?= $i ?>"><span><?= $i + 1 ?></span><em><?= $s ?></em></button><?php endforeach; ?></div>
  </div>

  <div class="card-bc mt-3">
    <!-- 1 PERSONAL -->
    <section class="step" data-step="0"><h3 class="step-title"><i class="bi bi-person"></i> Personal Information</h3>
      <div class="row g-3">
        <div class="col-md-8 field"><label>Document Title <span class="req">*</span></label><input name="title" class="form-control" value="<?= $f('title') ?>" data-required maxlength="120" placeholder="e.g. Software Engineer Bio-data"></div>
        <div class="col-md-4 text-center"><div class="photo-box" id="photoBox"><img id="photoPreview" src="<?= !empty($form['photo_path']) ? e($form['photo_path']) : '' ?>" alt="" <?= empty($form['photo_path']) ? 'style="display:none"' : '' ?>><i class="bi bi-person-bounding-box" id="photoIcon" <?= !empty($form['photo_path']) ? 'style="display:none"' : '' ?>></i></div>
          <div class="field"><label class="btn btn-bc-outline btn-sm mt-2"><i class="bi bi-camera"></i> <span id="photoBtnText"><?= !empty($form['photo_path']) ? 'Change photograph' : 'Upload photograph' ?></span><input type="file" name="photo" id="photoInput" accept="image/jpeg,image/png,image/webp" hidden></label><div class="invalid-feedback"></div></div></div>
        <div class="col-md-6 field"><label>Full Name <span class="req">*</span></label><input name="full_name" class="form-control" value="<?= $f('full_name') ?>" data-required data-type="name"></div>
        <div class="col-md-6 field"><label>Date of Birth <span class="req">*</span></label><input type="date" name="dob" class="form-control" value="<?= $f('dob') ?>" data-required data-type="dob" max="<?= date('Y-m-d', strtotime('-10 years')) ?>"></div>
        <div class="col-md-6 field"><label>Gender <span class="req">*</span></label><select name="gender" class="form-select" data-required><option value="">Select…</option><?php foreach (['Male', 'Female', 'Other'] as $g): ?><option <?= ($form['gender'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option><?php endforeach; ?></select></div>
        <div class="col-md-6 field"><label>Marital Status <span class="req">*</span></label><select name="marital_status" class="form-select" data-required><option value="">Select…</option><?php foreach (['Single', 'Married', 'Divorced', 'Widowed'] as $g): ?><option <?= ($form['marital_status'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option><?php endforeach; ?></select></div>
        <div class="col-md-6 field"><label>Contact Number <span class="req">*</span></label><input name="contact" class="form-control" value="<?= $f('contact') ?>" data-required data-type="mobile" placeholder="10-digit mobile"></div>
        <div class="col-md-6 field"><label>Email <span class="req">*</span></label><input type="email" name="email" class="form-control" value="<?= $f('email') ?>" data-required data-type="email"></div>
        <div class="col-md-6 field"><label>Nationality <span class="req">*</span></label><input name="nationality" class="form-control" value="<?= $f('nationality') ?>" data-required></div>
        <div class="col-12 field"><label>Address <span class="req">*</span></label><textarea name="address" rows="2" class="form-control" data-required maxlength="500"><?= $f('address') ?></textarea></div>
      </div></section>

    <!-- 2 OBJECTIVE -->
    <section class="step" data-step="1"><h3 class="step-title"><i class="bi bi-bullseye"></i> Career Objective</h3>
      <div class="field"><label>Your objective</label><textarea name="career_objective" id="objective" rows="6" maxlength="1500" class="form-control" placeholder="A motivated computer science graduate seeking…"><?= $f('career_objective') ?></textarea><div class="tiny muted text-end"><span id="objCount">0</span>/1500</div></div></section>

    <!-- 3 EDUCATION -->
    <section class="step" data-step="2"><h3 class="step-title"><i class="bi bi-mortarboard"></i> Educational Qualifications</h3>
      <div id="eduList" class="dyn-list"><?php foreach ($form['education'] ?: [[]] as $r) echo r_edu($r); ?></div>
      <button type="button" class="btn btn-bc-outline btn-sm" data-add="edu"><i class="bi bi-plus-lg"></i> Add education</button>
      <div class="calc mt-3"><div class="fw-semibold mb-1"><i class="bi bi-calculator"></i> CGPA → Percentage calculator</div>
        <div class="row g-2 align-items-end"><div class="col-sm-3"><label class="tiny">CGPA</label><input type="number" step="0.01" min="0" max="10" id="cgpa" class="form-control form-control-sm" placeholder="8.4"></div>
          <div class="col-sm-3"><label class="tiny">Multiplier (editable)</label><input type="number" step="0.01" id="cgpaFactor" class="form-control form-control-sm" value="9.5"></div>
          <div class="col-sm-3"><label class="tiny">Percentage</label><div class="calc-out" id="cgpaOut">—</div></div>
          <div class="col-sm-3"><button type="button" class="btn btn-bc btn-sm w-100" id="cgpaApply">Use in last row</button></div></div>
        <div class="tiny muted mt-2">Formula: Percentage = CGPA × multiplier. Many universities (e.g. VTU) use 10-point CGPA × 10 − 7.5 or ×9.5, but <strong>conversion formulas vary by university</strong> – check yours and edit the multiplier.</div></div></section>

    <!-- 4 SKILLS -->
    <section class="step" data-step="3"><h3 class="step-title"><i class="bi bi-cpu"></i> Technical Skills</h3>
      <div id="skillList" class="dyn-list"><?php foreach ($form['skills'] ?: [[]] as $r) echo r_skill($r); ?></div>
      <button type="button" class="btn btn-bc-outline btn-sm" data-add="skill"><i class="bi bi-plus-lg"></i> Add skill</button></section>

    <!-- 5 PROJECTS -->
    <section class="step" data-step="4"><h3 class="step-title"><i class="bi bi-kanban"></i> Projects</h3>
      <div id="projList" class="dyn-list"><?php foreach ($form['projects'] ?: [[]] as $r) echo r_proj($r); ?></div>
      <button type="button" class="btn btn-bc-outline btn-sm" data-add="proj"><i class="bi bi-plus-lg"></i> Add project</button></section>

    <!-- 6 ACHIEVEMENTS -->
    <section class="step" data-step="5"><h3 class="step-title"><i class="bi bi-trophy"></i> Achievements</h3>
      <div id="achList" class="dyn-list"><?php foreach ($form['achievements'] ?: [[]] as $r) echo r_ach($r); ?></div>
      <button type="button" class="btn btn-bc-outline btn-sm" data-add="ach"><i class="bi bi-plus-lg"></i> Add achievement</button></section>

    <!-- 7 HOBBIES -->
    <section class="step" data-step="6"><h3 class="step-title"><i class="bi bi-controller"></i> Hobbies &amp; Interests</h3>
      <div id="hobbyList" class="dyn-list hobby-grid"><?php foreach ($form['hobbies'] ?: [[]] as $r) echo r_hobby($r); ?></div>
      <button type="button" class="btn btn-bc-outline btn-sm" data-add="hobby"><i class="bi bi-plus-lg"></i> Add hobby</button></section>

    <!-- 8 DETAILS -->
    <section class="step" data-step="7"><h3 class="step-title"><i class="bi bi-person-lines-fill"></i> Personal Details</h3>
      <div class="row g-3"><div class="col-md-6 field"><label>Languages Known</label><input name="languages" class="form-control" value="<?= $f('languages') ?>" placeholder="English, Hindi, Kannada"></div>
        <div class="col-md-6 field"><label>Strengths</label><input name="strengths" class="form-control" value="<?= $f('strengths') ?>" placeholder="Teamwork, quick learner"></div>
        <div class="col-12 field"><label>Additional Information</label><textarea name="additional_information" rows="4" class="form-control" maxlength="1500"><?= $f('additional_information') ?></textarea></div></div></section>
  </div>

  <div class="form-actions">
    <button type="button" class="btn btn-light" id="prevBtn"><i class="bi bi-arrow-left"></i> Previous</button>
    <div class="ms-auto d-flex gap-2 flex-wrap justify-content-end">
      <button type="submit" class="btn btn-bc-outline" data-action="draft"><i class="bi bi-floppy"></i> Save Draft</button>
      <button type="button" class="btn btn-bc" id="nextBtn">Next <i class="bi bi-arrow-right"></i></button>
      <button type="submit" class="btn btn-bc-outline final-only" data-action="preview"><i class="bi bi-eye"></i> Preview Bio-data</button>
      <button type="submit" class="btn btn-success final-only" data-action="save"><i class="bi bi-check2-circle"></i> Save Bio-data</button>
    </div>
  </div>
</form>

<template id="tpl-edu"><?= r_edu() ?></template><template id="tpl-skill"><?= r_skill() ?></template><template id="tpl-proj"><?= r_proj() ?></template>
<template id="tpl-ach"><?= r_ach() ?></template><template id="tpl-hobby"><?= r_hobby() ?></template>
<?php $extraJs = ['biodata.js']; include __DIR__ . '/includes/footer.php'; ?>
