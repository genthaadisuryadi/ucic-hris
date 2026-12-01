<?php

namespace App\Http\Controllers;

use App\Models\MasterData;
use App\Services\DashboardAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardAnalyticsService $analytics
    ) {}

    public function index(Request $request): View
    {
        $defaultPeriode = (string) MasterData::getParameterValue('periode_aktif', now()->format('Y-m'));
        $selectedPeriode = (string) $request->query('periode', $defaultPeriode);

        $data = $this->analytics->build($selectedPeriode, [
            'search' => $request->query('search'),
            'fakultas_id' => $request->query('fakultas_id'),
            'prodi_id' => $request->query('prodi_id'),
            'unit_id' => $request->query('unit_id'),
        ]);

        $data['activeTab'] = $request->query('tab', 'DOSEN');

        return view('dashboard.index', $data);
    }
}