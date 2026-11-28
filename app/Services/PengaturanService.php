<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\PengaturanRepository;

class PengaturanService
{
    private PengaturanRepository $repo;
    private UploadService $uploadService;
    private ActivityLogService $logService;

    public function __construct(
        ?PengaturanRepository $repo = null,
        ?UploadService $uploadService = null,
        ?ActivityLogService $logService = null
    ) {
        $this->repo = $repo ?? new PengaturanRepository();
        $this->uploadService = $uploadService ?? new UploadService();
        $this->logService = $logService ?? new ActivityLogService();
    }

    public function getSettings(): array
    {
        return $this->repo->get();
    }

    public function updateSettings(
        array $data,
        ?array $fileLogo = null,
        bool $hapusLogo = false,
        ?int $userId = null,
        ?array $fileLogoKanan = null,
        bool $hapusLogoKanan = false
    ): void {
        $old = $this->repo->get();
        $logoPath = $old['logo_path'] ?? null;
        $logoKananPath = $old['logo_kanan_path'] ?? null;

        if ($hapusLogo && $logoPath) {
            $this->safeDeleteUploadedLogo($logoPath);
            $logoPath = null;
        }
        if ($fileLogo && isset($fileLogo['tmp_name']) && $fileLogo['error'] === UPLOAD_ERR_OK) {
            if ($logoPath) {
                $this->safeDeleteUploadedLogo($logoPath);
            }
            $logoPath = $this->uploadService->uploadLogo($fileLogo, 'logo');
        }

        if ($hapusLogoKanan && $logoKananPath) {
            $this->safeDeleteUploadedLogo($logoKananPath);
            $logoKananPath = null;
        }
        if ($fileLogoKanan && isset($fileLogoKanan['tmp_name']) && $fileLogoKanan['error'] === UPLOAD_ERR_OK) {
            if ($logoKananPath) {
                $this->safeDeleteUploadedLogo($logoKananPath);
            }
            $logoKananPath = $this->uploadService->uploadLogo($fileLogoKanan, 'logo_kanan');
        }

        $data['logo_path'] = $logoPath;
        $data['logo_kanan_path'] = $logoKananPath;
        $this->repo->update($data, $userId);

        $this->logService->log('update', 'pengaturan', 'Memperbarui pengaturan kop surat 2 logo dan penanda tangan laporan.', 1, $old, $data);
    }

    private function safeDeleteUploadedLogo(string $relPath): void
    {
        $normalized = ltrim($relPath, '/');
        if (!str_starts_with($normalized, 'uploads/logo/')) {
            return;
        }
        $abs = BASE_PATH . '/public/' . $normalized;
        if (file_exists($abs)) {
            @unlink($abs);
        }
    }
}
