<?php
/**
 * Jurnal Prodi KJP — Konsol admin (fragment #kjpAdmin).
 * Variabel dari admin.php: $base,$tab,$msg,$items,$guides,$prodi,$settings,$types,
 * $csrf,$editItem,$editProdi,$showItemForm,$showProdiForm,$prodiCounts,$publicUrl,$pdfjsLocal
 */
if (!defined('KJP_JURNAL_VER')) die('Direct access not allowed!');
$e = fn($s) => KJP\Core::e($s);
$list = $tab === 'panduan' ? $guides : $items;
$totalViews = array_sum(array_column($allItems, 'views'));
$pdfCount = count(array_filter($allItems, fn($i) => $i['source'] === 'pdf'));
$linkCount = count($allItems) - $pdfCount;
$iconKeys = ['book','stethoscope','user-md','heartbeat','nurse','baby','midwife','scales','school','hardhat','chart','store'];
$faculties = array_values(array_unique(array_column($prodi, 'faculty')));
?>
<link rel="stylesheet" href="<?= KJP_JURNAL_URL ?>assets/css/kjp-admin.css?v=<?= KJP_JURNAL_VER ?>">
<div id="kjpAdmin" data-base="<?= $e($base) ?>" data-csrf="<?= $e($csrf) ?>" data-tab="<?= $e($tab) ?>">

  <header class="ka-head">
    <div class="ka-brand">
      <span class="ka-logo">KJP</span>
      <div><h1>Jurnal &amp; Panduan Prodi</h1><p><?= $e($settings['brand_name']) ?> · v<?= KJP_JURNAL_VER ?></p></div>
    </div>
    <a class="ka-btn ka-ghost" href="<?= $e($publicUrl) ?>" target="_blank" rel="noopener">Lihat Halaman Publik &#8599;</a>
  </header>

  <div class="ka-stats">
    <div class="ka-stat"><b><?= count($allItems) ?></b><small>Total Koleksi</small></div>
    <div class="ka-stat"><b><?= $pdfCount ?></b><small>PDF (Flip)</small></div>
    <div class="ka-stat"><b><?= $linkCount ?></b><small>Link Eksternal</small></div>
    <div class="ka-stat"><b><?= number_format($totalViews, 0, ',', '.') ?></b><small>Total Dibaca</small></div>
  </div>

  <nav class="ka-tabs">
    <?php foreach (['items' => 'Jurnal & eBook', 'panduan' => 'Panduan', 'prodi' => 'Program Studi', 'settings' => 'Pengaturan'] as $k => $lbl): ?>
      <a data-kjp-nav href="<?= $e($base . '&tab=' . $k) ?>" class="<?= $tab === $k ? 'active' : '' ?>"><?= $e($lbl) ?></a>
    <?php endforeach; ?>
  </nav>

  <div class="ka-flash <?= $msg ? $e($msg[0]) : '' ?>" id="kaFlash" <?= $msg ? '' : 'hidden' ?>><?= $msg ? $e($msg[1]) : '' ?></div>

  <section class="ka-panel">
  <?php if ($tab === 'items' || $tab === 'panduan'): ?>

    <div class="ka-toolbar">
      <input type="search" id="kaSearch" placeholder="Cari judul / penerbit / ISSN…" autocomplete="off">
      <select id="kaFilterProdi"><option value="">Semua Prodi</option>
        <?php foreach ($prodi as $p): ?><option value="<?= $p['id'] ?>"><?= $e($p['name']) ?></option><?php endforeach; ?>
      </select>
      <?php if ($tab === 'items'): ?>
      <select id="kaFilterType"><option value="">Semua Jenis</option>
        <?php foreach ($types as $k => $lbl): if ($k === 'panduan') continue; ?><option value="<?= $e($k) ?>"><?= $e($lbl) ?></option><?php endforeach; ?>
      </select>
      <?php endif; ?>
      <a class="ka-btn" data-kjp-nav href="<?= $e($base . '&tab=' . $tab . '&new=1') ?>">&#43; Tambah <?= $tab === 'panduan' ? 'Panduan' : 'Koleksi' ?></a>
    </div>

    <?php if ($showItemForm): $it = $editItem; $src = $it['source'] ?? 'link'; ?>
    <form class="ka-form" data-kjp-form method="post" enctype="multipart/form-data" action="<?= $e($base) ?>">
      <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
      <input type="hidden" name="action" value="save_item">
      <input type="hidden" name="id" value="<?= (int)($it['id'] ?? 0) ?>">
      <h3><?= $it ? 'Edit Koleksi' : 'Tambah ' . ($tab === 'panduan' ? 'Panduan' : 'Koleksi') ?></h3>
      <div class="ka-grid2">
        <label class="ka-full">Judul <b>*</b><input name="title" required maxlength="255" value="<?= $e($it['title'] ?? '') ?>"></label>
        <label>Program Studi
          <select name="prodi_id">
            <option value="0">Umum — semua prodi</option>
            <?php foreach ($prodi as $p): ?><option value="<?= $p['id'] ?>" <?= (int)($it['prodi_id'] ?? 0) === $p['id'] ? 'selected' : '' ?>><?= $e($p['name']) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label>Jenis
          <?php if ($tab === 'panduan'): ?><input type="hidden" name="type" value="panduan"><input value="Panduan" disabled>
          <?php else: ?><select name="type"><?php foreach ($types as $k => $lbl): if ($k === 'panduan') continue; ?><option value="<?= $e($k) ?>" <?= ($it['type'] ?? 'jurnal_nasional') === $k ? 'selected' : '' ?>><?= $e($lbl) ?></option><?php endforeach; ?></select><?php endif; ?>
        </label>
        <label>Penerbit<input name="publisher" maxlength="160" value="<?= $e($it['publisher'] ?? '') ?>"></label>
        <label>Akreditasi SINTA
          <select name="sinta"><option value="">—</option>
            <?php foreach (['S1','S2','S3','S4','S5','S6'] as $sx): ?><option value="<?= $sx ?>" <?= ($it['sinta'] ?? '') === $sx ? 'selected' : '' ?>><?= $sx ?></option><?php endforeach; ?>
          </select>
        </label>
        <label>ISSN (cetak)<input name="issn" maxlength="40" placeholder="0000-0000" value="<?= $e($it['issn'] ?? '') ?>"></label>
        <label>E-ISSN<input name="e_issn" maxlength="40" placeholder="0000-0000" value="<?= $e($it['e_issn'] ?? '') ?>"></label>
      </div>

      <div class="ka-source">
        <span>Sumber:</span>
        <label><input type="radio" name="source" value="link" <?= $src === 'link' ? 'checked' : '' ?>> Link URL</label>
        <label><input type="radio" name="source" value="pdf" <?= $src === 'pdf' ? 'checked' : '' ?>> Upload PDF (flipbook)</label>
      </div>
      <div class="ka-grid2">
        <label class="ka-full ka-row-link" <?= $src === 'pdf' ? 'style="display:none"' : '' ?>>URL Jurnal / Dokumen <b>*</b>
          <input name="url" type="url" placeholder="https://journal.contoh.ac.id" value="<?= $e($it['url'] ?? '') ?>">
        </label>
        <div class="ka-full ka-row-pdf" <?= $src === 'link' ? 'style="display:none"' : '' ?>>
          <label>File PDF <?= $it && $src === 'pdf' ? '(kosongkan bila tidak diganti)' : '<b>*</b>' ?>
            <input name="pdf_file" type="file" accept="application/pdf,.pdf">
          </label>
          <small class="ka-hint">Maks <?= $e(KJP\Core::uploadLimitFmt()) ?> (limit server).
            <?php if (!empty($it['file'])): ?>File saat ini: <code><?= $e($it['file']) ?></code><?php endif; ?></small>
          <div class="ka-progress" hidden><div class="ka-progress-bar"></div><span>0%</span></div>
        </div>
        <label>Cover — upload (JPG/PNG/WEBP, maks 4 MB)<input name="cover_file" type="file" accept="image/jpeg,image/png,image/webp"></label>
        <label>Cover — atau URL gambar<input name="cover_url" type="url" placeholder="https://…/cover.jpg" value="<?= ($it && preg_match('#^https?://#', $it['cover'] ?? '')) ? $e($it['cover']) : '' ?>"></label>
        <label class="ka-full">Deskripsi<textarea name="description" rows="3"><?= $e($it['description'] ?? '') ?></textarea></label>
        <label>Kata kunci (pisah koma)<input name="tags" maxlength="255" value="<?= $e($it['tags'] ?? '') ?>"></label>
        <label>Urutan tampil<input name="sort" type="number" value="<?= (int)($it['sort'] ?? 0) ?>"></label>
        <label class="ka-check"><input type="checkbox" name="active" value="1" <?= (int)($it['active'] ?? 1) ? 'checked' : '' ?>> Tampilkan di publik</label>
      </div>
      <div class="ka-form-a">
        <button type="submit" class="ka-btn">Simpan</button>
        <a class="ka-btn ka-ghost" data-kjp-nav href="<?= $e($base . '&tab=' . $tab) ?>">Batal</a>
      </div>
    </form>
    <?php endif; ?>

    <div class="ka-table-wrap">
      <table class="ka-table" id="kaTable">
        <thead><tr><th></th><th>Judul</th><th>Prodi</th><th>Jenis</th><th>Sumber</th><th>Dibaca</th><th>Aktif</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($list as $r): ?>
          <tr data-title="<?= $e(mb_strtolower($r['title'] . ' ' . $r['publisher'] . ' ' . $r['issn'])) ?>" data-prodi="<?= $r['prodi_id'] ?>" data-type="<?= $e($r['type']) ?>">
            <td class="ka-thumb"><?php $cu = KJP\Core::coverUrl($r); ?>
              <?php if ($cu): ?><img src="<?= $e($cu) ?>" alt="" loading="lazy"><?php else: ?><span><?= $e(mb_strtoupper(mb_substr($r['title'], 0, 1))) ?></span><?php endif; ?>
            </td>
            <td><b><?= $e($r['title']) ?></b><small><?= $e($r['publisher'] ?: '—') ?><?= $r['issn'] ? ' · ISSN ' . $e($r['issn']) : '' ?></small></td>
            <td><?= $e($r['prodi_name']) ?></td>
            <td><span class="ka-badge t-<?= $e($r['type']) ?>"><?= $e(KJP\Core::typeLabel($r['type'])) ?></span><?= $r['sinta'] ? ' <span class="ka-badge ka-sinta">' . $e($r['sinta']) . '</span>' : '' ?></td>
            <td><span class="ka-src <?= $r['source'] ?>"><?= $r['source'] === 'pdf' ? 'PDF' : 'Link' ?></span></td>
            <td><?= number_format($r['views'], 0, ',', '.') ?></td>
            <td>
              <form data-kjp-form method="post" action="<?= $e($base) ?>"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="action" value="toggle_item"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                <button type="submit" class="ka-switch <?= $r['active'] ? 'on' : '' ?>" title="Aktif/nonaktif" aria-pressed="<?= $r['active'] ? 'true' : 'false' ?>"></button>
              </form>
            </td>
            <td class="ka-aksi">
              <a class="ka-mini" data-kjp-nav href="<?= $e($base . '&tab=' . $tab . '&edit=' . $r['id']) ?>">Edit</a>
              <form data-kjp-form data-confirm="Hapus «<?= $e($r['title']) ?>»? File PDF/cover ikut dihapus." method="post" action="<?= $e($base) ?>"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="action" value="delete_item"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button type="submit" class="ka-mini ka-danger">Hapus</button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php if (!$list): ?><div class="ka-empty">Belum ada data. Klik <b>+ Tambah</b> untuk mulai.</div><?php endif; ?>
    </div>

  <?php elseif ($tab === 'prodi'): ?>

    <div class="ka-toolbar">
      <span class="ka-note"><?= count($prodi) ?> prodi terdaftar — urutan &amp; fakultas bisa diatur di sini.</span>
      <a class="ka-btn" data-kjp-nav href="<?= $e($base . '&tab=prodi&new=1') ?>">&#43; Tambah Prodi</a>
    </div>

    <?php if ($showProdiForm): $p = $editProdi; ?>
    <form class="ka-form" data-kjp-form method="post" action="<?= $e($base) ?>">
      <input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="action" value="save_prodi"><input type="hidden" name="id" value="<?= (int)($p['id'] ?? 0) ?>">
      <h3><?= $p ? 'Edit Prodi' : 'Tambah Prodi' ?></h3>
      <div class="ka-grid2">
        <label class="ka-full">Nama Prodi <b>*</b><input name="name" required maxlength="160" value="<?= $e($p['name'] ?? '') ?>"></label>
        <label>Jenjang<select name="degree"><?php foreach (['S1','S2','S3','D3','D4','Profesi'] as $dx): ?><option value="<?= $dx ?>" <?= ($p['degree'] ?? 'S1') === $dx ? 'selected' : '' ?>><?= $dx ?></option><?php endforeach; ?></select></label>
        <label>Fakultas<input name="faculty" list="kaFacList" maxlength="120" value="<?= $e($p['faculty'] ?? '') ?>"><datalist id="kaFacList"><?php foreach ($faculties as $f): ?><option value="<?= $e($f) ?>"><?php endforeach; ?></datalist></label>
        <label>Urutan Fakultas<input name="faculty_sort" type="number" value="<?= (int)($p['faculty_sort'] ?? 0) ?>"></label>
        <label>Urutan Prodi<input name="sort" type="number" value="<?= (int)($p['sort'] ?? 0) ?>"></label>
        <label>Ikon<select name="icon"><?php foreach ($iconKeys as $ik): ?><option value="<?= $ik ?>" <?= ($p['icon'] ?? 'book') === $ik ? 'selected' : '' ?>><?= $ik ?></option><?php endforeach; ?></select></label>
        <label class="ka-check"><input type="checkbox" name="active" value="1" <?= (int)($p['active'] ?? 1) ? 'checked' : '' ?>> Aktif</label>
      </div>
      <div class="ka-form-a"><button type="submit" class="ka-btn">Simpan</button><a class="ka-btn ka-ghost" data-kjp-nav href="<?= $e($base . '&tab=prodi') ?>">Batal</a></div>
    </form>
    <?php endif; ?>

    <div class="ka-table-wrap">
      <table class="ka-table">
        <thead><tr><th>Prodi</th><th>Jenjang</th><th>Fakultas</th><th>Slug</th><th>Koleksi</th><th>Urut</th><th>Aktif</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($prodi as $p): ?>
          <tr>
            <td><b><?= $e($p['name']) ?></b></td>
            <td><span class="ka-badge ka-degree"><?= $e($p['degree']) ?></span></td>
            <td><?= $e($p['faculty']) ?></td>
            <td><code><?= $e($p['slug']) ?></code></td>
            <td><?= $prodiCounts[$p['id']] ?? 0 ?></td>
            <td><?= (int)$p['faculty_sort'] ?>.<?= (int)$p['sort'] ?></td>
            <td><form data-kjp-form method="post" action="<?= $e($base) ?>"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="action" value="toggle_prodi"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button type="submit" class="ka-switch <?= $p['active'] ? 'on' : '' ?>"></button></form></td>
            <td class="ka-aksi">
              <a class="ka-mini" data-kjp-nav href="<?= $e($base . '&tab=prodi&edit_prodi=' . $p['id']) ?>">Edit</a>
              <form data-kjp-form data-confirm="Hapus prodi «<?= $e($p['name']) ?>»? Koleksinya dipindah ke Umum." method="post" action="<?= $e($base) ?>"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="action" value="delete_prodi"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button type="submit" class="ka-mini ka-danger">Hapus</button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  <?php else: /* settings */ ?>
    <form class="ka-form" data-kjp-form method="post" action="<?= $e($base) ?>">
      <input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="action" value="save_settings">
      <h3>Branding &amp; Tampilan Publik</h3>
      <div class="ka-grid2">
        <label>Nama Kampus<input name="brand_name" value="<?= $e($settings['brand_name']) ?>"></label>
        <label>Singkatan<input name="brand_short" maxlength="20" value="<?= $e($settings['brand_short']) ?>"></label>
        <label>Judul Situs<input name="site_title" value="<?= $e($settings['site_title']) ?>"></label>
        <label>Kicker Hero<input name="hero_kicker" value="<?= $e($settings['hero_kicker']) ?>"></label>
        <label class="ka-full">Judul Hero<input name="hero_title" value="<?= $e($settings['hero_title']) ?>"></label>
        <label class="ka-full">Subjudul Hero<textarea name="hero_subtitle" rows="2"><?= $e($settings['hero_subtitle']) ?></textarea></label>
        <label class="ka-full">URL Logo (kosongkan = monogram)<input name="logo_url" type="url" placeholder="https://ukjp.ac.id/…/logo.png" value="<?= $e($settings['logo_url']) ?>"></label>
        <label>Warna Primer (deep)<input name="color_deep" type="color" value="<?= $e($settings['color_deep']) ?>"></label>
        <label>Warna Aksen<input name="color_accent" type="color" value="<?= $e($settings['color_accent']) ?>"></label>
        <label>Warna Emas<input name="color_gold" type="color" value="<?= $e($settings['color_gold']) ?>"></label>
        <label>URL OPAC (tombol kembali)<input name="opac_url" type="url" placeholder="https://lib.ukjp.ac.id/" value="<?= $e($settings['opac_url']) ?>"></label>
        <label class="ka-full">Teks Footer<input name="footer_text" value="<?= $e($settings['footer_text']) ?>"></label>
      </div>
      <div class="ka-form-a"><button type="submit" class="ka-btn">Simpan Pengaturan</button></div>
    </form>
    <div class="ka-info">
      <h4>Informasi Sistem</h4>
      <div><small>Folder upload</small><code><?= $e(KJP_JURNAL_UP_DIR) ?></code></div>
      <div><small>Batas upload server</small><b><?= $e(KJP\Core::uploadLimitFmt()) ?></b></div>
      <div><small>PDF.js lokal</small><b><?= $pdfjsLocal ? '✅ tersedia (offline-ready)' : '⚠️ belum ada — pakai CDN. Salin pdf.min.js & pdf.worker.min.js ke assets/pdfjs/' ?></b></div>
      <div><small>Versi skema DB</small><b><?= $e(KJP_JURNAL_DB_VER) ?></b></div>
      <div><small>Kompatibilitas</small><b>SLiMS 9.7.x &amp; 9.8.x · PHP 8+</b></div>
    </div>
  <?php endif; ?>
  </section>

  <div class="ka-toast" id="kaToast" hidden></div>
</div>
<script src="<?= KJP_JURNAL_URL ?>assets/js/kjp-admin.js?v=<?= KJP_JURNAL_VER ?>"></script>