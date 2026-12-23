<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ImportHometripPlafondFailedExport implements
    FromArray,
    WithHeadings,
    WithStyles,
    WithEvents
{
    /**
     * @return \Illuminate\Support\Collection
     */
    protected $failedRows;

    public function __construct(array $failedRows)
    {
        $this->failedRows = $failedRows;
    }

    public function array(): array
    {
        return $this->failedRows;
    }

    public function headings(): array
    {
        return [
            "No",
            "Employee Name",
            "Employee ID",
            "Period",
            "Quota",
            "Error Message",
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                "font" => [
                    "bold" => true,
                    "color" => [
                        "argb" => "FFFFFFFF",
                    ],
                ],
                "fill" => [
                    "fillType" =>
                        \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    "startColor" => [
                        "argb" => "228B22",
                    ],
                ],
                "alignment" => [
                    "horizontal" =>
                        \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    "vertical" =>
                        \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
                "borders" => [
                    "allBorders" => [
                        "borderStyle" =>
                            \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    ],
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();
                $highestColumn = $sheet->getHighestColumn();

                $sheet
                    ->getStyle("A1:" . $highestColumn . $highestRow)
                    ->applyFromArray([
                        "borders" => [
                            "allBorders" => [
                                "borderStyle" =>
                                    \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            ],
                        ],
                    ]);

                $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
                    $highestColumn,
                );

                for ($col = 1; $col <= $highestColumnIndex; $col++) {
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
                        $col,
                    );

                    $sheet->getColumnDimension($columnLetter)->setAutoSize(true);
                }

                $sheet
                    ->getStyle("B1:B" . $highestRow)
                    ->getNumberFormat()
                    ->setFormatCode(
                        \PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT,
                    );

                $note = "Silahkan Upload file ini saja setelah revisi, karena data sebelumnya telah berhasil, dan hapus note ini.";
                $noteRow = $highestRow + 2;

                $sheet->setCellValue("A" . $noteRow, $note);
                $sheet->mergeCells(
                    "A" . $noteRow . ":" . $highestColumn . $noteRow,
                );

                $sheet
                    ->getStyle("A" . $noteRow)
                    ->getAlignment()
                    ->setHorizontal(
                        \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    );
            },
        ];
    }
}
