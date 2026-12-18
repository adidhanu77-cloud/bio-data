<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

const TEMPLATES = [
    'classic'   => ['Classic Professional', 'Traditional formal layout with a photo at the top and clear section headings.', '#1F2937'],
    'minimal'   => ['Modern Minimal',       'Clean spacing, light dividers and modern typography.',                           '#5B5FEF'],
    'corporate' => ['Corporate Executive',  'Dark header band, elegant borders and structured headings.',                      '#1F2A44'],
    'creative'  => ['Creative Profile',     'Colourful sidebar with photo, skills and hobbies beside the main content.',       '#5B5FEF'],
];
const FONTS   = ['Arial' => "Arial, Helvetica, sans-serif", 'Times New Roman' => "'Times New Roman', Times, serif",
                 'Georgia' => "Georgia, serif", 'Poppins' => "'Poppins', sans-serif", 'Roboto' => "'Roboto', sans-serif"];
const PDF_FONTS = ['Arial' => 'Helvetica', 'Times New Roman' => 'Times', 'Georgia' => 'Times', 'Poppins' => 'Helvetica', 'Roboto' => 'Helvetica'];
const SIZES   = ['small' => 12, 'medium' => 14, 'large' => 16];
const HEADINGS = ['bold', 'underlined', 'colored'];
const ALIGNS   = ['left', 'center', 'justify'];

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $u): void { header('Location: ' . $u); exit; }
function flash(?string $type = null, ?string $msg = null) {
    if ($type !== null) { $_SESSION['flash'][] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f;
}
function log_activity(int $uid, string $text): void {
    db()->prepare('INSERT INTO activity_log (user_id, action) VALUES (?, ?)')->execute([$uid, $text]);
}
function fmt_dt(?string $d, string $fmt = 'd M Y, h:i A'): string { return $d ? date($fmt, strtotime($d)) : '—'; }
function time_ago(string $d): string {
    $s = time() - strtotime($d);
    if ($s < 60) return 'just now'; if ($s < 3600) return floor($s / 60) . ' min ago';
    if ($s < 86400) return floor($s / 3600) . ' hr ago'; return floor($s / 86400) . ' day(s) ago';
}

/* ---------- ownership-checked loading ---------- */
function get_owned_biodata(int $id, bool $json = false): array {
    $s = db()->prepare('SELECT b.*, u.profile_photo AS user_photo FROM biodata b JOIN users u ON u.id=b.user_id WHERE b.id=? AND b.user_id=?');
    $s->execute([$id, $_SESSION['user_id']]);
    $r = $s->fetch();
    if (!$r) {
        http_response_code(404);
        if ($json) die('Not found');
        flash('danger', 'That bio-data was not found or does not belong to your account.');
        redirect('my_biodata.php');
    }
    return $r;
}
function default_custom(): array {
    return ['template_name' => 'classic', 'font_family' => 'Arial', 'font_size' => 'medium', 'font_color' => '#172033',
            'background_color' => '#FFFFFF', 'heading_style' => 'bold', 'text_alignment' => 'left'];
}
function sanitize_custom(array $in): array {
    $d = default_custom();
    $c = [];
    $c['template_name'] = isset(TEMPLATES[$in['template_name'] ?? '']) ? $in['template_name'] : $d['template_name'];
    $c['font_family']   = isset(FONTS[$in['font_family'] ?? '']) ? $in['font_family'] : $d['font_family'];
    $c['font_size']     = isset(SIZES[$in['font_size'] ?? '']) ? $in['font_size'] : $d['font_size'];
    $c['heading_style'] = in_array($in['heading_style'] ?? '', HEADINGS, true) ? $in['heading_style'] : $d['heading_style'];
    $c['text_alignment'] = in_array($in['text_alignment'] ?? '', ALIGNS, true) ? $in['text_alignment'] : $d['text_alignment'];
    foreach (['font_color', 'background_color'] as $k)
        $c[$k] = preg_match('/^#[0-9a-fA-F]{6}$/', $in[$k] ?? '') ? strtoupper($in[$k]) : $d[$k];
    return $c;
}
function get_custom(int $biodataId): array {
    $s = db()->prepare('SELECT * FROM customization WHERE biodata_id=?');
    $s->execute([$biodataId]);
    $r = $s->fetch();
    return $r ? sanitize_custom($r) : default_custom();
}
function load_full(array $b): array {
    foreach (['education', 'skills', 'projects', 'achievements', 'hobbies'] as $t) {
        $s = db()->prepare("SELECT * FROM $t WHERE biodata_id=? ORDER BY id");
        $s->execute([$b['id']]);
        $b[$t] = $s->fetchAll();
    }
    $b['custom'] = get_custom((int)$b['id']);
    $b['photo_path'] = $b['photo'] ?: ($b['user_photo'] ?? null);
    return $b;
}

/* ---------- completeness indicator ---------- */
function completeness(array $b): array {
    $parts = [
        ['Personal information', 25, fn() => !array_filter([$b['full_name'], $b['dob'], $b['gender'], $b['contact'], $b['email'], $b['address']], fn($v) => !$v), 'Fill every personal field (name, DOB, gender, contact, email, address).'],
        ['Photograph', 10, fn() => !empty($b['photo_path'] ?? $b['photo']), 'Add a clear passport-style photograph.'],
        ['Career objective', 10, fn() => strlen(trim((string)$b['career_objective'])) >= 40, 'Write a career objective of at least 2 sentences.'],
        ['Education', 15, fn() => count($b['education'] ?? []) > 0, 'Add at least one educational qualification.'],
        ['Technical skills', 15, fn() => count($b['skills'] ?? []) >= 3, 'List at least 3 technical skills.'],
        ['Projects', 10, fn() => count($b['projects'] ?? []) > 0, 'Add a project with technologies used.'],
        ['Achievements', 5, fn() => count($b['achievements'] ?? []) > 0, 'Mention an award, certification or achievement.'],
        ['Hobbies', 5, fn() => count($b['hobbies'] ?? []) > 0, 'Add a few hobbies and interests.'],
        ['Personal details', 5, fn() => trim((string)$b['languages']) !== '' && trim((string)$b['strengths']) !== '', 'Add languages known and your strengths.'],
    ];
    $pct = 0; $missing = []; $tips = [];
    foreach ($parts as [$name, $w, $ok, $tip]) {
        if ($ok()) $pct += $w; else { $missing[] = $name; $tips[] = $tip; }
    }
    return ['pct' => $pct, 'missing' => $missing, 'tips' => $tips];
}

/* ---------- image upload ---------- */
function save_upload(array $f, string $prefix): ?string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Photo upload failed. Please try again.');
    if ($f['size'] > 2 * 1024 * 1024) throw new RuntimeException('Photo must be smaller than 2 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!isset($map[$mime]) || !in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || !@getimagesize($f['tmp_name']))
        throw new RuntimeException('Only JPG, PNG or WEBP images are allowed.');
    $name = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $map[$mime];
    $dir = __DIR__ . '/../uploads/profiles/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    if (!move_uploaded_file($f['tmp_name'], $dir . $name)) throw new RuntimeException('Could not save the uploaded photo.');
    return 'uploads/profiles/' . $name;
}
function delete_upload(?string $path): void {
    if ($path && strpos($path, 'uploads/profiles/') === 0 && strpos($path, '..') === false) {
        $f = __DIR__ . '/../' . $path; if (is_file($f)) @unlink($f);
    }
}

/* ---------- template mini-thumbnail (pure HTML/CSS) ---------- */
function template_thumb(string $key): string {
    $x = '<div class="tt tt-' . e($key) . '">';
    switch ($key) {
        case 'classic':   $x .= '<i class="ph"></i><b></b><s></s><s></s><u></u><s></s><s></s><u></u><s></s>'; break;
        case 'minimal':   $x .= '<div class="row"><div><b></b><s></s></div><i class="ph"></i></div><hr><u></u><s></s><s></s><u></u><s></s>'; break;
        case 'corporate': $x .= '<div class="band"><b></b><i class="ph"></i></div><u></u><s></s><s></s><u></u><s></s><s></s>'; break;
        default:          $x .= '<div class="side"><i class="ph"></i><s></s><s></s><s></s></div><div class="main"><u></u><s></s><s></s><u></u><s></s><s></s></div>';
    }
    return $x . '</div>';
}
function badge_icon(string $t): string { return '<i class="bi bi-' . $t . '"></i>'; }

function fmt_pct($v): string { $v=(string)$v; return strpos($v,'.')!==false ? rtrim(rtrim($v,'0'),'.') : $v; }
