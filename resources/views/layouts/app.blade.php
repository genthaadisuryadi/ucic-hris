<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SIMPEG & Payroll UCIC</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-50 text-slate-800" x-data="{ mobileMenuOpen: false }">
@php
    $masterGroups = [
        'Organisasi & Akademik' => [
            'fakultas' => 'Fakultas',
            'program_studi' => 'Program Studi',
            'unit' => 'Unit Kerja',
            'jenjang_pendidikan' => 'Jenjang Pendidikan',
        ],
        'Kepegawaian & Jabatan' => [
            'status_kepegawaian' => 'Status Kepegawaian',
            'status_keaktifan' => 'Status Keaktifan',
            'jabatan_fungsional' => 'Jabatan Akademik (JAD)',
            'pangkat_golongan' => 'Pangkat / Golongan',
            'jabatan_struktural' => 'Jabatan Struktural',
            'tugas_tambahan_fungsional' => 'Tugas Tambahan',
            'jenis_sk' => 'Jenis SK',
        ],
        'Penggajian & Sistem' => [
            'komponen_penggajian' => 'Komponen Penggajian',
            'parameter' => 'Parameter Tarif & Sistem',
        ],
    ];
    $isMasterRoute = request()->routeIs('master-data.*');
    $activeMasterCategory = request()->query('category', 'unit');
@endphp

<div class="min-h-full flex">
    {{-- Backdrop Mobile --}}
    <div
        x-show="mobileMenuOpen"
        x-cloak
        @click="mobileMenuOpen = false"
        x-transition:enter="transition-opacity ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-xs lg:hidden"
    ></div>

    {{-- Sidebar Desktop & Drawer Mobile --}}
    <aside
        :class="mobileMenuOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed inset-y-0 left-0 z-50 w-72 bg-white border-r border-slate-200/90 flex flex-col transition-transform duration-200 ease-out lg:static lg:inset-auto"
    >
        {{-- Brand Header --}}
        <div class="h-18 px-5 flex items-center justify-between border-b border-slate-100 shrink-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-[#0B2A5B] text-white flex items-center justify-center shadow-sm ring-2 ring-amber-400/50 group-hover:scale-105 transition">
                    <span class="font-extrabold text-sm tracking-tight">UCIC</span>
                </div>
                <div>
                    <div class="text-sm font-extrabold text-[#0B2A5B] leading-tight tracking-tight">SIMPEG & Payroll</div>
                    <div class="text-[11px] font-medium text-amber-600">Universitas CIC Cirebon</div>
                </div>
            </a>
            <button @click="mobileMenuOpen = false" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 overflow-y-auto px-3.5 py-4 space-y-6">
            {{-- Menu Utama --}}
            <div>
                <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Operasional Utama</p>
                <div class="space-y-1">
                    <a href="{{ route('dashboard') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('dashboard') ? 'bg-[#0B2A5B] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('dashboard') ? 'text-amber-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/>
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    <a href="{{ route('pegawai.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('pegawai.*') ? 'bg-[#0B2A5B] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('pegawai.*') ? 'text-amber-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>
                        </svg>
                        <span>Data Pegawai & Payroll</span>
                    </a>

                    <a href="{{ route('peninjauan-gaji.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('peninjauan-gaji.*') ? 'bg-[#0B2A5B] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('peninjauan-gaji.*') ? 'text-amber-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941"/>
                        </svg>
                        <span>Peninjauan Gaji</span>
                    </a>

                    <a href="{{ route('laporan.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('laporan.*') ? 'bg-[#0B2A5B] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('laporan.*') ? 'text-amber-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                        </svg>
                        <span>Laporan Gaji & Tunjangan</span>
                    </a>
                </div>
            </div>

            {{-- Master Data Terkelompok (Tidak Menumpuk!) --}}
            <div x-data="{ openMaster: {{ $isMasterRoute ? 'true' : 'false' }} }">
                <button
                    type="button"
                    @click="openMaster = !openMaster"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-sm font-semibold transition {{ $isMasterRoute ? 'bg-blue-50 text-[#0B2A5B]' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                >
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0 {{ $isMasterRoute ? 'text-blue-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 0v3.75m-16.5-3.75v3.75m16.5 0v3.75C20.25 16.153 16.556 18 12 18s-8.25-1.847-8.25-4.125v-3.75"/>
                        </svg>
                        <span>Master Data</span>
                    </span>
                    <svg :class="openMaster ? 'rotate-180' : ''" class="w-4 h-4 text-slate-400 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                    </svg>
                </button>

                <div x-show="openMaster" x-cloak x-transition class="mt-2 ml-3 pl-3 border-l border-slate-200 space-y-3">
                    @foreach($masterGroups as $groupTitle => $items)
                        <div>
                            <div class="px-2 mb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $groupTitle }}</div>
                            <div class="space-y-0.5">
                                @foreach($items as $catKey => $catLabel)
                                    @php $isCatActive = $isMasterRoute && $activeMasterCategory === $catKey; @endphp
                                    <a href="{{ route('master-data.index', ['category' => $catKey]) }}"
                                       class="block px-2.5 py-1.5 rounded-lg text-xs font-medium transition {{ $isCatActive ? 'bg-[#0B2A5B] text-white font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                        {{ $catLabel }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Pengaturan & Audit --}}
            <div>
                <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Pengaturan & Audit</p>
                <div class="space-y-1">
                    <a href="{{ route('users.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('users.*') ? 'bg-[#0B2A5B] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('users.*') ? 'text-amber-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                        </svg>
                        <span>Akun Super Admin</span>
                    </a>

                    <a href="{{ route('account.password.edit') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('account.password.*') ? 'bg-[#0B2A5B] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('account.password.*') ? 'text-amber-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                        </svg>
                        <span>Keamanan Password</span>
                    </a>

                    <a href="{{ route('audit-logs.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('audit-logs.*') ? 'bg-[#0B2A5B] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('audit-logs.*') ? 'text-amber-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Audit Log</span>
                    </a>
                </div>
            </div>
        </nav>

        {{-- Profile Footer --}}
        <div class="p-3.5 border-t border-slate-100 bg-slate-50/70">
            <div class="flex items-center gap-3 px-2 py-1.5">
                <div class="w-9 h-9 rounded-full bg-blue-100 text-[#0B2A5B] font-bold text-xs flex items-center justify-center shrink-0">
                    {{ strtoupper(substr(auth()->user()->name ?? 'SU', 0, 2)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-bold text-slate-900 truncate">{{ auth()->user()->name }}</div>
                    <div class="text-[11px] text-slate-500 truncate">SUPER USER</div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" title="Keluar" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex-1 flex flex-col min-w-0">
        {{-- Sticky Top Header --}}
        <header class="sticky top-0 z-30 h-18 bg-white/90 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button
                    type="button"
                    @click="mobileMenuOpen = true"
                    class="lg:hidden p-2 -ml-2 rounded-xl text-slate-600 hover:bg-slate-100"
                    aria-label="Buka navigasi"
                >
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                    </svg>
                </button>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg font-extrabold text-slate-900 truncate tracking-tight">
                        @yield('page_title', 'Dashboard')
                    </h1>
                    @hasSection('page_subtitle')
                        <p class="text-xs text-slate-500 truncate">@yield('page_subtitle')</p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                @yield('header_actions')
            </div>
        </header>

        {{-- Content Area --}}
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1600px] w-full mx-auto space-y-6">
            {{-- Flash Status --}}
            @if (session('status'))
                <div x-data="{ show: true }" x-show="show" x-transition
                     class="flex items-start justify-between gap-3 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 shadow-xs">
                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <p class="text-sm font-medium">{{ session('status') }}</p>
                    </div>
                    <button @click="show = false" class="text-emerald-600 hover:text-emerald-900 text-xs font-bold">Tutup</button>
                </div>
            @endif

            {{-- Flash Validation Errors --}}
            @if ($errors->any())
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 shadow-xs">
                    <div class="flex items-center gap-2 font-bold text-sm text-rose-800 mb-1.5">
                        <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                        </svg>
                        <span>Periksa kembali input berikut:</span>
                    </div>
                    <ul class="list-disc list-inside text-xs space-y-1 text-rose-700">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>