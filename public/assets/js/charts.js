(function () {
  'use strict';
  if (typeof window.ApexCharts === 'undefined') return;

  var nf = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
  var singkat = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
  var gerak = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var aktif = new Map();

  function warna(nama) { return getComputedStyle(document.documentElement).getPropertyValue(nama).trim(); }
  function read(id) {
    var el = document.getElementById(id);
    if (!el) return null;
    try { return JSON.parse(el.textContent); } catch (e) { return null; }
  }
  function sum(arr) { return (arr || []).reduce(function (a, b) { return a + (Number(b) || 0); }, 0); }
  function kosong(d) {
    if (!d || !d.series || !d.series.length) return true;
    return d.series.every(function (s) { return sum(s.data) === 0; });
  }
  function tampilKosong(el) {
    el.textContent = '';
    var kotak = document.createElement('div');
    kotak.className = 'lp-empty';
    kotak.innerHTML = '<div class="lp-empty-icon"><i class="ti ti-chart-dots" aria-hidden="true"></i></div><div class="fw-semibold">Belum ada data</div>';
    var teks = document.createElement('div');
    teks.className = 'text-secondary small';
    teks.textContent = el.getAttribute('data-empty') || 'Grafik muncul setelah ada pengeluaran.';
    kotak.appendChild(teks);
    el.appendChild(kotak);
  }

  function potong(d, el) {
    var n = Number(el.getAttribute('data-hari')) || 14;
    return { warna: d.warna, categories: d.categories.slice(-n), series: d.series.map(function (s) { return { name: s.name, data: s.data.slice(-n) }; }) };
  }

  function render(el) {
    var data = read(el.getAttribute('data-source'));
    var unit = el.getAttribute('data-unit') || '';
    if (aktif.has(el)) { aktif.get(el).destroy(); aktif.delete(el); }
    if (data && !kosong(data)) data = potong(data, el);
    if (kosong(data)) { tampilKosong(el); return; }
    el.textContent = '';

    var muted = warna('--lp-muted');
    var gelap = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    var fmt = function (v) { return nf.format(v) + (unit ? ' ' + unit : ''); };
    var teks = { style: { colors: muted, fontSize: '13px' } };
    var opts = {
      chart: { type: 'bar', height: el.clientHeight || 320, stacked: true, fontFamily: getComputedStyle(document.body).fontFamily, foreColor: muted, background: 'transparent', toolbar: { show: false }, parentHeightOffset: 0, animations: { enabled: gerak, speed: 350 } },
      dataLabels: { enabled: false },
      theme: { mode: gelap ? 'dark' : 'light' },
      legend: { show: true, showForSingleSeries: true, position: 'top', horizontalAlign: 'left', fontSize: '13px', labels: { colors: muted }, markers: { size: 6 } },
      tooltip: { theme: gelap ? 'dark' : 'light', y: { formatter: fmt } },
      series: data.series
    };

    var angka = { labels: { formatter: function (v) { return singkat.format(v); }, style: teks.style } };
    opts.colors = data.warna || [warna('--lp-chart-a'), warna('--lp-chart-b'), warna('--lp-yellow'), '#5d6a75'];
    opts.plotOptions = { bar: { borderRadius: 3, borderRadiusApplication: 'end', borderRadiusWhenStacked: 'last', columnWidth: '56%' } };
    opts.grid = { borderColor: warna('--lp-line'), padding: { left: 4, right: 8, bottom: 0 } };
    opts.xaxis = { categories: data.categories, axisBorder: { show: false }, axisTicks: { show: false }, tickAmount: Math.min(data.categories.length, el.clientWidth < 460 ? 4 : 7), labels: { rotate: 0, hideOverlappingLabels: true, style: teks.style, formatter: function (v) { return String(v == null ? '' : v).replace(/\s\d{4}$/, ''); } } };
    opts.yaxis = angka;
    opts.tooltip.x = { formatter: function (v, o) { return data.categories[o.dataPointIndex]; } };
    opts.tooltip.shared = true;
    opts.tooltip.intersect = false;

    var chart = new window.ApexCharts(el, opts);
    aktif.set(el, chart);
    chart.render();
  }

  function semua() {
    document.querySelectorAll('[data-chart]').forEach(function (el) { if (!el.closest('[hidden]')) render(el); });
  }
  semua();

  document.addEventListener('lp:tema', function () {
    var semula = gerak;
    gerak = false;
    semua();
    gerak = semula;
  });
  document.querySelectorAll('[data-rentang]').forEach(function (grup) {
    var el = document.getElementById(grup.getAttribute('data-rentang'));
    grup.addEventListener('change', function (ev) { el.setAttribute('data-hari', ev.target.value); render(el); });
  });
})();
