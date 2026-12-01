@extends('layouts.app')

@section('title', $user->exists ? 'Edit Akun SUPER USER' : 'Tambah Akun SUPER USER')
@section('page_title', $user->exists ? 'Edit Akun: ' . $user->name : 'Tambah Akun SUPER USER')
@section('page_subtitle', 'Standar keamanan wajib: password minimal 12 karakter (huruf besar, kecil, angka, dan simbol)')

@section('header_actions')
    <a href="{{ route('users.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700">← Kembali</a>
@endsection

@section('content')
<div class="max-w-xl bg-white rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-2xs">
    <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="space-y-5">
        @csrf
        @if($user->exists) @method('PUT') @endif

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Email Institusi <span class="text-rose-500">*</span></label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                    Password {{ $user->exists ? '(Opsional)' : '*' }}
                </label>
                <input type="password" name="password" {{ $user->exists ? '' : 'required' }} class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Konfirmasi Password</label>
                <input type="password" name="password_confirmation" {{ $user->exists ? '' : 'required' }} class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
        </div>
        <p class="text-[11px] text-slate-500 -mt-2">Minimal 12 karakter dengan kombinasi huruf besar, huruf kecil, angka, dan simbol.</p>

        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
            <label class="inline-flex items-center gap-2.5 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))
                       @disabled($user->exists && $user->id === auth()->id())
                       class="rounded border-slate-300 text-[#0B2A5B]">
                <span class="text-sm font-semibold text-slate-700">Akun Aktif (diizinkan masuk ke sistem)</span>
            </label>
            @if($user->exists && $user->id === auth()->id())
                <input type="hidden" name="is_active" value="1">
                <p class="text-[11px] text-amber-700 mt-1">Akun yang sedang Anda gunakan tidak dapat dinonaktifkan sendiri.</p>
            @endif
        </div>

        <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
            <a href="{{ route('users.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600">Batal</a>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0B2A5B] hover:bg-blue-900 text-white text-xs font-bold cursor-pointer">Simpan Akun</button>
        </div>
    </form>
</div>
@endsection