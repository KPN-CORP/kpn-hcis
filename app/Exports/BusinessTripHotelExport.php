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

class BusinessTripHotelExport implements
    FromCollection,
    WithMapping,
    WithHeadings,
    ShouldAutoSize,
    WithStyles,
    WithTitle,
    WithColumnWidths
{
    protected $hotelData;

    public function __construct($hotelData)
    {
        $this->hotelData = $hotelData;
    }

    public function title(): string
    {
        return 'Hotel';
    }

    public function columnWidths(): array
    {
        return [
            'F' => 60,
            'O' => 100,
        ];
    }

    public function collection()
    {
        return $this->hotelData;
    }

    public function map($hotel): array
    {
        return [
            $hotel->no_sppd,
            $hotel->no_htl,
            $hotel->unit,
            $hotel->contribution_level_code,
            $hotel->nama_htl,
            $hotel->lokasi_htl,
            $hotel->jmlkmr_htl,
            $hotel->bed_htl,
            $hotel->tgl_masuk_htl,
            $hotel->tgl_keluar_htl,
            $hotel->total_hari,
            $hotel->booking_code,
            $hotel->booking_price,
            $hotel->approval_status,
            $hotel->description,
        ];
    }

    public function headings(): array
    {
        return [
            'No SPPD',
            'No Hotel',
            'Unit',
            'Contribution Level Code',
            'Nama Hotel',
            'Lokasi Hotel',
            'Jumlah Kamar',
            'Bed',
            'Tanggal Masuk',
            'Tanggal Keluar',
            'Total Hari',
            'Booking Code',
            'Booking Price',
            'Approval Status',
            'Description',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:O1')->applyFromArray([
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
