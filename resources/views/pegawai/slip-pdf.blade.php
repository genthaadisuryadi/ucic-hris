<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji {{ $pegawai->nama }} ({{ $pegawai->periode }})</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1E293B; margin: 0; padding: 24px; }
        .header { border-bottom: 3px solid #0B2A5B; padding-bottom: 12px; margin-bottom: 16px; }
        .header-title { font-size: 16px; font-weight: bold; color: #0B2A5B; margin: 0; }
        .header-sub { font-size: 10px; color: #64748B; margin: 3px 0 0; }
        .badge { display: inline-block; background: #FEF3C7; color: #92400E; padding: 3px 8px; border-radius: 4px; font-weight: bold; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; }
        .meta td { padding: 3px 6px; vertical-align: top; }
        .box { border: 1px solid #CBD5E1; border-radius: 6px; margin-top: 14px; }
        .box-title { background: #0B2A5B; color: #FFFFFF; padding: 7px 10px; font-weight: bold; font-size: 11px; }
        .items td { padding: 5px 10px; border-bottom: 1px solid #E2E8F0; }
        .num { text-align: right; white-space: nowrap; }
        .total-row { background: #F1F5F9; font-weight: bold; }
        .thp-box { margin-top: 16px; background: #0B2A5B; color: #FFFFFF; padding: 12px 16px; }
        .thp-amount { font-size: 18px; font-weight: bold; color: #FCD34D; text-align: right; }
        .footer { margin-top: 28px; font-size: 10px; color: #475569; }
    </style>
</head>
<body>
@php $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.'); @endphp

<div class="header">
    <table>
        <tr>
            <td>
                <p class="header-title">UNIVERSITAS CATUR INSAN CENDEKIA (UCIC)</p>
                <p class="header-sub">Jl. Kesambi No. 202, Cirebon, Jawa Barat · Bagian Keuangan & SDM</p>
            </td>
            <td style="text-align: right;">
                <div style="font-size: 14px; font-weight: bold; color: #0B2A5B;">SLIP GAJI PEGAWAI</div>
                <div class="badge">PERIODE {{ $pegawai->periode }}</div>
            </td>
        </tr>
    </table>
</div>

<table class="meta">
    <tr>
        <td width="18%"><strong>Nama</strong></td><td width="32%">: {{ $pegawai->nama }}</td>
        <td width="20%"><strong>Jenis / Status</strong></td><td width="30%">: {{ $pegawai->jenis_pegawai }} ({{ $pegawai->status_kepegawaian }})</td>
    </tr>
    <tr>
        <td><strong>NIP / NIK</strong></td><td>: {{ $pegawai->nip_nik_yayasan }}</td>
        <td><strong>{{ $pegawai->jenis_pegawai === 'DOSEN' ? 'Fakultas / Prodi' : 'Unit Kerja' }}</strong></td>
        <td>: {{ $pegawai->jenis_pegawai === 'DOSEN' ? ($pegawai->fakultas . ' / ' . $pegawai->program_studi) : ($pegawai->unit ?? '-') }}</td>
    </tr>
    <tr>
        <td><strong>Masa Kerja</strong></td><td>: {{ $pegawai->masa_kerja ?? '-' }}</td>
        <td><strong>Rekening</strong></td><td>: {{ $pegawai->nama_bank ?: '-' }} — {{ $pegawai->no_rekening ?: '-' }}</td>
    </tr>
</table>

<table style="margin-top: 14px;">
    <tr>
        <td width="49%" style="vertical-align: top; padding-right: 8px;">
            <div class="box">
                <div class="box-title">A. RINCIAN PENGHASILAN</div>
                <table class="items">
                    <tr><td>Gaji Pokok</td><td class="num">{{ $rp($pegawai->gaji_pokok) }}</td></tr>
                    <tr><td>Tunjangan Fungsional</td><td class="num">{{ $rp($pegawai->tunj_fungsional) }}</td></tr>
                    <tr><td>Tunjangan Struktural</td><td class="num">{{ $rp($pegawai->tunj_struktural) }}</td></tr>
                    <tr><td>Tunjangan Kos</td><td class="num">{{ $rp($pegawai->tunj_kos) }}</td></tr>
                    <tr><td>Tunjangan Kehadiran</td><td class="num">{{ $rp($pegawai->tunj_kehadiran) }}</td></tr>
                    @if($pegawai->jenis_pegawai === 'DOSEN')
                        <tr><td>Honor Kelebihan ({{ $pegawai->kelebihan_mengajar_sks }} SKS)</td><td class="num">{{ $rp($pegawai->honor_kelebihan_mengajar) }}</td></tr>
                        <tr><td>Honor Bimbingan / Penguji</td><td class="num">{{ $rp($pegawai->honor_bimbingan_penguji) }}</td></tr>
                        <tr><td>Tunjangan SERDOS</td><td class="num">{{ $rp($pegawai->total_serdos) }}</td></tr>
                    @endif
                    <tr><td>Tunjangan Lainnya</td><td class="num">{{ $rp($pegawai->tunj_lain) }}</td></tr>
                    <tr class="total-row"><td>TOTAL PENGHASILAN</td><td class="num">{{ $rp($pegawai->total_penghasilan) }}</td></tr>
                </table>
            </div>
        </td>
        <td width="51%" style="vertical-align: top; padding-left: 8px;">
            <div class="box">
                <div class="box-title">B. RINCIAN POTONGAN</div>
                <table class="items">
                    <tr><td>BPJS Kesehatan Karyawan</td><td class="num">{{ $rp($pegawai->bpjs_kesehatan_1) }}</td></tr>
                    <tr><td>BPJS JHT Karyawan</td><td class="num">{{ $rp($pegawai->bpjs_jht_2) }}</td></tr>
                    <tr><td>BPJS JP Karyawan</td><td class="num">{{ $rp($pegawai->bpjs_jp_1) }}</td></tr>
                    <tr><td>PPh 21</td><td class="num">{{ $rp($pegawai->pph21) }}</td></tr>
                    <tr><td>Koperasi</td><td class="num">{{ $rp($pegawai->koperasi) }}</td></tr>
                    <tr><td>Pinjaman / Kasbon</td><td class="num">{{ $rp($pegawai->pinjaman_kasbon) }}</td></tr>
                    <tr><td>Potongan Absensi</td><td class="num">{{ $rp($pegawai->potongan_absensi) }}</td></tr>
                    <tr><td>Potongan Lainnya</td><td class="num">{{ $rp($pegawai->potongan_lain) }}</td></tr>
                    <tr class="total-row"><td>TOTAL POTONGAN</td><td class="num">{{ $rp($pegawai->total_potongan) }}</td></tr>
                </table>
            </div>
        </td>
    </tr>
</table>

<div class="thp-box">
    <table>
        <tr>
            <td>
                <div style="font-size: 12px; font-weight: bold;">TAKE-HOME PAY (GAJI BERSIH DITERIMA)</div>
                <div style="font-size: 9px; color: #CBD5E1;">Ditransfer ke {{ $pegawai->nama_bank ?: '-' }} {{ $pegawai->no_rekening ?: '-' }} a.n. {{ $pegawai->atas_nama_rekening ?: $pegawai->nama }}</div>
            </td>
            <td class="thp-amount">{{ $rp($pegawai->take_home_pay) }}</td>
        </tr>
    </table>
</div>

<div class="footer">
    <table>
        <tr>
            <td width="60%">
                <em>Dokumen ini dicetak secara otomatis oleh UCIC SIMPEG & Payroll System pada {{ $printedAt }}.</em><br>
                <em>Iuran BPJS Tanggungan Yayasan periode ini: {{ $rp($pegawai->total_iuran_yayasan) }}.</em>
            </td>
            <td width="40%" style="text-align: center;">
                Cirebon, {{ now()->translatedFormat('d F Y') }}<br>
                <strong>Bagian Keuangan & SDM UCIC</strong>
                <div style="height: 46px;"></div>
                <strong>( __________________________ )</strong>
            </td>
        </tr>
    </table>
</div>
</body>
</html>