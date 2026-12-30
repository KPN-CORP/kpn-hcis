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

class BusinessTripCAExport implements
    FromCollection,
    WithMapping,
    WithHeadings,
    ShouldAutoSize,
    WithStyles,
    WithTitle,
    WithColumnWidths
{
    protected $caData;

    public function __construct($caData)
    {
        $this->caData = $caData;
    }

    public function title(): string
    {
        return 'CA';
    }

    public function columnWidths(): array
    {
        return [
            'H' => 60,
            'O' => 60,
            'P' => 60,
        ];
    }

    public function collection()
    {
        return $this->caData;
    }

    public function map($ca): array
    {
        return [
            $ca->no_sppd,
            $ca->no_ca,
            $ca->type_ca,
            $ca->unit,
            $ca->contribution_level_code,
            $ca->destination,
            $ca->others_location,
            $ca->ca_needs,
            $ca->start_date,
            $ca->end_date,
            $ca->date_required,
            $ca->declare_estimate,
            $ca->total_days,
            $ca->ca_paid_date,
            $ca->detail_ca,
            $ca->declare_ca,
            $ca->total_ca,
            $ca->total_real,
            $ca->total_cost,
            $ca->approval_status,
            $ca->approval_sett,
            $ca->approval_extend,
            $ca->reason_extend,
            $ca->ca_note,
            $ca->ca_status,
        ];
    }

    public function headings(): array
    {
        return [
            'No SPPD',
            'No CA',
            'Type CA',
            'Unit',
            'Contribution Level Code',
            'Destination',
            'Others Location',
            'Keperluan',
            'Start Date',
            'End Date',
            'Date Required',
            'Declare Estimate',
            'Total Days',
            'CA Paid Date',
            'Detail CA',
            'Detail Deklarasi CA',
            'Total CA',
            'Total Real',
            'Total Cost',
            'Approval Status',
            'Approval Deklarasi Status',
            'Approval Extend Status',
            'Reason Extend',
            'CA Note',
            'CA Status',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:Y1')->applyFromArray([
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
