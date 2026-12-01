@extends('layouts.app')

@section('title', 'Akun Super Admin')
@section('page_title', 'Manajemen Akun SUPER USER')
@section('page_subtitle', 'Seluruh akun aktif memiliki hak akses penuh yang setara untuk Tim Keuangan & Pimpinan UCIC')

@section('header_actions')
    <a href="{{ route('users.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0B2A5B] hover:bg-blue-900 text-white text-xs font-bold shadow-xs">
        <span>+ Tambah Akun</span>
    </a>
@endsection

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('users.index') }}" class="bg-white rounded-2xl border border-slate-200/90 p-4 flex flex-wrap items-center gap-3">
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau email..." class="flex-1 min-w-[200px] px-3.5 py-2 rounded-xl border border-slate-200 text-xs">
        <select name="status" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
            <option value="">Semua Status</option>
            <option value="active" @selected($status === 'active')>Aktif</option>
            <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">Filter</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <table class="min-w-full divide-y divide-slate-100 text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase font-bold">
                <tr>
                    <th class="px-5 py-3.5 text-left">Nama Pengguna</th>
                    <th class="px-5 py-3.5 text-left">Email</th>
                    <th class="px-5 py-3.5 text-center">Role</th>
                    <th class="px-5 py-3.5 text-center">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($users as $u)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-5 py-3.5 font-bold text-slate-900">
                            {{ $u->name }}
                            @if($u->id === auth()->id())
                                <span class="ml-1.5 px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 text-[10px]">Anda</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $u->email }}</td>
                        <td class="px-5 py-3.5 text-center"><span class="px-2.5 py-1 rounded-full bg-[#0B2A5B] text-amber-300 font-bold text-[10px]">SUPER USER</span></td>
                        <td class="px-5 py-3.5 text-center">
                            <span class="px-2.5 py-1 rounded-full font-bold {{ $u->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1.5">
                            <a href="{{ route('users.edit', $u) }}" class="inline-flex px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold">Edit</a>
                            @if($u->id !== auth()->id())
                                <form action="{{ route('users.destroy', $u) }}" method="POST" class="inline" onsubmit="return confirm('Hapus akun {{ addslashes($u->name) }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inline-flex px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold cursor-pointer">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if($users->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">{{ $users->links() }}</div>
        @endif
    </div>
</div>
@endsection