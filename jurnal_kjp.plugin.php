<?php
/**
 * Plugin Name: Jurnal Prodi KJP
 * Plugin URI: https://github.com/yolislibmanmof/jurnal-kjp
 * Description: Portal Jurnal & Panduan per Program Studi Universitas Kurnia Jaya Persada (UKJP) Palopo. UI publik premium warna kampus (teal #015B66 - oranye #FF9600), flipbook PDF gaya flip, admin input via PDF / link. Kompatibel SLiMS 9.7.x & 9.8.x.
 * Version: 1.0.0
 * Author: yolislibmanmof
 * Author URI: https://github.com/yolislibmanmof
 */

/*
 * Bootstrap ringan: hanya registrasi, TANPA query DB.
 * Skema database dipasang lazy oleh src/Installer.php saat halaman
 * publik/admin pertama kali diakses (aman untuk 9.7.x dan 9.8.x).
 */

// Jangan diakses langsung
if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) {
    die('Direct access not allowed!');
}

// Butuh SLiMS 9 Bulian (API \SLiMS\Plugins ada di 9.7.x & 9.8.x)
if (!class_exists('\SLiMS\Plugins')) {
    return;
}

// ── Konstanta plugin ──────────────────────────────────────────────
if (!defined('KJP_JURNAL_VER')) {
    define('KJP_JURNAL_VER', '1.0.0');
    // Versi skema DB — naikkan angka ini bila struktur tabel berubah
    define('KJP_JURNAL_DB_VER', '1');

    define('KJP_JURNAL_DIR', __DIR__ . DIRECTORY_SEPARATOR);
    define('KJP_JURNAL_URL', SWB . 'plugins/jurnal_kjp/');

    // Area upload (files/ sudah writable bawaan SLiMS)
    define('KJP_JURNAL_UP_DIR', SB . 'files' . DIRECTORY_SEPARATOR . 'jurnal_kjp' . DIRECTORY_SEPARATOR);
    define('KJP_JURNAL_UP_URL', SWB . 'files/jurnal_kjp/');
}

// ── Registrasi ────────────────────────────────────────────────────
$kjpPlugins = \SLiMS\Plugins::getInstance();

// Halaman publik OPAC: <opac>/index.php?p=jurnal_prodi
// PENTING: label 'jurnal_prodi' menentukan path p= (Plugins::registerMenu
// menurunkan nama dari label: lowercase, spasi -> underscore).
// Guard is_file: menu tidak muncul setengah jadi saat instalasi bertahap.
if (is_file(KJP_JURNAL_DIR . 'public.php')) {
    $kjpPlugins->registerMenu('opac', 'jurnal_prodi', KJP_JURNAL_DIR . 'public.php');
}

// Menu admin: System -> "Jurnal & Panduan Prodi"
// URL otomatis: admin/plugin_container.php?mod=system&id=<md5 path>
if (is_file(KJP_JURNAL_DIR . 'admin.php')) {
    $kjpPlugins->registerMenu(
        'system',
        'Jurnal & Panduan Prodi',
        KJP_JURNAL_DIR . 'admin.php',
        'Kelola jurnal, eBook & panduan per program studi UKJP (PDF / link)'
    );
}

unset($kjpPlugins);