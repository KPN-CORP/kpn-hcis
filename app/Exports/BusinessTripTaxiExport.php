<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BusinessTripTaxiExport implements
    FromCollection,
    WithMapping,
    WithHeadings,
    ShouldAutoSize,
    WithStyles,
    WithTitle,
    WithColumnWidths
{
    protected $taxiData;

    public function __construct($taxiData)
    {
        $this->taxiData = $taxiData;
    }

    public function title(): string
    {
        return 'Taxi';
    }

    public function columnWidths(): array
    {
        return [
            'E' => 60,
        ];
    }

    public function collection()
    {
        return $this->taxiData;
    }

    public function map($taxi): array
    {
        return [
            $taxi->no_sppd,
            $taxi->no_vt,
            $taxi->unit,
            $taxi->nominal_vt,
            $taxi->vt_detail,
            $taxi->keeper_vt,
            $taxi->approval_status,
        ];
    }

    public function headings(): array
    {
        return [
            'No SPPD',
            'No Taxi',
            'Unit',
            'Nominal Taksi',
            'Detail',
            'Keeper',
            'Approval Status',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:G1')->applyFromArray([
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
