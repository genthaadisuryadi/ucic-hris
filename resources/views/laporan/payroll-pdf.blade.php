<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Export Payroll PDF — {{ $periodeLabel }}</title>
    <style>
        @page {
            margin: 18mm 16mm 18mm 16mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #0F172A;
            line-height: 1.45;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #0B2A5B;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .brand-title {
            font-size: 14px;
            font-weight: bold;
            color: #0B2A5B;
            letter-spacing: 0.3px;
        }
        .brand-sub {
            font-size: 9px;
            color: #475569;
            margin-top: 2px;
        }
        .doc-title {
            font-size: 13px;
            font-weight: bold;
            color: #0B2A5B;
            text-align: right;
            text-transform: uppercase;
        }
        .doc-meta {
            font-size: 9px;
            color: #475569;
            text-align: right;
            margin-top: 3px;
        }
        .summary-bar {
            width: 100%;
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            margin-bottom: 12px;
            border-collapse: collapse;
        }
        .summary-bar td {
            padding: 7px 10px;
            font-size: 9.5px;
        }
        .summary-label {
            color: #64748B;
            font-size: 8.5px;
            text-transform: uppercase;
            display: block;
        }
        .summary-value {
            font-weight: bold;
            color: #0B2A5B;
            font-size: 10.5px;
        }
        table.payroll-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        table.payroll-table thead th {
            background-color: #0B2A5B;
            color: #FFFFFF;
            font-size: 9.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 8px 10px;
            border: 1px solid #0B2A5B;
        }
        table.payroll-table tbody td {
            padding: 7px 10px;
            border: 1px solid #CBD5E1;
            font-size: 9.5px;
            vertical-align: middle;
        }
        table.payroll-table tbody tr:nth-child(even) {
            background-color: #F8FAFC;
        }
        table.payroll-table tfoot td {
            background-color: #EFF6FF;
            color: #0B2A5B;
            font-weight: bold;
            font-size: 10px;
            padding: 9px 10px;
            border: 1px solid #94A3B8;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .bank-sub {
            font-size: 8px;
            color: #64748B;
            display: block;
            margin-top: 1px;
        }
        .sign-table {
            width: 100%;
            margin-top: 26px;
            border-collapse: collapse;
        }
        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 9.5px;
        }
        .sign-space {
            height: 52px;
        }
        .footer-note {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #E2E8F0;
            font-size: 8px;
            color: #64748B;
            text-align: center;
        }
    </style>
</head>
<body>
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
@endphp

<table class="header-table">
    <tr>
        <td style="width: 60%; vertical-align: top;">
            <div class="brand-title">UNIVERSITAS CATUR INSAN CENDEKIA</div>
            <div class="brand-sub">Jl. Kesambi No. 202, Kota Cirebon, Jawa Barat · Bagian Keuangan &amp; SDM</div>
        </td>
        <td style="width: 40%; vertical-align: top;">
            <div class="doc-title">Daftar Transfer Payroll</div>
            <div class="doc-meta">Periode {{ $periodeLabel }} ({{ $periode }})</div>
        </td>
    </tr>
</table>

<table class="summary-bar">
    <tr>
        <td style="width: 34%;">
            <span class="summary-label">Kategori &amp; Sumber Data</span>
            <span class="summary-value">{{ $jenisLabel }} · {{ $sourceLabel }}</span>
        </td>
        <td style="width: 30%;">
            <span class="summary-label">Jumlah Pegawai</span>
            <span class="summary-value">{{ $rows->count() }} Orang</span>
        </td>
        <td style="width: 36%;" class="text-right">
            <span class="summary-label">Grand Total (Take-Home Pay)</span>
            <span class="summary-value">{{ $rp($grandTotal) }}</span>
        </td>
    </tr>
</table>

<table class="payroll-table">
    <thead>
        <tr>
            <th class="text-center" style="width: 7%;">No</th>
            <th class="text-left" style="width: 43%;">Nama Pegawai</th>
            <th class="text-left" style="width: 26%;">Nomor Rekening</th>
            <th class="text-right" style="width: 24%;">Total</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $idx => $row)
            <tr>
                <td class="text-center">{{ $idx + 1 }}</td>
                <td class="text-left" style="font-weight: bold;">{{ $row->nama }}</td>
                <td class="text-left">
                    <span class="mono">{{ $row->no_rekening ?: '-' }}</span>
                    @if(! empty($row->nama_bank))
                        <span class="bank-sub">{{ $row->nama_bank }}</span>
                    @endif
                </td>
                <td class="text-right" style="font-weight: bold;">{{ $rp($row->take_home_pay) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="text-center" style="padding: 18px; color: #64748B;">
                    Tidak ada data payroll untuk periode {{ $periodeLabel }}.
                </td>
            </tr>
        @endforelse
    </tbody>
    @if($rows->isNotEmpty())
        <tfoot>
            <tr>
                <td colspan="3" class="text-right">GRAND TOTAL TAKE-HOME PAY ({{ $rows->count() }} PEGAWAI)</td>
                <td class="text-right">{{ $rp($grandTotal) }}</td>
            </tr>
        </tfoot>
    @endif
</table>

<table class="sign-table">
    <tr>
        <td>
            Disiapkan oleh,<br>
            <strong>Bagian Keuangan &amp; SDM</strong>
            <div class="sign-space"></div>
            ______________________________
        </td>
        <td>
            Cirebon, {{ now()->translatedFormat('d F Y') }}<br>
            Menyetujui, <strong>Pimpinan / Yayasan</strong>
            <div class="sign-space"></div>
            ______________________________
        </td>
    </tr>
</table>

<div class="footer-note">
    Dicetak melalui Sistem Informasi Kepegawaian &amp; Penggajian (UCIC HRIS) pada {{ $printedAt }} · Kolom Total merupakan nominal Take-Home Pay (THP).
</div>

</body>
</html>