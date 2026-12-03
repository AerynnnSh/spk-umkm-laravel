{{-- Modal info generik (tanpa library baru): dipakai Dashboard (kartu KPI,
     baris Komposisi) dan Perhitungan (sel heatmap). Isi diisi JS dari
     data-info (JSON) elemen yang diklik, atau dari window.SpkInfo.open().
     Tutup: tombol Tutup, klik overlay, atau Escape. Gaya mengikuti
     modal konfirmasi + role-info yang sudah ada (.modal-overlay/.modal). --}}
<style>
    .kpi-card.clickable { cursor: pointer; }
    .kpi-card.clickable:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
    .chart-track[role="button"] { cursor: pointer; }
    .chart-track[role="button"]:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
    td.hm-cell[role="button"] { cursor: pointer; }
    td.hm-cell[role="button"]:focus-visible { box-shadow: inset 0 0 0 2px #fff, inset 0 0 0 4px var(--accent-deep); outline: none; }
</style>
<div class="modal-overlay" id="infoModal" hidden aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="infoModalTitle">
    <div class="modal">
        <h3 id="infoModalTitle">Rincian</h3>
        <div id="infoModalBody"></div>
        <div class="btnrow">
            <button type="button" class="btn btn-primary" id="infoModalClose">Tutup</button>
        </div>
    </div>
</div>
<script>
(function () {
  'use strict';
  var infoModal = document.getElementById('infoModal');
  var infoTitle = document.getElementById('infoModalTitle');
  var infoBody = document.getElementById('infoModalBody');
  var infoCloseBtn = document.getElementById('infoModalClose');
  function escHtml(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function rowsHtml(rows) {
    return (rows || []).map(function (r) {
      return '<div class="rp-row"><span class="k">' + escHtml(r[0]) + '</span><span class="v">' + escHtml(r[1]) + '</span></div>';
    }).join('');
  }
  function openInfo(title, sub, rows) {
    if (!infoModal) return;
    if (infoTitle) infoTitle.textContent = title || 'Rincian';
    if (infoBody) infoBody.innerHTML = (sub ? '<p class="msub">' + escHtml(sub) + '</p>' : '') + rowsHtml(rows);
    infoModal.hidden = false;
    infoModal.classList.add('open');
    infoModal.setAttribute('aria-hidden', 'false');
    if (infoCloseBtn) infoCloseBtn.focus();
  }
  function closeInfo() {
    if (!infoModal) return;
    infoModal.hidden = true;
    infoModal.classList.remove('open');
    infoModal.setAttribute('aria-hidden', 'true');
  }
  window.SpkInfo = { open: openInfo, close: closeInfo };
  function bukaInfoDariData(el) {
    if (!el) return;
    var raw = el.getAttribute('data-info');
    if (!raw) return;
    var d = null;
    try { d = JSON.parse(raw); } catch (e) { return; }
    if (d) openInfo(d.judul, d.sub, d.baris);
  }
  document.querySelectorAll('[data-info]').forEach(function (el) {
    el.addEventListener('click', function () { bukaInfoDariData(el); });
    el.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); bukaInfoDariData(el); }
    });
  });
  if (infoCloseBtn) infoCloseBtn.addEventListener('click', closeInfo);
  if (infoModal) infoModal.addEventListener('click', function (ev) { if (ev.target === infoModal) closeInfo(); });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') closeInfo(); });
})();
</script>
