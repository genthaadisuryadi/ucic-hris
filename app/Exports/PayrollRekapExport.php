<?php

namespace App\Exports;

use App\Models\DataPegawai;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PayrollRekapExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    private int $rowNumber = 0;

    public function __construct(
        private readonly ?string $periode = null,
        private readonly ?string $jenisPegawai = null,
        private readonly ?string $search = null
    ) {}

    public function collection(): Collection
    {
        return DataPegawai::query()
            ->when($this->periode, fn ($q) => $q->where('periode', $this->periode))
            ->when($this->jenisPegawai, fn ($q) => $q->where('jenis_pegawai', $this->jenisPegawai))
            ->when($this->search, function ($q) {
                $term = trim((string) $this->search);
                $q->where(function ($sub) use ($term) {
                    $sub->where('nama', 'like', "%{$term}%")
                        ->orWhere('nip_nik_yayasan', 'like', "%{$term}%")
                        ->orWhere('nidn_nidk_nuptk', 'like', "%{$term}%");
                });
            })
            ->orderBy('jenis_pegawai')
            ->orderBy('nama')
            ->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Periode',
            'Jenis Pegawai',
            'NIP / NIK Yayasan',
            'NIDN / NIDK / NUPTK',
            'Nama Lengkap',
            'Fakultas / Unit Kerja',
            'Program Studi',
            'Status Kepegawaian',
            'Status Keaktifan',
            'Pendidikan',
            'Jabatan Fungsional (JAD)',
            'Jabatan Struktural',
            'Tugas Tambahan Fungsional',
            'Dokumen SK',
            'SERDOS',
            'Masa Kerja',
            'Nama Bank',
            'No. Rekening',
            'Atas Nama Rekening',
            'Gaji Pokok',
            'Tunjangan Fungsional',
            'Tunjangan Struktural',
            'Tunjangan Kos',
            'Tunjangan Kehadiran',
            'SKS Kelebihan',
            'Honor Kelebihan Mengajar',
            'Honor Bimbingan/Penguji',
            'Tunjangan Lainnya',
            'Total Penghasilan Internal (CIC)',
            'Total SERDOS',
            'Total Penghasilan Bruto',
            'BPJS Kes Karyawan',
            'BPJS JHT Karyawan',
            'BPJS JP Karyawan',
            'PPh 21',
            'Koperasi',
            'Pinjaman/Kasbon',
            'Potongan Absensi',
            'Potongan Lain',
            'Total Potongan',
            'Take-Home Pay (THP)',
            'Total Iuran Yayasan',
            'Total Biaya Pegawai',
        ];
    }

    public function map($row): array
    {
        $this->rowNumber++;
        $dokSk = trim(($row->jenis_sk ?? '').($row->nomor_sk ? ' - '.$row->nomor_sk : ''));

        return [
            $this->rowNumber,
            $row->periode,
            $row->jenis_pegawai,
            $row->nip_nik_yayasan,
            $row->nidn_nidk_nuptk ?? '-',
            $row->nama,
            $row->jenis_pegawai === 'DOSEN' ? ($row->fakultas ?? '-') : ($row->unit ?? '-'),
            $row->jenis_pegawai === 'DOSEN' ? ($row->program_studi ?? '-') : '-',
            $row->status_kepegawaian ?? '-',
            $row->status_keaktifan ?? '-',
            $row->jenjang_pendidikan ?? '-',
            $row->jenis_pegawai === 'DOSEN' ? ($row->jabatan_fungsional ?? '-') : '-',
            $row->jabatan_struktural ?? '-',
            $row->tugas_tambahan_fungsional ?? '-',
            $dokSk !== '' ? $dokSk : '-',
            $row->jenis_pegawai === 'DOSEN' ? ($row->serdos ?? 'Belum') : '-',
            $row->masa_kerja ?? '-',
            $row->nama_bank ?? '-',
            $row->no_rekening ? "'{$row->no_rekening}" : '-',
            $row->atas_nama_rekening ?? '-',
            (float) $row->gaji_pokok,
            (float) $row->tunj_fungsional,
            (float) $row->tunj_struktural,
            (float) $row->tunj_kos,
            (float) $row->tunj_kehadiran,
            (float) $row->kelebihan_mengajar_sks,
            (float) $row->honor_kelebihan_mengajar,
            (float) $row->honor_bimbingan_penguji,
            (float) $row->tunj_lain,
            (float) $row->total_penghasilan_internal,
            (float) $row->total_serdos,
            (float) $row->total_penghasilan,
            (float) $row->bpjs_kesehatan_1,
            (float) $row->bpjs_jht_2,
            (float) $row->bpjs_jp_1,
            (float) $row->pph21,
            (float) $row->koperasi,
            (float) $row->pinjaman_kasbon,
            (float) $row->potongan_absensi,
            (float) $row->potongan_lain,
            (float) $row->total_potongan,
            (float) $row->take_home_pay,
            (float) $row->total_iuran_yayasan,
            (float) $row->total_biaya_pegawai,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => '0F294A'],
                ],
            ],
        ];
    }
}