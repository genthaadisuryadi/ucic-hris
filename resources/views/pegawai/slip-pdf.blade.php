<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji — {{ $pegawai->nama }} ({{ $pegawai->periode }})</title>
    <style>
        @page {
            margin: 18mm 16mm 16mm 16mm;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 10.5px;
            color: #1E293B;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table {
            border-bottom: 2.5px solid #0B2A5B;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .logo-cell {
            width: 55%;
            vertical-align: middle;
        }
        .logo-img {
            height: 44px;
            width: auto;
        }
        .doc-title-cell {
            width: 45%;
            text-align: right;
            vertical-align: middle;
        }
        .doc-title {
            font-size: 15px;
            font-weight: bold;
            color: #0B2A5B;
            letter-spacing: 0.5px;
            margin: 0;
        }
        .doc-sub {
            font-size: 10px;
            color: #64748B;
            margin-top: 2px;
        }
        .badge-periode {
            display: inline-block;
            margin-top: 5px;
            padding: 3px 9px;
            background-color: #FEF3C7;
            color: #92400E;
            font-size: 9.5px;
            font-weight: bold;
            border-radius: 4px;
        }
        .info-box {
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 14px;
        }
        .info-table td {
            padding: 2.5px 4px;
            vertical-align: top;
            font-size: 10px;
        }
        .info-label {
            color: #64748B;
            width: 18%;
        }
        .info-val {
            color: #0F172A;
            font-weight: bold;
            width: 32%;
        }
        .section-grid td.col-half {
            width: 49%;
            vertical-align: top;
        }
        .section-grid td.col-gap {
            width: 2%;
        }
        .card-header {
            background-color: #0B2A5B;
            color: #FFFFFF;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 6px 10px;
        }
        .card-header-potongan {
            background-color: #9F1239;
            color: #FFFFFF;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 6px 10px;
        }
        .detail-table {
            border: 1px solid #E2E8F0;
            margin-bottom: 12px;
        }
        .detail-table td {
            padding: 5px 10px;
            border-bottom: 1px solid #F1F5F9;
            font-size: 10px;
        }
        .detail-table tr:last-child td {
            border-bottom: none;
        }
        .text-right {
            text-align: right;
            white-space: nowrap;
        }
        .row-subtotal {
            background-color: #F8FAFC;
            font-weight: bold;
        }
        .row-serdos {
            background-color: #FFFBEB;
            color: #92400E;
            font-weight: bold;
        }
        .row-total {
            background-color: #EFF6FF;
            color: #0B2A5B;
            font-weight: bold;
            font-size: 10.5px;
        }
        .row-total-potongan {
            background-color: #FFF1F2;
            color: #9F1239;
            font-weight: bold;
            font-size: 10.5px;
        }
        .thp-box {
            background-color: #0B2A5B;
            color: #FFFFFF;
            padding: 12px 15px;
            border-radius: 6px;
            margin-top: 6px;
            margin-bottom: 14px;
        }
        .thp-label {
            font-size: 9.5px;
            color: #FCD34D;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            font-weight: bold;
        }
        .thp-amount {
            font-size: 18px;
            font-weight: bold;
            color: #FFFFFF;
            margin-top: 2px;
        }
        .bank-info {
            text-align: right;
            font-size: 9.5px;
            color: #DBEAFE;
        }
        .bank-info strong {
            color: #FFFFFF;
        }
        .yayasan-box {
            border: 1px solid #E2E8F0;
            background-color: #F8FAFC;
            padding: 8px 12px;
            margin-bottom: 18px;
            font-size: 9.5px;
            color: #475569;
        }
        .yayasan-box strong {
            color: #0B2A5B;
        }
        .sign-table td {
            width: 50%;
            vertical-align: top;
            font-size: 10px;
        }
        .sign-space {
            height: 46px;
        }
        .footer-note {
            margin-top: 16px;
            padding-top: 8px;
            border-top: 1px dashed #CBD5E1;
            font-size: 8.5px;
            color: #94A3B8;
            text-align: center;
        }
    </style>
</head>
<body>
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $logoPath = public_path('images/logo-ucic.png');
    $logoBase64 = file_exists($logoPath)
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
        : null;
@endphp

{{-- Kop Slip Gaji --}}
<table class="header-table">
    <tr>
        <td class="logo-cell">
            @if($logoBase64)
                <img src="{{ $logoBase64 }}" alt="Logo Universitas CIC" class="logo-img">
            @else
                <div style="font-size: 15px; font-weight: bold; color: #004B9B;">UNIVERSITAS CATUR INSAN CENDEKIA</div>
            @endif
            <div style="font-size: 9px; color: #64748B; margin-top: 3px;">
                Jl. Kesambi No. 202, Kota Cirebon, Jawa Barat · Bagian Keuangan &amp; SDM
            </div>
        </td>
        <td class="doc-title-cell">
            <div class="doc-title">SLIP GAJI PEGAWAI</div>
            <div class="doc-sub">Dokumen Rahasia — SIMPEG &amp; Payroll UCIC</div>
            <span class="badge-periode">Periode {{ $pegawai->periode }}</span>
        </td>
    </tr>
</table>

{{-- Identitas Pegawai --}}
<div class="info-box">
    <table class="info-table">
        <tr>
            <td class="info-label">Nama Pegawai</td>
            <td class="info-val">{{ $pegawai->nama }}</td>
            <td class="info-label">Jenis / Status</td>
            <td class="info-val">{{ $pegawai->jenis_pegawai }} · {{ $pegawai->status_kepegawaian }}</td>
        </tr>
        <tr>
            <td class="info-label">NIP / NIK Yayasan</td>
            <td class="info-val">{{ $pegawai->nip_nik_yayasan }}</td>
            <td class="info-label">Penempatan</td>
            <td class="info-val">
                @if($pegawai->jenis_pegawai === 'DOSEN')
                    {{ $pegawai->fakultas ?? '-' }} / {{ $pegawai->program_studi ?? '-' }}
                @else
                    {{ $pegawai->unit ?? '-' }}
                @endif
            </td>
        </tr>
        <tr>
            <td class="info-label">Masa Kerja</td>
            <td class="info-val">{{ $pegawai->masa_kerja ?? '-' }}</td>
            <td class="info-label">Jabatan Struktural</td>
            <td class="info-val">{{ $pegawai->jabatan_struktural ?: '-' }}</td>
        </tr>
        @if($pegawai->jenis_pegawai === 'DOSEN')
            <tr>
                <td class="info-label">NIDN / NIDK</td>
                <td class="info-val">{{ $pegawai->nidn_nidk_nuptk ?: '-' }}</td>
                <td class="info-label">JAD &amp; Masa JAD</td>
                <td class="info-val">
                    {{ $pegawai->jabatan_fungsional ?: '-' }}
                    @if($pegawai->masa_jad)
                        ({{ $pegawai->masa_jad }})
                    @endif
                </td>
            </tr>
        @endif
    </table>
</div>

{{-- Rincian Penghasilan & Potongan (2 Kolom) --}}
<table class="section-grid">
    <tr>
        <td class="col-half">
            <div class="card-header">Rincian Penghasilan</div>
            <table class="detail-table">
                <tr>
                    <td>Gaji Pokok</td>
                    <td class="text-right">{{ $rp($pegawai->gaji_pokok) }}</td>
                </tr>
                <tr>
                    <td>Tunjangan Fungsional</td>
                    <td class="text-right">{{ $rp($pegawai->tunj_fungsional) }}</td>
                </tr>
                <tr>
                    <td>Tunjangan Struktural</td>
                    <td class="text-right">{{ $rp($pegawai->tunj_struktural) }}</td>
                </tr>
                <tr>
                    <td>Tunjangan Kos</td>
                    <td class="text-right">{{ $rp($pegawai->tunj_kos) }}</td>
                </tr>
                <tr>
                    <td>Tunjangan Kehadiran</td>
                    <td class="text-right">{{ $rp($pegawai->tunj_kehadiran) }}</td>
                </tr>
                @if($pegawai->jenis_pegawai === 'DOSEN')
                    <tr>
                        <td>Honor Kelebihan ({{ $pegawai->kelebihan_mengajar_sks }} SKS)</td>
                        <td class="text-right">{{ $rp($pegawai->honor_kelebihan_mengajar) }}</td>
                    </tr>
                    <tr>
                        <td>Honor Bimbingan &amp; Penguji</td>
                        <td class="text-right">{{ $rp($pegawai->honor_bimbingan_penguji) }}</td>
                    </tr>
                @endif
                <tr>
                    <td>Tunjangan Lainnya</td>
                    <td class="text-right">{{ $rp($pegawai->tunj_lain) }}</td>
                </tr>
                <tr class="row-subtotal">
                    <td>Total Penghasilan Internal (CIC)</td>
                    <td class="text-right">{{ $rp($pegawai->total_penghasilan_internal) }}</td>
                </tr>
                @if($pegawai->jenis_pegawai === 'DOSEN')
                    <tr class="row-serdos">
                        <td>Tunjangan SERDOS</td>
                        <td class="text-right">{{ $rp($pegawai->total_serdos) }}</td>
                    </tr>
                @endif
                <tr class="row-total">
                    <td>Total Penghasilan Bruto</td>
                    <td class="text-right">{{ $rp($pegawai->total_penghasilan) }}</td>
                </tr>
            </table>
        </td>

        <td class="col-gap"></td>

        <td class="col-half">
            <div class="card-header-potongan">Rincian Potongan</div>
            <table class="detail-table">
                <tr>
                    <td>BPJS Kesehatan Karyawan</td>
                    <td class="text-right">{{ $rp($pegawai->bpjs_kesehatan_1) }}</td>
                </tr>
                <tr>
                    <td>BPJS JHT Karyawan</td>
                    <td class="text-right">{{ $rp($pegawai->bpjs_jht_2) }}</td>
                </tr>
                <tr>
                    <td>BPJS JP Karyawan</td>
                    <td class="text-right">{{ $rp($pegawai->bpjs_jp_1) }}</td>
                </tr>
                <tr>
                    <td>PPh 21</td>
                    <td class="text-right">{{ $rp($pegawai->pph21) }}</td>
                </tr>
                <tr>
                    <td>Koperasi</td>
                    <td class="text-right">{{ $rp($pegawai->koperasi) }}</td>
                </tr>
                <tr>
                    <td>Pinjaman / Kasbon</td>
                    <td class="text-right">{{ $rp($pegawai->pinjaman_kasbon) }}</td>
                </tr>
                <tr>
                    <td>Potongan Absensi</td>
                    <td class="text-right">{{ $rp($pegawai->potongan_absensi) }}</td>
                </tr>
                <tr>
                    <td>Potongan Lainnya</td>
                    <td class="text-right">{{ $rp($pegawai->potongan_lain) }}</td>
                </tr>
                <tr class="row-total-potongan">
                    <td>Total Potongan</td>
                    <td class="text-right">{{ $rp($pegawai->total_potongan) }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

{{-- Kotak Take-Home Pay --}}
<div class="thp-box">
    <table>
        <tr>
            <td style="width: 55%; vertical-align: middle;">
                <div class="thp-label">Take-Home Pay (Gaji Bersih Diterima)</div>
                <div class="thp-amount">{{ $rp($pegawai->take_home_pay) }}</div>
            </td>
            <td style="width: 45%; vertical-align: middle;" class="bank-info">
                <div>Transfer ke Rekening:</div>
                <div><strong>{{ $pegawai->nama_bank ?: '-' }} · {{ $pegawai->no_rekening ?: '-' }}</strong></div>
                <div>a.n. {{ $pegawai->atas_nama_rekening ?: $pegawai->nama }}</div>
            </td>
        </tr>
    </table>
</div>

{{-- Informasi Iuran Tanggungan Yayasan --}}
<div class="yayasan-box">
    <strong>Informasi Iuran Tanggungan Yayasan (Non-Potongan Gaji):</strong>
    BPJS Kesehatan {{ $rp($pegawai->iuran_bpjs_kesehatan_4) }} ·
    JHT {{ $rp($pegawai->iuran_jht_37) }} ·
    JP {{ $rp($pegawai->iuran_jp_2) }} ·
    JKK {{ $rp($pegawai->iuran_jkk_024) }} ·
    JKM {{ $rp($pegawai->iuran_jkm_03) }} ·
    <strong>Total Iuran Yayasan: {{ $rp($pegawai->total_iuran_yayasan) }}</strong>
</div>

{{-- Tanda Tangan --}}
<table class="sign-table">
    <tr>
        <td>
            <div>Diterima oleh,</div>
            <div class="sign-space"></div>
            <div><strong>{{ $pegawai->nama }}</strong></div>
            <div style="font-size: 9px; color: #64748B;">NIP. {{ $pegawai->nip_nik_yayasan }}</div>
        </td>
        <td style="text-align: right;">
            <div>Cirebon, {{ now()->translatedFormat('d F Y') }}</div>
            <div>Bagian Keuangan &amp; SDM UCIC</div>
            <div class="sign-space"></div>
            <div><strong>Tim Keuangan &amp; SDM</strong></div>
            <div style="font-size: 9px; color: #64748B;">Universitas Catur Insan Cendekia</div>
        </td>
    </tr>
</table>

<div class="footer-note">
    Dicetak melalui Sistem Informasi Kepegawaian &amp; Penggajian (SIMPEG) UCIC pada {{ $printedAt }} · Dokumen sah tanpa tanda tangan basah jika diterbitkan sistem resmi.
</div>
</body>
</html>