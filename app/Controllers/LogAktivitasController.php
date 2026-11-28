<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Repositories\ActivityLogRepository;
use App\Repositories\UserRepository;

class LogAktivitasController extends Controller
{
    private ActivityLogRepository $repo;
    private UserRepository $userRepo;

    public function __construct()
    {
        $this->repo = new ActivityLogRepository();
        $this->userRepo = new UserRepository();
    }

    public function index(Request $request): Response
    {
        $filter = [
            'mulai'   => $request->query('mulai') ?: null,
            'selesai' => $request->query('selesai') ?: null,
            'user_id' => $request->query('user_id') ? (int) $request->query('user_id') : null,
            'modul'   => $request->query('modul') ?: null,
        ];
        $page = max(1, (int) $request->query('page', '1'));

        $paginated = $this->repo->paginate($filter, $page, 25);

        $rows = [];
        foreach ($paginated['data'] as $r) {
            $dataLamaJson = null;
            if (!empty($r['data_lama'])) {
                $decoded = is_string($r['data_lama']) ? json_decode($r['data_lama'], true) : $r['data_lama'];
                $dataLamaJson = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            }

            $dataBaruJson = null;
            if (!empty($r['data_baru'])) {
                $decoded = is_string($r['data_baru']) ? json_decode($r['data_baru'], true) : $r['data_baru'];
                $dataBaruJson = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            }

            $rows[] = [
                'waktu_fmt'      => tanggal_indo(substr((string) $r['created_at'], 0, 10), true) . ' ' . substr((string) $r['created_at'], 11, 8),
                'user'           => $r['user_nama'] ?? 'Sistem',
                'aksi'           => (string) $r['aksi'],
                'modul'          => (string) $r['modul'],
                'deskripsi'      => (string) $r['deskripsi'],
                'ip'             => $r['ip_address'] ?? null,
                'ada_detail'     => $dataLamaJson !== null || $dataBaruJson !== null,
                'data_lama_json' => $dataLamaJson,
                'data_baru_json' => $dataBaruJson,
            ];
        }

        $opsiUser = array_map(function ($u) {
            return ['id' => (int) $u['id'], 'nama' => (string) $u['nama']];
        }, $this->userRepo->all());

        $opsiModul = $this->repo->getDistinctModules();

        $queryParams = array_filter($filter);
        $baseUrl = url('/log-aktivitas') . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');

        return $this->view('log.index', [
            'page_title'  => 'Log Aktivitas Pengguna',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => url('/dashboard')],
                ['label' => 'Log Aktivitas', 'url' => null],
            ],
            'rows'        => $rows,
            'filter'      => $filter,
            'opsi_user'   => $opsiUser,
            'opsi_modul'  => $opsiModul,
            'pagination'  => [
                'page'      => $paginated['page'],
                'per_page'  => $paginated['per_page'],
                'total'     => $paginated['total'],
                'last_page' => $paginated['last_page'],
                'base_url'  => $baseUrl,
            ],
        ]);
    }
}
