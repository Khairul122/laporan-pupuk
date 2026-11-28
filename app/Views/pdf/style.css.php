<?php /** CSS dokumen PDF — hanya properti yang didukung mPDF (tanpa flex/grid). */ ?>
<style>
  body { font-family: dejavusans, sans-serif; font-size: 9pt; color: #000; }
  table { border-collapse: collapse; }
  .kop td { vertical-align: middle; }
  .kop-nama { font-size: 14pt; font-weight: bold; text-transform: uppercase; }
  .kop-sub { font-size: 12pt; font-weight: bold; }
  .kop-alamat { font-size: 8.5pt; }
  .garis-tebal { border-bottom: 2.5pt solid #000; height: 1pt; }
  .garis-tipis { border-bottom: 0.6pt solid #000; height: 1pt; margin-top: 1.5pt; }
  .judul { text-align: center; font-size: 11.5pt; font-weight: bold; margin-top: 10pt; }
  .nomor, .periode { text-align: center; font-size: 9.5pt; }
  .periode { margin-bottom: 8pt; }
  h3 { font-size: 10pt; margin: 12pt 0 4pt 0; }
  table.data { width: 100%; }
  table.data th { background-color: #e8efe9; border: 0.5pt solid #555; padding: 4pt 3pt; font-size: 8.5pt; font-weight: bold; text-align: center; }
  table.data td { border: 0.5pt solid #777; padding: 3pt; font-size: 8.5pt; vertical-align: top; }
  table.data tr.total td { font-weight: bold; background-color: #f3f6f4; }
  .r { text-align: right; }
  .c { text-align: center; }
  .kosong { text-align: center; font-style: italic; color: #444; padding: 10pt; }
  table.ttd { width: 100%; margin-top: 18pt; page-break-inside: avoid; }
  table.ttd td { width: 50%; text-align: center; vertical-align: top; font-size: 9.5pt; }
  .ttd-nama { font-weight: bold; text-decoration: underline; }
  .ttd-ruang { height: 58pt; }
  .ttd-garis { color: #000; }
<?php if (($laporan['jenis'] ?? '') === 'tahunan'): ?>
  .judul { margin-top: 4pt; font-size: 10.5pt; }
  .periode { margin-bottom: 3pt; }
  h3 { margin: 5pt 0 2pt 0; font-size: 9pt; }
  table.data th, table.data td { padding: 1.5pt 3pt; font-size: 7.5pt; }
  table.ttd { margin-top: 8pt; }
  table.ttd td { font-size: 8.5pt; }
  .ttd-ruang { height: 32pt; }
<?php endif; ?>
</style>
