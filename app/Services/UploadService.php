<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Exception\ValidationException;

class UploadService
{
    public function uploadLogo(array $file, string $fieldName = 'logo'): string
    {
        if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new ValidationException([$fieldName => ['Gagal mengunggah file gambar.']]);
        }

        if ($file['size'] > 1024 * 1024) {
            throw new ValidationException([$fieldName => ['Ukuran file logo maksimal 1 MB.']]);
        }

        $originalName = (string) ($file['name'] ?? '');
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
            throw new ValidationException([$fieldName => ['Format file logo harus berupa PNG atau JPG/JPEG.']]);
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, ['image/png', 'image/jpeg'], true)) {
            throw new ValidationException([$fieldName => ['Isi file tidak sesuai dengan format gambar yang diizinkan.']]);
        }

        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false) {
            throw new ValidationException([$fieldName => ['File yang diunggah bukan gambar valid.']]);
        }

        $targetDir = BASE_PATH . '/public/uploads/logo';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $randomName = bin2hex(random_bytes(16)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        $targetFile = $targetDir . '/' . $randomName;

        if (!move_uploaded_file($file['tmp_name'], $targetFile)) {
            throw new ValidationException([$fieldName => ['Gagal menyimpan file logo ke direktori target.']]);
        }

        return 'uploads/logo/' . $randomName;
    }
}
