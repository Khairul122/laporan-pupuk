<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Request;
use App\Repositories\ActivityLogRepository;

class ActivityLogService
{
    private ActivityLogRepository $repo;

    public function __construct(?ActivityLogRepository $repo = null)
    {
        $this->repo = $repo ?? new ActivityLogRepository();
    }

    public function log(
        string $aksi,
        string $modul,
        string $deskripsi,
        ?int $entitasId = null,
        mixed $dataLama = null,
        mixed $dataBaru = null
    ): void {
        $request = new Request();
        $user = Auth::user();

        $this->repo->create([
            'user_id'    => $user['id'] ?? null,
            'aksi'       => $aksi,
            'modul'      => $modul,
            'entitas_id' => $entitasId,
            'deskripsi'  => $deskripsi,
            'data_lama'  => $dataLama,
            'data_baru'  => $dataBaru,
            'ip_address' => $request->ip(),
            'user_agent' => substr($request->userAgent(), 0, 255),
        ]);
    }
}
