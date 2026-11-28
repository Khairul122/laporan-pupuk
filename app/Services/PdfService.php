<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\View;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class PdfService
{
    /**
     * Render dokumen PDF menggunakan mPDF.
     *
     * @param string $viewPath Path view relatif terhadap app/Views (mis. 'pdf.laporan')
     * @param array $data Data kontrak §3.9
     * @param string $filename Nama file output (mis. 'Laporan_Pupuk_Harian.pdf')
     * @param string $orientation 'P' (Portrait) atau 'L' (Landscape)
     * @param string $destination Destination::INLINE, Destination::DOWNLOAD, atau Destination::STRING_RETURN
     */
    public function render(
        string $viewPath,
        array $data,
        string $filename = 'laporan.pdf',
        string $orientation = 'P',
        string $destination = Destination::INLINE
    ): ?string {
        $tempDir = BASE_PATH . '/storage/tmp/mpdf';
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $format = $orientation === 'L' ? 'A4-L' : 'A4';

        $isDailyStock = ($viewPath === 'pdf.daily-stock');
        $mpdf = new Mpdf([
            'mode'          => 'utf-8',
            'format'        => $format,
            'margin_top'    => $isDailyStock ? 8 : ($orientation === 'L' ? 10 : 15),
            'margin_bottom' => $isDailyStock ? 8 : ($orientation === 'L' ? 14 : 20),
            'margin_left'   => $isDailyStock ? 8 : 15,
            'margin_right'  => $isDailyStock ? 8 : 15,
            'margin_footer' => 6,
            'tempDir'       => $tempDir,
            'default_font'  => 'dejavusans',
        ]);

        $nomorLaporan = $data['laporan']['nomor'] ?? 'Laporan Pupuk';
        $mpdf->SetTitle($nomorLaporan);

        // Header/Footer tiap halaman (untuk Daily Stock tanpa TTD, tidak memakai footer agar identik contoh)
        if (!$isDailyStock || !empty($data['sertakan_ttd'])) {
            $footerHtml = '
                <table width="100%" style="font-size: 8pt; color: #555; border-top: 0.5pt solid #ccc; padding-top: 4px;">
                    <tr>
                        <td align="left">' . e($nomorLaporan) . '</td>
                        <td align="right">Halaman {PAGENO} dari {nbpg}</td>
                    </tr>
                </table>';
            $mpdf->SetHTMLFooter($footerHtml);
        }

        // Render string HTML dokumen
        $html = View::render($viewPath, $data, null);

        $mpdf->WriteHTML($html);

        if ($destination === Destination::STRING_RETURN) {
            return $mpdf->Output($filename, Destination::STRING_RETURN);
        }

        $mpdf->Output($filename, $destination);
        exit;
    }
}
