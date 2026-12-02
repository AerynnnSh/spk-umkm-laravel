/* SPK Prioritas UMKM Binaan - interaksi polos, tanpa framework */
(function () {
  'use strict';
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Tab pill geser (Space: posisiPill — width/height + translate,
     pill muncul setelah dihitung sekali via .ready) */
  var tabs = document.querySelector('.tabs');
  var pill = document.querySelector('.tab-pill');
  var activeTab = document.querySelector('.tab.active');
  function movePill() {
    if (!tabs || !pill || !activeTab) return;
    pill.style.width = activeTab.offsetWidth + 'px';
    pill.style.height = activeTab.offsetHeight + 'px';
    pill.style.transform = 'translate(' + activeTab.offsetLeft + 'px, ' + activeTab.offsetTop + 'px)';
    requestAnimationFrame(function () { pill.classList.add('ready'); });
  }
  if (tabs && pill) {
    movePill();
    window.addEventListener('resize', movePill);
    window.addEventListener('load', movePill);
  }

  /* Count-up KPI (format Indonesia: koma sebagai separator desimal) */
  function fmtAngka(n, d) { return n.toFixed(d).replace('.', ','); }
  function countUp(el) {
    var target = parseFloat(el.getAttribute('data-count'));
    var decimals = parseInt(el.getAttribute('data-decimals') || '0', 10);
    if (isNaN(target)) return;
    if (reduceMotion) { el.textContent = fmtAngka(target, decimals); return; }
    var dur = 900, start = null;
    function tick(ts) {
      if (!start) start = ts;
      var p = Math.min((ts - start) / dur, 1);
      var eased = 1 - Math.pow(1 - p, 3);
      el.textContent = fmtAngka(target * eased, decimals);
      if (p < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  }
  var counters = document.querySelectorAll('[data-count]');
  if ('IntersectionObserver' in window && !reduceMotion) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) { countUp(e.target); io.unobserve(e.target); }
      });
    }, { threshold: 0.4 });
    counters.forEach(function (el) { io.observe(el); });
  } else {
    counters.forEach(countUp);
  }

  /* Modal konfirmasi generik */
  var overlay = document.getElementById('confirm-modal');
  var modalTitle = document.getElementById('confirm-title');
  var modalMessage = document.getElementById('confirm-message');
  var modalYes = document.getElementById('confirm-yes');
  var pendingForm = null;
  var pendingLink = null;
  function openModal(title, message, confirmLabel, opts) {
    if (!overlay) return;
    opts = opts || {};
    modalTitle.textContent = title || 'Konfirmasi';
    modalMessage.textContent = message || 'Lanjutkan tindakan ini?';
    if (modalYes) {
      modalYes.textContent = confirmLabel || 'Ya, lanjutkan';
      modalYes.className = opts.danger ? 'btn btn-danger' : 'btn btn-primary';
    }
    var listWrap = document.getElementById('confirm-list-wrap');
    if (listWrap) listWrap.innerHTML = opts.listHtml || '';
    var warnEl = document.getElementById('confirm-warn');
    if (warnEl) {
      if (opts.warn) { warnEl.innerHTML = opts.warn; warnEl.hidden = false; }
      else { warnEl.innerHTML = ''; warnEl.hidden = true; }
    }
    overlay.hidden = false;
    overlay.classList.add('open');
    overlay.setAttribute('aria-hidden', 'false');
    if (modalYes) modalYes.focus();
  }
  function closeModal() {
    if (!overlay) return;
    overlay.hidden = true;
    overlay.classList.remove('open');
    overlay.setAttribute('aria-hidden', 'true');
    pendingForm = null; pendingLink = null;
  }
  /* Diekspos agar halaman lain bisa membuka modal konfirmasi secara
     programatik (mis. tombol Terapkan bobot setelah validasi JS). */
  window.SpkConfirm = { open: openModal, close: closeModal };
  /* Aksi JS yang menunggu konfirmasi modal (mis. Reset sama rata /
     Seimbangkan bobot): didaftarkan halaman terkait di window.SpkActions. */
  window.SpkActions = window.SpkActions || {};
  /* Daftar perubahan bobot lama -> baru untuk modal konfirmasi
     (Space: diffList/oldNew). Dibangun dari input bobot saat ini. */
  function daftarPerubahanBobot(form) {
    var items = [];
    Array.prototype.slice.call(form.querySelectorAll('[data-bobot-input]')).forEach(function (inp) {
      var lama = inp.getAttribute('data-bobot-old') || '';
      var v = parseBobot(inp.value);
      var baru = v === null ? '' : fmtBobot(v);
      var label = inp.getAttribute('data-bobot-label') || inp.getAttribute('data-bobot-input');
      if (lama !== '' && baru !== '' && lama !== baru) {
        items.push('<strong>' + label + ':</strong> <span class="old">' + lama + '</span><span class="arr">&rarr;</span><span class="new">' + baru + '</span>');
      }
    });
    if (!items.length) items.push('Tidak ada perbedaan dari bobot yang sedang aktif.');
    return '<ul class="confirm-list">' + items.map(function (t) { return '<li>' + t + '</li>'; }).join('') + '</ul>';
  }
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (ev) {
      ev.preventDefault();
      var form = el.closest('form');
      /* Reset sama rata / Seimbangkan: terapkan draf dulu, lalu buka
         modal konfirmasi (judul dari tombol) — seperti Space. */
      var action = el.getAttribute('data-bobot-action');
      if (action && window.SpkActions[action]) window.SpkActions[action]();
      var isBobot = form && form.id === 'bobotForm';
      /* Terapkan bobot: validasi total dulu; bila gagal, modal tidak
         dibuka dan pesan error tampil di kartu bobot. */
      if (isBobot && !validasiBobot(form)) return;
      pendingForm = form;
      pendingLink = form ? null : (el.tagName === 'A' ? el : null);
      openModal(el.getAttribute('data-confirm-title') || 'Konfirmasi',
        el.getAttribute('data-confirm'), el.getAttribute('data-confirm-label') || 'Ya, lanjutkan',
        {
          danger: el.hasAttribute('data-confirm-danger'),
          warn: el.getAttribute('data-confirm-warn') || null,
          listHtml: isBobot ? daftarPerubahanBobot(form) : null,
        });
    });
  });
  if (modalYes) modalYes.addEventListener('click', function () {
    if (pendingForm) { pendingForm.submit(); }
    else if (pendingLink) { window.location.href = pendingLink.href; }
    closeModal();
  });
  var cancelBtn = document.getElementById('confirm-cancel');
  if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
  if (overlay) overlay.addEventListener('click', function (ev) { if (ev.target === overlay) closeModal(); });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') closeModal(); });

  /* Matriks: kartu "Bobot kriteria (W)" — input angka koma desimal
     + slider sinkron dua arah, total bar live, Reset sama rata,
     Seimbangkan ke total 1,00. */
  var bobotForm = document.getElementById('bobotForm');
  function parseBobot(s) {
    var v = parseFloat(String(s).replace(',', '.').trim());
    return isNaN(v) ? null : v;
  }
  function fmtBobot(v) { return v.toFixed(4).replace('.', ','); }
  function validasiBobot(form) {
    var errorEl = document.getElementById('bobotError');
    var totalEl = document.getElementById('bobotTotal');
    var totalBar = document.getElementById('totalBar');
    var totalMsg = document.getElementById('totalMsg');
    var total = 0, valid = true;
    Array.prototype.slice.call(form.querySelectorAll('[data-bobot-input]')).forEach(function (inp) {
      var v = parseBobot(inp.value);
      if (v === null || v < 0 || v > 1) { valid = false; return; }
      total += v;
    });
    /* Total tampil 2 desimal (Space: fmt(total, 2)); toleransi 0,001
       (mandat ronde ini, bukan 0,005 Space). */
    var ok = valid && Math.abs(total - 1) <= 0.001;
    if (totalEl) totalEl.textContent = total.toFixed(2).replace('.', ',');
    if (totalBar) totalBar.className = 'totalbar ' + (ok ? 'ok' : 'bad');
    if (totalMsg) {
      totalMsg.textContent = ok
        ? 'Total draf sesuai, 1,00. Tekan Terapkan bobot lalu konfirmasi untuk memakai bobot ini pada ranking.'
        : 'Total draf belum 1,00, perubahan belum disimpan dan ranking masih memakai bobot lama. Perbaiki angkanya atau tekan Seimbangkan ke total 1,00.';
    }
    if (!valid) {
      if (errorEl) { errorEl.textContent = 'Ada nilai bobot yang tidak valid (harus angka 0 sampai 1). Perbaiki nilainya, perubahan tidak disimpan.'; errorEl.hidden = false; }
      return false;
    }
    if (!ok) {
      if (errorEl) { errorEl.textContent = 'Total bobot harus sama dengan 1,00 (total sekarang ' + fmtBobot(total) + ', selisih ' + fmtBobot(Math.abs(total - 1)) + '). Ubah nilai bobot atau tekan tombol Seimbangkan ke total 1,00, lalu coba lagi. Perubahan tidak disimpan.'; errorEl.hidden = false; }
      return false;
    }
    if (errorEl) errorEl.hidden = true;
    return true;
  }
  if (bobotForm) {
    var bobotInputs = Array.prototype.slice.call(bobotForm.querySelectorAll('[data-bobot-input]'));
    function sliderUntuk(inp) {
      return bobotForm.querySelector('[data-bobot-slider="' + inp.getAttribute('data-bobot-input') + '"]');
    }
    function hitungTotal() { validasiBobot(bobotForm); }
    bobotInputs.forEach(function (inp) {
      var slider = sliderUntuk(inp);
      inp.addEventListener('input', function () {
        if (slider) {
          var v = parseBobot(inp.value);
          if (v !== null) slider.value = Math.max(0, Math.min(1, v));
        }
        hitungTotal();
      });
      if (slider) {
        slider.addEventListener('input', function () {
          inp.value = fmtBobot(parseFloat(slider.value));
          hitungTotal();
        });
      }
    });
    /* Aksi yang dijalankan SETELAH modal konfirmasi (data-bobot-action). */
    window.SpkActions['bobot-rata'] = function () {
      var rata = 1 / bobotInputs.length;
      bobotInputs.forEach(function (inp) {
        inp.value = fmtBobot(rata);
        var slider = sliderUntuk(inp);
        if (slider) slider.value = rata;
      });
      hitungTotal();
    };
    window.SpkActions['bobot-seimbang'] = function () {
      var total = 0, valid = true;
      bobotInputs.forEach(function (inp) {
        var v = parseBobot(inp.value);
        if (v === null || v < 0 || v > 1) { valid = false; return; }
        total += v;
      });
      if (!valid || total <= 0) return;
      /* Skala ke total 1,00 (4 desimal), lalu sisa pembulatan
         ditambahkan ke bobot TERBESAR — ikut Space. */
      var baru = bobotInputs.map(function (inp) {
        return Math.round((parseBobot(inp.value) || 0) / total * 10000) / 10000;
      });
      var sisa = Math.round((1 - baru.reduce(function (s, v) { return s + v; }, 0)) * 10000) / 10000;
      if (sisa) {
        var im = 0;
        baru.forEach(function (v, i) { if (v > baru[im]) im = i; });
        baru[im] = Math.round((baru[im] + sisa) * 10000) / 10000;
      }
      bobotInputs.forEach(function (inp, i) {
        inp.value = fmtBobot(baru[i]);
        var slider = sliderUntuk(inp);
        if (slider) slider.value = baru[i];
      });
      hitungTotal();
    };
    hitungTotal();
  }

  /* Pencarian/filter: auto-submit saat mengetik (debounce 400ms) atau
     mengganti select — tombol "Cari" tidak dipakai lagi. */
  document.querySelectorAll('form[data-autosubmit]').forEach(function (form) {
    var timer = null;
    form.querySelectorAll('input[name="search"]').forEach(function (inp) {
      inp.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () { form.submit(); }, 400);
      });
    });
    form.querySelectorAll('select').forEach(function (sel) {
      sel.addEventListener('change', function () { form.submit(); });
    });
  });

  /* Baris tabel yang bisa diklik (data-href): navigasi ke detail,
     kecuali klik berasal dari link/tombol/input di dalam baris. */
  document.querySelectorAll('tr[data-href]').forEach(function (tr) {
    tr.addEventListener('click', function (ev) {
      if (ev.target.closest('a, button, input, select, textarea, label')) return;
      window.location.href = tr.getAttribute('data-href');
    });
  });

  /* Donut gauge: sapuan saat load (Space: transition stroke-dasharray
     .8s; arc dirender dari 0 lalu diset ke target via rAF). */
  document.querySelectorAll('.donut-arc[data-dash]').forEach(function (arc) {
    var target = arc.getAttribute('data-dash');
    requestAnimationFrame(function () {
      requestAnimationFrame(function () { arc.setAttribute('stroke-dasharray', target); });
    });
  });

  /* Row-pop tabel ranking (Space): popover rincian saat hover baris
     #rankBody — hanya perangkat dengan hover + pointer halus.
     Data dari window.RANK_POP (dibangun Blade dari data ranking). */
  var rankBody = document.getElementById('rankBody');
  var rowPop = document.getElementById('rowPop');
  if (rankBody && rowPop && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    var popKode = null;
    function sembunyikanPop() { popKode = null; rowPop.classList.remove('show'); rowPop.hidden = true; }
    rankBody.addEventListener('mouseover', function (ev) {
      var tr = ev.target.closest('tr[data-kode]');
      if (!tr) return;
      var kode = tr.getAttribute('data-kode');
      /* RANK_POP dibaca di sini (bukan saat load): script inline yang
         mendefinisikannya dimuat SETELAH app.js di layout. */
      var d = (window.RANK_POP || {})[kode];
      if (!d) return;
      if (popKode === kode) return;
      popKode = kode;
      rowPop.innerHTML = '<h4>' + d.kode + ' ' + d.nama + '</h4>'
        + '<p class="rp-sub">Peringkat ' + d.peringkat + ' · skor akhir ' + d.skor + ' · nilai R per kriteria:</p>'
        + d.rows.map(function (r) {
            return '<div class="rp-row"><span class="k">' + r.k + '</span><span class="v">' + r.v + '</span></div>';
          }).join('');
      rowPop.hidden = false;
      var rect = tr.getBoundingClientRect();
      var vw = window.innerWidth, vh = window.innerHeight;
      var left = Math.max(8, Math.min(rect.left, vw - 248 - 12));
      rowPop.style.left = left + 'px';
      var top = rect.bottom + 6;
      var popH = rowPop.offsetHeight;
      if (top + popH > vh - 8) top = Math.max(8, rect.top - popH - 6);
      rowPop.style.top = Math.max(8, top) + 'px';
      requestAnimationFrame(function () { rowPop.classList.add('show'); });
    });
    rankBody.addEventListener('mouseleave', sembunyikanPop);
    window.addEventListener('scroll', sembunyikanPop, { passive: true });
  }

  /* Modal "?" hak akses peran (topbar) */
  var roleHelpBtn = document.getElementById('roleHelpBtn');
  var roleInfoModal = document.getElementById('roleInfoModal');
  var roleInfoClose = document.getElementById('roleInfoClose');
  function closeRoleInfo() { if (roleInfoModal) roleInfoModal.hidden = true; }
  if (roleHelpBtn && roleInfoModal) {
    roleHelpBtn.addEventListener('click', function () {
      roleInfoModal.hidden = false;
      if (roleInfoClose) roleInfoClose.focus();
    });
    roleInfoModal.addEventListener('click', function (ev) { if (ev.target === roleInfoModal) closeRoleInfo(); });
  }
  if (roleInfoClose) roleInfoClose.addEventListener('click', closeRoleInfo);
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') closeRoleInfo(); });

  /* Password peek */
  document.querySelectorAll('[data-peek]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-peek'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Sembunyikan' : 'Lihat';
      btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi');
      input.focus();
    });
  });

  /* Loading-to-success tombol login */
  var loginForm = document.getElementById('login-form');
  if (loginForm) {
    loginForm.addEventListener('submit', function () {
      var btn = loginForm.querySelector('[type="submit"]');
      if (!btn || btn.disabled) return;
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner" aria-hidden="true"></span> Memeriksa...';
      if (!reduceMotion) {
        setTimeout(function () {
          if (btn.disabled) btn.innerHTML = '<span class="check-mark" aria-hidden="true">&#10003;</span> Berhasil';
        }, 700);
      }
    });
  }

  /* Isi otomatis akun demo di login (tombol "Isi" di .demo-box) */
  document.querySelectorAll('[data-fill-login]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var email = document.getElementById('email');
      var pass = document.getElementById('password');
      if (email) email.value = btn.getAttribute('data-email') || '';
      if (pass) pass.value = btn.getAttribute('data-password') || '';
      if (pass) pass.focus();
    });
  });

  /* Spotlight rank 1: klik untuk rincian kontribusi (Space: toggle
     class .open pada .spotlight; grid-template-rows 0fr -> 1fr.
     Label tombol tetap "Rincian skor per kriteria".) */
  var spotBtn = document.getElementById('spotlight-toggle');
  var spotlight = document.querySelector('.spotlight');
  if (spotBtn && spotlight) {
    spotBtn.addEventListener('click', function () {
      var open = spotlight.classList.toggle('open');
      spotBtn.setAttribute('aria-expanded', String(open));
    });
  }

  /* AHP: nilai kebalikan otomatis pada segitiga atas */
  document.querySelectorAll('[data-ahp-input]').forEach(function (input) {
    input.addEventListener('change', function () {
      var a = input.getAttribute('data-row'), b = input.getAttribute('data-col');
      var mirror = document.querySelector('[data-ahp-mirror="' + b + '-' + a + '"]');
      var v = parseFloat(input.value);
      if (mirror && v > 0) {
        var rec = 1 / v;
        // Samakan dengan kanonikalisasi server: 1/0,3333 = 3,0003 -> 3,0000.
        if (Math.abs(rec - Math.round(rec)) < 0.001) rec = Math.round(rec);
        mirror.textContent = rec.toFixed(4).replace('.', ',');
      }
    });
  });

  /* Alternatif: jenis LAINNYA dan marketplace Lainnya */
  var jenisSelect = document.getElementById('jenis_usaha');
  var jenisLain = document.getElementById('jenis_usaha_lainnya_wrap');
  function toggleJenisLain() {
    if (!jenisSelect || !jenisLain) return;
    var show = jenisSelect.value === 'LAINNYA';
    jenisLain.hidden = !show;
    var inp = document.getElementById('jenis_usaha_lainnya');
    if (inp) inp.required = show;
  }
  if (jenisSelect) { jenisSelect.addEventListener('change', toggleJenisLain); toggleJenisLain(); }
  var mpLain = document.getElementById('marketplace_lainnya_check');
  var mpLainWrap = document.getElementById('marketplace_lainnya_wrap');
  if (mpLain && mpLainWrap) {
    mpLain.addEventListener('change', function () { mpLainWrap.hidden = !mpLain.checked; });
    mpLainWrap.hidden = !mpLain.checked;
  }

  /* Toast hilang otomatis */
  var toast = document.querySelector('.toast');
  if (toast) setTimeout(function () { toast.remove(); }, 5000);
})();

/* Sidebar mobile: buka/tutup lewat tombol menu, backdrop, dan Escape. */
(function () {
  'use strict';
  var openBtn = document.getElementById('sidebarOpen');
  var closeBtn = document.getElementById('sidebarClose');
  var backdrop = document.getElementById('sidebarBackdrop');
  if (!openBtn) return;
  function setOpen(open) {
    document.body.classList.toggle('sb-open', open);
    if (backdrop) backdrop.hidden = !open;
    openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  openBtn.addEventListener('click', function () { setOpen(true); });
  if (closeBtn) closeBtn.addEventListener('click', function () { setOpen(false); });
  if (backdrop) backdrop.addEventListener('click', function () { setOpen(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
  window.addEventListener('resize', function () { if (window.innerWidth > 1100) setOpen(false); });
})();
