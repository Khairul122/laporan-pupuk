/* Inisialisasi ApexCharts dari JSON di view.
   Pola markup:
     <div class="lp-chart" data-chart="area|bar|donut" data-source="id-script" data-unit="kg"></div>
     <script type="application/json" id="id-script">{...}</script>
   Bentuk data = kontrak TASKS.md §3.2. */
(function () {
  'use strict';
  if (typeof window.ApexCharts === 'undefined') return;

  var nf = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
  var font = getComputedStyle(document.body).fontFamily;
  var muted = '#697a8d';
  // Palet aksen sesuai contoh tampilan dari user (ungu, biru muda, hijau, kuning, merah, abu).
  var mono = ['#696cff', '#03c3ec', '#71dd37', '#ffab00', '#ff3e1d', '#8592a3'];
  var monoDonut = ['#696cff', '#03c3ec', '#71dd37', '#ffab00', '#ff3e1d', '#8592a3', '#9a9cff', '#68dbf4', '#a3ea7c', '#ffcd66'];

  function read(id) {
    var el = document.getElementById(id);
    if (!el) return null;
    try { return JSON.parse(el.textContent); } catch (e) { return null; }
  }
  function sum(arr) { return (arr || []).reduce(function (a, b) { return a + (Number(b) || 0); }, 0); }
  function isEmpty(type, d) {
    if (!d) return true;
    if (type === 'donut') return !d.series || !d.series.length || sum(d.series) === 0;
    if (!d.series || !d.series.length) return true;
    return d.series.every(function (s) { return sum(s.data) === 0; });
  }
  function showEmpty(el, text) {
    el.classList.add('d-flex', 'align-items-center', 'justify-content-center');
    el.innerHTML = '<div class="lp-empty py-4"><div class="lp-empty-icon"><i class="ti ti-chart-dots" aria-hidden="true"></i></div>' +
      '<div class="fw-semibold">Belum ada data</div><div class="text-secondary small">' + text + '</div></div>';
  }

  var base = {
    chart: { fontFamily: font, toolbar: { show: false }, parentHeightOffset: 0, animations: { enabled: !window.matchMedia('(prefers-reduced-motion: reduce)').matches } },
    dataLabels: { enabled: false },
    grid: { borderColor: '#eceef1', strokeDashArray: 4, padding: { left: 4, right: 8 } },
    legend: { position: 'top', horizontalAlign: 'left', fontSize: '13px', labels: { colors: muted }, markers: { size: 6 } },
    tooltip: { theme: 'light' }
  };

  function merge(a, b) {
    var out = {};
    Object.keys(a).forEach(function (k) { out[k] = a[k]; });
    Object.keys(b).forEach(function (k) {
      out[k] = (b[k] && typeof b[k] === 'object' && !Array.isArray(b[k]) && out[k] && typeof out[k] === 'object') ? merge(out[k], b[k]) : b[k];
    });
    return out;
  }

  function render(el) {
    var type = el.getAttribute('data-chart');
    var data = read(el.getAttribute('data-source'));
    var unit = el.getAttribute('data-unit') || '';
    if (isEmpty(type, data)) { showEmpty(el, el.getAttribute('data-empty') || 'Grafik muncul setelah ada pengeluaran.'); return; }

    var fmt = function (v) { return nf.format(v) + (unit ? ' ' + unit : ''); };
    var opts;
    if (type === 'area') {
      opts = merge(base, {
        chart: { type: 'area', height: 300 },
        series: data.series.map(function (s) { return { name: s.name, data: s.data }; }),
        colors: mono,
        stroke: { curve: 'smooth', width: 2.5 },
        fill: { type: 'gradient', gradient: { shade: 'light', shadeIntensity: .6, opacityFrom: .35, opacityTo: .02, stops: [0, 95, 100] } },
        markers: { size: 0, hover: { size: 5 } },
        xaxis: { categories: data.categories, tickAmount: el.clientWidth < 520 ? 3 : 6, labels: { rotate: 0, hideOverlappingLabels: true, style: { colors: muted } }, axisBorder: { show: false }, axisTicks: { show: false }, tooltip: { enabled: false } },
        yaxis: { labels: { formatter: function (v) { return nf.format(v); }, style: { colors: muted } } },
        tooltip: { y: { formatter: fmt } }
      });
    } else if (type === 'bar') {
      opts = merge(base, {
        chart: { type: 'bar', height: 300, stacked: false },
        series: data.series.map(function (s) { return { name: s.name, data: s.data }; }),
        colors: mono,
        stroke: { show: true, width: 4, colors: ['transparent'] },
        plotOptions: { bar: { borderRadius: 6, columnWidth: '38%', borderRadiusApplication: 'end' } },
        xaxis: { categories: data.categories, labels: { style: { colors: muted }, trim: true }, axisBorder: { show: false }, axisTicks: { show: false } },
        yaxis: { labels: { formatter: function (v) { return nf.format(v); }, style: { colors: muted } } },
        tooltip: { y: { formatter: fmt } }
      });
    } else if (type === 'donut') {
      opts = merge(base, {
        chart: { type: 'donut', height: 300 },
        series: data.series,
        labels: data.labels,
        colors: monoDonut,
        legend: { position: 'bottom', horizontalAlign: 'center' },
        stroke: { width: 2, colors: ['#fff'] },
        // Total dan tooltip selalu dengan satuan; satu donat = satu jenis pupuk (tidak mencampur kg dan liter).
        plotOptions: { pie: { donut: { size: '68%', labels: { show: true, value: { formatter: function (v) { return fmt(Number(v)); } }, total: { show: true, label: 'Total', formatter: function (w) { return fmt(sum(w.globals.seriesTotals)); } } } } } },
        tooltip: { y: { formatter: fmt } }
      });
    } else { return; }

    new window.ApexCharts(el, opts).render();
    el.setAttribute('data-chart-ready', '1');
  }

  // Grafik di panel tersembunyi digambar saat panelnya dibuka (ApexCharts butuh lebar nyata).
  document.querySelectorAll('[data-chart]').forEach(function (el) { if (!el.closest('[hidden]')) render(el); });

  // Tab jenis pupuk (mis. NPK | H2O2) untuk grafik keperluan.
  document.querySelectorAll('[data-chart-tabs]').forEach(function (tabs) {
    tabs.addEventListener('change', function (ev) {
      var target = ev.target.value;
      var panels = tabs.parentElement.querySelectorAll('[data-chart-panel]');
      panels.forEach(function (p) { p.hidden = p.id !== target; });
      var shown = document.getElementById(target);
      if (shown) shown.querySelectorAll('[data-chart]:not([data-chart-ready])').forEach(render);
    });
  });
})();
