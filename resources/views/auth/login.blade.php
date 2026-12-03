<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SIMPEG & Payroll UCIC</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .btn-ucic-login {
            background-color: #004B9B;
            color: #FFFFFF;
            transition: background-color 150ms ease, transform 150ms ease;
        }
        .btn-ucic-login:hover {
            background-color: #0B2A5B;
        }
        .panel-ucic-navy {
            background-color: #0B2A5B;
        }
    </style>
</head>
<body class="min-h-full bg-[#F8FAFC] flex items-center justify-center p-4 sm:p-8">
    <div class="w-full max-w-4xl bg-white rounded-3xl shadow-xl shadow-slate-200/70 border border-slate-200/80 overflow-hidden grid grid-cols-1 lg:grid-cols-12">
        {{-- Panel Kiri Identitas UCIC --}}
        <div class="lg:col-span-5 panel-ucic-navy text-white p-8 sm:p-10 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -right-20 -top-20 w-64 h-64 rounded-full bg-[#004B9B]/50 blur-2xl"></div>
            <div class="absolute -left-16 -bottom-16 w-56 h-56 rounded-full bg-amber-400/20 blur-2xl"></div>

            <div class="relative z-10">
                <div class="inline-flex items-center p-2.5 px-3.5 rounded-2xl bg-white shadow-sm mb-8">
                    <img src="{{ asset('images/logo-ucic.png') }}" alt="Logo Universitas CIC" class="h-10 w-auto object-contain"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                    <span style="display:none;" class="font-extrabold text-[#004B9B] text-sm">UCIC — Universitas CIC</span>
                </div>

                <h2 class="text-2xl font-extrabold leading-snug tracking-tight">
                    Sistem Informasi Kepegawaian & Penggajian Terpadu.
                </h2>
                <p class="mt-4 text-xs sm:text-sm text-blue-100/90 leading-relaxed">
                    Pusat kendali data Dosen & Tenaga Kependidikan, kalkulasi otomatis Internal CIC & SERDOS, potongan BPJS, rencana peninjauan gaji, hingga pelaporan keuangan.
                </p>
            </div>

            <div class="relative z-10 mt-10 pt-5 border-t border-white/15 grid grid-cols-2 gap-4 text-xs">
                <div>
                    <div class="text-amber-300 font-bold">Model Akses</div>
                    <div class="text-blue-100 mt-0.5">Unified SUPER USER</div>
                </div>
                <div>
                    <div class="text-amber-300 font-bold">Integritas Data</div>
                    <div class="text-blue-100 mt-0.5">Audit Trail & Histori</div>
                </div>
            </div>
        </div>

        {{-- Form Login --}}
        <div class="lg:col-span-7 p-8 sm:p-12 flex flex-col justify-center">
            <div class="max-w-sm w-full mx-auto">
                <div class="mb-7">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold bg-blue-50 text-[#004B9B] mb-3">
                        Portal Keuangan & Pimpinan UCIC
                    </span>
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Masuk ke SIMPEG</h1>
                    <p class="text-xs text-slate-500 mt-1">Gunakan email dan password akun SUPER USER terdaftar.</p>
                </div>

                @if (session('status'))
                    <div class="mb-5 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-medium text-emerald-800">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-medium text-rose-800">{{ $errors->first() }}</div>
                @endif

                <form action="{{ route('login.submit') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="block text-xs font-bold text-slate-600 mb-1.5">Email Institusi</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="keuangan@ucic.ac.id"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-900 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none transition">
                    </div>

                    <div x-data="{ showPass: false }">
                        <label for="password" class="block text-xs font-bold text-slate-600 mb-1.5">Password</label>
                        <div class="relative">
                            <input id="password" :type="showPass ? 'text' : 'password'" name="password" required placeholder="Masukkan password"
                                   class="w-full px-3.5 py-2.5 pr-11 rounded-xl border border-slate-300 text-sm text-slate-900 focus:border-[#004B9B] focus:ring-2 focus:ring-blue-500/15 outline-none transition">
                            <button type="button"
                                    @click="showPass = !showPass"
                                    :aria-label="showPass ? 'Sembunyikan password' : 'Lihat password'"
                                    :title="showPass ? 'Sembunyikan password' : 'Lihat password'"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1.5 rounded-lg text-slate-400 hover:text-[#004B9B] hover:bg-slate-100/80 transition cursor-pointer">
                                {{-- Ikon Mata (Password Tersembunyi) --}}
                                <svg x-show="!showPass" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                {{-- Ikon Mata Dicoret (Password Terlihat) --}}
                                <svg x-show="showPass" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-[#004B9B] focus:ring-[#004B9B]">
                        <span>Ingat sesi login saya</span>
                    </label>

                    <button type="submit"
                            class="btn-ucic-login w-full py-3 px-4 rounded-xl font-bold text-sm shadow-sm flex items-center justify-center gap-2 cursor-pointer">
                        <span>Masuk ke Dashboard</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                        </svg>
                    </button>
                </form>

                <p class="mt-8 text-center text-[11px] text-slate-400">
                    © {{ date('Y') }} Universitas Catur Insan Cendekia Cirebon
                </p>
            </div>
        </div>
    </div>
</body>
</html>