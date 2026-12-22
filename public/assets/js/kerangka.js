(function () {
  'use strict';

  var utama = document.querySelector('.lp-main');
  if (!utama || !document.getElementById('kerangka-tabel')) return;
  var jeda = 120, batas = 15000, tunggu, wadah;

  function jenis(jalur) {
    if (/\/dashboard\/?$/.test(jalur)) return 'dashboard';
    if (/\/stok\/?$/.test(jalur)) return 'stok';
    if (/\/(create|edit|harian|laporan|akumulasi|pengaturan|profil|password)\/?$|\/kapal\/\d+\/?$/.test(jalur)) return 'formulir';
    return 'daftar';
  }

  function lepas() {
    clearTimeout(tunggu);
    if (!wadah) return;
    wadah.querySelector('.lp-kerangka').remove();
    wadah.classList.remove('is-memuat');
    wadah.removeAttribute('aria-busy');
    wadah = null;
  }

  function pasang(url) {
    lepas();
    var kartu = url.pathname === location.pathname ? Array.prototype.filter.call(utama.children, function (el) { return el.matches('.card:not(.lp-filter)') && el.querySelector('.table-responsive, .lp-empty'); }).pop() : null;
    var isi = document.getElementById('kerangka-' + (kartu ? 'tabel' : jenis(url.pathname))).content.firstElementChild.cloneNode(true);
    wadah = kartu || utama;
    wadah.classList.add('is-memuat');
    wadah.setAttribute('aria-busy', 'true');
    wadah.appendChild(isi);
    if (!kartu) window.scrollTo(0, 0);
    document.dispatchEvent(new CustomEvent('lp:kerangka', { detail: isi }));
    tunggu = setTimeout(lepas, batas);
  }

  function mulai(alamat) {
    var url = new URL(alamat, location.href);
    if (url.origin !== location.origin || /\/(export|pdf)\/?$/.test(url.pathname)) return;
    clearTimeout(tunggu);
    tunggu = setTimeout(function () { pasang(url); }, jeda);
  }
  document.addEventListener('lp:pindah', function (ev) { mulai(ev.detail); });

  document.addEventListener('click', function (ev) {
    var a = ev.target.closest('a[href]');
    if (!a || ev.defaultPrevented || ev.button || ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.altKey) return;
    if (a.target || a.hasAttribute('download') || a.hasAttribute('data-bs-toggle')) return;
    if (a.hash && a.pathname === location.pathname && a.search === location.search) return;
    mulai(a.href);
  });
  document.addEventListener('submit', function (ev) {
    var f = ev.target;
    if (!ev.defaultPrevented && f.method === 'get' && !f.target) mulai(f.action);
  });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') lepas(); });
  window.addEventListener('pagehide', function () { clearTimeout(tunggu); });
  window.addEventListener('pageshow', function (ev) { if (ev.persisted) lepas(); });
})();
