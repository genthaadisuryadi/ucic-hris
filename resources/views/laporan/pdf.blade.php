<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Gaji {{ $jenis }} Periode {{ $periode }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1E293B; margin: 16px; }
        h1 { font-size: 14px; color: #0B2A5B; margin: 0; }
        .sub { font-size: 9px; color: #64748B; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #0B2A5B; color: #FFF; padding: 6px 5px; text-align: left; font-size: 8px; }
        td { padding: 5px; border-bottom: 1px solid #E2E8F0; }
        .num { text-align: right; white-space: nowrap; }
        tfoot td { background: #F1F5F9; font-weight: bold; border-top: 2px solid #0B2A5B; }
    </style>
</head>
<body>
@php $rp = fn ($v) => number_format((float) $v, 0, ',', '.'); @endphp
<h1>LAPORAN GAJI & TUNJANGAN {{ $jenis }} — UNIVERSITAS CIC</h1>
<div class="sub">Periode: <strong>{{ $periode }}</strong> · Dicetak: {{ $printedAt }}</div>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Nama / NIP</th>
            <th>{{ $jenis === 'DOSEN' ? 'Prodi & JAD' : 'Unit Kerja' }}</th>
            <th>Status</th>
            <th>Masa Kerja</th>
            <th class="num">Gaji Pokok</th>
            @if($jenis === 'DOSEN')
                <th class="num">Internal (CIC)</th>
                <th class="num">SERDOS</th>
            @endif
            <th class="num">Bruto</th>
            <th class="num">Potongan</th>
            <th class="num">THP</th>
            <th class="num">Iuran Yayasan</th>
            <th class="num">Total Biaya</th>
        </tr>
    </thead>
    <tbody>
        @foreach($rows as $i => $r)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td><strong>{{ $r->nama }}</strong><br>{{ $r->nip_nik_yayasan }}</td>
                <td>{{ $jenis === 'DOSEN' ? ($r->program_studi . ' / ' . ($r->jabatan_fungsional ?? '-')) : ($r->unit ?? '-') }}</td>
                <td>{{ $r->status_kepegawaian }}</td>
                <td>{{ $r->masa_kerja ?? '-' }}</td>
                <td class="num">{{ $rp($r->gaji_pokok) }}</td>
                @if($jenis === 'DOSEN')
                    <td class="num">{{ $rp($r->total_penghasilan_internal) }}</td>
                    <td class="num">{{ $rp($r->total_serdos) }}</td>
                @endif
                <td class="num">{{ $rp($r->total_penghasilan) }}</td>
                <td class="num">{{ $rp($r->total_potongan) }}</td>
                <td class="num"><strong>{{ $rp($r->take_home_pay) }}</strong></td>
                <td class="num">{{ $rp($r->total_iuran_yayasan) }}</td>
                <td class="num"><strong>{{ $rp($r->total_biaya_pegawai) }}</strong></td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="5">TOTAL ({{ $rows->count() }} Pegawai)</td>
            <td class="num">{{ $rp($rows->sum('gaji_pokok')) }}</td>
            @if($jenis === 'DOSEN')
                <td class="num">{{ $rp($rows->sum('total_penghasilan_internal')) }}</td>
                <td class="num">{{ $rp($rows->sum('total_serdos')) }}</td>
            @endif
            <td class="num">{{ $rp($rows->sum('total_penghasilan')) }}</td>
            <td class="num">{{ $rp($rows->sum('total_potongan')) }}</td>
            <td class="num">{{ $rp($rows->sum('take_home_pay')) }}</td>
            <td class="num">{{ $rp($rows->sum('total_iuran_yayasan')) }}</td>
            <td class="num">{{ $rp($rows->sum('total_biaya_pegawai')) }}</td>
        </tr>
    </tfoot>
</table>
</body>
</html>