<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $module = (string) $request->query('module', '');
        $search = trim((string) $request->query('search', ''));

        $logs = AuditLog::query()
            ->with('user:id,name,email')
            ->when($module !== '', fn ($q) => $q->where('module', $module))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('activity', 'like', "%{$search}%")
                        ->orWhere('details', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $modules = ['auth', 'pegawai', 'peninjauan_gaji', 'master_data', 'laporan', 'users'];

        return view('audit-logs.index', compact('logs', 'modules', 'module', 'search'));
    }
}