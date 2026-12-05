<?php

namespace App\View\Composers;

use App\Models\DataPegawai;
use App\Models\MasterData;
use App\Services\SalaryReviewService;
use Illuminate\View\View;

class SidebarComposer
{
    public function compose(View $view): void
    {
        $activePeriode = (string) MasterData::getParameterValue('periode_aktif', now()->format('Y-m'));

        $navPegawaiCount = DataPegawai::where('periode', $activePeriode)->count();

        $pendingReviewStatuses = [
            SalaryReviewService::STATUS_DRAFT,
            SalaryReviewService::STATUS_DIAJUKAN,
            SalaryReviewService::STATUS_DISETUJUI,
        ];

        $navReviewCount = DataPegawai::query()
            ->whereNotNull('rencana_peninjauan_gaji')
            ->get(['rencana_peninjauan_gaji'])
            ->filter(fn ($row) => in_array($row->rencana_peninjauan_gaji['status'] ?? null, $pendingReviewStatuses, true))
            ->count();

        $view->with([
            'navPegawaiCount' => $navPegawaiCount,
            'navReviewCount' => $navReviewCount,
        ]);
    }
}