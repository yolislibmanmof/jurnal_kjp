<?php
/**
 * Jurnal Prodi KJP — Mesin data (CRUD, upload, settings, CSRF, JSON).
 * SLiMS 9.7.x / 9.8.x · PHP 8+ · mysqli
 */

namespace KJP;

if (!defined('KJP_JURNAL_VER')) die('Direct access not allowed!');

class Core
{
    private static ?\mysqli $db = null;
    private static ?array $settings = null;
    public static string $error = '';

    public static function init(\mysqli $dbs): void { self::$db = $dbs; }
    public static function db(): \mysqli { return self::$db; }
    public static function esc($s): string { return self::$db->real_escape_string((string)$s); }
    public static function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

    public static function types(): array
    {
        return [
            'jurnal_nasional'      => 'Jurnal Nasional',
            'jurnal_internasional' => 'Jurnal Internasional',
            'prosiding'            => 'Prosiding',
            'ebook'                => 'eBook',
            'buku_ajar'            => 'Buku Ajar',
            'panduan'              => 'Panduan',
        ];
    }
    public static function typeLabel(string $t): string { return self::types()[$t] ?? $t; }

    /* ── Settings ─────────────────────────────────────────────── */

    public static function settings(): array
    {
        if (self::$settings !== null) return self::$settings;
        $out = Installer::defaults();
        try {
            $res = self::$db->query("SELECT `name`,`value` FROM `jkjp_settings`");
            while ($r = $res->fetch_assoc()) $out[$r['name']] = (string)$r['value'];
        } catch (\Throwable $e) {}
        return self::$settings = $out;
    }
    public static function setting(string $k, string $d = ''): string { $s = self::settings(); return $s[$k] ?? $d; }

    public static function saveSettings(array $in): bool
    {
        $allow = array_keys(Installer::defaults());
        foreach ($in as $k => $v) {
            if (!in_array($k, $allow, true)) continue;
            $v = trim((string)$v);
            if (in_array($k, ['color_deep','color_accent','color_gold'], true) && !preg_match('/^#[0-9a-fA-F]{6}$/', $v)) continue;
            if (in_array($k, ['logo_url','opac_url'], true) && $v !== '' && !preg_match('#^https?://#i', $v)) continue;
            $n = self::esc($k); $v = self::esc($v);
            self::$db->query("INSERT INTO `jkjp_settings` (`name`,`value`) VALUES ('{$n}','{$v}') ON DUPLICATE KEY UPDATE `value`='{$v}'");
        }
        self::$settings = null;
        return true;
    }

    /* ── Prodi ────────────────────────────────────────────────── */

    public static function prodi(bool $onlyActive = true): array
    {
        $w = $onlyActive ? 'WHERE `active`=1' : '';
        $res = self::$db->query("SELECT * FROM `jkjp_prodi` {$w} ORDER BY `faculty_sort`,`sort`,`name`");
        $out = [];
        while ($r = $res->fetch_assoc()) {
            $r['id'] = (int)$r['id']; $r['sort'] = (int)$r['sort'];
            $r['faculty_sort'] = (int)$r['faculty_sort']; $r['active'] = (int)$r['active'];
            $out[] = $r;
        }
        return $out;
    }

    public static function saveProdi(array $d, int $id = 0): int|false
    {
        self::$error = '';
        $name = trim($d['name'] ?? '');
        if ($name === '') { self::$error = 'Nama prodi wajib diisi.'; return false; }
        $degree = in_array($d['degree'] ?? '', ['S1','S2','S3','D3','D4','Profesi'], true) ? $d['degree'] : 'S1';
        $faculty = trim($d['faculty'] ?? '');
        $fsort = (int)($d['faculty_sort'] ?? 0);
        $icon = preg_match('/^[a-z0-9\-]{1,40}$/', $d['icon'] ?? '') ? $d['icon'] : 'book';
        $sort = (int)($d['sort'] ?? 0);
        $active = !empty($d['active']) ? 1 : 0;

        $slug = Installer::slugify($name); $base = $slug; $i = 1;
        while (true) {
            $s = self::esc($slug);
            $res = self::$db->query("SELECT `id` FROM `jkjp_prodi` WHERE `slug`='{$s}' AND `id`<>{$id} LIMIT 1");
            if (!$res || $res->num_rows === 0) break;
            $slug = $base . '-' . (++$i);
        }
        $e = fn($x) => self::esc($x);
        if ($id > 0) {
            $sql = "UPDATE `jkjp_prodi` SET `name`='{$e($name)}',`degree`='{$e($degree)}',`faculty`='{$e($faculty)}',
                    `faculty_sort`={$fsort},`icon`='{$e($icon)}',`slug`='{$e($slug)}',`sort`={$sort},`active`={$active}
                    WHERE `id`={$id}";
            self::$db->query($sql);
            return $id;
        }
        self::$db->query("INSERT INTO `jkjp_prodi` (`name`,`degree`,`faculty`,`faculty_sort`,`icon`,`slug`,`sort`,`active`)
                          VALUES ('{$e($name)}','{$e($degree)}','{$e($faculty)}',{$fsort},'{$e($icon)}','{$e($slug)}',{$sort},{$active})");
        return (int)self::$db->insert_id;
    }

    public static function deleteProdi(int $id): bool
    {
        self::$db->query("UPDATE `jkjp_items` SET `prodi_id`=0 WHERE `prodi_id`={$id}");
        self::$db->query("DELETE FROM `jkjp_prodi` WHERE `id`={$id}");
        return true;
    }
    public static function toggleProdi(int $id): bool
    {
        self::$db->query("UPDATE `jkjp_prodi` SET `active`=1-`active` WHERE `id`={$id}");
        return true;
    }

    /* ── Items ────────────────────────────────────────────────── */

    public static function items(array $f = []): array
    {
        $w = [];
        if (!empty($f['active'])) $w[] = 'i.`active`=1';
        if (isset($f['prodi'])) $w[] = 'i.`prodi_id`=' . (int)$f['prodi'];
        if (!empty($f['type'])) $w[] = "i.`type`='" . self::esc($f['type']) . "'";
        if (!empty($f['q'])) {
            $q = self::esc($f['q']);
            $w[] = "(i.`title` LIKE '%{$q}%' OR i.`publisher` LIKE '%{$q}%' OR i.`issn` LIKE '%{$q}%' OR i.`e_issn` LIKE '%{$q}%' OR i.`tags` LIKE '%{$q}%')";
        }
        $where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
        $sql = "SELECT i.*, p.`name` AS prodi_name, p.`slug` AS prodi_slug, p.`faculty`, p.`degree`
                FROM `jkjp_items` i LEFT JOIN `jkjp_prodi` p ON p.`id`=i.`prodi_id`
                {$where} ORDER BY i.`sort`, i.`id` DESC";
        $res = self::$db->query($sql);
        $out = [];
        while ($r = $res->fetch_assoc()) {
            $r['id'] = (int)$r['id']; $r['prodi_id'] = (int)$r['prodi_id'];
            $r['sort'] = (int)$r['sort']; $r['active'] = (int)$r['active']; $r['views'] = (int)$r['views'];
            $r['prodi_name'] = $r['prodi_name'] ?? 'Umum (semua prodi)';
            $out[] = $r;
        }
        return $out;
    }

    public static function item(int $id): ?array
    {
        $res = self::$db->query("SELECT i.*, p.`name` AS prodi_name, p.`slug` AS prodi_slug, p.`faculty`, p.`degree`
                                 FROM `jkjp_items` i LEFT JOIN `jkjp_prodi` p ON p.`id`=i.`prodi_id` WHERE i.`id`={$id} LIMIT 1");
        $r = $res ? $res->fetch_assoc() : null;
        if (!$r) return null;
        $r['id'] = (int)$r['id']; $r['prodi_id'] = (int)$r['prodi_id'];
        $r['active'] = (int)$r['active']; $r['views'] = (int)$r['views']; $r['sort'] = (int)$r['sort'];
        $r['prodi_name'] = $r['prodi_name'] ?? 'Umum (semua prodi)';
        return $r;
    }

    public static function saveItem(array $d, int $id = 0): int|false
    {
        self::$error = '';
        $title = trim($d['title'] ?? '');
        if ($title === '') { self::$error = 'Judul wajib diisi.'; return false; }
        $type = array_key_exists($d['type'] ?? '', self::types()) ? $d['type'] : 'jurnal_nasional';
        $prodi_id = max(0, (int)($d['prodi_id'] ?? 0));
        if ($prodi_id > 0) {
            $res = self::$db->query("SELECT `id` FROM `jkjp_prodi` WHERE `id`={$prodi_id}");
            if (!$res || $res->num_rows === 0) $prodi_id = 0;
        }
        $source = ($d['source'] ?? 'link') === 'pdf' ? 'pdf' : 'link';
        $url = trim($d['url'] ?? '');
        $file = trim($d['file'] ?? '');
        if ($source === 'link') {
            if (!preg_match('#^https?://#i', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
                self::$error = 'URL tidak valid — harus diawali http:// atau https://'; return false;
            }
        } else {
            if ($file === '' || !preg_match('#^pdf/[A-Za-z0-9_\-\.]+$#', $file) || !is_file(KJP_JURNAL_UP_DIR . $file)) {
                self::$error = 'File PDF belum diunggah atau tidak ditemukan.'; return false;
            }
        }
        $cover = trim($d['cover'] ?? '');
        if ($cover !== '') {
            if (preg_match('#^https?://#i', $cover)) {
                if (!filter_var($cover, FILTER_VALIDATE_URL)) { self::$error = 'URL cover tidak valid.'; return false; }
            } elseif (!preg_match('#^cover/[A-Za-z0-9_\-\.]+$#', $cover) || !is_file(KJP_JURNAL_UP_DIR . $cover)) {
                self::$error = 'File cover tidak ditemukan.'; return false;
            }
        }
        $sinta = in_array($d['sinta'] ?? '', ['', 'S1','S2','S3','S4','S5','S6'], true) ? $d['sinta'] : '';
        $publisher = trim($d['publisher'] ?? '');
        $issn = trim($d['issn'] ?? ''); $e_issn = trim($d['e_issn'] ?? '');
        $description = trim(strip_tags($d['description'] ?? ''));
        $tags = trim($d['tags'] ?? '');
        $sort = (int)($d['sort'] ?? 0);
        $active = !empty($d['active']) ? 1 : 0;
        $e = fn($x) => self::esc($x);

        if ($id > 0) {
            self::$db->query("UPDATE `jkjp_items` SET `prodi_id`={$prodi_id},`type`='{$e($type)}',`title`='{$e($title)}',
                `publisher`='{$e($publisher)}',`issn`='{$e($issn)}',`e_issn`='{$e($e_issn)}',`sinta`='{$e($sinta)}',
                `description`='{$e($description)}',`cover`='{$e($cover)}',`source`='{$e($source)}',`url`='{$e($url)}',
                `file`='{$e($file)}',`tags`='{$e($tags)}',`sort`={$sort},`active`={$active} WHERE `id`={$id}");
            return $id;
        }
        self::$db->query("INSERT INTO `jkjp_items`
            (`prodi_id`,`type`,`title`,`publisher`,`issn`,`e_issn`,`sinta`,`description`,`cover`,`source`,`url`,`file`,`tags`,`sort`,`active`)
            VALUES ({$prodi_id},'{$e($type)}','{$e($title)}','{$e($publisher)}','{$e($issn)}','{$e($e_issn)}','{$e($sinta)}',
            '{$e($description)}','{$e($cover)}','{$e($source)}','{$e($url)}','{$e($file)}','{$e($tags)}',{$sort},{$active})");
        return (int)self::$db->insert_id;
    }

    public static function deleteItem(int $id): bool
    {
        $r = self::item($id);
        if ($r) {
            if ($r['file']) self::deleteUpload($r['file']);
            if ($r['cover'] && !preg_match('#^https?://#i', $r['cover'])) self::deleteUpload($r['cover']);
        }
        self::$db->query("DELETE FROM `jkjp_items` WHERE `id`={$id}");
        return true;
    }
    public static function toggleItem(int $id): bool
    {
        self::$db->query("UPDATE `jkjp_items` SET `active`=1-`active` WHERE `id`={$id}");
        return true;
    }

    /** Payload publik: resolve cover/doc/url + label */
    public static function publicItems(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id' => (int)$r['id'], 'prodi_id' => (int)$r['prodi_id'],
                'prodi_name' => $r['prodi_name'] ?? 'Umum', 'faculty' => $r['faculty'] ?? '',
                'type' => $r['type'], 'type_label' => self::typeLabel($r['type']),
                'title' => $r['title'], 'publisher' => $r['publisher'],
                'issn' => $r['issn'], 'e_issn' => $r['e_issn'], 'sinta' => $r['sinta'],
                'description' => $r['description'], 'tags' => $r['tags'],
                'cover' => self::coverUrl($r), 'source' => $r['source'],
                'url' => $r['source'] === 'link' ? $r['url'] : '',
                'doc' => $r['source'] === 'pdf' ? self::docUrl((int)$r['id']) : '',
                'dl'  => $r['source'] === 'pdf' ? self::docUrl((int)$r['id'], true) : '',
                'views' => (int)$r['views'],
            ];
        }
        return $out;
    }

    public static function coverUrl(array $r): string
    {
        $c = $r['cover'] ?? '';
        if ($c === '') return '';
        if (preg_match('#^https?://#i', $c)) return $c;
        return KJP_JURNAL_UP_URL . $c;
    }

    /** [FIX] docUrl tahan skema: samakan ke https bila situs berjalan di HTTPS. */
    public static function docUrl(int $id, bool $dl = false): string
    {
        $base = SWB;
        if (preg_match('#^http://#i', $base) && !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            $base = preg_replace('#^http://#i', 'https://', $base);
        }
        return $base . 'index.php?p=jurnal_prodi&doc=' . $id . ($dl ? '&dl=1' : '');
    }

    /** Hitung dibaca — dedup per session 30 menit */
    public static function hit(int $id): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $k = 'kjp_view_' . $id;
            if (!empty($_SESSION[$k]) && time() - (int)$_SESSION[$k] < 1800) return;
            $_SESSION[$k] = time();
        }
        self::$db->query("UPDATE `jkjp_items` SET `views`=`views`+1 WHERE `id`={$id}");
    }

    /* ── Upload ───────────────────────────────────────────────── */

    public static function uploadLimit(): int
    {
        $parse = function ($v) {
            $v = trim((string)$v); $u = strtolower(substr($v, -1)); $n = (float)$v;
            return match ($u) { 'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n };
        };
        $min = min($parse(ini_get('upload_max_filesize')), $parse(ini_get('post_max_size')));
        return (int)max(1048576, min($min, 64 * 1048576)); // cap 64 MB
    }
    public static function uploadLimitFmt(): string
    {
        $b = self::uploadLimit();
        return $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : round($b / 1024) . ' KB';
    }

    public static function uploadPdf(array $f): string|false
    {
        self::$error = '';
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) { self::$error = 'Upload PDF gagal (kode error ' . ($f['error'] ?? '?') . '). Cek limit upload server.'; return false; }
        if ($f['size'] <= 0 || $f['size'] > self::uploadLimit()) { self::$error = 'Ukuran PDF melebihi batas ' . self::uploadLimitFmt() . '.'; return false; }
        if (strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) !== 'pdf') { self::$error = 'File harus berformat .pdf'; return false; }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!in_array($mime, ['application/pdf', 'application/x-pdf'], true)) { self::$error = 'MIME file bukan PDF.'; return false; }
        if (file_get_contents($f['tmp_name'], false, null, 0, 5) !== '%PDF-') { self::$error = 'File bukan PDF asli (header tidak valid).'; return false; }
        $rel = 'pdf/kjp_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.pdf';
        if (!move_uploaded_file($f['tmp_name'], KJP_JURNAL_UP_DIR . $rel)) { self::$error = 'Gagal memindahkan file PDF.'; return false; }
        return $rel;
    }

    public static function uploadCover(array $f): string|false
    {
        self::$error = '';
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) { self::$error = 'Upload cover gagal.'; return false; }
        if ($f['size'] <= 0 || $f['size'] > 4 * 1048576) { self::$error = 'Cover maksimal 4 MB.'; return false; }
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) { self::$error = 'Cover harus JPG / PNG / WEBP.'; return false; }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) { self::$error = 'MIME cover tidak valid.'; return false; }
        if (@getimagesize($f['tmp_name']) === false) { self::$error = 'File cover bukan gambar valid.'; return false; }
        $rel = 'cover/kjp_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        if (!move_uploaded_file($f['tmp_name'], KJP_JURNAL_UP_DIR . $rel)) { self::$error = 'Gagal memindahkan cover.'; return false; }
        return $rel;
    }

    public static function deleteUpload(string $rel): void
    {
        if (preg_match('#^(pdf|cover)/[A-Za-z0-9_\-\.]+$#', $rel) && !str_contains($rel, '..')) {
            @unlink(KJP_JURNAL_UP_DIR . $rel);
        }
    }

    /* ── Keamanan & util ──────────────────────────────────────── */

    public static function csrfToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) return '';
        if (empty($_SESSION['kjp_csrf'])) $_SESSION['kjp_csrf'] = bin2hex(random_bytes(16));
        return $_SESSION['kjp_csrf'];
    }
    public static function csrfCheck($t): bool
    {
        return is_string($t) && $t !== '' && !empty($_SESSION['kjp_csrf']) && hash_equals($_SESSION['kjp_csrf'], $t);
    }

    public static function json($data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}