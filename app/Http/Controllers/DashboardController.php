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
        $scope = (string) $request->query('scope', 'all');

        $data = $this->analytics->build($selectedPeriode, [
            'scope' => $scope,
            'search' => $request->query('search'),
            'fakultas_id' => $request->query('fakultas_id'),
            'prodi_id' => $request->query('prodi_id'),
            'unit_id' => $request->query('unit_id'),
        ]);

        if ($data['scope'] === 'DOSEN') {
            $data['activeTab'] = 'DOSEN';
        } elseif ($data['scope'] === 'TENDIK') {
            $data['activeTab'] = 'TENDIK';
        } else {
            $data['activeTab'] = in_array($request->query('tab'), ['DOSEN', 'TENDIK'], true)
                ? (string) $request->query('tab')
                : 'DOSEN';
        }

        return view('dashboard.index', $data);
    }
}