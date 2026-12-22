(function () {
  'use strict';

  function parseJumlah(str) {
    if (str == null) return NaN;
    var s = String(str).trim().replace(/\s/g, '');
    if (s === '') return NaN;
    if (s.indexOf(',') > -1 && s.lastIndexOf('.') > s.lastIndexOf(',')) { s = s.replace(/,/g, ''); }
    else if (s.indexOf(',') > -1) { s = s.replace(/\./g, '').replace(',', '.'); }
    else if (/^[1-9]\d{0,2}(\.\d{3})+$/.test(s)) { s = s.replace(/\./g, ''); }
    return /^-?\d+(\.\d+)?$/.test(s) ? parseFloat(s) : NaN;
  }

  function formatTon(n) {
    return (Math.round(n * 100) / 100 || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  var tanpaGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var angkaTampil = new WeakMap();
  function tulisAngka(el, tujuan, teks) {
    var c = angkaTampil.get(el);
    if (!c) angkaTampil.set(el, c = {});
    c.teks = teks;
    if (c.gerak && c.tujuan === tujuan) return;
    if (c.gerak) c.gerak.stop();
    c.gerak = null;
    c.tujuan = tujuan;
    var kabar = el.closest('[aria-live]');
    function akhir() {
      c.gerak = null;
      c.nilai = tujuan;
      if (kabar) kabar.setAttribute('aria-live', 'polite');
      el.textContent = c.teks(tujuan);
    }
    if (!window.Motion || tanpaGerak || !el.offsetParent || !isFinite(c.nilai) || c.nilai === tujuan) { akhir(); return; }
    if (kabar) kabar.setAttribute('aria-live', 'off');
    el.textContent = teks(c.nilai);
    c.gerak = window.Motion.animate(c.nilai, tujuan, {
      duration: 0.4,
      ease: [0.22, 1, 0.36, 1],
      onUpdate: function (n) { if (c.tujuan === tujuan) { c.nilai = n; el.textContent = c.teks(n); } },
      onComplete: function () { if (c.tujuan === tujuan) akhir(); }
    });
  }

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

  document.addEventListener('shown.bs.modal', function (ev) {
    var awal = ev.target.querySelector('[data-fokus-awal]');
    if (awal) awal.focus();
  });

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
    emptyOpt.textContent = 'Pilih kompartemen';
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
    var nantiEl = kompBox ? kompBox.querySelector('[data-sisa-nanti]') : null;
    var kompLama = jenisSelect.getAttribute('data-komp-lama');
    var jumlahLama = parseFloat(jenisSelect.getAttribute('data-jumlah-lama')) || 0;
    var warnEl = document.getElementById('jumlah-warning');
    var keperluanEl = document.getElementById('keperluan');
    var lokasiEl = document.getElementById('lokasi_id');
    var currentSisa = NaN;
    var currentSatuan = '';
    var labels = { aman: 'Stok aman', menipis: 'Stok menipis', habis: 'Stok habis' };

    function denganSatuan(n) { return formatTon(n) + ' ' + currentSatuan; }
    function render(satuan, status) {
      if (!box) return;
      box.hidden = false;
      box.setAttribute('data-status', status || 'aman');
      currentSatuan = satuan || '';
      tulisAngka(box.querySelector('[data-sisa]'), currentSisa, denganSatuan);
      box.querySelector('[data-status-label]').textContent = labels[status] || '';
      if (satuanEl) satuanEl.value = currentSatuan;
      updateKompSisa();
    }
    function getEffectiveSisa() {
      if (kompSelect && kompSelect.value) {
        var kOpt = kompSelect.options[kompSelect.selectedIndex];
        var ks = kOpt ? parseFloat(kOpt.getAttribute('data-sisa')) : NaN;
        if (isFinite(ks)) return kompSelect.value === kompLama ? ks + jumlahLama : ks;
      }
      return currentSisa;
    }
    function updateKompSisa() {
      if (!kompBox || !kompSisaEl || !kompSelect) return;
      var kOpt = kompSelect.options[kompSelect.selectedIndex];
      if (kOpt && kOpt.value && kOpt.getAttribute('data-sisa-fmt') !== null) {
        kompBox.hidden = false;
        tulisAngka(kompSisaEl, parseFloat(kOpt.getAttribute('data-sisa')), denganSatuan);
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
      if (!nantiEl) return;
      var tampil = j > 0 && j <= limit && !!kompSelect.value;
      if (nantiEl.hidden === tampil) nantiEl.hidden = !tampil;
      if (tampil) tulisAngka(nantiEl.querySelector('strong'), limit - j, denganSatuan);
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
      render(opt.getAttribute('data-satuan'), opt.getAttribute('data-status'));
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
          render(d.satuan, d.status);
          checkJumlah();
        })
        .catch(function () {})
        .finally(function () { if (box) box.removeAttribute('aria-busy'); });
    }
    jenisSelect.addEventListener('change', update);
    if (kompSelect) kompSelect.addEventListener('change', updateKompSisa);
    if (katSelect) katSelect.addEventListener('change', syncDefaultKeperluan);
    if (lokasiEl) lokasiEl.addEventListener('change', syncDefaultKeperluan);
    if (jumlahEl) jumlahEl.addEventListener('input', checkJumlah);
    update();
  }

  var kapalCalc = document.querySelector('[data-kapal-calc]');
  if (kapalCalc) {
    var party = parseFloat(kapalCalc.getAttribute('data-kapal-party')) || 0;
    var baseKum = parseFloat(kapalCalc.getAttribute('data-kapal-kumulatif-base')) || 0;
    var muatInput = document.getElementById('muat_ton');
    var projKumEl = kapalCalc.querySelector('[data-kapal-proj-kumulatif]');
    var projBalEl = kapalCalc.querySelector('[data-kapal-proj-balance]');
    var projWarnEl = kapalCalc.querySelector('[data-kapal-proj-warning]');
    var denganTon = function (n) { return formatTon(n) + ' Ton'; };
    var pratinjau = Array.prototype.map.call(document.querySelectorAll('.lp-gambar-kapal .palka'), function (palka) {
      var r = palka.cloneNode();
      r.setAttribute('class', 'pratinjau');
      palka.after(r);
      return r;
    });
    var updateKapalProj = function () {
      var m = muatInput ? parseJumlah(muatInput.value) : 0;
      if (!isFinite(m) || m < 0) m = 0;
      var kum = baseKum + m;
      var bal = party - kum;
      if (projKumEl) tulisAngka(projKumEl, kum, denganTon);
      if (projBalEl) tulisAngka(projBalEl, bal, denganTon);
      var palkaTerisi = party > 0 ? Math.min(100, Math.max(0, Math.round(kum / party * 100))) / 20 : 0;
      pratinjau.forEach(function (r, i) {
        r.style.transform = 'scaleY(' + Math.max(0, Math.min(1, palkaTerisi - i)) + ')';
      });
      if (projWarnEl) projWarnEl.hidden = !(bal < -0.001);
    };
    if (muatInput) {
      muatInput.addEventListener('input', updateKapalProj);
      updateKapalProj();
    }
  }

  document.addEventListener('input', function (ev) {
    var el = ev.target;
    if (!el.matches || !el.matches('input[data-decimal]')) return;
    var v = el.value.replace(/[^\d.,]/g, '');
    if (v !== el.value) el.value = v;
  }, true);

  var harian = document.querySelector('[data-harian]');
  if (harian) {
    var data = JSON.parse(document.getElementById('data-harian').textContent);
    var tbody = harian.querySelector('tbody');
    var ringkasan = harian.querySelector('[data-ringkasan]');
    var maksBaris = parseInt(harian.getAttribute('data-maks'), 10);
    var barisStok = {};
    var kolom = function (tr, f) { return tr.querySelector('[data-f="' + f + '"]'); };
    var cariLokasi = function (nama) {
      var kunci = nama.trim().toUpperCase().replace(/^GUDANG/, 'GD').replace(/\s2$/, ' II').replace(/[^A-Z0-9]/g, '');
      return Object.prototype.hasOwnProperty.call(data.lokasi, kunci) ? data.lokasi[kunci] : null;
    };
    var semuaBaris = function () { return Array.prototype.slice.call(tbody.querySelectorAll('[data-baris]')); };

    var tambahBaris = function () {
      var i = semuaBaris().length;
      if (i >= maksBaris) return null;
      tbody.insertAdjacentHTML('beforeend', document.getElementById('templat-baris').innerHTML.replace(/__i__/g, String(i)));
      var tr = tbody.lastElementChild;
      tr.querySelector('.lp-no').textContent = String(i + 1);
      return tr;
    };

    var sesuaikanKategori = function (tr) {
      var komp = kolom(tr, 'kompartemen');
      var h2o2 = komp.selectedIndex > -1 && komp.options[komp.selectedIndex].getAttribute('data-jenis') === 'H2O2';
      var kat = kolom(tr, 'kategori');
      var truk = kat.querySelector('[value="PINDAH_STOK_TRUK"]');
      var sebelumnya = truk.disabled;
      truk.disabled = h2o2;
      if (h2o2 && kat.value !== 'PROMOSI') kat.value = 'MITRA_BISNIS';
      if (!h2o2 && sebelumnya) kat.value = 'PINDAH_STOK_TRUK';
    };

    var periksaLokasi = function (tr) {
      var input = kolom(tr, 'lokasi');
      var lok = cariLokasi(input.value);
      input.classList.toggle('is-invalid', input.value.trim() !== '' && !lok);
      if (!lok) return;
      input.value = lok.nama;
      var komp = kolom(tr, 'kompartemen');
      if (lok.jenis && komp.options[komp.selectedIndex].getAttribute('data-jenis') !== lok.jenis) {
        var opsi = komp.querySelector('[data-jenis="' + lok.jenis + '"]');
        if (opsi) komp.value = opsi.value;
      }
      sesuaikanKategori(tr);
    };

    var hitung = function () {
      var terisi = 0;
      var truk = 0;
      var pakai = {};
      semuaBaris().forEach(function (tr) {
        var j = parseJumlah(kolom(tr, 'jumlah').value);
        if (!isFinite(j) || j <= 0) return;
        terisi++;
        truk += parseInt(kolom(tr, 'truk').value, 10) || 0;
        var id = kolom(tr, 'kompartemen').value;
        pakai[id] = (pakai[id] || 0) + j;
      });
      ringkasan.textContent = terisi ? terisi + ' baris, ' + truk + ' truk' : 'Belum ada baris terisi.';
      data.stok.forEach(function (k) {
        if (!pakai[k.id]) { delete barisStok[k.id]; return; }
        var sisa = parseFloat(k.sisa) - pakai[k.id];
        var el = barisStok[k.id] || (barisStok[k.id] = document.createElement('div'));
        el.className = sisa < -0.001 ? 'text-danger fw-semibold' : 'text-secondary';
        ringkasan.appendChild(el);
        tulisAngka(el, pakai[k.id], function (n) {
          var s = parseFloat(k.sisa) - n;
          return k.nama + ': keluar ' + formatTon(n) + ' Ton, ' + (sisa < -0.001 ? 'stok kurang ' + formatTon(Math.max(0, -s)) : 'sisa ' + formatTon(Math.max(0, s))) + ' Ton';
        });
      });
    };

    var bacaTempelan = function (teks) {
      var hasil = [];
      teks.split(/\r?\n/).forEach(function (garis) {
        var nama = '';
        garis.split('\t').forEach(function (sel) {
          sel = sel.replace(/\u00a0/g, ' ').trim();
          if (!sel || /^(ton|truk)$/i.test(sel)) return;
          var angka = /^\d{1,3}(,\d{3})+$/.test(sel) ? parseFloat(sel.replace(/,/g, '')) : parseJumlah(sel);
          if (!isFinite(angka)) nama = sel;
          else if (nama && angka > 0) { hasil.push([nama, angka]); nama = ''; }
        });
      });
      return hasil;
    };

    harian.addEventListener('paste', function (ev) {
      var tr = ev.target.closest('[data-baris]');
      var teks = ev.clipboardData ? ev.clipboardData.getData('text/plain') : '';
      if (!tr || ev.target.getAttribute('data-f') !== 'lokasi' || !/[\t\n]/.test(teks.trim())) return;
      var isi = bacaTempelan(teks);
      if (!isi.length) return;
      ev.preventDefault();
      var kosong = semuaBaris().filter(function (b) {
        return b === tr || (!kolom(b, 'lokasi').value && !kolom(b, 'jumlah').value);
      });
      kosong = kosong.slice(kosong.indexOf(tr));
      var terlewat = 0;
      isi.forEach(function (d) {
        var b = kosong.shift() || tambahBaris();
        if (!b) { terlewat++; return; }
        kolom(b, 'lokasi').value = d[0];
        kolom(b, 'jumlah').value = formatTon(d[1]);
        periksaLokasi(b);
      });
      hitung();
      if (terlewat) {
        var p = document.createElement('div');
        p.className = 'text-danger fw-semibold';
        p.textContent = terlewat + ' baris tidak masuk karena batasnya ' + maksBaris + ' baris.';
        ringkasan.appendChild(p);
      }
    });

    harian.addEventListener('change', function (ev) {
      var tr = ev.target.closest('[data-baris]');
      if (!tr) return;
      if (ev.target.getAttribute('data-f') === 'lokasi') periksaLokasi(tr);
      if (ev.target.getAttribute('data-f') === 'kompartemen') sesuaikanKategori(tr);
      hitung();
    });
    harian.addEventListener('input', hitung);
    harian.addEventListener('click', function (ev) {
      if (ev.target.closest('[data-tambah-baris]')) {
        var baru = tambahBaris();
        if (baru) kolom(baru, 'lokasi').focus();
        return;
      }
      if (!ev.target.closest('[data-kosongkan]')) return;
      var tr = ev.target.closest('[data-baris]');
      ['lokasi', 'jumlah', 'truk'].forEach(function (f) {
        kolom(tr, f).value = '';
        kolom(tr, f).classList.remove('is-invalid');
      });
      hitung();
    });
    harian.addEventListener('keydown', function (ev) {
      if (ev.key !== 'Enter' || !ev.target.matches('input[data-f]')) return;
      ev.preventDefault();
      var baris = semuaBaris();
      var tujuan = baris[baris.indexOf(ev.target.closest('[data-baris]')) + 1] || tambahBaris();
      if (tujuan) kolom(tujuan, ev.target.getAttribute('data-f')).focus();
    });
    semuaBaris().forEach(sesuaikanKategori);
    hitung();
  }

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

  document.querySelectorAll('[data-kop-bind]').forEach(function (input) {
    var target = document.querySelector('[data-kop="' + input.getAttribute('data-kop-bind') + '"]');
    if (!target) return;
    input.addEventListener('input', function () { target.textContent = input.value; });
  });

  document.querySelectorAll('[data-ganti-tema]').forEach(function (b) {
    b.addEventListener('click', function () {
      temaPilihan = temaPilihan === 'gelap' ? 'terang' : 'gelap';
      var tema = temaPilihan;
      var ubah = function () { pasangTema(tema); };
      if (document.dispatchEvent(new CustomEvent('lp:ganti-tema', { cancelable: true, detail: { ubah: ubah, tombol: b } }))) ubah();
    });
  });
  var temaPilihan = temaKini();
  pasangIkonTema();
  function pasangIkonTema() {
    document.querySelectorAll('[data-ganti-tema] .ti').forEach(function (i) {
      i.classList.toggle('ti-sun', temaKini() === 'gelap');
      i.classList.toggle('ti-moon', temaKini() !== 'gelap');
    });
  }
  function temaKini() { return document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'gelap' : 'terang'; }
  function pasangTema(tema) {
    if (tema === 'gelap') document.documentElement.setAttribute('data-bs-theme', 'dark');
    else document.documentElement.removeAttribute('data-bs-theme');
    try { localStorage.setItem('lp-tema', tema); } catch (e) {}
    pasangIkonTema();
    document.dispatchEvent(new CustomEvent('lp:tema'));
  }

  document.querySelectorAll('[data-pilih-panel]').forEach(function (pilih) {
    var ganti = function () {
      pilih.closest('.card').querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.id !== pilih.value; });
    };
    pilih.addEventListener('change', ganti);
    if (pilih.selectedIndex > 0) ganti();
  });

  function saringTabel(selektor) {
    var tabel = document.querySelector(selektor);
    var cari = document.querySelector('[data-cari-tabel="' + selektor + '"]');
    var jenis = document.querySelector('[data-saring="' + selektor + '"]:checked');
    var kata = cari ? cari.value.trim().toLowerCase() : '';
    var tampil = 0;
    tabel.querySelectorAll('tbody tr:not([data-nihil])').forEach(function (tr) {
      var cocok = tr.textContent.toLowerCase().indexOf(kata) > -1 && (!jenis || !jenis.value || tr.getAttribute('data-jenis') === jenis.value);
      tr.hidden = !cocok;
      if (cocok) tampil++;
    });
    var nihil = tabel.querySelector('[data-nihil]');
    if (!nihil) {
      nihil = tabel.tBodies[0].insertRow();
      nihil.setAttribute('data-nihil', '');
      var sel = nihil.insertCell();
      sel.colSpan = tabel.tHead.rows[0].cells.length;
      sel.className = 'text-center text-secondary py-4';
      sel.setAttribute('role', 'status');
      sel.textContent = 'Tidak ada data yang cocok.';
    }
    nihil.hidden = tampil > 0;
  }
  document.querySelectorAll('[data-cari-tabel]').forEach(function (i) {
    i.addEventListener('input', function () { saringTabel(i.getAttribute('data-cari-tabel')); });
  });
  document.querySelectorAll('[data-saring]').forEach(function (i) {
    i.addEventListener('change', function () { saringTabel(i.getAttribute('data-saring')); });
  });

  document.querySelectorAll('.lp-filter[role="search"]').forEach(function (form) {
    var terisi = Array.prototype.filter.call(form.elements, function (i) { return i.name && i.value; }).length;
    var tombol = document.createElement('button');
    tombol.type = 'button';
    tombol.className = 'btn lp-saring-tombol';
    tombol.setAttribute('aria-expanded', 'false');
    tombol.innerHTML = '<i class="ti ti-adjustments-horizontal me-1" aria-hidden="true"></i>';
    tombol.appendChild(document.createTextNode(terisi ? 'Filter, ' + terisi + ' aktif' : 'Filter'));
    form.classList.add('is-tutup');
    form.parentNode.insertBefore(tombol, form);
    tombol.addEventListener('click', function () {
      tombol.setAttribute('aria-expanded', String(!form.classList.toggle('is-tutup')));
    });
  });

  var modalCari = document.getElementById('modal-cari');
  if (modalCari) {
    var formCari = modalCari.querySelector('[data-cari-cepat]');
    var inputCari = formCari.querySelector('input');
    var cariData = formCari.querySelector('[data-cari-data]');
    var hasilCari = Array.prototype.slice.call(formCari.querySelectorAll('.lp-cari-hasil a'));
    var terlihat = function () { return hasilCari.filter(function (a) { return !a.hidden; }); };
    var pilihHasil = function (a) {
      hasilCari.forEach(function (x) { x.classList.toggle('is-pilih', x === a); });
      if (a) a.scrollIntoView({ block: 'nearest' });
    };
    var saringMenu = function () {
      var kata = inputCari.value.trim();
      hasilCari.forEach(function (a) { if (a !== cariData) a.hidden = a.textContent.toLowerCase().indexOf(kata.toLowerCase()) < 0; });
      cariData.hidden = !kata;
      cariData.querySelector('span').textContent = 'Cari "' + kata + '" di data pengeluaran';
      cariData.href = formCari.action + '?q=' + encodeURIComponent(kata);
      pilihHasil(terlihat()[0]);
    };
    inputCari.addEventListener('input', saringMenu);
    modalCari.addEventListener('shown.bs.modal', function () { inputCari.focus(); inputCari.select(); saringMenu(); });
    formCari.addEventListener('submit', function (ev) {
      var a = formCari.querySelector('.is-pilih:not([hidden])');
      if (!a) return;
      ev.preventDefault();
      document.dispatchEvent(new CustomEvent('lp:pindah', { detail: a.href }));
      window.location.href = a.href;
    });
    inputCari.addEventListener('keydown', function (ev) {
      if (ev.key !== 'ArrowDown' && ev.key !== 'ArrowUp') return;
      ev.preventDefault();
      var daftar = terlihat();
      var i = daftar.indexOf(formCari.querySelector('.is-pilih')) + (ev.key === 'ArrowDown' ? 1 : -1);
      pilihHasil(daftar[(i + daftar.length) % daftar.length]);
    });
    document.addEventListener('keydown', function (ev) {
      if (!(ev.ctrlKey || ev.metaKey) || ev.key.toLowerCase() !== 'k' || document.querySelector('.modal.show')) return;
      ev.preventDefault();
      getModalApi().getOrCreateInstance(modalCari).show();
    });
  }

  document.querySelectorAll('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      form.querySelectorAll('button[type="submit"]').forEach(function (b) {
        setTimeout(function () { b.disabled = true; }, 0);
      });
    });
  });
})();
