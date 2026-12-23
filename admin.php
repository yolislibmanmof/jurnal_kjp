<?php
/**
 * Jurnal Prodi KJP — Controller admin (System → Jurnal & Panduan Prodi)
 * Dirutekan via admin/plugin_container.php yang TIDAK memulai session,
 * jadi session admin dimulai sendiri di sini. Fragment-friendly (AJAX frame / standalone).
 */

if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) die('Direct access not allowed!');

// Mulai session admin (sama seperti admin/index.php)
if (session_status() === PHP_SESSION_NONE) {
    require SB . 'admin/default/session.inc.php';
}

// Guard: wajib login + privilege baca modul system
if (empty($_SESSION['uid']) || !utility::havePrivilege('system', 'r')) {
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    echo '<div style="font-family:sans-serif;padding:40px;text-align:center;color:#2a4356">'
       . '<h2>🔒 Akses ditolak</h2><p>Silakan login sebagai pustakawan / admin terlebih dahulu.</p>'
       . '<p><a href="' . AWB . 'index.php" style="color:#015B66;font-weight:700">→ Halaman Login Admin</a></p></div>';
    exit;
}

require_once KJP_JURNAL_DIR . 'src/Installer.php';
require_once KJP_JURNAL_DIR . 'src/Core.php';
KJP\Core::init($dbs);

if (!KJP\Installer::ensure($dbs)) {
    echo '<div style="font-family:sans-serif;padding:30px;color:#a33"><h3>Instalasi gagal</h3><pre>'
       . KJP\Core::e(implode("\n", KJP\Installer::$errors)) . '</pre></div>';
    exit;
}

$base = 'plugin_container.php?mod=system&id=' . md5(realpath(__FILE__));
$tab = in_array($_GET['tab'] ?? '', ['items', 'panduan', 'prodi', 'settings'], true) ? $_GET['tab'] : 'items';
$isAjax = ($_SERVER['HTTP_X_KJP_AJAX'] ?? '') === '1';
$viaFrame = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
$msg = null; // [kind, text]

/* ── Aksi POST (CSRF + PRG / JSON) ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ok = false; $msgText = 'Aksi tidak dikenal.'; $tabAfter = $tab;
    if (!KJP\Core::csrfCheck($_POST['csrf'] ?? '')) {
        $msgText = 'Token keamanan tidak valid. Muat ulang halaman.';
    } else {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        switch ($action) {
            case 'save_item':
                $data = [
                    'title' => $_POST['title'] ?? '', 'prodi_id' => $_POST['prodi_id'] ?? 0,
                    'type' => $_POST['type'] ?? 'jurnal_nasional', 'source' => $_POST['source'] ?? 'link',
                    'url' => $_POST['url'] ?? '', 'publisher' => $_POST['publisher'] ?? '',
                    'issn' => $_POST['issn'] ?? '', 'e_issn' => $_POST['e_issn'] ?? '',
                    'sinta' => $_POST['sinta'] ?? '', 'description' => $_POST['description'] ?? '',
                    'tags' => $_POST['tags'] ?? '', 'sort' => $_POST['sort'] ?? 0,
                    'active' => $_POST['active'] ?? '',
                ];
                $old = $id ? KJP\Core::item($id) : null;
                $data['file'] = $old['file'] ?? '';
                $data['cover'] = $old['cover'] ?? '';
                $uploadErr = '';
                if (!empty($_FILES['pdf_file']['name'])) {
                    $up = KJP\Core::uploadPdf($_FILES['pdf_file']);
                    if ($up === false) $uploadErr = KJP\Core::$error; else $data['file'] = $up;
                }
                if (!$uploadErr && !empty($_FILES['cover_file']['name'])) {
                    $up = KJP\Core::uploadCover($_FILES['cover_file']);
                    if ($up === false) $uploadErr = KJP\Core::$error; else $data['cover'] = $up;
                } elseif (!$uploadErr && trim($_POST['cover_url'] ?? '') !== '') {
                    $data['cover'] = trim($_POST['cover_url']);
                }
                if ($uploadErr) { $msgText = $uploadErr; }
                else {
                    $res = KJP\Core::saveItem($data, $id);
                    if ($res !== false) { $ok = true; $msgText = $id ? 'Koleksi berhasil diperbarui.' : 'Koleksi berhasil ditambahkan.'; }
                    else $msgText = KJP\Core::$error ?: 'Gagal menyimpan.';
                }
                $tabAfter = ($data['type'] === 'panduan') ? 'panduan' : 'items';
                break;
            case 'delete_item':
                KJP\Core::deleteItem($id); $ok = true; $msgText = 'Koleksi dihapus.'; break;
            case 'toggle_item':
                KJP\Core::toggleItem($id); $ok = true; $msgText = 'Status koleksi diubah.'; break;
            case 'save_prodi':
                $res = KJP\Core::saveProdi($_POST, $id);
                if ($res !== false) { $ok = true; $msgText = $id ? 'Prodi diperbarui.' : 'Prodi ditambahkan.'; }
                else $msgText = KJP\Core::$error ?: 'Gagal menyimpan prodi.';
                $tabAfter = 'prodi'; break;
            case 'delete_prodi':
                KJP\Core::deleteProdi($id); $ok = true; $msgText = 'Prodi dihapus. Koleksinya dipindah ke Umum.'; $tabAfter = 'prodi'; break;
            case 'toggle_prodi':
                KJP\Core::toggleProdi($id); $ok = true; $msgText = 'Status prodi diubah.'; $tabAfter = 'prodi'; break;
            case 'save_settings':
                KJP\Core::saveSettings($_POST); $ok = true; $msgText = 'Pengaturan disimpan.'; $tabAfter = 'settings'; break;
        }
    }
    if ($isAjax) KJP\Core::json(['ok' => $ok, 'msg' => $msgText, 'tab' => $tabAfter]);
    header('Location: ' . $base . '&tab=' . $tabAfter . '&ok=' . ($ok ? 1 : 0) . '&msg=' . urlencode($msgText));
    exit;
}

if (isset($_GET['msg'])) $msg = [($_GET['ok'] ?? '') === '1' ? 'ok' : 'err', (string)$_GET['msg']];

/* ── Data untuk view ── */
$allItems = KJP\Core::items([]);
$items = array_values(array_filter($allItems, fn($i) => $i['type'] !== 'panduan'));
$guides = array_values(array_filter($allItems, fn($i) => $i['type'] === 'panduan'));
$prodi = KJP\Core::prodi(false);
$settings = KJP\Core::settings();
$types = KJP\Core::types();
$csrf = KJP\Core::csrfToken();
$editItem = isset($_GET['edit']) ? KJP\Core::item((int)$_GET['edit']) : null;
$editProdi = null;
if (isset($_GET['edit_prodi'])) {
    foreach ($prodi as $p) if ($p['id'] === (int)$_GET['edit_prodi']) { $editProdi = $p; break; }
}
$showItemForm = $editItem || isset($_GET['new']);
$showProdiForm = $editProdi || isset($_GET['new']);
$prodiCounts = [];
foreach ($allItems as $i) $prodiCounts[$i['prodi_id']] = ($prodiCounts[$i['prodi_id']] ?? 0) + 1;
$publicUrl = SWB . 'index.php?p=jurnal_prodi';
$pdfjsLocal = is_file(KJP_JURNAL_DIR . 'assets/pdfjs/pdf.min.js');

if (!$viaFrame) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Jurnal &amp; Panduan Prodi — Admin</title></head><body style="margin:0;background:#eef3f5">';
}
require KJP_JURNAL_DIR . 'views/admin.php';
if (!$viaFrame) echo '</body></html>';