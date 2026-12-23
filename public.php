<?php
/**
 * Jurnal Prodi KJP — Controller halaman publik OPAC (index.php?p=jurnal_prodi)
 * FINAL: streaming PDF anti-macet (lepas lock sesi, kompresi off, ETag/304,
 * tahan proxy-buffering & time-limit) + CSP worker CDN + cmap lokal opsional.
 * Semua fitur lama (Range, unduh, hit, API, halaman publik) tetap utuh.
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

// CSP khusus halaman ini (PDF.js worker lokal/CDN, font CDN, inline config)
header('Content-Security-Policy: default-src \'self\' data: blob: https:; script-src \'self\' \'unsafe-inline\' \'unsafe-eval\' https: blob:; style-src \'self\' \'unsafe-inline\' https:; img-src \'self\' data: blob: https:; font-src \'self\' data: https:; connect-src \'self\' https: blob: data:; worker-src \'self\' blob: https://cdnjs.cloudflare.com; object-src \'self\' blob:');
header('X-Content-Type-Options: nosniff');

/* ── Streaming PDF (dukung HTTP Range untuk PDF.js) — FINAL ANTI-MACET ── */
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

    // Hitung dibaca (dedup sesi) LALU lepas lock sesi SEBELUM streaming.
    // Ini kunci perbaikan: PDF.js menembak banyak Range request paralel;
    // tanpa session_write_close() semua request antre di lock sesi → macet.
    KJP\Core::hit($id);
    if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

    // Matikan kompresi & buffer agar Content-Length cocok dengan body.
    @ini_set('zlib.output_compression', '0');
    @ini_set('implicit_flush', '1');
    while (ob_get_level() > 0) { ob_end_clean(); }
    @set_time_limit(0);
    @ignore_user_abort(false);
    $compressed = (bool)ini_get('zlib.output_compression'); // fallback bila hosting memaksa

    $size  = filesize($real);
    $mtime = filemtime($real);
    $etag  = '"' . md5($id . '|' . $mtime . '|' . $size) . '"';
    $dl    = isset($_GET['dl']);

    // 304 Not Modified → buka ulang instan, hemat bandwidth.
    $inm = trim($_SERVER['HTTP_IF_NONE_MATCH'] ?? '');
    $ims = $_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '';
    if ($inm === $etag || ($ims && strtotime($ims) >= $mtime)) {
        http_response_code(304);
        header('ETag: ' . $etag);
        header('Cache-Control: private, max-age=600');
        exit;
    }

    $start = 0; $end = $size - 1;
    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . ($dl ? 'attachment' : 'inline') . '; filename="kjp-dokumen-' . $id . '.pdf"');
    header('Cache-Control: private, max-age=600');
    header('ETag: ' . $etag);
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
    header('X-Accel-Buffering: no');                 // nginx: jangan buffer
    header('X-LiteSpeed-Cache-Control: no-cache');   // LiteSpeed: jangan cache
    header('Content-Encoding: identity');
    if (!$compressed) { header('Accept-Ranges: bytes'); }

    if (!$compressed && !empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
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
    if (!$compressed) { header('Content-Length: ' . ($end - $start + 1)); }

    $fp = fopen($real, 'rb');
    if (!$fp) { http_response_code(500); exit('Gagal membuka file.'); }
    fseek($fp, $start);
    $left = $end - $start + 1;
    while ($left > 0 && !feof($fp)) {
        if (connection_aborted()) { break; }   // klien pergi → stop, lepas CPU & lock
        $chunk = fread($fp, (int)min(131072, $left));
        if ($chunk === false || $chunk === '') break;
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
        $payload = [
            'ok' => true,
            'prodi' => KJP\Core::prodi(true),
            'items' => KJP\Core::publicItems(KJP\Core::items(['active' => 1])),
            'types' => KJP\Core::types(),
        ];
        if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
        KJP\Core::json($payload);
    }
    if ($api === 'hit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!KJP\Core::csrfCheck($_POST['csrf'] ?? '')) KJP\Core::json(['ok' => false, 'msg' => 'Token tidak valid'], 403);
        KJP\Core::hit((int)($_POST['id'] ?? 0));
        if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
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

// [BARU] cmap lokal bila tersedia (offline-ready), fallback CDN.
$cmapUrl = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/cmaps/';
if (is_dir(KJP_JURNAL_DIR . 'assets/pdfjs/cmaps')) {
    $cmapUrl = KJP_JURNAL_URL . 'assets/pdfjs/cmaps/';
}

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
    'cmap' => $cmapUrl,
];

header('Content-Type: text/html; charset=utf-8');
require KJP_JURNAL_DIR . 'views/public.php';
exit;