<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BusinessTripMessExport implements
    FromCollection,
    WithMapping,
    WithHeadings,
    ShouldAutoSize,
    WithStyles,
    WithTitle
{
    protected $messData;

    public function __construct($messData)
    {
        $this->messData = $messData;
    }

    public function title(): string
    {
        return 'Mess';
    }

    public function collection()
    {
        return $this->messData;
    }

    public function map($mess): array
    {
        return [
            $mess->no_sppd,
            $mess->no_mess,
            $mess->unit,
            $mess->contribution_level_code,
            $mess->lokasi_mess,
            $mess->jmlkmr_mess,
            $mess->tgl_masuk_mess,
            $mess->tgl_keluar_mess,
            $mess->total_hari,
            $mess->approval_status,
        ];
    }

    public function headings(): array
    {
        return [
            'No SPPD',
            'No Mess',
            'Unit',
            'Contribution Level Code',
            'Lokasi Mess',
            'Jumlah Kamar',
            'Tanggal Masuk',
            'Tanggal Keluar',
            'Total Hari',
            'Approval Status',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:J1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 12,
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            ],
            "fill" => [
                "fillType" => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                "startColor" => [
                    "argb" => "FFCCFFCC", // Light green color
                ],
            ],
            "borders" => [
                "allBorders" => [
                    "borderStyle" =>
                        \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    "color" => ["argb" => "FF000000"], // Black border color
                ],
            ],
        ]);
    }
}
