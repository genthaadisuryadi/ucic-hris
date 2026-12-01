@extends('layouts.app')

@section('title', 'Keamanan Password')
@section('page_title', 'Pembaruan Password Mandiri')
@section('page_subtitle', 'Amankan akses data penggajian UCIC dengan password kuat minimal 12 karakter')

@section('content')
<div class="max-w-xl bg-white rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-2xs">
    <form method="POST" action="{{ route('account.password.update') }}" class="space-y-5">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Password Saat Ini <span class="text-rose-500">*</span></label>
            <input type="password" name="current_password" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Password Baru <span class="text-rose-500">*</span></label>
            <input type="password" name="password" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
            <p class="text-[11px] text-slate-500 mt-1">Wajib min. 12 karakter, mengandung huruf besar, huruf kecil, angka, dan simbol.</p>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Konfirmasi Password Baru <span class="text-rose-500">*</span></label>
            <input type="password" name="password_confirmation" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
        </div>

        <div class="pt-4 border-t border-slate-100 flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0B2A5B] hover:bg-blue-900 text-white text-xs font-bold cursor-pointer">
                Perbarui Password
            </button>
        </div>
    </form>
</div>
@endsection