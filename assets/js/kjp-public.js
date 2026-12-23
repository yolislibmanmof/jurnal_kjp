/* Jurnal Prodi KJP — interaksi publik: pencarian live + Enter, accordion, filter, modal */
(function () {
  'use strict';
  var CFG = window.KJP || {};
  var ITEMS = CFG.items || [];
  var PRODI = CFG.prodi || [];
  var TYPES = CFG.types || {};
  var PAGE = 24;
  var state = { q: '', type: 'all', prodi: '', sort: 'new', shown: PAGE };
  var sugIdx = -1, sugList = [];
  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function fmt(n) { return Number(n || 0).toLocaleString('id-ID'); }

  var ICONS = {
    book: '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
    'book-open': '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
    file: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8M16 17H8"/>',
    link: '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
    external: '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6"/><path d="M10 14L21 3"/>',
    download: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/>',
    copy: '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
    stethoscope: '<path d="M4 2v6a6 6 0 0 0 12 0V2"/><path d="M10 14v2a6 6 0 0 0 12 0v-3"/><circle cx="22" cy="10" r="2"/>',
    'user-md': '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    heartbeat: '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
    nurse: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
    baby: '<circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><path d="M9 9h.01M15 9h.01"/>',
    midwife: '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
    scales: '<path d="M12 3v18M8 21h8M5 7h14"/><path d="M5 7l-2.5 5a2.5 2.5 0 0 0 5 0L5 7zM19 7l-2.5 5a2.5 2.5 0 0 0 5 0L19 7z"/>',
    school: '<path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
    hardhat: '<path d="M2 18h20"/><path d="M4 18v-2a8 8 0 0 1 5-7.4V5h6v3.6A8 8 0 0 1 20 16v2"/>',
    chart: '<path d="M12 20V10M18 20V4M6 20v-4"/>',
    store: '<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>'
  };
  function icon(name, cls) {
    var p = ICONS[name] || ICONS.book;
    return '<svg class="' + (cls || 'ic') + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + p + '</svg>';
  }
  function facColor(name, i) {
    if (/kedokteran/i.test(name)) return '#D64550';
    if (/kesehatan/i.test(name)) return '#17A43B';
    if (/sosial|humaniora/i.test(name)) return '#2C97EA';
    if (/teknik/i.test(name)) return '#0E7C8C';
    if (/ekonomi|bisnis/i.test(name)) return '#FF9600';
    if (/agama|islam/i.test(name)) return '#17A43B';
    if (/komputer/i.test(name)) return '#7C5CBF';
    var pal = ['#0E7C8C', '#2C97EA', '#17A43B', '#FF9600', '#7C5CBF', '#F0BC01'];
    return pal[i % pal.length];
  }
  function facIcon(name) {
    if (/kedokteran/i.test(name)) return 'stethoscope';
    if (/kesehatan/i.test(name)) return 'heartbeat';
    if (/sosial|humaniora/i.test(name)) return 'scales';
    if (/teknik/i.test(name)) return 'hardhat';
    if (/ekonomi|bisnis/i.test(name)) return 'chart';
    if (/agama|islam/i.test(name)) return 'book-open';
    if (/komputer/i.test(name)) return 'chart';
    return 'book';
  }

  function toast(msg) {
    var t = $('kjpToast'); if (!t) return;
    t.textContent = msg; t.hidden = false;
    clearTimeout(t._tm); t._tm = setTimeout(function () { t.hidden = true; }, 2600);
  }
  function hit(id) {
    try {
      var fd = new FormData(); fd.append('id', id); fd.append('csrf', CFG.csrf || '');
      fetch(CFG.pageUrl + '&api=hit', { method: 'POST', body: fd, keepalive: true }).catch(function () {});
    } catch (e) {}
  }
  function initials(title) {
    var w = String(title || '?').trim().split(/\s+/);
    return ((w[0] || '?')[0] + (w[1] ? w[1][0] : '')).toUpperCase();
  }
  function coverHTML(it, withImg) {
    var mono = '<div class="kjp-cover-mono">' + icon(it.type === 'panduan' ? 'file' : 'book-open') +
      '<span class="init">' + esc(initials(it.title)) + '</span><span class="tt">' + esc(it.title) + '</span></div>';
    var img = (withImg && it.cover) ? '<img class="kjp-cover-img" loading="lazy" src="' + esc(it.cover) + '" alt="" onerror="this.remove()">' : '';
    return mono + img +
      '<span class="kjp-badge t-' + esc(it.type) + '">' + esc(it.type_label) + '</span>' +
      (it.sinta ? '<span class="kjp-sinta">' + esc(it.sinta) + '</span>' : '') +
      '<span class="kjp-src">' + icon(it.source === 'pdf' ? 'file' : 'link') + (it.source === 'pdf' ? 'PDF' : 'Link') + '</span>';
  }

  /* ── Filtering ── */
  function filtered() {
    var q = state.q.toLowerCase();
    var list = ITEMS.filter(function (i) {
      if (state.type !== 'all' && i.type !== state.type) return false;
      if (state.prodi && String(i.prodi_id) !== String(state.prodi)) return false;
      if (q) {
        var hay = (i.title + ' ' + i.publisher + ' ' + i.issn + ' ' + i.e_issn + ' ' + i.tags + ' ' + i.prodi_name + ' ' + i.description).toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });
    if (state.sort === 'pop') list.sort(function (a, b) { return b.views - a.views; });
    else if (state.sort === 'az') list.sort(function (a, b) { return a.title.localeCompare(b.title, 'id'); });
    else list.sort(function (a, b) { return b.id - a.id; });
    return list;
  }
  function byId(id) { return ITEMS.find(function (i) { return i.id === Number(id); }); }

  /* ── Render: stats, chips, summary, suggest ── */
  function renderStats() {
    var journals = ITEMS.filter(function (i) { return i.type !== 'panduan'; }).length;
    var guides = ITEMS.filter(function (i) { return i.type === 'panduan'; }).length;
    var views = ITEMS.reduce(function (a, i) { return a + (i.views || 0); }, 0);
    $('kjpStats').innerHTML =
      '<span class="kjp-stat"><b>' + fmt(PRODI.length) + '</b> Program Studi</span>' +
      '<span class="kjp-stat"><b>' + fmt(journals) + '</b> Jurnal &amp; eBook</span>' +
      '<span class="kjp-stat"><b>' + fmt(guides) + '</b> Panduan</span>' +
      '<span class="kjp-stat"><b>' + fmt(views) + '</b> Dibaca</span>';
  }
  function renderChips() {
    var counts = { all: ITEMS.length };
    ITEMS.forEach(function (i) { counts[i.type] = (counts[i.type] || 0) + 1; });
    var html = '';
    if (state.q) html += '<button class="kjp-qpill" data-clearq title="Hapus kata kunci">&ldquo;' + esc(state.q) + '&rdquo; <span>&times;</span></button>';
    html += '<button class="kjp-chip' + (state.type === 'all' ? ' active' : '') + '" data-type="all">Semua <small>' + counts.all + '</small></button>';
    Object.keys(TYPES).forEach(function (k) {
      html += '<button class="kjp-chip' + (state.type === k ? ' active' : '') + '" data-type="' + k + '">' + esc(TYPES[k]) + ' <small>' + (counts[k] || 0) + '</small></button>';
    });
    $('kjpChips').innerHTML = html;
  }
  function renderSummary() {
    var el = $('kjpSearchSum');
    if (!state.q) { el.hidden = true; el.innerHTML = ''; return; }
    var n = filtered().length;
    el.innerHTML = '<span><b>' + fmt(n) + '</b> hasil untuk &ldquo;' + esc(state.q) + '&rdquo;</span>' +
      '<button type="button" class="kjp-sum-go" id="kjpSumGo">Lihat hasil &#8595;</button>';
    el.hidden = false;
  }
  function renderSuggest() {
    var box = $('kjpSuggest'), input = $('kjpSearch');
    if (!state.q || document.activeElement !== input) { box.hidden = true; box.innerHTML = ''; sugIdx = -1; sugList = []; input.setAttribute('aria-expanded', 'false'); return; }
    sugList = filtered().slice(0, 6);
    if (!sugList.length) {
      box.innerHTML = '<div class="kjp-sug-empty">Tidak ada yang cocok untuk &ldquo;' + esc(state.q) + '&rdquo;. Coba kata kunci lain.</div>';
      box.hidden = false; sugIdx = -1; input.setAttribute('aria-expanded', 'true'); return;
    }
    box.innerHTML = sugList.map(function (it, i) {
      return '<button type="button" role="option" aria-selected="' + (i === sugIdx) + '" class="kjp-sug' + (i === sugIdx ? ' active' : '') + '" data-sug="' + it.id + '">' +
        '<span class="kjp-sug-ic">' + (it.cover ? '<img src="' + esc(it.cover) + '" alt="" onerror="this.remove()">' : '') + icon(it.type === 'panduan' ? 'file' : 'book-open') + '</span>' +
        '<span class="kjp-sug-t"><b>' + esc(it.title) + '</b><small>' + esc(it.prodi_name) + ' &middot; ' + esc(it.publisher || '—') + '</small></span>' +
        '<span class="kjp-badge t-' + esc(it.type) + '">' + esc(it.type_label) + '</span></button>';
    }).join('');
    box.hidden = false;
    input.setAttribute('aria-expanded', 'true');
  }
  function hideSuggest() {
    var box = $('kjpSuggest');
    box.hidden = true; sugIdx = -1;
    $('kjpSearch').setAttribute('aria-expanded', 'false');
  }

  /* ── Render: accordion, grid, guides ── */
  function renderFaculty() {
    var groups = {};
    PRODI.forEach(function (p) {
      var key = p.faculty || 'Lainnya';
      (groups[key] = groups[key] || { sort: p.faculty_sort, list: [] }).list.push(p);
    });
    var keys = Object.keys(groups).sort(function (a, b) { return groups[a].sort - groups[b].sort; });
    var html = '<div class="kjp-acc">';
    keys.forEach(function (k, fi) {
      var color = facColor(k, fi);
      var total = groups[k].list.reduce(function (a, p) { return a + ITEMS.filter(function (i) { return i.prodi_id === p.id; }).length; }, 0);
      html += '<div class="kjp-acc-item kjp-reveal' + (fi === 0 ? ' open in' : '') + '" style="--fac:' + color + '">' +
        '<button class="kjp-acc-head" type="button" aria-expanded="' + (fi === 0) + '">' +
        '<span class="fic">' + icon(facIcon(k)) + '</span><span class="fname">' + esc(k) + '</span>' +
        '<span class="fcount">' + groups[k].list.length + ' prodi &middot; ' + total + ' koleksi</span>' +
        '<span class="chev">&#8250;</span></button>' +
        '<div class="kjp-acc-body"' + (fi === 0 ? '' : ' hidden') + '>';
      groups[k].list.forEach(function (p) {
        var pi = ITEMS.filter(function (i) { return i.prodi_id === p.id; });
        html += '<div class="kjp-acc-prodi"><button class="kjp-acc-phead" type="button" aria-expanded="false">' +
          '<span class="pic">' + icon(p.icon) + '</span><span class="pname">' + esc(p.name) + '</span>' +
          '<span class="pdeg">' + esc(p.degree) + '</span><span class="chev">&#8250;</span></button>' +
          '<div class="kjp-acc-pbody" hidden>' +
          '<button class="kjp-cat kjp-cat-all" data-prodi="' + p.id + '" data-type="all">Semua koleksi <small>' + pi.length + '</small></button>';
        Object.keys(TYPES).forEach(function (tk) {
          var c = pi.filter(function (i) { return i.type === tk; }).length;
          if (c > 0) html += '<button class="kjp-cat" data-prodi="' + p.id + '" data-type="' + tk + '">' + esc(TYPES[tk]) + ' <small>' + c + '</small></button>';
        });
        if (pi.length === 0) html += '<span class="kjp-acc-none">Belum ada koleksi untuk prodi ini.</span>';
        html += '</div></div>';
      });
      html += '</div></div>';
    });
    html += '</div>';
    $('kjpFaculty').innerHTML = html || '<p style="color:var(--kjp-muted)">Belum ada prodi aktif.</p>';

    var sel = $('kjpProdiFilter');
    sel.innerHTML = '<option value="">Semua Prodi</option>' + PRODI.map(function (p) {
      return '<option value="' + p.id + '">' + esc(p.name) + '</option>';
    }).join('');
    sel.value = state.prodi;
    observeReveals();
  }
  function cardHTML(it, i) {
    var primary = it.source === 'pdf'
      ? '<button class="kjp-btn" data-flip="' + it.id + '">' + icon('book-open') + ' Baca</button>'
      : '<button class="kjp-btn" data-open="' + it.id + '">' + icon('external') + ' Kunjungi</button>';
    return '<article class="kjp-card" data-id="' + it.id + '" tabindex="0" role="button" aria-label="' + esc(it.title) + '" style="animation-delay:' + Math.min(i, 11) * 45 + 'ms">' +
      '<div class="kjp-cover">' + coverHTML(it, true) + '</div>' +
      '<div class="kjp-card-b"><h3>' + esc(it.title) + '</h3>' +
      '<p class="kjp-card-pub">' + esc(it.publisher || '—') + '</p>' +
      '<div class="kjp-card-meta"><span class="kjp-tag">' + esc(it.prodi_name) + '</span>' +
      (it.issn ? '<span class="kjp-tag">ISSN ' + esc(it.issn) + '</span>' : '') + '</div>' +
      '<div class="kjp-card-a">' + primary +
      '<button class="kjp-btn kjp-btn-ghost" data-detail="' + it.id + '">Detail</button></div></div></article>';
  }
  function renderGrid() {
    var list = filtered();
    var show = list.slice(0, state.shown);
    $('kjpGrid').innerHTML = show.map(cardHTML).join('');
    $('kjpEmpty').hidden = list.length > 0;
    $('kjpMore').hidden = list.length <= state.shown;
    $('kjpListInfo').textContent = list.length + ' koleksi ditemukan' + (state.q ? ' untuk “' + state.q + '”' : '');
    var pname = state.prodi ? (PRODI.find(function (p) { return String(p.id) === String(state.prodi); }) || {}).name : '';
    $('kjpListTitle').textContent = state.q
      ? 'Hasil untuk “' + state.q + '”'
      : (pname ? 'Koleksi — ' + pname : (state.type !== 'all' ? TYPES[state.type] : 'Semua Koleksi'));
    if (state.q) {
      $('kjpEmptyTitle').textContent = 'Tidak ada hasil untuk “' + state.q + '”';
      $('kjpEmptyDesc').textContent = 'Periksa ejaan, gunakan kata kunci lebih umum, atau reset filter di bawah.';
    } else {
      $('kjpEmptyTitle').textContent = 'Belum ada koleksi yang cocok';
      $('kjpEmptyDesc').innerHTML = 'Coba ubah kata kunci atau filter. Admin dapat menambahkan koleksi lewat menu <b>System &#8594; Jurnal &amp; Panduan Prodi</b>.';
    }
  }
  function renderGuides() {
    var guides = ITEMS.filter(function (i) { return i.type === 'panduan'; });
    var sec = $('kjpPanduan');
    if (!guides.length) { sec.style.display = 'none'; return; }
    sec.style.display = '';
    $('kjpGuideGrid').innerHTML = guides.map(function (g) {
      var btn = g.source === 'pdf'
        ? '<button class="kjp-btn kjp-btn-deep" data-flip="' + g.id + '">Baca</button>'
        : '<button class="kjp-btn kjp-btn-deep" data-open="' + g.id + '">Buka</button>';
      return '<div class="kjp-guide"><span class="kjp-guide-ic">' + icon('file') + '</span>' +
        '<span class="kjp-guide-t"><b>' + esc(g.title) + '</b><small>' + esc(g.prodi_name) + (g.publisher ? ' &middot; ' + esc(g.publisher) : '') + '</small></span>' + btn + '</div>';
    }).join('');
  }
  function renderSearchUI() {
    $('kjpSearchClear').hidden = !state.q;
    renderChips(); renderSummary(); renderSuggest();
  }
  function renderAll() { renderChips(); renderGrid(); renderSummary(); renderSuggest(); $('kjpSearchClear').hidden = !state.q; }

  /* ── Search actions ── */
  function goResults() {
    state.q = $('kjpSearch').value.trim();
    state.shown = PAGE; sugIdx = -1;
    hideSuggest();
    renderChips(); renderGrid(); renderSummary();
    $('kjpSearchClear').hidden = !state.q;
    var sec = $('kjpKoleksi');
    sec.classList.add('in');
    sec.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
    sec.classList.remove('kjp-flash'); void sec.offsetWidth; sec.classList.add('kjp-flash');
  }
  function clearQuery(focus) {
    $('kjpSearch').value = '';
    state.q = ''; state.shown = PAGE; sugIdx = -1;
    hideSuggest(); renderAll();
    if (focus) $('kjpSearch').focus();
  }

  /* ── Item actions ── */
  function openLink(it) { hit(it.id); window.open(it.url, '_blank', 'noopener'); }
  function openFlip(it) { hit(it.id); if (window.KJPFlip) window.KJPFlip.open(it.doc, it.title, { dl: it.dl }); }
  function openDetail(it) {
    hideSuggest();
    var meta =
      '<div><small>Program Studi</small><b>' + esc(it.prodi_name) + '</b></div>' +
      '<div><small>Jenis</small><b>' + esc(it.type_label) + '</b></div>' +
      (it.issn ? '<div><small>ISSN</small><b>' + esc(it.issn) + '</b></div>' : '') +
      (it.e_issn ? '<div><small>E-ISSN</small><b>' + esc(it.e_issn) + '</b></div>' : '') +
      (it.sinta ? '<div><small>Akreditasi</small><b>SINTA ' + esc(it.sinta) + '</b></div>' : '') +
      '<div><small>Dilihat</small><b>' + fmt(it.views) + ' kali</b></div>';
    var actions = it.source === 'pdf'
      ? '<button class="kjp-btn" data-flip="' + it.id + '">' + icon('book-open') + ' Baca (Flip)</button>' +
        '<a class="kjp-btn kjp-btn-deep" href="' + esc(it.dl) + '">' + icon('download') + ' Unduh PDF</a>'
      : '<button class="kjp-btn" data-open="' + it.id + '">' + icon('external') + ' Kunjungi Situs</button>';
    $('kjpDetailBody').innerHTML =
      '<div class="kjp-detail"><div class="kjp-detail-cover">' + coverHTML(it, true) + '</div>' +
      '<div class="kjp-detail-info"><span class="kjp-badge t-' + esc(it.type) + '" style="position:static;display:inline-block">' + esc(it.type_label) + '</span>' +
      '<h2>' + esc(it.title) + '</h2><p class="kjp-detail-pub">' + esc(it.publisher || '') + '</p>' +
      (it.description ? '<div class="kjp-detail-desc">' + esc(it.description) + '</div>' : '') +
      '<div class="kjp-detail-meta">' + meta + '</div>' +
      '<div class="kjp-detail-a">' + actions +
      '<button class="kjp-btn kjp-btn-ghost" data-cite="' + it.id + '">' + icon('copy') + ' Salin Sitasi</button>' +
      '<button class="kjp-btn kjp-btn-ghost" data-share="' + it.id + '">' + icon('link') + ' Salin Tautan</button>' +
      '</div></div></div>';
    $('kjpDetail').hidden = false;
    document.body.classList.add('kjp-lock');
  }
  function closeDetail() {
    $('kjpDetail').hidden = true;
    if ($('kjpFlip').hidden) document.body.classList.remove('kjp-lock');
  }
  function copyText(txt, msg) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(txt).then(function () { toast(msg); }, function () { toast('Gagal menyalin'); });
    } else {
      var ta = document.createElement('textarea'); ta.value = txt; document.body.appendChild(ta);
      ta.select(); try { document.execCommand('copy'); toast(msg); } catch (e) {} ta.remove();
    }
  }
  function gotoCollection() {
    renderChips(); renderGrid();
    var sec = $('kjpKoleksi');
    sec.classList.add('in');
    sec.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
  }

  /* ── Scroll reveal ── */
  var io = ('IntersectionObserver' in window) ? new IntersectionObserver(function (entries) {
    entries.forEach(function (en) {
      if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
    });
  }, { threshold: 0.08 }) : null;
  function observeReveals() {
    document.querySelectorAll('.kjp-reveal:not(.in)').forEach(function (n) {
      if (io) io.observe(n); else n.classList.add('in');
    });
  }

  /* ── Events ── */
  document.addEventListener('click', function (ev) {
    var t = ev.target;
    if (!t.closest('#kjpSearchForm')) hideSuggest();
    if (t.closest('#kjpSumGo')) { goResults(); return; }
    if (t.closest('#kjpSearchClear')) { clearQuery(true); return; }
    var sug = t.closest('.kjp-sug');
    if (sug) { var si = byId(sug.dataset.sug); if (si) openDetail(si); return; }
    if (t.closest('[data-clearq]')) { clearQuery(true); return; }
    var fh = t.closest('.kjp-acc-head');
    if (fh) {
      var item = fh.closest('.kjp-acc-item');
      var open = item.classList.toggle('open');
      fh.setAttribute('aria-expanded', open);
      fh.nextElementSibling.hidden = !open;
      return;
    }
    var ph = t.closest('.kjp-acc-phead');
    if (ph) {
      var pr = ph.closest('.kjp-acc-prodi');
      var po = pr.classList.toggle('open');
      ph.setAttribute('aria-expanded', po);
      ph.nextElementSibling.hidden = !po;
      return;
    }
    var cat = t.closest('.kjp-cat');
    if (cat) {
      state.prodi = cat.dataset.prodi || '';
      state.type = cat.dataset.type || 'all';
      state.shown = PAGE;
      $('kjpProdiFilter').value = state.prodi;
      gotoCollection();
      return;
    }
    var chip = t.closest('.kjp-chip');
    if (chip) { state.type = chip.dataset.type; state.shown = PAGE; renderChips(); renderGrid(); renderSummary(); return; }
    var flip = t.closest('[data-flip]'); if (flip) { ev.stopPropagation(); var fi = byId(flip.dataset.flip); if (fi) { closeDetail(); openFlip(fi); } return; }
    var open = t.closest('[data-open]'); if (open) { ev.stopPropagation(); var oi = byId(open.dataset.open); if (oi) openLink(oi); return; }
    var det = t.closest('[data-detail]'); if (det) { ev.stopPropagation(); var di = byId(det.dataset.detail); if (di) openDetail(di); return; }
    var cite = t.closest('[data-cite]'); if (cite) {
      var ci = byId(cite.dataset.cite);
      if (ci) copyText(ci.title + '. ' + (ci.publisher ? ci.publisher + '. ' : '') + (ci.issn ? 'ISSN ' + ci.issn + '.' : ''), 'Sitasi disalin');
      return;
    }
    var share = t.closest('[data-share]'); if (share) { copyText(location.href.split('#')[0] + '#item-' + share.dataset.share, 'Tautan disalin'); return; }
    if (t.closest('[data-close]')) { closeDetail(); return; }
    var card = t.closest('.kjp-card'); if (card) { var it = byId(card.dataset.id); if (it) openDetail(it); return; }
    if (t.closest('#kjpMore')) { state.shown += PAGE; renderGrid(); return; }
    if (t.closest('#kjpReset')) {
      state = { q: '', type: 'all', prodi: '', sort: 'new', shown: PAGE };
      $('kjpSearch').value = ''; $('kjpProdiFilter').value = ''; $('kjpSort').value = 'new';
      hideSuggest(); renderAll(); return;
    }
    if (t.closest('#kjpBurger')) { $('kjpNavLinks').classList.toggle('open'); return; }
    var navA = t.closest('.kjp-nav-links a'); if (navA) $('kjpNavLinks').classList.remove('open');
  });

  var searchTm;
  $('kjpSearch').addEventListener('input', function () {
    clearTimeout(searchTm);
    var v = this.value;
    searchTm = setTimeout(function () {
      state.q = v.trim(); state.shown = PAGE; sugIdx = -1;
      renderGrid(); renderSearchUI();
    }, 140);
  });
  $('kjpSearch').addEventListener('focus', function () { renderSuggest(); });
  $('kjpSearch').addEventListener('keydown', function (ev) {
    var box = $('kjpSuggest');
    if (ev.key === 'ArrowDown' && !box.hidden && sugList.length) {
      ev.preventDefault(); sugIdx = (sugIdx + 1) % sugList.length; renderSuggest();
      var act = box.querySelector('.kjp-sug.active'); if (act) act.scrollIntoView({ block: 'nearest' });
    } else if (ev.key === 'ArrowUp' && !box.hidden && sugList.length) {
      ev.preventDefault(); sugIdx = (sugIdx - 1 + sugList.length) % sugList.length; renderSuggest();
      var act2 = box.querySelector('.kjp-sug.active'); if (act2) act2.scrollIntoView({ block: 'nearest' });
    } else if (ev.key === 'Enter') {
      ev.preventDefault();
      if (!box.hidden && sugIdx >= 0 && sugList[sugIdx]) { openDetail(sugList[sugIdx]); }
      else goResults();
    } else if (ev.key === 'Escape') {
      if (!box.hidden) { hideSuggest(); }
      else if (state.q) { clearQuery(false); }
    }
  });
  $('kjpSearchForm').addEventListener('submit', function (ev) { ev.preventDefault(); goResults(); });

  document.addEventListener('keydown', function (ev) {
    if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'k') { ev.preventDefault(); $('kjpSearch').focus(); $('kjpSearch').select(); return; }
    if (ev.key === 'Escape' && !$('kjpDetail').hidden) closeDetail();
    if (ev.key === 'Enter') {
      var card = ev.target.closest && ev.target.closest('.kjp-card');
      if (card) { var it = byId(card.dataset.id); if (it) openDetail(it); }
    }
  });

  $('kjpProdiFilter').addEventListener('change', function () { state.prodi = this.value; state.shown = PAGE; renderGrid(); renderSummary(); });
  $('kjpSort').addEventListener('change', function () { state.sort = this.value; renderGrid(); });
  window.addEventListener('scroll', function () { $('kjpNav').classList.toggle('scrolled', window.scrollY > 8); }, { passive: true });

  function checkHash() {
    var m = location.hash.match(/^#item-(\d+)$/);
    if (m) { var it = byId(m[1]); if (it) openDetail(it); }
  }
  window.addEventListener('hashchange', checkHash);

  renderStats(); renderChips(); renderFaculty(); renderGrid(); renderGuides(); observeReveals(); checkHash();
})();