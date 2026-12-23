<?php
/**
 * Jurnal Prodi KJP — Controller halaman publik OPAC (index.php?p=jurnal_prodi)
 * Di-include oleh Opac::loadPluginPath() → $dbs, $sysconf tersedia.
 * Halaman standalone premium: lepas dari buffer template OPAC.
 */

if (!defined('KJP_JURNAL_VER')) die('Direct access not allowed!');

require_once KJP_JURNAL_DIR . 'src/Installer.php';
require_once KJP_JURNAL_DIR . 'src/Core.php';

// Standalone: buang buffer template OPAC, kita render dokumen penuh sendiri
while (ob_get_level() > 0) ob_end_clean();

KJP\Core::init($dbs);

if (!KJP\Installer::ensure($dbs)) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Instalasi gagal</title></head>'
       . '<body style="font-family:sans-serif;padding:40px;background:#f3f6f8;color:#2a4356">'
       . '<h2>⚠️ Instalasi Jurnal Prodi KJP gagal</h2><pre>' . KJP\Core::e(implode("\n", KJP\Installer::$errors)) . '</pre>'
       . '<p>Periksa hak CREATE TABLE pada database &amp; tulis folder <code>files/</code>.</p></body></html>';
    exit;
}

// CSP khusus halaman ini (PDF.js worker, font CDN, inline config)
header('Content-Security-Policy: default-src \'self\' data: blob: https:; script-src \'self\' \'unsafe-inline\' \'unsafe-eval\' https: blob:; style-src \'self\' \'unsafe-inline\' https:; img-src \'self\' data: blob: https:; font-src \'self\' data: https:; connect-src \'self\' https: blob: data:; worker-src \'self\' blob:; object-src \'self\' blob:');
header('X-Content-Type-Options: nosniff');

/* ── Streaming PDF (dukung HTTP Range untuk PDF.js) ───────────── */
if (isset($_GET['doc'])) {
    $id = (int)$_GET['doc'];
    $item = KJP\Core::item($id);
    if (!$item || !$item['active'] || $item['source'] !== 'pdf' || !$item['file']) {
        http_response_code(404); exit('Dokumen tidak ditemukan.');
    }
    $real = realpath(KJP_JURNAL_UP_DIR . $item['file']);
    $base = realpath(KJP_JURNAL_UP_DIR);
    if (!$real || !$base || !str_starts_with($real, $base) || !is_file($real)) {
        http_response_code(404); exit('File tidak ditemukan.');
    }
    KJP\Core::hit($id);

    $size = filesize($real);
    $start = 0; $end = $size - 1;
    $dl = isset($_GET['dl']);
    header('Content-Type: application/pdf');
    header('Accept-Ranges: bytes');
    header('Content-Disposition: ' . ($dl ? 'attachment' : 'inline') . '; filename="kjp-dokumen-' . $id . '.pdf"');
    header('Cache-Control: private, max-age=600');

    if (!empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
        if ($m[1] === '' && $m[2] !== '') {
            $start = max(0, $size - (int)$m[2]);
        } else {
            $start = (int)$m[1];
            if ($m[2] !== '') $end = min($end, (int)$m[2]);
        }
        if ($start > $end || $start >= $size) {
            http_response_code(416); header("Content-Range: bytes */{$size}"); exit;
        }
        http_response_code(206);
        header("Content-Range: bytes {$start}-{$end}/{$size}");
    }
    header('Content-Length: ' . ($end - $start + 1));
    $fp = fopen($real, 'rb');
    fseek($fp, $start);
    $left = $end - $start + 1;
    while ($left > 0 && !feof($fp)) {
        $chunk = fread($fp, (int)min(131072, $left));
        if ($chunk === false) break;
        echo $chunk;
        $left -= strlen($chunk);
        flush();
    }
    fclose($fp);
    exit;
}

/* ── API JSON ─────────────────────────────────────────────────── */
if (isset($_GET['api'])) {
    $api = $_GET['api'];
    if ($api === 'data') {
        KJP\Core::json([
            'ok' => true,
            'prodi' => KJP\Core::prodi(true),
            'items' => KJP\Core::publicItems(KJP\Core::items(['active' => 1])),
            'types' => KJP\Core::types(),
        ]);
    }
    if ($api === 'hit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!KJP\Core::csrfCheck($_POST['csrf'] ?? '')) KJP\Core::json(['ok' => false, 'msg' => 'Token tidak valid'], 403);
        KJP\Core::hit((int)($_POST['id'] ?? 0));
        KJP\Core::json(['ok' => true]);
    }
    KJP\Core::json(['ok' => false, 'msg' => 'API tidak dikenal'], 404);
}

/* ── Halaman publik ───────────────────────────────────────────── */
$settings = KJP\Core::settings();
$prodi = KJP\Core::prodi(true);
$items = KJP\Core::publicItems(KJP\Core::items(['active' => 1]));
$types = KJP\Core::types();

$pdfjsSources = [];
if (is_file(KJP_JURNAL_DIR . 'assets/pdfjs/pdf.min.js')) {
    $pdfjsSources[] = ['js' => KJP_JURNAL_URL . 'assets/pdfjs/pdf.min.js', 'worker' => KJP_JURNAL_URL . 'assets/pdfjs/pdf.worker.min.js'];
}
$pdfjsSources[] = ['js' => 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js', 'worker' => 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js'];

$payload = [
    'ver' => KJP_JURNAL_VER,
    'pageUrl' => SWB . 'index.php?p=jurnal_prodi',
    'pluginUrl' => KJP_JURNAL_URL,
    'upUrl' => KJP_JURNAL_UP_URL,
    'csrf' => KJP\Core::csrfToken(),
    'types' => $types,
    'prodi' => $prodi,
    'items' => $items,
    'settings' => [
        'brand_name' => $settings['brand_name'], 'brand_short' => $settings['brand_short'],
        'site_title' => $settings['site_title'], 'opac_url' => $settings['opac_url'],
    ],
    'pdfjs' => $pdfjsSources,
    'cmap' => 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/cmaps/',
];

header('Content-Type: text/html; charset=utf-8');
require KJP_JURNAL_DIR . 'views/public.php';
exit;