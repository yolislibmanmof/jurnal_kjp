<?php
/**
 * Jurnal Prodi KJP — Lazy Installer
 * ---------------------------------
 * Dipanggil dari public.php / admin.php:  KJP\Installer::ensure($dbs)
 * - CREATE TABLE IF NOT EXISTS (tanpa menyentuh core / migration SLiMS)
 * - Seed 12 prodi + 3 fakultas HANYA saat tabel prodi masih kosong
 * - Settings default INSERT IGNORE (perubahan admin tidak pernah ditimpa)
 * - Folder upload files/jurnal_kjp/{pdf,cover} + .htaccess anti-eksekusi skrip
 * Kompatibel: SLiMS 9.7.x & 9.8.x, PHP 8+, mysqli.
 */

namespace KJP;

if (!defined('KJP_JURNAL_VER')) {
    die('Direct access not allowed!');
}

class Installer
{
    /** Guard per-request: ensure() hanya bekerja sekali */
    private static bool $done = false;

    /** @var string[] error terakhir (untuk diagnosa di halaman admin) */
    public static array $errors = [];

    /**
     * Pastikan skema + seed + folder upload siap.
     * Jalur cepat saat sudah terpasang: 1 query cek versi + stat folder.
     */
    public static function ensure(\mysqli $dbs): bool
    {
        if (self::$done) return true;

        $current = null;
        try {
            $res = $dbs->query("SELECT `value` FROM `jkjp_settings` WHERE `name` = 'schema_version' LIMIT 1");
            if ($res) {
                $row = $res->fetch_row();
                if ($row) $current = (string)$row[0];
                $res->free();
            }
        } catch (\Throwable $e) {
            $current = null; // tabel belum ada → install penuh
        }

        if ($current !== KJP_JURNAL_DB_VER) {
            if (!self::install($dbs)) return false;
        }

        if (!self::folders()) return false;

        self::$done = true;
        return true;
    }

    /** Bangun skema + isi default. Tidak pernah menimpa data yang sudah ada. */
    private static function install(\mysqli $dbs): bool
    {
        foreach (self::schema() as $sql) {
            if (!self::q($dbs, $sql)) return false;
        }

        // Settings default — INSERT IGNORE: kunci yang sudah diedit admin dilewati
        foreach (self::defaults() as $name => $value) {
            $n = $dbs->real_escape_string($name);
            $v = $dbs->real_escape_string($value);
            if (!self::q($dbs, "INSERT IGNORE INTO `jkjp_settings` (`name`,`value`) VALUES ('{$n}','{$v}')")) {
                return false;
            }
        }

        // Seed prodi HANYA bila tabel kosong → prodi yang dihapus admin tidak hidup lagi
        $count = 0;
        try {
            $res = $dbs->query("SELECT COUNT(*) FROM `jkjp_prodi`");
            $count = (int)($res ? $res->fetch_row()[0] : 0);
        } catch (\Throwable $e) {
            // anggap kosong bila gagal baca
        }
        if ($count === 0) {
            $esc = fn($s) => $dbs->real_escape_string((string)$s);
            foreach (self::prodiSeed() as $i => $p) {
                [$faculty, $fsort, $name, $degree, $icon] = $p;
                $slug = self::slugify($name);
                $sort = $i + 1;
                $sql = "INSERT INTO `jkjp_prodi`
                        (`faculty`,`faculty_sort`,`name`,`degree`,`slug`,`icon`,`sort`,`active`)
                        VALUES ('{$esc($faculty)}',{$fsort},'{$esc($name)}','{$esc($degree)}',
                                '{$esc($slug)}','{$esc($icon)}',{$sort},1)";
                if (!self::q($dbs, $sql)) return false;
            }
        }

        // Tandai versi skema terakhir
        $ver = $dbs->real_escape_string(KJP_JURNAL_DB_VER);
        return self::q($dbs, "INSERT INTO `jkjp_settings` (`name`,`value`) VALUES ('schema_version','{$ver}')
                            ON DUPLICATE KEY UPDATE `value` = '{$ver}'");
    }

    /** @return string[] DDL 3 tabel */
    private static function schema(): array
    {
        return [
            // Daftar program studi (fakultas & urutan bisa diedit di admin)
            "CREATE TABLE IF NOT EXISTS `jkjp_prodi` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `faculty` VARCHAR(120) NOT NULL DEFAULT '',
                `faculty_sort` INT NOT NULL DEFAULT 0,
                `name` VARCHAR(160) NOT NULL,
                `degree` VARCHAR(20) NOT NULL DEFAULT '',
                `slug` VARCHAR(160) NOT NULL,
                `icon` VARCHAR(40) NOT NULL DEFAULT 'book',
                `sort` INT NOT NULL DEFAULT 0,
                `active` TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_slug` (`slug`),
                KEY `idx_faculty` (`faculty_sort`,`sort`),
                KEY `idx_active` (`active`,`sort`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // Jurnal / prosiding / eBook / buku ajar / panduan.
            // prodi_id = 0 berarti milik semua prodi (umum).
            // source = 'link' (pakai `url`) atau 'pdf' (pakai `file`, diunggah ke files/jurnal_kjp/pdf)
            "CREATE TABLE IF NOT EXISTS `jkjp_items` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `prodi_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `type` VARCHAR(24) NOT NULL DEFAULT 'jurnal_nasional',
                `title` VARCHAR(255) NOT NULL,
                `publisher` VARCHAR(160) NOT NULL DEFAULT '',
                `issn` VARCHAR(40) NOT NULL DEFAULT '',
                `e_issn` VARCHAR(40) NOT NULL DEFAULT '',
                `sinta` VARCHAR(10) NOT NULL DEFAULT '',
                `description` TEXT NULL,
                `cover` VARCHAR(500) NOT NULL DEFAULT '',
                `source` VARCHAR(10) NOT NULL DEFAULT 'link',
                `url` VARCHAR(500) NOT NULL DEFAULT '',
                `file` VARCHAR(255) NOT NULL DEFAULT '',
                `tags` VARCHAR(255) NOT NULL DEFAULT '',
                `sort` INT NOT NULL DEFAULT 0,
                `active` TINYINT(1) NOT NULL DEFAULT 1,
                `views` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_prodi` (`prodi_id`,`active`,`sort`),
                KEY `idx_type` (`type`,`active`),
                KEY `idx_views` (`views`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // Key-value: branding, teks hero, warna, versi skema
            "CREATE TABLE IF NOT EXISTS `jkjp_settings` (
                `name` VARCHAR(60) NOT NULL,
                `value` MEDIUMTEXT NULL,
                PRIMARY KEY (`name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];
    }

    /** Default branding — dipakai juga oleh tab Pengaturan di admin */
    public static function defaults(): array
    {
        return [
            'brand_name'    => 'Universitas Kurnia Jaya Persada',
            'brand_short'   => 'UKJP',
            'site_title'    => 'Jurnal & Panduan Prodi',
            'hero_kicker'   => 'Perpustakaan UKJP Palopo',
            'hero_title'    => 'Pusat Jurnal & Panduan Program Studi',
            'hero_subtitle' => 'Telusuri jurnal nasional, jurnal internasional, prosiding, eBook, dan panduan akademik dari seluruh program studi Universitas Kurnia Jaya Persada.',
            'logo_url'      => '',
            'color_deep'    => '#015B66',
            'color_accent'  => '#FF9600',
            'color_gold'    => '#F0BC01',
            'footer_text'   => '© Perpustakaan Universitas Kurnia Jaya Persada — Palopo, Sulawesi Selatan',
            'opac_url'      => '',
        ];
    }

    /** 12 prodi UKJP — 3 fakultas (fakultas bisa diubah per prodi di admin) */
    private static function prodiSeed(): array
    {
        return [
            ['Fakultas Kedokteran', 1, 'S1 Kedokteran', 'S1', 'stethoscope'],
            ['Fakultas Kedokteran', 1, 'Profesi Dokter', 'Profesi', 'user-md'],
            ['Fakultas Kesehatan', 2, 'S1 Ilmu Keperawatan', 'S1', 'heartbeat'],
            ['Fakultas Kesehatan', 2, 'Profesi Ners', 'Profesi', 'nurse'],
            ['Fakultas Kesehatan', 2, 'S1 Kebidanan', 'S1', 'baby'],
            ['Fakultas Kesehatan', 2, 'Profesi Bidan', 'Profesi', 'midwife'],
            ['Fakultas Kesehatan', 2, 'D3 Kebidanan', 'D3', 'baby'],
            ['Fakultas Ilmu Sosial & Humaniora', 3, 'S1 Hukum', 'S1', 'scales'],
            ['Fakultas Ilmu Sosial & Humaniora', 3, 'S1 Pendidikan Guru Sekolah Dasar (PGSD)', 'S1', 'school'],
            ['Fakultas Ilmu Sosial & Humaniora', 3, 'S1 Teknik Sipil', 'S1', 'hardhat'],
            ['Fakultas Ilmu Sosial & Humaniora', 3, 'S1 Bisnis Digital', 'S1', 'chart'],
            ['Fakultas Ilmu Sosial & Humaniora', 3, 'S1 Manajemen Ritel', 'S1', 'store'],
        ];
    }

    /** Slug URL aman — dipakai juga oleh Core/admin */
    public static function slugify(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        return trim($text, '-') ?: 'prodi';
    }

    /** Folder upload + proteksi. Dipanggil tiap ensure() tapi hanya stat murah. */
    private static function folders(): bool
    {
        $base = KJP_JURNAL_UP_DIR; // sudah berakhiran DIRECTORY_SEPARATOR
        foreach ([$base, $base . 'pdf' . DIRECTORY_SEPARATOR, $base . 'cover' . DIRECTORY_SEPARATOR] as $dir) {
            if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
                self::$errors[] = 'Gagal membuat folder: ' . $dir;
                return false;
            }
        }
        if (!is_file($base . '.htaccess')) @file_put_contents($base . '.htaccess', self::htaccess());
        if (!is_file($base . 'index.html'))  @file_put_contents($base . 'index.html', '');
        return true;
    }

    /** Proteksi upload: tolak skrip & listing. php_flag dibungkus IfModule agar aman di PHP-FPM. */
    private static function htaccess(): string
    {
        return <<<HT
# Proteksi folder upload Jurnal Prodi KJP — jangan eksekusi skrip apa pun
Options -Indexes -ExecCGI

<FilesMatch "\\.(?i:php|phtml|php[0-9]|phar|cgi|pl|py|sh|asp|aspx|jsp|html|htm|shtml|svg)$">
  Require all denied
</FilesMatch>

<IfModule mod_php.c>
  php_flag engine off
</IfModule>
<IfModule mod_php7.c>
  php_flag engine off
</IfModule>
HT;
    }

    /** Query dengan pencatat error (mysqli bisa mode exception di PHP 8.1+) */
    private static function q(\mysqli $dbs, string $sql): bool
    {
        try {
            if ($dbs->query($sql) === false) {
                self::$errors[] = (string)$dbs->error;
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            self::$errors[] = $e->getMessage();
            return false;
        }
    }
}