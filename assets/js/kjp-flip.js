/* Jurnal Prodi KJP — Engine flipbook 3D (PDF.js → canvas → buku 2 halaman)
   FINAL: semua fitur lama dipertahankan + perbaikan (anti-macet) + pengayaan. */
window.KJPFlip = (function () {
  'use strict';
  var CFG = window.KJP || {};
  var $ = function (id) { return document.getElementById(id); };
  var pdf = null, N = 0, spreads = [], cur = 0, zoom = 1, busy = false, single = false;
  var aspect = 0.72, pageW = 0, pageH = 0, vp1 = null, cache = new Map(), token = 0, isOpen = false;
  var DPR = Math.min(window.devicePixelRatio || 1, 2);
  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  // [BARU] pengaman unduh + ingat halaman
  var curTask = null, watchdog = null, lastTick = 0, curUrl = '';

  function el() {
    return {
      modal: $('kjpFlip'), stage: $('kjpFlipStage'), book: $('kjpFlipBook'),
      prev: $('kjpFlipPrev'), next: $('kjpFlipNext'), range: $('kjpFlipRange'),
      info: $('kjpFlipInfo'), title: $('kjpFlipTitle'), loading: $('kjpFlipLoading'),
      loadText: $('kjpFlipLoadText'), zoomLbl: $('kjpFlipZoom'), dl: $('kjpFlipDl')
    };
  }
  function slots() {
    return { left: el().book.querySelector('.kjp-left'), right: el().book.querySelector('.kjp-right') };
  }

  function loadScript(src) {
    return new Promise(function (res, rej) {
      var s = document.createElement('script');
      var tm = setTimeout(function () { s.remove(); rej(new Error('timeout')); }, 15000);
      s.src = src;
      s.onload = function () { clearTimeout(tm); res(); };
      s.onerror = function () { clearTimeout(tm); s.remove(); rej(new Error('gagal memuat ' + src)); };
      document.head.appendChild(s);
    });
  }
  async function loadPdfJs() {
    if (window.pdfjsLib) return;
    var sources = CFG.pdfjs || [];
    var lastErr;
    for (var i = 0; i < sources.length; i++) {
      try {
        await loadScript(sources[i].js);
        if (window.pdfjsLib) {
          window.pdfjsLib.GlobalWorkerOptions.workerSrc = sources[i].worker;
          return;
        }
      } catch (e) { lastErr = e; }
    }
    throw lastErr || new Error('PDF.js tidak tersedia');
  }

  function buildSpreads(n) {
    if (single) { var a = []; for (var p = 1; p <= n; p++) a.push([p]); return a; }
    var s = [[1]];
    for (var q = 2; q <= n; q += 2) s.push(q + 1 <= n ? [q, q + 1] : [q]);
    return s;
  }

  function computeSize() {
    var e = el(), st = e.stage.getBoundingClientRect();
    var availH = Math.max(220, st.height - 30);
    var availW = Math.max(260, st.width - 118);
    single = st.width < 760;
    var ph = availH, pw = ph * aspect;
    var maxW = single ? availW : availW / 2;
    if (pw > maxW) { pw = maxW; ph = pw / aspect; }
    pageW = Math.floor(pw); pageH = Math.floor(ph);
    e.book.style.width = (single ? pageW : pageW * 2) + 'px';
    e.book.style.height = pageH + 'px';
    e.book.classList.toggle('single', single);
    e.stage.classList.toggle('zoomed', zoom > 1);
  }

  async function renderPage(n) {
    var key = n + '@' + Math.round(pageH * zoom) + 'x' + (single ? 1 : 2);
    if (cache.has(key)) return cache.get(key);
    var scale = (pageH * DPR * zoom) / vp1.height;
    if (vp1.width * scale > 2600) scale = 2600 / vp1.width;
    var page = await pdf.getPage(n);
    var vp = page.getViewport({ scale: scale });
    var cv = document.createElement('canvas');
    cv.width = Math.ceil(vp.width); cv.height = Math.ceil(vp.height);
    var ctx = cv.getContext('2d', { alpha: false });
    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cv.width, cv.height);
    await page.render({ canvasContext: ctx, viewport: vp }).promise;
    var obj = { url: cv.toDataURL('image/jpeg', 0.85) };
    cache.set(key, obj);
    if (cache.size > 16) cache.delete(cache.keys().next().value);
    return obj;
  }

  function paint(slot, n) {
    if (!slot) return;
    if (!n) { slot.style.backgroundImage = 'none'; slot.classList.add('blank'); return; }
    slot.classList.remove('blank');
    var key = n + '@' + Math.round(pageH * zoom) + 'x' + (single ? 1 : 2);
    var c = cache.get(key);
    if (c) slot.style.backgroundImage = 'url(' + c.url + ')';
  }

  async function showSpread(s) {
    var my = token, arr = spreads[s] || [1], left = null, right = null;
    if (single) right = arr[0];
    else if (arr.length === 2) { left = arr[0]; right = arr[1]; }
    else if (s === 0) right = arr[0];
    else left = arr[0];
    var jobs = [];
    if (left) jobs.push(renderPage(left));
    if (right) jobs.push(renderPage(right));
    await Promise.all(jobs);
    if (my !== token) return;
    var sl = slots(); paint(sl.left, left); paint(sl.right, right);
    prefetch(s + 1); prefetch(s - 1);
    updateUI();
  }

  function prefetch(s) {
    if (s < 0 || s >= spreads.length) return;
    spreads[s].forEach(function (n) { renderPage(n).catch(function () {}); });
  }

  function makeLeaf(frontN, backN, dir) {
    var e = el();
    var key = function (n) { return n + '@' + Math.round(pageH * zoom) + 'x' + (single ? 1 : 2); };
    var leaf = document.createElement('div');
    leaf.className = 'kjp-leaf ' + dir + (single ? ' full' : '');
    leaf.innerHTML = '<div class="face front"></div><div class="face back"></div>';
    var f = cache.get(key(frontN)), b = cache.get(key(backN));
    leaf.querySelector('.front').style.backgroundImage = f ? 'url(' + f.url + ')' : 'none';
    leaf.querySelector('.back').style.backgroundImage = b ? 'url(' + b.url + ')' : 'none';
    e.book.appendChild(leaf);
    return leaf;
  }

  async function next() {
    if (busy || cur >= spreads.length - 1) return;
    busy = true;
    var from = spreads[cur], to = spreads[cur + 1], sl = slots();
    try {
      if (single || reduced) {
        await renderPage(to[0]);
        if (reduced) { cur++; await showSpread(cur); busy = false; return; }
        paint(sl.right, to[0]);
        var leaf = makeLeaf(from[0], to[0], 'next');
        setTimeout(function () { leaf.remove(); cur++; busy = false; updateUI(); prefetch(cur + 1); }, 700);
        return;
      }
      var curRight = from.length === 2 ? from[1] : from[0];
      var toLeft = to[0], toRight = to.length === 2 ? to[1] : null;
      await renderPage(toLeft); if (toRight) await renderPage(toRight);
      paint(sl.right, toRight);
      var lf = makeLeaf(curRight, toLeft, 'next');
      setTimeout(function () { paint(sl.left, toLeft); lf.remove(); cur++; busy = false; updateUI(); prefetch(cur + 1); }, 700);
    } catch (err) { busy = false; }
  }

  async function prev() {
    if (busy || cur <= 0) return;
    busy = true;
    var from = spreads[cur], to = spreads[cur - 1], sl = slots();
    try {
      if (single || reduced) {
        await renderPage(to[0]);
        if (reduced) { cur--; await showSpread(cur); busy = false; return; }
        paint(sl.right, to[0]);
        var leaf = makeLeaf(from[0], to[0], 'prev');
        setTimeout(function () { leaf.remove(); cur--; busy = false; updateUI(); prefetch(cur - 1); }, 700);
        return;
      }
      var curLeft = from[0];
      var toLeft = to.length === 2 ? to[0] : null;
      var toRight = to.length === 2 ? to[1] : to[0];
      await renderPage(toRight); if (toLeft) await renderPage(toLeft);
      paint(sl.left, toLeft);
      var lf = makeLeaf(curLeft, toRight, 'prev');
      setTimeout(function () { paint(sl.right, toRight); lf.remove(); cur--; busy = false; updateUI(); prefetch(cur - 1); }, 700);
    } catch (err) { busy = false; }
  }

  function updateUI() {
    var e = el(), arr = spreads[cur] || [1];
    e.range.max = String(spreads.length - 1); e.range.value = String(cur);
    e.info.textContent = 'Halaman ' + arr.join('–') + ' / ' + N;
    e.prev.disabled = cur === 0;
    e.next.disabled = cur >= spreads.length - 1;
    e.zoomLbl.textContent = Math.round(zoom * 100) + '%';
    savePage(); // [BARU] ingat halaman terakhir
  }

  async function setZoom(d) {
    var nz = Math.min(2.5, Math.max(1, zoom + d));
    if (nz === zoom || !pdf) return;
    zoom = nz; token++; cache.clear();
    computeSize(); await showSpread(cur);
  }

  function setLoading(on, text) {
    var e = el();
    e.loading.style.display = on ? 'flex' : 'none';
    if (text) e.loadText.textContent = text;
  }

  /* ── [BARU] Pengaya: ingat halaman, watchdog anti-macet, format MB ── */
  function fmtMB(n) { return (n / 1048576).toFixed(1).replace('.', ',') + ' MB'; }
  function pageKey() { return 'kjpFlipPage:' + curUrl; }
  function savePage() { try { if (curUrl) localStorage.setItem(pageKey(), String(cur)); } catch (e) {} }
  function loadPage() { try { var v = parseInt(localStorage.getItem(pageKey()), 10); return isNaN(v) ? 0 : v; } catch (e) { return 0; } }
  function disarmWatchdog() { if (watchdog) { clearInterval(watchdog); watchdog = null; } }
  function armWatchdog(url) {
    disarmWatchdog(); lastTick = Date.now();
    watchdog = setInterval(function () {
      if (Date.now() - lastTick > 30000) { // 30 detik tanpa progres → jangan macet abadi
        disarmWatchdog();
        if (curTask) { try { curTask.destroy(); } catch (e) {} curTask = null; }
        showError(new Error('Server tidak mengirim data selama 30 detik (timeout). Periksa koneksi/hosting.'), url, true);
      }
    }, 3000);
  }
  function gotoSpread(s) {
    if (busy || !pdf) return;
    cur = Math.min(Math.max(0, s), spreads.length - 1); token++;
    showSpread(cur);
  }

  function showError(err, url, canRetry) {
    var e = el();
    e.loading.style.display = 'flex';
    var spin = e.loading.querySelector('.kjp-spinner'); if (spin) spin.style.display = 'none';
    e.loadText.textContent = 'Gagal memuat dokumen.';
    var sm = document.createElement('small'); sm.style.opacity = '.7';
    sm.textContent = String(err && err.message || err);
    e.loadText.appendChild(document.createElement('br')); e.loadText.appendChild(sm);
    var old = e.loading.querySelector('.kjp-err-a'); if (old) old.remove();
    var wrap = document.createElement('div'); wrap.className = 'kjp-err-a';
    wrap.style.cssText = 'display:flex;gap:8px;margin-top:10px;flex-wrap:wrap;justify-content:center';
    if (canRetry) {
      var rb = document.createElement('button'); rb.className = 'kjp-btn'; rb.type = 'button'; rb.textContent = 'Coba lagi';
      rb.addEventListener('click', function () { open(url, e.title.textContent, { dl: e.dl.href }); });
      wrap.appendChild(rb);
    }
    var a = document.createElement('a'); a.className = 'kjp-btn kjp-btn-ghost';
    a.href = url; a.target = '_blank'; a.rel = 'noopener'; a.textContent = 'Buka di tab baru';
    wrap.appendChild(a);
    e.loading.appendChild(wrap);
  }

  async function open(url, title, opts) {
    if (!url) return;
    if (isOpen) close();
    isOpen = true; token++;
    curUrl = url;
    var e = el();
    e.modal.hidden = false; document.body.classList.add('kjp-lock');
    e.title.textContent = title || 'Dokumen';
    e.dl.href = (opts && opts.dl) || url;
    e.book.innerHTML = '<div class="kjp-page kjp-left"></div><div class="kjp-page kjp-right"></div><div class="kjp-spine"></div>';
    cache.clear(); zoom = 1; cur = 0; busy = false;
    var spin = e.loading.querySelector('.kjp-spinner'); if (spin) spin.style.display = '';
    setLoading(true, 'Memuat mesin baca…');
    try {
      await loadPdfJs();
      setLoading(true, 'Mengunduh dokumen…');
      curTask = window.pdfjsLib.getDocument({
        url: url, cMapUrl: CFG.cmap, cMapPacked: true,
        isEvalSupported: false,        // lebih aman
        disableAutoFetch: true,        // hanya ambil chunk yang perlu → sedikit request paralel
        rangeChunkSize: 262144         // 256KB per request
      });
      armWatchdog(url);
      curTask.onProgress = function (p) {
        lastTick = Date.now();
        if (p && p.total) setLoading(true, 'Mengunduh dokumen… ' + Math.round(p.loaded / p.total * 100) + '%');
        else if (p && p.loaded) setLoading(true, 'Mengunduh dokumen… ' + fmtMB(p.loaded));
      };
      pdf = await curTask.promise;
      disarmWatchdog(); curTask = null;
      N = pdf.numPages;
      var p1 = await pdf.getPage(1);
      vp1 = p1.getViewport({ scale: 1 });
      aspect = vp1.width / vp1.height;
      computeSize();
      spreads = buildSpreads(N);
      cur = Math.min(Math.max(0, loadPage()), spreads.length - 1); // [BARU] pulihkan halaman terakhir
      setLoading(true, 'Merender halaman…');
      await showSpread(cur);
      setLoading(false);
    } catch (err) {
      disarmWatchdog(); curTask = null;
      showError(err, url, true);
    }
  }

  function close() {
    var e = el();
    token++; isOpen = false; busy = false;
    savePage(); disarmWatchdog();
    if (curTask) { try { curTask.destroy(); } catch (err) {} curTask = null; }
    e.modal.hidden = true;
    document.body.classList.remove('kjp-lock');
    if (document.fullscreenElement) document.exitFullscreen().catch(function () {});
    var old = e.loading.querySelector('.kjp-err-a'); if (old) old.remove();
    var spin = e.loading.querySelector('.kjp-spinner'); if (spin) spin.style.display = '';
    if (pdf) { try { pdf.destroy(); } catch (err) {} pdf = null; }
    cache.clear();
    e.book.innerHTML = '';
  }

  function bind() {
    var e = el();
    e.next.addEventListener('click', next);
    e.prev.addEventListener('click', prev);
    $('kjpFlipClose').addEventListener('click', close);
    $('kjpFlipZoomIn').addEventListener('click', function () { setZoom(0.25); });
    $('kjpFlipZoomOut').addEventListener('click', function () { setZoom(-0.25); });
    $('kjpFlipFull').addEventListener('click', function () {
      if (document.fullscreenElement) document.exitFullscreen();
      else e.modal.requestFullscreen && e.modal.requestFullscreen();
    });
    e.range.addEventListener('input', function () {
      if (busy) return;
      cur = parseInt(this.value, 10) || 0; token++;
      showSpread(cur);
    });
    document.addEventListener('keydown', function (ev) {
      if (!isOpen) return;
      if (ev.key === 'ArrowRight') { ev.preventDefault(); next(); }
      else if (ev.key === 'ArrowLeft') { ev.preventDefault(); prev(); }
      else if (ev.key === 'Escape') close();
      else if (ev.key === '+' || ev.key === '=') setZoom(0.25);
      else if (ev.key === '-') setZoom(-0.25);
      else if (ev.key === 'PageDown') { ev.preventDefault(); next(); }   // [BARU]
      else if (ev.key === 'PageUp') { ev.preventDefault(); prev(); }     // [BARU]
      else if (ev.key === 'Home') { ev.preventDefault(); gotoSpread(0); } // [BARU]
      else if (ev.key === 'End') { ev.preventDefault(); gotoSpread(spreads.length - 1); } // [BARU]
    });
    var tx = null;
    e.stage.addEventListener('touchstart', function (ev) { tx = ev.touches[0].clientX; }, { passive: true });
    e.stage.addEventListener('touchend', function (ev) {
      if (tx === null || zoom > 1) return;
      var dx = ev.changedTouches[0].clientX - tx; tx = null;
      if (dx < -55) next(); else if (dx > 55) prev();
    }, { passive: true });
    var rtm;
    window.addEventListener('resize', function () {
      if (!isOpen || !pdf) return;
      clearTimeout(rtm);
      rtm = setTimeout(function () {
        token++; cache.clear(); computeSize();
        spreads = buildSpreads(N);
        cur = Math.min(cur, spreads.length - 1);
        showSpread(cur);
      }, 220);
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bind);
  else bind();

  return { open: open, close: close, next: next, prev: prev };
})();