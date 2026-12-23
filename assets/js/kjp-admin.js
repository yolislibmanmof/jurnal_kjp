/* Jurnal Prodi KJP — interaksi admin (delegasi, AJAX CRUD + progress upload) */
(function () {
  'use strict';
  if (window.__kjpAdminBound) return;
  window.__kjpAdminBound = true;

  function root() { return document.getElementById('kjpAdmin'); }
  function cfg() { var r = root(); return r ? r.dataset : {}; }

  function toast(msg, kind) {
    var t = document.getElementById('kaToast');
    if (!t) { var r = root(); if (!r) return; t = document.createElement('div'); t.id = 'kaToast'; t.className = 'ka-toast'; r.appendChild(t); }
    t.textContent = msg; t.className = 'ka-toast' + (kind === 'err' ? ' err' : ''); t.hidden = false;
    clearTimeout(t._tm); t._tm = setTimeout(function () { t.hidden = true; }, 3200);
  }

  /* Refresh fragment: ambil HTML → swap #kjpAdmin (tanpa re-load CSS/JS) */
  function refresh(url, msg, kind) {
    var r = root(); if (!r) return;
    r.style.opacity = '.55';
    fetch(url, { headers: { 'X-KJP-AJAX': '1', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (res) { return res.text(); })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var fresh = doc.getElementById('kjpAdmin');
        if (fresh) r.replaceWith(fresh);
        if (msg) toast(msg, kind);
      })
      .catch(function () { if (r) r.style.opacity = ''; toast('Gagal memuat ulang data.', 'err'); });
  }
  window.KJPAdmin = { refresh: refresh };

  /* Navigasi internal (tab, edit, tambah, batal) */
  document.addEventListener('click', function (ev) {
    var a = ev.target.closest && ev.target.closest('[data-kjp-nav]');
    if (!a || !root()) return;
    ev.preventDefault();
    refresh(a.getAttribute('href'));
  });

  /* Submit form via XHR (dukung progress upload) */
  document.addEventListener('submit', function (ev) {
    var form = ev.target.closest && ev.target.closest('form[data-kjp-form]');
    if (!form || !root()) return;
    ev.preventDefault();
    var confirmMsg = form.getAttribute('data-confirm');
    if (confirmMsg && !window.confirm(confirmMsg)) return;

    var btn = form.querySelector('button[type=submit]');
    var prog = form.querySelector('.ka-progress');
    var bar = form.querySelector('.ka-progress-bar');
    var pct = prog ? prog.querySelector('span') : null;
    var fd = new FormData(form);
    var xhr = new XMLHttpRequest();
    xhr.open('POST', form.getAttribute('action') || cfg().base);
    xhr.setRequestHeader('X-KJP-AJAX', '1');
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    if (btn) btn.disabled = true;
    if (prog) prog.hidden = false;
    xhr.upload.onprogress = function (e) {
      if (e.lengthComputable && bar) {
        var p = Math.round(e.loaded / e.total * 100);
        bar.style.width = p + '%'; if (pct) pct.textContent = p + '%';
      }
    };
    xhr.onload = function () {
      if (btn) btn.disabled = false;
      var data = {};
      try { data = JSON.parse(xhr.responseText); } catch (e) {}
      if (xhr.status === 200 && data.ok) {
        var c = cfg();
        refresh(c.base + '&tab=' + (data.tab || c.tab || 'items'), data.msg || 'Tersimpan.');
      } else {
        if (prog) prog.hidden = true;
        toast(data.msg || 'Gagal menyimpan (HTTP ' + xhr.status + ').', 'err');
      }
    };
    xhr.onerror = function () { if (btn) btn.disabled = false; if (prog) prog.hidden = true; toast('Koneksi gagal.', 'err'); };
    xhr.send(fd);
  });

  /* Toggle sumber link ↔ PDF */
  document.addEventListener('change', function (ev) {
    var t = ev.target;
    if (t.name === 'source') {
      var form = t.closest('form'); if (!form) return;
      var isPdf = t.value === 'pdf';
      form.querySelectorAll('.ka-row-link').forEach(function (x) { x.style.display = isPdf ? 'none' : ''; });
      form.querySelectorAll('.ka-row-pdf').forEach(function (x) { x.style.display = isPdf ? '' : 'none'; });
      return;
    }
    if (t.id === 'kaFilterProdi' || t.id === 'kaFilterType') filterRows();
  });

  /* Pencarian & filter tabel (client-side) */
  document.addEventListener('input', function (ev) {
    if (ev.target.id === 'kaSearch') filterRows();
  });
  function filterRows() {
    var q = (document.getElementById('kaSearch') || {}).value || '';
    var fp = (document.getElementById('kaFilterProdi') || {}).value || '';
    var ft = (document.getElementById('kaFilterType') || {}).value || '';
    q = q.toLowerCase();
    document.querySelectorAll('#kaTable tbody tr').forEach(function (tr) {
      var okQ = !q || (tr.dataset.title || '').indexOf(q) !== -1;
      var okP = !fp || tr.dataset.prodi === fp;
      var okT = !ft || tr.dataset.type === ft;
      tr.style.display = (okQ && okP && okT) ? '' : 'none';
    });
  }

  /* Flash awal: auto-hide */
  document.addEventListener('DOMContentLoaded', function () {
    var f = document.getElementById('kaFlash');
    if (f && !f.hidden) setTimeout(function () { f.style.display = 'none'; }, 5000);
  });
})();