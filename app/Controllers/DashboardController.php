<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\DashboardService;

class DashboardController extends Controller
{
    private DashboardService $service;

    public function __construct()
    {
        $this->service = new DashboardService();
    }

    public function index(Request $request): Response
    {
        $data = $this->service->getDashboardData();

        $stok = implode('', array_map(fn(array $c): string => ', stok ' . $c['kode'] . ' ' . $c['status'], $data['stok_cards']));

        return $this->view('dashboard.index', array_merge([
            'page_title'  => 'Dashboard',
            'subjudul'    => tanggal_indo(date('Y-m-d')) . $stok,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => null],
            ],
        ], $data));
    }
}
