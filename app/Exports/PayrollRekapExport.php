<?php

namespace App\Exports;

use App\Models\DataPegawai;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PayrollRekapExport extends DefaultValueBinder implements
    FromCollection,
    WithHeadings,
    WithMapping,
    WithColumnFormatting,
    WithCustomValueBinder,
    WithStyles,
    WithEvents
{
    private const RUPIAH_FORMAT = '"Rp "#,##0;-"Rp "#,##0;"Rp "0';

    private const SKS_FORMAT = '#,##0.##';

    private const TEXT_COLUMNS = ['D', 'E', 'S'];

    private const CURRENCY_COLUMNS = [
        'U', 'V', 'W', 'X', 'Y',
        'AA', 'AB', 'AC', 'AD', 'AE', 'AF',
        'AG', 'AH', 'AI', 'AJ', 'AK', 'AL', 'AM', 'AN', 'AO',
        'AP', 'AQ', 'AR', 'AS', 'AT',
    ];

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
            'THP Reguler (Akhir Bulan)',
            'THP Tambahan (Tgl 5)',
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
            (string) $row->periode,
            (string) $row->jenis_pegawai,
            (string) $row->nip_nik_yayasan,
            $row->nidn_nidk_nuptk ? (string) $row->nidn_nidk_nuptk : '-',
            (string) $row->nama,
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
            $row->no_rekening ? (string) $row->no_rekening : '-',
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
            (float) $row->thp_reguler,
            (float) $row->thp_tambahan,
            (float) $row->take_home_pay,
            (float) $row->total_iuran_yayasan,
            (float) $row->total_biaya_pegawai,
        ];
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (in_array($cell->getColumn(), self::TEXT_COLUMNS, true) && $cell->getRow() > 1) {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function columnFormats(): array
    {
        $formats = [
            'D' => '@',
            'E' => '@',
            'S' => '@',
            'Z' => self::SKS_FORMAT,
        ];

        foreach (self::CURRENCY_COLUMNS as $col) {
            $formats[$col] = self::RUPIAH_FORMAT;
        }

        return $formats;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0B2A5B'],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastCol = 'AT';
                $lastDataRow = $this->rowNumber + 1;

                // Tinggi header & freeze baris header atas saja (tanpa freeze kolom samping)
                $sheet->getRowDimension(1)->setRowHeight(28);
                $sheet->freezePane('A2');

                if ($lastDataRow >= 2) {
                    $sheet->setAutoFilter("A1:{$lastCol}{$lastDataRow}");

                    // Alignment kolom data
                    $sheet->getStyle("A2:C{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("J2:K{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("P2:P{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("D2:I{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    $sheet->getStyle("L2:O{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    $sheet->getStyle("Q2:T{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    $sheet->getStyle("U2:{$lastCol}{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                    // Zebra striping halus & tinggi baris nyaman
                    for ($r = 2; $r <= $lastDataRow; $r++) {
                        $sheet->getRowDimension($r)->setRowHeight(21);
                        if ($r % 2 === 1) {
                            $sheet->getStyle("A{$r}:{$lastCol}{$r}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('F8FAFC');
                        }
                    }

                    // Baris GRAND TOTAL otomatis dengan rumus Excel =SUM(...)
                    $totalRow = $lastDataRow + 1;
                    $sheet->getRowDimension($totalRow)->setRowHeight(24);
                    $sheet->setCellValue("A{$totalRow}", "GRAND TOTAL ({$this->rowNumber} PEGAWAI)");
                    $sheet->mergeCells("A{$totalRow}:T{$totalRow}");
                    $sheet->getStyle("A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                    $sheet->setCellValue("Z{$totalRow}", "=SUM(Z2:Z{$lastDataRow})");
                    $sheet->getStyle("Z{$totalRow}")->getNumberFormat()->setFormatCode(self::SKS_FORMAT);

                    foreach (self::CURRENCY_COLUMNS as $col) {
                        $sheet->setCellValue("{$col}{$totalRow}", "=SUM({$col}2:{$col}{$lastDataRow})");
                        $sheet->getStyle("{$col}{$totalRow}")->getNumberFormat()->setFormatCode(self::RUPIAH_FORMAT);
                    }

                    $sheet->getStyle("A{$totalRow}:{$lastCol}{$totalRow}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0B2A5B']],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'EFF6FF'],
                        ],
                        'alignment' => [
                            'vertical' => Alignment::VERTICAL_CENTER,
                        ],
                    ]);
                    $sheet->getStyle("U{$totalRow}:{$lastCol}{$totalRow}")
                        ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                    // Border rapi untuk seluruh tabel
                    $sheet->getStyle("A1:{$lastCol}{$totalRow}")->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color' => ['rgb' => 'CBD5E1'],
                            ],
                        ],
                        'alignment' => [
                            'vertical' => Alignment::VERTICAL_CENTER,
                        ],
                    ]);
                }

                // Lebar kolom lega agar format "Rp ..." tidak berubah jadi ###
                $lastColIndex = Coordinate::columnIndexFromString($lastCol);
                for ($i = 1; $i <= $lastColIndex; $i++) {
                    $col = Coordinate::stringFromColumnIndex($i);
                    if (in_array($col, self::CURRENCY_COLUMNS, true)) {
                        $sheet->getColumnDimension($col)->setAutoSize(false);
                        $sheet->getColumnDimension($col)->setWidth(in_array($col, ['AD', 'AF', 'AP', 'AQ', 'AR', 'AT'], true) ? 21 : 18);
                    } elseif ($col === 'Z') {
                        $sheet->getColumnDimension($col)->setAutoSize(false);
                        $sheet->getColumnDimension($col)->setWidth(14);
                    } else {
                        $sheet->getColumnDimension($col)->setAutoSize(true);
                    }
                }
            },
        ];
    }
}