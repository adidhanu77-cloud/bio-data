<?php
/**
 * Renders a bio-data document as HTML. The SAME markup + assets/css/biodata.css is used for
 * the live preview, print view and the Dompdf PDF (so it avoids flexbox/grid/CSS variables).
 */
function bio_photo_src(array $d, bool $pdf): string {
    $p = $d['photo_path'] ?? '';
    if (!$p) return '';
    $file = __DIR__ . '/../' . $p;
    if (!is_file($file)) return '';
    if ($pdf) {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($file));
    }
    return e($p) . '?v=' . filemtime($file);
}
function bio_sec(string $title, string $body): string {
    return $body === '' ? '' : '<div class="sec"><h2>' . e($title) . '</h2>' . $body . '</div>';
}
function bio_personal_rows(array $d): string {
    $rows = ['Date of Birth' => $d['dob'] ? date('d M Y', strtotime($d['dob'])) : '', 'Gender' => $d['gender'], 'Marital Status' => $d['marital_status'],
             'Nationality' => $d['nationality'], 'Contact' => $d['contact'], 'Email' => $d['email'], 'Address' => $d['address']];
    $h = '<table class="kv">';
    foreach ($rows as $k => $v) if (trim((string)$v) !== '') $h .= '<tr><td class="k">' . e($k) . '</td><td class="v">' . nl2br(e($v)) . '</td></tr>';
    return $h . '</table>';
}
function bio_education(array $d): string {
    if (!$d['education']) return '';
    $h = '<table class="grid"><tr><th>Degree / Course</th><th>Institution</th><th>University / Board</th><th>Year</th><th>%</th></tr>';
    foreach ($d['education'] as $r)
        $h .= '<tr><td>' . e($r['degree']) . '</td><td>' . e($r['institution']) . '</td><td>' . e($r['university']) . '</td><td>' . e($r['passing_year']) . '</td><td>' . ($r['percentage'] !== null ? e(fmt_pct($r['percentage'])) : '') . '</td></tr>';
    return $h . '</table>';
}
function bio_skills(array $d, bool $bars = true): string {
    if (!$d['skills']) return '';
    $w = ['Beginner' => 35, 'Intermediate' => 65, 'Advanced' => 100];
    $h = '<table class="skills">';
    foreach ($d['skills'] as $s)
        $h .= '<tr><td class="sn">' . e($s['skill_name']) . '</td><td class="sl">' . ($bars
            ? '<div class="bar"><div class="fill" style="width:' . $w[$s['skill_level']] . '%"></div></div>'
            : e($s['skill_level'])) . '</td></tr>';
    return $h . '</table>';
}
function bio_projects(array $d): string {
    $h = '';
    foreach ($d['projects'] as $p) {
        $h .= '<div class="item"><div class="t">' . e($p['project_title']) . '</div>';
        if ($p['technologies']) $h .= '<div class="m"><b>Technologies:</b> ' . e($p['technologies']) . '</div>';
        if ($p['description']) $h .= '<div>' . nl2br(e($p['description'])) . '</div>';
        if ($p['project_link']) $h .= '<div class="m">Link: ' . e($p['project_link']) . '</div>';
        $h .= '</div>';
    }
    return $h;
}
function bio_achievements(array $d): string {
    $h = '';
    foreach ($d['achievements'] as $a) {
        $h .= '<div class="item"><div class="t">' . e($a['title']) . ($a['year'] ? ' <span class="m">(' . e($a['year']) . ')</span>' : '') . '</div>';
        if ($a['description']) $h .= '<div>' . nl2br(e($a['description'])) . '</div>';
        $h .= '</div>';
    }
    return $h;
}
function bio_hobbies(array $d): string {
    if (!$d['hobbies']) return '';
    $h = '<div class="chips">';
    foreach ($d['hobbies'] as $x) $h .= '<span class="chip">' . e($x['hobby_name']) . '</span> ';
    return $h . '</div>';
}
function bio_extra(array $d): string {
    $h = '';
    if (trim((string)$d['languages'])) $h .= '<p><b>Languages Known:</b> ' . e($d['languages']) . '</p>';
    if (trim((string)$d['strengths'])) $h .= '<p><b>Strengths:</b> ' . e($d['strengths']) . '</p>';
    if (trim((string)$d['additional_information'])) $h .= '<p>' . nl2br(e($d['additional_information'])) . '</p>';
    return $h;
}
function bio_objective(array $d): string { return trim((string)$d['career_objective']) ? '<p>' . nl2br(e($d['career_objective'])) . '</p>' : ''; }

function render_biodata(array $d, array $c, bool $pdf = false): string {
    $c = sanitize_custom($c);
    $tpl = $c['template_name'];
    $img = bio_photo_src($d, $pdf);
    $photo = $img ? '<img class="photo" src="' . $img . '" alt="Photograph">' : '';
    $name = e($d['full_name'] ?: 'Your Name');
    $px = SIZES[$c['font_size']];
    $ff = $pdf ? PDF_FONTS[$c['font_family']] . ', sans-serif' : FONTS[$c['font_family']];
    $style = 'font-family:' . $ff . ';font-size:' . $px . 'px;color:' . $c['font_color'] . ';background:' . $c['background_color'] . ';text-align:' . $c['text_alignment'] . ';';
    $o = '<div id="bioDoc" class="bio tpl-' . $tpl . ' hs-' . $c['heading_style'] . ($pdf ? ' is-pdf' : '') . '" style="' . $style . '">';

    $objective = bio_sec('Career Objective', bio_objective($d));
    $education = bio_sec('Educational Qualifications', bio_education($d));
    $projects  = bio_sec('Projects', bio_projects($d));
    $ach       = bio_sec('Achievements', bio_achievements($d));
    $hobbies   = bio_sec('Hobbies & Interests', bio_hobbies($d));
    $extra     = bio_sec('Personal Details', bio_extra($d));

    if ($tpl === 'classic') {
        $o .= '<div class="head">' . $photo . '<h1>' . $name . '</h1></div>'
            . bio_sec('Personal Information', bio_personal_rows($d)) . $objective . $education
            . bio_sec('Technical Skills', bio_skills($d, false)) . $projects . $ach . $hobbies . $extra;
    } elseif ($tpl === 'minimal') {
        $o .= '<table class="head"><tr><td><h1>' . $name . '</h1><div class="sub">'
            . e(trim(($d['email'] ?? '') . '  ' . ($d['contact'] ?? ''))) . '</div></td><td class="pc">' . $photo . '</td></tr></table>'
            . bio_sec('About', bio_objective($d)) . bio_sec('Personal Information', bio_personal_rows($d)) . $education
            . bio_sec('Skills', bio_skills($d, true)) . $projects . $ach . $hobbies . $extra;
    } elseif ($tpl === 'corporate') {
        $o .= '<table class="head"><tr><td><h1>' . $name . '</h1><div class="sub">' . e($d['title'] ?? '') . '</div></td><td class="pc">' . $photo . '</td></tr></table>'
            . '<div class="body">' . bio_sec('Personal Information', bio_personal_rows($d)) . $objective . $education
            . bio_sec('Technical Skills', bio_skills($d, true)) . $projects . $ach . $hobbies . $extra . '</div>';
    } else { // creative
        $side = $photo . '<h1>' . $name . '</h1>'
            . ($d['email'] ? '<div class="sm">' . e($d['email']) . '</div>' : '') . ($d['contact'] ? '<div class="sm">' . e($d['contact']) . '</div>' : '')
            . ($d['address'] ? '<div class="sm">' . nl2br(e($d['address'])) . '</div>' : '')
            . ($d['dob'] ? '<div class="sm">Born: ' . date('d M Y', strtotime($d['dob'])) . '</div>' : '')
            . bio_sec('Skills', bio_skills($d, true)) . bio_sec('Hobbies', bio_hobbies($d));
        $main = $objective . $education . $projects . $ach . bio_sec('Personal Details', bio_extra($d)
            . ($d['gender'] || $d['marital_status'] || $d['nationality'] ? '<p>' . e(implode(' · ', array_filter([$d['gender'], $d['marital_status'], $d['nationality']]))) . '</p>' : ''));
        $o .= '<table class="cols"><tr><td class="side">' . $side . '</td><td class="main">' . $main . '</td></tr></table>';
    }
    return $o . '</div>';
}
