/* Laporan Pupuk — perilaku UI kecil, tanpa dependensi selain Tabler (Bootstrap bundle). */
(function () {
  'use strict';

  /** Ubah "1.250,5" / "1250.5" → angka float, hanya untuk perbandingan info di klien. */
  function parseJumlah(str) {
    if (str == null) return NaN;
    var s = String(str).trim().replace(/\s/g, '');
    if (s === '') return NaN;
    if (s.indexOf(',') > -1) { s = s.replace(/\./g, '').replace(',', '.'); }
    else if ((s.match(/\./g) || []).length > 1) { s = s.replace(/\./g, ''); }
    return /^-?\d+(\.\d+)?$/.test(s) ? parseFloat(s) : NaN;
  }

  // ---------- Message dialog box otomatis (berhasil, gagal, peringatan, validasi, login terkunci) ----------
  function getModalApi() {
    if (window.bootstrap && window.bootstrap.Modal) return window.bootstrap.Modal;
    if (window.tabler && window.tabler.Modal) return window.tabler.Modal;
    if (window.tabler && window.tabler.bootstrap && window.tabler.bootstrap.Modal) return window.tabler.bootstrap.Modal;
    return null;
  }

  function initAutoModals() {
    var ModalApi = getModalApi();
    if (!ModalApi) return;
    var queue = Array.prototype.slice.call(document.querySelectorAll('.modal[data-auto-modal="true"]'));
    if (!queue.length) return;
    function showNext() {
      var el = queue.shift();
      if (!el) return;
      if (queue.length) {
        el.addEventListener('hidden.bs.modal', showNext, { once: true });
      }
      ModalApi.getOrCreateInstance(el).show();
    }
    showNext();
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAutoModals);
  } else {
    initAutoModals();
  }

  // Tutup dialog validasi lalu fokuskan ke kolom yang bermasalah
  document.querySelectorAll('[data-focus-field]').forEach(function (link) {
    link.addEventListener('click', function (ev) {
      ev.preventDefault();
      var targetId = link.getAttribute('data-focus-field');
      var modalEl = link.closest('.modal');
      var ModalApi = getModalApi();
      var focusTarget = function () {
        var el = targetId ? document.getElementById(targetId) : null;
        if (el) { el.focus(); el.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
      };
      if (modalEl && ModalApi) {
        modalEl.addEventListener('hidden.bs.modal', focusTarget, { once: true });
        ModalApi.getOrCreateInstance(modalEl).hide();
      } else {
        focusTarget();
      }
    });
  });

  // ---------- Modal dialog konfirmasi (hapus, reset, status pengguna, logout) ----------
  document.addEventListener('show.bs.modal', function (ev) {
    var modal = ev.target;
    if (!modal || modal.id !== 'modal-confirm-delete') return;
    var trigger = ev.relatedTarget;
    if (!trigger) return;
    var variant = trigger.getAttribute('data-variant') || 'danger';
    var iconName = trigger.getAttribute('data-icon') || 'ti-alert-triangle';
    var btnVariant = variant === 'danger' ? 'btn-danger' : (variant === 'warning' ? 'btn-warning' : (variant === 'success' ? 'btn-success' : 'btn-primary'));

    var form = modal.querySelector('form');
    if (form) form.setAttribute('action', trigger.getAttribute('data-action') || '#');
    var msg = modal.querySelector('[data-confirm-message]');
    if (msg) msg.textContent = trigger.getAttribute('data-message') || 'Data ini akan dihapus permanen.';
    var title = modal.querySelector('[data-confirm-title]');
    if (title) title.textContent = trigger.getAttribute('data-title') || 'Hapus data?';
    var btn = modal.querySelector('[data-confirm-button]');
    if (btn) {
      btn.textContent = trigger.getAttribute('data-button') || 'Ya, hapus';
      btn.className = 'btn ' + btnVariant + ' w-100';
    }
    var status = modal.querySelector('[data-confirm-status]');
    if (status) status.className = 'modal-status bg-' + variant;
    var iconWrap = modal.querySelector('[data-confirm-icon-wrap]');
    if (iconWrap) iconWrap.className = 'lp-dialog-icon bg-' + variant + '-lt mx-auto mb-3';
    var iconEl = modal.querySelector('[data-confirm-icon]');
    if (iconEl) iconEl.className = 'ti ' + iconName;
  });

  // ---------- Form stok masuk & pengeluaran: kompartemen & kategori dinamis + sisa stok live ----------
  var jenisMaster = document.querySelector('select[data-jenis-master], select[data-stok-api]');
  var kompSelect = document.getElementById('kompartemen_id');
  var katSelect = document.getElementById('kategori_pengeluaran');

  function syncKompartemenOptions(jenisId, liveList) {
    if (!kompSelect) return;
    var rawMap = kompSelect.getAttribute('data-kompartemen-map');
    if (!rawMap) return;
    var map = {};
    try { map = JSON.parse(rawMap) || {}; } catch (e) { map = {}; }
    var list = liveList || (jenisId ? (map[String(jenisId)] || []) : []);
    var currentVal = kompSelect.value || kompSelect.getAttribute('data-selected-kompartemen') || '';
    kompSelect.innerHTML = '';
    var emptyOpt = document.createElement('option');
    emptyOpt.value = '';
    emptyOpt.textContent = '— Pilih kompartemen —';
    kompSelect.appendChild(emptyOpt);
    list.forEach(function (k) {
      var opt = document.createElement('option');
      opt.value = String(k.id);
      var label = k.grup_nama ? (k.grup_nama + ' — ' + k.nama) : k.nama;
      if (k.sisa_fmt !== undefined) {
        label = k.nama + ' (Sisa: ' + k.sisa_fmt + ')';
        opt.setAttribute('data-sisa', k.sisa != null ? String(k.sisa) : '0');
        opt.setAttribute('data-sisa-fmt', k.sisa_fmt || '0,00');
      }
      opt.textContent = label;
      if (String(k.id) === String(currentVal)) opt.selected = true;
      kompSelect.appendChild(opt);
    });
    if (kompSelect.options.length === 2 && !kompSelect.value) {
      kompSelect.selectedIndex = 1;
    }
    kompSelect.setAttribute('data-selected-kompartemen', '');
  }

  function syncKategoriOptions(jenisId) {
    if (!katSelect) return;
    var rawMap = katSelect.getAttribute('data-kategori-map');
    if (!rawMap) return;
    var map = {};
    try { map = JSON.parse(rawMap) || {}; } catch (e) { map = {}; }
    var list = jenisId ? (map[String(jenisId)] || []) : [];
    if (!list.length) return;
    var currentVal = katSelect.value || katSelect.getAttribute('data-selected-kategori') || '';
    katSelect.innerHTML = '';
    list.forEach(function (item) {
      var opt = document.createElement('option');
      opt.value = item.value;
      opt.textContent = item.label;
      if (item.value === currentVal) opt.selected = true;
      katSelect.appendChild(opt);
    });
    katSelect.setAttribute('data-selected-kategori', '');
  }

  if (jenisMaster && !jenisMaster.hasAttribute('data-stok-api')) {
    jenisMaster.addEventListener('change', function () {
      syncKompartemenOptions(jenisMaster.value, null);
    });
  }

  var jenisSelect = document.querySelector('[data-stok-api]');
  if (jenisSelect) {
    var api = jenisSelect.getAttribute('data-stok-api');
    var box = document.getElementById('stok-live');
    var kompBox = document.getElementById('stok-live-komp');
    var kompSisaEl = kompBox ? kompBox.querySelector('[data-sisa-komp]') : null;
    var satuanEl = document.getElementById('satuan');
    var jumlahEl = document.getElementById('jumlah');
    var warnEl = document.getElementById('jumlah-warning');
    var keperluanEl = document.getElementById('keperluan');
    var lokasiEl = document.getElementById('lokasi_id');
    var currentSisa = NaN;
    var currentSatuan = '';
    var labels = { aman: 'Stok aman', menipis: 'Stok menipis', habis: 'Stok habis' };

    function render(sisaFmt, satuan, status) {
      if (!box) return;
      box.hidden = false;
      box.setAttribute('data-status', status || 'aman');
      currentSatuan = satuan || '';
      box.querySelector('[data-sisa]').textContent = sisaFmt + ' ' + currentSatuan;
      box.querySelector('[data-status-label]').textContent = labels[status] || '';
      if (satuanEl) satuanEl.value = currentSatuan;
      updateKompSisa();
    }
    function getEffectiveSisa() {
      if (kompSelect && kompSelect.value) {
        var kOpt = kompSelect.options[kompSelect.selectedIndex];
        var ks = kOpt ? parseFloat(kOpt.getAttribute('data-sisa')) : NaN;
        if (isFinite(ks)) return ks;
      }
      return currentSisa;
    }
    function updateKompSisa() {
      if (!kompBox || !kompSisaEl || !kompSelect) return;
      var kOpt = kompSelect.options[kompSelect.selectedIndex];
      if (kOpt && kOpt.value && kOpt.getAttribute('data-sisa-fmt') !== null) {
        kompBox.hidden = false;
        kompSisaEl.textContent = kOpt.getAttribute('data-sisa-fmt') + ' ' + currentSatuan;
      } else {
        kompBox.hidden = true;
      }
      checkJumlah();
    }
    function checkJumlah() {
      if (!jumlahEl || !warnEl) return;
      var j = parseJumlah(jumlahEl.value);
      var limit = getEffectiveSisa();
      warnEl.hidden = !(isFinite(j) && isFinite(limit) && j > limit);
    }
    function syncDefaultKeperluan() {
      if (!keperluanEl || keperluanEl.value.trim() !== '') return;
      if (!katSelect || !katSelect.value) return;
      var kText = katSelect.options[katSelect.selectedIndex] ? katSelect.options[katSelect.selectedIndex].textContent : '';
      var lText = lokasiEl && lokasiEl.value && lokasiEl.options[lokasiEl.selectedIndex] ? lokasiEl.options[lokasiEl.selectedIndex].textContent.replace(/^\[[^\]]+\]\s*/, '') : '';
      if (kText) {
        keperluanEl.placeholder = lText ? (kText + ' — ' + lText) : kText;
      }
    }
    function update() {
      var opt = jenisSelect.options[jenisSelect.selectedIndex];
      if (!opt || !opt.value) {
        if (box) box.hidden = true;
        if (kompBox) kompBox.hidden = true;
        if (satuanEl) satuanEl.value = '';
        currentSisa = NaN;
        syncKompartemenOptions('', null);
        checkJumlah();
        return;
      }
      syncKompartemenOptions(opt.value, null);
      syncKategoriOptions(opt.value);
      currentSisa = parseFloat(opt.getAttribute('data-sisa'));
      render(opt.getAttribute('data-sisa-fmt') || '-', opt.getAttribute('data-satuan'), opt.getAttribute('data-status'));
      checkJumlah();
      syncDefaultKeperluan();
      if (box) box.setAttribute('aria-busy', 'true');
      fetch(api + encodeURIComponent(opt.value), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
        .then(function (d) {
          if (String(d.jenis_pupuk_id) !== String(jenisSelect.value)) return;
          currentSisa = parseFloat(d.sisa);
          if (Array.isArray(d.kompartemen)) {
            syncKompartemenOptions(opt.value, d.kompartemen);
          }
          render(d.sisa_fmt, d.satuan, d.status);
          checkJumlah();
        })
        .catch(function () { /* tetap pakai data awal dari opsi */ })
        .finally(function () { if (box) box.removeAttribute('aria-busy'); });
    }
    jenisSelect.addEventListener('change', update);
    if (kompSelect) kompSelect.addEventListener('change', updateKompSisa);
    if (katSelect) katSelect.addEventListener('change', syncDefaultKeperluan);
    if (lokasiEl) lokasiEl.addEventListener('change', syncDefaultKeperluan);
    if (jumlahEl) jumlahEl.addEventListener('input', checkJumlah);
    update();
  }

  // ---------- Loading Kapal: kalkulasi live Kumulatif & Balance ----------
  var kapalCalc = document.querySelector('[data-kapal-calc]');
  if (kapalCalc) {
    var party = parseFloat(kapalCalc.getAttribute('data-kapal-party')) || 0;
    var baseKum = parseFloat(kapalCalc.getAttribute('data-kapal-kumulatif-base')) || 0;
    var muatInput = document.getElementById('muat_ton');
    var projKumEl = kapalCalc.querySelector('[data-kapal-proj-kumulatif]');
    var projBalEl = kapalCalc.querySelector('[data-kapal-proj-balance]');
    var projWarnEl = kapalCalc.querySelector('[data-kapal-proj-warning]');
    var fmtId = function (n) {
      return n.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };
    var updateKapalProj = function () {
      var m = muatInput ? parseJumlah(muatInput.value) : 0;
      if (!isFinite(m) || m < 0) m = 0;
      var kum = baseKum + m;
      var bal = party - kum;
      if (projKumEl) projKumEl.textContent = fmtId(kum) + ' Ton';
      if (projBalEl) projBalEl.textContent = fmtId(bal) + ' Ton';
      if (projWarnEl) projWarnEl.hidden = !(bal < -0.001);
    };
    if (muatInput) {
      muatInput.addEventListener('input', updateKapalProj);
      updateKapalProj();
    }
  }

  // Batasi karakter input jumlah: angka, titik, koma
  document.querySelectorAll('input[data-decimal]').forEach(function (el) {
    el.addEventListener('input', function () {
      var v = el.value.replace(/[^\d.,]/g, '');
      if (v !== el.value) el.value = v;
    });
  });

  // ---------- Laporan: tampilkan input periode sesuai jenis ----------
  var jenisRadios = document.querySelectorAll('input[name="jenis"][data-periode]');
  if (jenisRadios.length) {
    var syncPeriode = function () {
      var checked = document.querySelector('input[name="jenis"][data-periode]:checked');
      var val = checked ? checked.value : 'harian';
      document.querySelectorAll('[data-periode-field]').forEach(function (f) {
        var on = f.getAttribute('data-periode-field') === val;
        f.hidden = !on;
        f.querySelectorAll('input,select').forEach(function (i) { i.disabled = !on; });
      });
    };
    jenisRadios.forEach(function (r) { r.addEventListener('change', syncPeriode); });
    syncPeriode();
  }

  // Excel di halaman laporan: periode → ?mulai=&selesai= (kontrak LaporanController@exportXlsx)
  document.querySelectorAll('[data-export-url]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var checked = document.querySelector('input[name="jenis"][data-periode]:checked');
      var jenis = checked ? checked.value : 'harian';
      var mulai, selesai, pad = function (n) { return String(n).padStart(2, '0'); };
      if (jenis === 'bulanan') {
        var b = (document.getElementById('p-bulan') || {}).value || '';
        var p = b.split('-'); if (p.length !== 2) return;
        var last = new Date(+p[0], +p[1], 0).getDate();
        mulai = b + '-01'; selesai = b + '-' + pad(last);
      } else if (jenis === 'tahunan') {
        var t = (document.getElementById('p-tahun') || {}).value; if (!t) return;
        mulai = t + '-01-01'; selesai = t + '-12-31';
      } else {
        mulai = selesai = (document.getElementById('p-tanggal') || {}).value; if (!mulai) return;
      }
      window.location.href = btn.getAttribute('data-export-url') + '?mulai=' + encodeURIComponent(mulai) + '&selesai=' + encodeURIComponent(selesai);
    });
  });

  // ---------- Tampilkan / sembunyikan password ----------
  document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-toggle-password'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
      var icon = btn.querySelector('.ti');
      if (icon) icon.className = 'ti ' + (show ? 'ti-eye-off' : 'ti-eye');
    });
  });

  // ---------- Pratinjau logo di pengaturan (kiri & kanan) ----------
  var bindLogoPreview = function (inputId, imgSelector, emptySelector) {
    var input = document.getElementById(inputId);
    if (!input) return;
    input.addEventListener('change', function () {
      var f = input.files && input.files[0];
      var img = document.querySelector(imgSelector);
      if (!f || !img || !/^image\/(png|jpe?g)$/.test(f.type)) return;
      img.src = URL.createObjectURL(f);
      img.hidden = false;
      var ph = document.querySelector(emptySelector);
      if (ph) ph.hidden = true;
    });
  };
  bindLogoPreview('logo', '[data-kop-logo]', '[data-kop-logo-empty]');
  bindLogoPreview('logo_kanan', '[data-kop-logo-kanan]', '[data-kop-logo-kanan-empty]');

  // Pratinjau kop ikut teks input
  document.querySelectorAll('[data-kop-bind]').forEach(function (input) {
    var target = document.querySelector('[data-kop="' + input.getAttribute('data-kop-bind') + '"]');
    if (!target) return;
    input.addEventListener('input', function () { target.textContent = input.value; });
  });

  // Cegah submit ganda
  document.querySelectorAll('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      form.querySelectorAll('button[type="submit"]').forEach(function (b) {
        setTimeout(function () { b.disabled = true; }, 0);
      });
    });
  });
})();
