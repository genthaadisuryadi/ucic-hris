@extends('layouts.app')

@section('title', 'Audit Log Sistem')
@section('page_title', 'Audit Log Aktivitas')
@section('page_subtitle', 'Catatan riwayat perubahan data bersifat append-only (hanya baca) untuk akuntabilitas penuh')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('audit-logs.index') }}" class="bg-white rounded-2xl border border-slate-200/90 p-4 flex flex-wrap items-center gap-3">
        <select name="module" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
            <option value="">Semua Modul</option>
            @foreach($modules as $m)
                <option value="{{ $m }}" @selected($module === $m)>{{ strtoupper($m) }}</option>
            @endforeach
        </select>
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari aktivitas, detail, atau IP..." class="flex-1 min-w-[220px] px-3.5 py-2 rounded-xl border border-slate-200 text-xs">
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">Filter</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase font-bold">
                    <tr>
                        <th class="px-5 py-3.5 text-left">Waktu</th>
                        <th class="px-4 py-3.5 text-left">Pelaku</th>
                        <th class="px-4 py-3.5 text-left">Modul</th>
                        <th class="px-4 py-3.5 text-left">Aktivitas & Detail</th>
                        <th class="px-5 py-3.5 text-right">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 whitespace-nowrap tabular-nums text-slate-500">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                            <td class="px-4 py-3 font-bold text-slate-900 whitespace-nowrap">{{ $log->user?->name ?? 'Sistem' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-md bg-blue-50 text-[#0B2A5B] font-bold uppercase text-[10px]">{{ $log->module }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800">{{ $log->activity }}</div>
                                @if($log->details)
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ $log->details }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right font-mono text-slate-400">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada riwayat aktivitas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection