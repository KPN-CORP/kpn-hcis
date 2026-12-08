<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BusinessTripTaxiExport implements
    FromCollection,
    WithMapping,
    WithHeadings,
    ShouldAutoSize,
    WithStyles
{
    protected $taxiData;

    public function __construct($taxiData)
    {
        $this->taxiData = $taxiData;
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
        $sheet->getStyle('A1:E1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 12,
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            ],
        ]);
    }
}
