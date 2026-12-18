<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/render.php';
require_login();
$data = load_full(get_owned_biodata((int)($_GET['id'] ?? 0)));   // ownership check

$autoload = file_exists(__DIR__ . '/vendor/autoload.php') ? __DIR__ . '/vendor/autoload.php' : __DIR__ . '/vendor/dompdf/autoload.inc.php';
if (!file_exists($autoload)) { flash('danger', 'Dompdf is not installed. Run "composer require dompdf/dompdf" (see README).'); redirect('preview.php?id=' . $data['id']); }
require_once $autoload;

use Dompdf\Dompdf;
use Dompdf\Options;

$c = $data['custom'];
$css = file_get_contents(__DIR__ . '/assets/css/biodata.css');
// @page margins give real margins on every page; a fixed full-page div paints the chosen background colour behind them on all pages.
$html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>@page{margin:34px 38px}' . $css . '</style></head><body>'
      . '<div style="position:fixed;left:-38px;top:-34px;width:1000px;height:1400px;background:' . $c['background_color'] . ';z-index:-1"></div>'
      . render_biodata($data, $c, true) . '</body></html>';

$opt = new Options();
$opt->set('defaultFont', PDF_FONTS[$c['font_family']]);
$opt->set('isRemoteEnabled', false);
$opt->set('isHtml5ParserEnabled', true);
$opt->set('chroot', __DIR__);
$pdf = new Dompdf($opt);
$pdf->loadHtml($html, 'UTF-8');
$pdf->setPaper('A4', 'portrait');
$pdf->render();

$base = preg_replace('/[^A-Za-z0-9]+/', '_', trim(($data['full_name'] ?: 'Biodata') . '_' . $data['title'], ' _'));
log_activity((int)$_SESSION['user_id'], 'Downloaded PDF “' . $data['title'] . '”');
$pdf->stream(substr($base, 0, 80) . '.pdf', ['Attachment' => true]);
exit;
