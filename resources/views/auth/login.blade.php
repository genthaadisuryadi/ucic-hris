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
</head>
<body class="min-h-full bg-slate-50 flex items-center justify-center p-4 sm:p-8">
    <div class="w-full max-w-5xl bg-white rounded-3xl shadow-xl shadow-slate-200/70 border border-slate-200/80 overflow-hidden grid grid-cols-1 lg:grid-cols-12">
        {{-- Panel Branding UCIC --}}
        <div class="lg:col-span-5 bg-[#0B2A5B] text-white p-8 sm:p-10 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -right-20 -top-20 w-64 h-64 rounded-full bg-blue-500/20 blur-2xl"></div>
            <div class="absolute -left-16 -bottom-16 w-56 h-56 rounded-full bg-amber-400/20 blur-2xl"></div>

            <div class="relative z-10">
                <div class="inline-flex items-center gap-3 mb-8">
                    <div class="w-11 h-11 rounded-2xl bg-white text-[#0B2A5B] font-extrabold text-sm flex items-center justify-center shadow-md ring-2 ring-amber-400">
                        UCIC
                    </div>
                    <div>
                        <div class="font-extrabold text-base tracking-tight">SIMPEG & Payroll</div>
                        <div class="text-xs text-amber-300 font-medium">Universitas Catur Insan Cendekia</div>
                    </div>
                </div>

                <h2 class="text-2xl sm:text-3xl font-extrabold leading-snug tracking-tight">
                    Sistem Informasi Kepegawaian & Penggajian Terpadu.
                </h2>
                <p class="mt-4 text-sm text-blue-100/90 leading-relaxed">
                    Kelola data Dosen & Tenaga Kependidikan, kalkulasi otomatis penghasilan internal & SERDOS, potongan BPJS, rencana peninjauan gaji, serta laporan keuangan dalam satu pusat kendali.
                </p>
            </div>

            <div class="relative z-10 mt-10 pt-6 border-t border-white/15 grid grid-cols-2 gap-4 text-xs">
                <div>
                    <div class="text-amber-300 font-bold">Arsitektur Akses</div>
                    <div class="text-blue-100 mt-0.5">Unified SUPER USER</div>
                </div>
                <div>
                    <div class="text-amber-300 font-bold">Keamanan Sesi</div>
                    <div class="text-blue-100 mt-0.5">Audit Trail & Proteksi Aktif</div>
                </div>
            </div>
        </div>

        {{-- Form Login --}}
        <div class="lg:col-span-7 p-8 sm:p-12 flex flex-col justify-center">
            <div class="max-w-md w-full mx-auto">
                <div class="mb-8">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-[#0B2A5B] border border-blue-100 mb-3">
                        Portal Resmi Keuangan & Pimpinan
                    </span>
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Masuk ke Sistem</h1>
                    <p class="text-sm text-slate-500 mt-1">Gunakan email dan password akun SUPER USER terdaftar.</p>
                </div>

                @if (session('status'))
                    <div class="mb-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-medium text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs font-medium text-rose-800">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('login.submit') }}" method="POST" class="space-y-5">
                    @csrf
                    <div>
                        <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Email Institusi</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            placeholder="nama@ucic.ac.id"
                            class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#0B2A5B] focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                        >
                    </div>

                    <div x-data="{ showPass: false }">
                        <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Password</label>
                        <div class="relative">
                            <input
                                id="password"
                                :type="showPass ? 'text' : 'password'"
                                name="password"
                                required
                                placeholder="Masukkan password akun"
                                class="w-full px-4 py-3 pr-16 rounded-xl border border-slate-300 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#0B2A5B] focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                            >
                            <button
                                type="button"
                                @click="showPass = !showPass"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-500 hover:text-[#0B2A5B]"
                                x-text="showPass ? 'Sembunyi' : 'Lihat'"
                            ></button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-[#0B2A5B] focus:ring-[#0B2A5B]">
                            <span>Ingat sesi saya</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        class="w-full py-3.5 px-5 rounded-xl bg-[#0B2A5B] hover:bg-blue-900 text-white font-bold text-sm shadow-md shadow-blue-950/15 transition flex items-center justify-center gap-2 cursor-pointer"
                    >
                        <span>Masuk ke Dashboard</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                        </svg>
                    </button>
                </form>

                <p class="mt-8 text-center text-xs text-slate-400">
                    © {{ date('Y') }} Universitas Catur Insan Cendekia Cirebon — SIMPEG & Payroll v2.0
                </p>
            </div>
        </div>
    </div>
</body>
</html>