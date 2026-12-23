<?php
/**
 * Jurnal Prodi KJP — Shell HTML publik premium (standalone).
 * Variabel: $settings, $prodi, $items, $types, $payload (dari public.php)
 */
if (!defined('KJP_JURNAL_VER')) die('Direct access not allowed!');
$e = fn($s) => KJP\Core::e($s);
$s = $settings;
$opacUrl = $s['opac_url'] !== '' ? $s['opac_url'] : SWB;
$logoPng = KJP_JURNAL_DIR . 'assets/img/logo-ukjp.png';
$logoSrc = $s['logo_url'] !== ''
    ? $s['logo_url']
    : (is_file($logoPng) ? KJP_JURNAL_URL . 'assets/img/logo-ukjp.png' : KJP_JURNAL_URL . 'assets/img/logo-ukjp.svg');
$favicon = is_file($logoPng) ? KJP_JURNAL_URL . 'assets/img/logo-ukjp.png' : KJP_JURNAL_URL . 'assets/img/logo-ukjp.svg';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e($s['site_title']) ?> — <?= $e($s['brand_name']) ?></title>
<meta name="description" content="<?= $e($s['hero_subtitle']) ?>">
<link rel="icon" type="<?= is_file($logoPng) ? 'image/png' : 'image/svg+xml' ?>" href="<?= $e($favicon) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= KJP_JURNAL_URL ?>assets/css/kjp-public.css?v=<?= KJP_JURNAL_VER ?>">
<style>:root{--kjp-deep:<?= $e($s['color_deep']) ?>;--kjp-accent:<?= $e($s['color_accent']) ?>;--kjp-gold:<?= $e($s['color_gold']) ?>}</style>
</head>
<body>
<a class="kjp-skip" href="#kjpMain">Lewati ke konten</a>

<header class="kjp-nav" id="kjpNav">
  <div class="kjp-wrap kjp-nav-in">
    <a class="kjp-brand" href="<?= $e($payload['pageUrl']) ?>">
      <img src="<?= $e($logoSrc) ?>" alt="Lambang <?= $e($s['brand_name']) ?>" class="kjp-logo-img">
      <span class="kjp-brand-t"><b><?= $e($s['site_title']) ?></b><small><?= $e($s['brand_name']) ?></small></span>
    </a>
    <nav class="kjp-nav-links" id="kjpNavLinks">
      <a href="#kjpProdi">Program Studi</a>
      <a href="#kjpKoleksi">Koleksi</a>
      <a href="#kjpPanduan">Panduan</a>
      <a class="kjp-opac" href="<?= $e($opacUrl) ?>">&#8592; Katalog OPAC</a>
    </nav>
    <button class="kjp-burger" id="kjpBurger" aria-label="Menu"><span></span><span></span><span></span></button>
  </div>
</header>

<section class="kjp-hero">
  <div class="kjp-hero-fx"><div class="kjp-orb kjp-orb-1"></div><div class="kjp-orb kjp-orb-2"></div><div class="kjp-grid-bg"></div></div>
  <div class="kjp-wrap kjp-hero-in">
    <p class="kjp-kicker"><?= $e($s['hero_kicker']) ?></p>
    <h1 class="kjp-title"><?= $e($s['hero_title']) ?></h1>
    <p class="kjp-sub"><?= $e($s['hero_subtitle']) ?></p>
    <form class="kjp-search" id="kjpSearchForm" role="search" autocomplete="off">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      <input id="kjpSearch" type="search" placeholder="Cari judul, penerbit, ISSN, atau kata kunci…" aria-label="Cari koleksi" aria-controls="kjpSuggest" aria-expanded="false">
      <button type="button" class="kjp-search-clear" id="kjpSearchClear" hidden aria-label="Bersihkan pencarian">&times;</button>
      <kbd>Ctrl K</kbd>
      <button type="submit" class="kjp-search-go" aria-label="Jalankan pencarian">Cari
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </button>
      <div class="kjp-suggest" id="kjpSuggest" role="listbox" aria-label="Saran koleksi" hidden></div>
    </form>
    <p class="kjp-search-sum" id="kjpSearchSum" aria-live="polite" hidden></p>
    <div class="kjp-stats" id="kjpStats"></div>
  </div>
</section>

<div class="kjp-toolbar" id="kjpToolbar">
  <div class="kjp-wrap kjp-chips" id="kjpChips"></div>
</div>

<main id="kjpMain" class="kjp-wrap">
  <section id="kjpProdi" class="kjp-sec kjp-reveal">
    <div class="kjp-sec-head">
      <h2>Jelajahi per Program Studi</h2>
      <p>Pilih program studi untuk menyaring koleksi jurnal, prosiding, eBook, dan panduan.</p>
    </div>
    <div id="kjpFaculty"></div>
  </section>

  <section id="kjpKoleksi" class="kjp-sec kjp-reveal">
    <div class="kjp-sec-head kjp-list-head">
      <div><h2 id="kjpListTitle">Semua Koleksi</h2><p id="kjpListInfo"></p></div>
      <div class="kjp-list-tools">
        <select id="kjpProdiFilter" aria-label="Filter prodi"><option value="">Semua Prodi</option></select>
        <select id="kjpSort" aria-label="Urutkan">
          <option value="new">Terbaru</option>
          <option value="pop">Terpopuler</option>
          <option value="az">A &#8594; Z</option>
        </select>
      </div>
    </div>
    <div class="kjp-grid" id="kjpGrid"></div>
    <div class="kjp-empty" id="kjpEmpty" hidden>
      <div class="kjp-empty-ic"><img src="<?= KJP_JURNAL_URL ?>assets/img/empty-collection.svg" alt="" width="190" height="147"></div>
      <h3 id="kjpEmptyTitle">Belum ada koleksi yang cocok</h3>
      <p id="kjpEmptyDesc">Coba ubah kata kunci atau filter. Admin dapat menambahkan koleksi lewat menu <b>System &#8594; Jurnal &amp; Panduan Prodi</b>.</p>
      <button class="kjp-btn" id="kjpReset">Reset filter</button>
    </div>
    <div class="kjp-more-wrap"><button class="kjp-btn kjp-btn-ghost" id="kjpMore" hidden>Tampilkan lebih banyak</button></div>
  </section>

  <section id="kjpPanduan" class="kjp-sec kjp-panduan-sec kjp-reveal">
    <div class="kjp-sec-head"><h2>Panduan Akademik</h2><p>Panduan skripsi, KTI, penulisan ilmiah, dan layanan perpustakaan.</p></div>
    <div class="kjp-guides" id="kjpGuideGrid"></div>
  </section>
</main>

<footer class="kjp-foot">
  <div class="kjp-wrap kjp-foot-in">
    <div class="kjp-foot-brand">
      <img src="<?= $e($logoSrc) ?>" alt="" class="kjp-foot-logo">
      <span><?= $e($s['footer_text']) ?></span>
    </div>
    <div class="kjp-foot-links">
      <a href="<?= $e($opacUrl) ?>">Katalog OPAC</a>
      <span>&middot;</span>
      <span>Didukung SLiMS &amp; Jurnal Prodi KJP</span>
    </div>
  </div>
</footer>

<!-- Modal detail -->
<div class="kjp-modal" id="kjpDetail" hidden>
  <div class="kjp-modal-back" data-close></div>
  <div class="kjp-modal-card" role="dialog" aria-modal="true" aria-label="Detail koleksi">
    <button class="kjp-modal-x" data-close aria-label="Tutup">&times;</button>
    <div id="kjpDetailBody"></div>
  </div>
</div>

<!-- Flipbook -->
<div class="kjp-flip" id="kjpFlip" hidden>
  <div class="kjp-flip-top">
    <div class="kjp-flip-title" id="kjpFlipTitle">Dokumen</div>
    <div class="kjp-flip-tools">
      <button id="kjpFlipZoomOut" title="Perkecil">&#8722;</button>
      <span class="kjp-flip-zoom" id="kjpFlipZoom">100%</span>
      <button id="kjpFlipZoomIn" title="Perbesar">&#43;</button>
      <button id="kjpFlipFull" title="Layar penuh">&#x26F6;</button>
      <a id="kjpFlipDl" href="#" title="Unduh PDF" download>&#11015;</a>
      <button id="kjpFlipClose" title="Tutup (Esc)">&times;</button>
    </div>
  </div>
  <div class="kjp-flip-stage" id="kjpFlipStage">
    <button class="kjp-flip-nav kjp-flip-prev" id="kjpFlipPrev" aria-label="Sebelumnya">&#8249;</button>
    <div class="kjp-flip-book" id="kjpFlipBook"></div>
    <button class="kjp-flip-nav kjp-flip-next" id="kjpFlipNext" aria-label="Berikutnya">&#8250;</button>
    <div class="kjp-flip-loading" id="kjpFlipLoading"><div class="kjp-spinner"></div><p id="kjpFlipLoadText">Menyiapkan buku…</p></div>
  </div>
  <div class="kjp-flip-bottom">
    <input type="range" id="kjpFlipRange" min="0" max="0" value="0" step="1" aria-label="Navigasi halaman">
    <span id="kjpFlipInfo"></span>
  </div>
</div>

<div class="kjp-toast" id="kjpToast" hidden></div>
<noscript><div style="padding:20px;text-align:center;background:#fff3cd;color:#7a5b00">Aktifkan JavaScript untuk menikmati portal jurnal interaktif.</div></noscript>

<script>window.KJP = <?= json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="<?= KJP_JURNAL_URL ?>assets/js/kjp-flip.js?v=<?= KJP_JURNAL_VER ?>" defer></script>
<script src="<?= KJP_JURNAL_URL ?>assets/js/kjp-public.js?v=<?= KJP_JURNAL_VER ?>" defer></script>
</body>
</html>