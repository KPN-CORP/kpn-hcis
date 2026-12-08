<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BusinessTripTicketExport implements
    FromCollection,
    WithMapping,
    WithHeadings,
    ShouldAutoSize,
    WithStyles
{
    protected $ticketData;

    public function __construct($ticketData)
    {
        $this->ticketData = $ticketData;
    }

    public function collection()
    {
        return $this->ticketData;
    }

    public function map($ticket): array
    {
        return [
            $ticket->no_sppd,
            $ticket->no_tkt,
            $ticket->unit,
            $ticket->contribution_level_code,
            $ticket->jk_tkt,
            $ticket->np_tkt,
            $ticket->noktp_tkt,
            $ticket->tlp_tkt,
            $ticket->dari_tkt,
            $ticket->ke_tkt,
            $ticket->tgl_brkt_tkt,
            $ticket->jam_brkt_tkt,
            $ticket->tgl_plg_tkt,
            $ticket->jam_plg_tkt,
            $ticket->jenis_tkt,
            $ticket->type_tkt,
            $ticket->jns_dinas_tkt,
            $ticket->booking_code,
            $ticket->tkt_price,
            $ticket->ket_tkt,
            $ticket->approval_status,
        ];
    }

    public function headings(): array
    {
        return [
            'No SPPD',
            'No Ticket',
            'Unit',
            'Contribution Level Code',
            'Gender',
            'Passenger Name',
            'No KTP',
            'No Telephone',
            'From',
            'To',
            'Tanggal Berangkat',
            'Jam Berangkat',
            'Tanggal Pulang',
            'Jam Pulang',
            'Jenis Tiket',
            'Tipe Tiket',
            'Jenis Dinas',
            'Booking Code',
            'Harga Tiket',
            'Keterangan',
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
