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
    <style>
        .ucic-sidebar {
            width: 264px;
            transition: width 200ms cubic-bezier(0.22, 1, 0.36, 1), transform 200ms ease-out;
        }
        .ucic-desktop-toggle {
            display: none;
        }
        .ucic-nav-icon {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
        }
        .ucic-kbd {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            border-radius: 5px;
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            color: #94A3B8;
            font-size: 10px;
            font-weight: 600;
            line-height: 1;
            flex-shrink: 0;
        }
        .ucic-notif-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 20px;
            height: 20px;
            padding: 0 5px;
            border-radius: 9999px;
            background-color: #EF4444;
            color: #FFFFFF;
            font-size: 11px;
            font-weight: 700;
            line-height: 1;
            box-sizing: border-box;
            flex-shrink: 0;
        }
        .ucic-notif-badge-mini {
            position: absolute;
            top: 3px;
            right: 7px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 16px;
            height: 16px;
            padding: 0 3px;
            border-radius: 9999px;
            background-color: #EF4444;
            color: #FFFFFF;
            font-size: 9px;
            font-weight: 700;
            line-height: 1;
            border: 1.5px solid #F8FAFC;
            box-sizing: border-box;
        }
        @media (min-width: 1024px) {
            .ucic-sidebar {
                position: sticky;
                top: 0;
                height: 100vh;
                align-self: flex-start;
            }
            .ucic-sidebar.is-collapsed {
                width: 76px;
            }
            .ucic-desktop-toggle {
                display: inline-flex;
            }
        }
    </style>
</head>
<body
    class="min-h-full bg-white text-slate-800"
    x-data="{
        mobileMenuOpen: false,
        isDesktop: window.innerWidth >= 1024,
        sidebarCollapsed: localStorage.getItem('ucic_sidebar_collapsed') === '1',
        get isMini() {
            return this.isDesktop && this.sidebarCollapsed;
        },
        toggleSidebar() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('ucic_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
        },
        openSearchFromMini() {
            this.sidebarCollapsed = false;
            localStorage.setItem('ucic_sidebar_collapsed', '0');
            this.$nextTick(() => this.$refs.sidebarSearch?.focus());
        }
    }"
    @resize.window="isDesktop = window.innerWidth >= 1024"
>
@php
    $navPegawaiCount = \App\Models\DataPegawai::where(
        'periode',
        (string) \App\Models\MasterData::getParameterValue('periode_aktif', now()->format('Y-m'))
    )->count();

    $pendingReviewStatuses = [
        \App\Services\SalaryReviewService::STATUS_DRAFT,
        \App\Services\SalaryReviewService::STATUS_DIAJUKAN,
        \App\Services\SalaryReviewService::STATUS_DISETUJUI,
    ];

    $navReviewCount = \App\Models\DataPegawai::query()
        ->whereNotNull('rencana_peninjauan_gaji')
        ->get(['rencana_peninjauan_gaji'])
        ->filter(fn ($row) => in_array($row->rencana_peninjauan_gaji['status'] ?? null, $pendingReviewStatuses, true))
        ->count();

    $navClass = fn (bool $active) => $active
        ? 'bg-white text-[#0B2A5B] font-bold shadow-2xs ring-1 ring-slate-200/90'
        : 'text-slate-600 font-medium hover:bg-slate-200/50 hover:text-slate-900';

    $iconClass = fn (bool $active) => $active ? 'text-[#004B9B]' : 'text-slate-400';
@endphp

<div class="min-h-screen flex bg-white">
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
        class="fixed inset-0 z-40 bg-slate-900/35 backdrop-blur-xs lg:hidden"
    ></div>

    {{-- Sidebar Sticky Desktop & Drawer Mobile --}}
    <aside
        :class="[
            mobileMenuOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
            isMini ? 'is-collapsed' : ''
        ]"
        class="ucic-sidebar fixed inset-y-0 left-0 z-50 bg-[#F8FAFC] border-r border-slate-200/80 flex flex-col shrink-0"
    >
        {{-- Header Sidebar: Logo Resmi UCIC (Hilang saat Tertutup) & 1 Tombol Toggle Tetap di Atas --}}
        <div
            style="height: 72px;"
            :class="isMini ? 'justify-center px-2' : 'justify-between px-4'"
            class="flex items-center gap-2 border-b border-slate-200/80 shrink-0"
        >
            <a
                x-show="!isMini"
                href="{{ route('dashboard') }}"
                title="SIMPEG & Payroll UCIC"
                class="flex items-center min-w-0 group"
            >
                <img
                    src="{{ asset('images/logo-ucic.png') }}"
                    alt="Logo Universitas CIC"
                    style="height: 44px; width: auto; max-width: 185px;"
                    class="object-contain"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                >
                <div style="display:none;" class="items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-[#004B9B] text-white flex items-center justify-center font-extrabold text-xs ring-2 ring-amber-400/70">UCIC</div>
                    <div class="leading-tight">
                        <div class="text-sm font-extrabold text-[#0B2A5B]">UCIC HRIS</div>
                        <div class="text-[10px] font-semibold text-amber-600">SIMPEG & Payroll</div>
                    </div>
                </div>
            </a>

            {{-- 1 Tombol Toggle Tetap di Area Header Sidebar (Tidak Pindah Posisi) --}}
            <button
                type="button"
                @click="toggleSidebar()"
                :title="isMini ? 'Buka Sidebar' : 'Tutup Sidebar'"
                :aria-label="isMini ? 'Buka Sidebar' : 'Tutup Sidebar'"
                style="width: 34px; height: 34px;"
                class="ucic-desktop-toggle items-center justify-center rounded-lg border border-slate-200/90 bg-white hover:bg-blue-50/70 text-slate-500 hover:text-[#004B9B] transition shrink-0 cursor-pointer"
            >
                <svg x-show="!isMini" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.75 19.5l-7.5-7.5 7.5-7.5m-6 15L5.25 12l7.5-7.5"/>
                </svg>
                <svg x-show="isMini" x-cloak width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 4.5l7.5 7.5-7.5 7.5m-6-15l7.5 7.5-7.5 7.5"/>
                </svg>
            </button>

            {{-- Tombol Tutup Drawer Mobile --}}
            <button @click="mobileMenuOpen = false" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:bg-slate-200/60 hover:text-slate-700 cursor-pointer" aria-label="Tutup menu">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Quick Search & Input Pegawai --}}
        <div :class="isMini ? 'px-2.5' : 'px-3.5'" class="pt-3.5 pb-2 space-y-2 shrink-0">
            {{-- Search Full (Expanded) --}}
            <form
                x-show="!isMini"
                action="{{ route('pegawai.index') }}"
                method="GET"
                class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg bg-white border border-slate-200/90 focus-within:border-[#004B9B] focus-within:ring-2 focus-within:ring-blue-500/15 transition"
            >
                <svg width="16" height="16" class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                </svg>
                <input
                    type="text"
                    name="search"
                    x-ref="sidebarSearch"
                    @keydown.window="if ($event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) { $event.preventDefault(); if (isMini) { openSearchFromMini(); } else { $refs.sidebarSearch?.focus(); } }"
                    placeholder="Cari pegawai..."
                    class="flex-1 min-w-0 bg-transparent border-0 p-0 text-xs text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-0"
                >
                <kbd class="ucic-kbd">/</kbd>
            </form>

            {{-- Search Icon Only (Collapsed) --}}
            <button
                x-show="isMini"
                x-cloak
                type="button"
                @click="openSearchFromMini()"
                title="Cari pegawai (/)"
                style="height: 36px;"
                class="w-full flex items-center justify-center rounded-lg bg-white hover:bg-blue-50/60 border border-slate-200/90 text-slate-500 hover:text-[#004B9B] transition cursor-pointer"
            >
                <svg width="16" height="16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                </svg>
            </button>

            {{-- Input Pegawai Baru --}}
            <a
                href="{{ route('pegawai.create') }}"
                title="Input Pegawai Baru"
                :class="isMini ? 'justify-center px-0' : 'gap-2 px-3'"
                style="height: 36px;"
                class="w-full flex items-center rounded-lg bg-white hover:bg-blue-50/60 border border-slate-200/90 text-xs font-bold text-[#0B2A5B] shadow-2xs transition"
            >
                <span class="w-4 h-4 rounded-full border border-[#004B9B] text-[#004B9B] flex items-center justify-center text-xs leading-none shrink-0">+</span>
                <span x-show="!isMini" class="truncate">Input Pegawai Baru</span>
            </a>
        </div>

        {{-- Navigation --}}
        <nav :class="isMini ? 'px-2.5' : 'px-3'" class="flex-1 overflow-y-auto py-3 space-y-5">
            {{-- Operasional --}}
            <div>
                <p x-show="!isMini" class="px-2.5 mb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Operasional</p>
                <div class="space-y-1">
                    <a
                        href="{{ route('dashboard') }}"
                        title="Dashboard"
                        :class="isMini ? 'justify-center px-0' : 'justify-between px-2.5'"
                        style="min-height: 38px;"
                        class="flex items-center rounded-lg text-[13px] transition {{ $navClass(request()->routeIs('dashboard')) }}"
                    >
                        <span class="flex items-center gap-2.5 min-w-0">
                            <svg width="18" height="18" class="ucic-nav-icon {{ $iconClass(request()->routeIs('dashboard')) }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/>
                            </svg>
                            <span x-show="!isMini" class="truncate">Dashboard</span>
                        </span>
                    </a>

                    <a
                        href="{{ route('pegawai.index') }}"
                        title="Data Pegawai ({{ $navPegawaiCount }})"
                        :class="isMini ? 'justify-center px-0' : 'justify-between px-2.5'"
                        style="min-height: 38px;"
                        class="flex items-center rounded-lg text-[13px] transition {{ $navClass(request()->routeIs('pegawai.*')) }}"
                    >
                        <span class="flex items-center gap-2.5 min-w-0">
                            <svg width="18" height="18" class="ucic-nav-icon {{ $iconClass(request()->routeIs('pegawai.*')) }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>
                            </svg>
                            <span x-show="!isMini" class="truncate">Data Pegawai</span>
                        </span>
                        <span x-show="!isMini" class="text-[11px] font-semibold tabular-nums {{ request()->routeIs('pegawai.*') ? 'text-[#004B9B]' : 'text-slate-400' }}">{{ $navPegawaiCount }}</span>
                    </a>

                    <a
                        href="{{ route('peninjauan-gaji.index') }}"
                        title="Peninjauan Gaji{{ $navReviewCount > 0 ? ' (' . $navReviewCount . ' belum selesai)' : '' }}"
                        :class="isMini ? 'justify-center px-0' : 'justify-between px-2.5'"
                        style="min-height: 38px;"
                        class="relative flex items-center rounded-lg text-[13px] transition {{ $navClass(request()->routeIs('peninjauan-gaji.*')) }}"
                    >
                        <span class="flex items-center gap-2.5 min-w-0">
                            <svg width="18" height="18" class="ucic-nav-icon {{ $iconClass(request()->routeIs('peninjauan-gaji.*')) }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941"/>
                            </svg>
                            <span x-show="!isMini" class="truncate">Peninjauan Gaji</span>
                        </span>
                        @if($navReviewCount > 0)
                            <span
                                x-show="!isMini"
                                title="{{ $navReviewCount }} usulan menunggu proses/penerapan"
                                class="ucic-notif-badge tabular-nums"
                            >{{ $navReviewCount > 99 ? '99+' : $navReviewCount }}</span>

                            <span
                                x-show="isMini"
                                x-cloak
                                class="ucic-notif-badge-mini tabular-nums"
                            >{{ $navReviewCount > 9 ? '9+' : $navReviewCount }}</span>
                        @endif
                    </a>

                    <a
                        href="{{ route('laporan.index') }}"
                        title="Laporan Gaji"
                        :class="isMini ? 'justify-center px-0' : 'justify-between px-2.5'"
                        style="min-height: 38px;"
                        class="flex items-center rounded-lg text-[13px] transition {{ $navClass(request()->routeIs('laporan.*')) }}"
                    >
                        <span class="flex items-center gap-2.5 min-w-0">
                            <svg width="18" height="18" class="ucic-nav-icon {{ $iconClass(request()->routeIs('laporan.*')) }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                            </svg>
                            <span x-show="!isMini" class="truncate">Laporan Gaji</span>
                        </span>
                    </a>
                </div>
            </div>

            {{-- Pemisah Halus saat Mode Simbol --}}
            <div x-show="isMini" x-cloak class="border-t border-slate-200/80 mx-2"></div>

            {{-- Referensi Sistem --}}
            <div>
                <p x-show="!isMini" class="px-2.5 mb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Referensi</p>
                <div class="space-y-1">
                    <a
                        href="{{ route('master-data.index') }}"
                        title="Master Data (13 kategori)"
                        :class="isMini ? 'justify-center px-0' : 'justify-between px-2.5'"
                        style="min-height: 38px;"
                        class="flex items-center rounded-lg text-[13px] transition {{ $navClass(request()->routeIs('master-data.*')) }}"
                    >
                        <span class="flex items-center gap-2.5 min-w-0">
                            <svg width="18" height="18" class="ucic-nav-icon {{ $iconClass(request()->routeIs('master-data.*')) }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375"/>
                            </svg>
                            <span x-show="!isMini" class="truncate">Master Data</span>
                        </span>
                        <span x-show="!isMini" class="text-[11px] font-semibold tabular-nums {{ request()->routeIs('master-data.*') ? 'text-[#004B9B]' : 'text-slate-400' }}">13</span>
                    </a>
                </div>
            </div>

            {{-- Pemisah Halus saat Mode Simbol --}}
            <div x-show="isMini" x-cloak class="border-t border-slate-200/80 mx-2"></div>

            {{-- Pengaturan & Audit --}}
            <div>
                <p x-show="!isMini" class="px-2.5 mb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Pengaturan & Audit</p>
                <div class="space-y-1">
                    <a
                        href="{{ route('users.index') }}"
                        title="Akun Super Admin"
                        :class="isMini ? 'justify-center px-0' : 'gap-2.5 px-2.5'"
                        style="min-height: 38px;"
                        class="flex items-center rounded-lg text-[13px] transition {{ $navClass(request()->routeIs('users.*')) }}"
                    >
                        <svg width="18" height="18" class="ucic-nav-icon {{ $iconClass(request()->routeIs('users.*')) }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                        </svg>
                        <span x-show="!isMini" class="truncate">Akun Super Admin</span>
                    </a>

                    <a
                        href="{{ route('account.password.edit') }}"
                        title="Keamanan Password"
                        :class="isMini ? 'justify-center px-0' : 'gap-2.5 px-2.5'"
                        style="min-height: 38px;"
                        class="flex items-center rounded-lg text-[13px] transition {{ $navClass(request()->routeIs('account.password.*')) }}"
                    >
                        <svg width="18" height="18" class="ucic-nav-icon {{ $iconClass(request()->routeIs('account.password.*')) }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                        </svg>
                        <span x-show="!isMini" class="truncate">Keamanan Password</span>
                    </a>

                    <a
                        href="{{ route('audit-logs.index') }}"
                        title="Audit Log"
                        :class="isMini ? 'justify-center px-0' : 'gap-2.5 px-2.5'"
                        style="min-height: 38px;"
                        class="flex items-center rounded-lg text-[13px] transition {{ $navClass(request()->routeIs('audit-logs.*')) }}"
                    >
                        <svg width="18" height="18" class="ucic-nav-icon {{ $iconClass(request()->routeIs('audit-logs.*')) }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span x-show="!isMini" class="truncate">Audit Log</span>
                    </a>
                </div>
            </div>
        </nav>

        {{-- Profile Footer --}}
        <div class="p-3 border-t border-slate-200/80 bg-[#F8FAFC] shrink-0">
            <div :class="isMini ? 'flex-col gap-2 px-0 py-1' : 'gap-2.5 px-2 py-1.5 hover:bg-white'" class="flex items-center rounded-lg transition">
                <div
                    title="{{ auth()->user()->name }} ({{ auth()->user()->email }})"
                    class="w-8 h-8 rounded-full bg-[#004B9B] text-amber-300 font-extrabold text-[11px] flex items-center justify-center shrink-0"
                >
                    {{ strtoupper(substr(auth()->user()->name ?? 'SU', 0, 2)) }}
                </div>
                <div x-show="!isMini" class="min-w-0 flex-1">
                    <div class="text-xs font-bold text-slate-900 truncate">{{ auth()->user()->name }}</div>
                    <div class="text-[10px] text-slate-500 truncate">{{ auth()->user()->email }}</div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" title="Keluar" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                        <svg width="16" height="16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex-1 flex flex-col min-w-0 bg-white">
        {{-- Sticky Top Header Hairline --}}
        <header style="height: 72px;" class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                {{-- Tombol Drawer Mobile --}}
                <button
                    type="button"
                    @click="mobileMenuOpen = true"
                    class="lg:hidden p-2 -ml-2 rounded-lg text-slate-600 hover:bg-slate-100 cursor-pointer"
                    aria-label="Buka navigasi"
                >
                    <svg width="20" height="20" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                    </svg>
                </button>

                <div class="min-w-0">
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-base sm:text-lg font-extrabold text-slate-900 truncate tracking-tight">
                            @yield('page_title', 'Dashboard')
                        </h1>
                        <span class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-slate-100 text-[11px] font-medium text-slate-500">
                            <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>
                            {{ now()->translatedFormat('l, d F Y') }}
                        </span>
                    </div>
                    @hasSection('page_subtitle')
                        <p class="text-xs text-slate-500 truncate mt-0.5">@yield('page_subtitle')</p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @yield('header_actions')
            </div>
        </header>

        {{-- Content Area --}}
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1600px] w-full mx-auto space-y-6">
            @if (session('status'))
                <div x-data="{ show: true }" x-show="show" x-transition
                     class="flex items-start justify-between gap-3 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-900">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                        <p class="text-xs sm:text-sm font-medium">{{ session('status') }}</p>
                    </div>
                    <button @click="show = false" class="text-emerald-700 hover:text-emerald-950 text-xs font-bold cursor-pointer">Tutup</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="px-4 py-3 rounded-xl bg-rose-50 border border-rose-200/80 text-rose-900">
                    <div class="font-bold text-xs text-rose-800 mb-1">Periksa kembali input berikut:</div>
                    <ul class="list-disc list-inside text-xs space-y-0.5 text-rose-700">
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