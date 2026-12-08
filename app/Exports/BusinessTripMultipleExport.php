<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class BusinessTripMultipleExport implements WithMultipleSheets
{
    protected $businessTrips;
    protected $caData;
    protected $btApprovalData;
    protected $hotelData;
    protected $messData;
    protected $ticketData;
    protected $taxiData;

    public function __construct(
        $businessTrips,
        $caData,
        $btApprovalData,
        $hotelData,
        $messData,
        $ticketData,
        $taxiData
    ) {
        $this->businessTrips = $businessTrips;
        $this->caData = $caData;
        $this->btApprovalData = $btApprovalData;
        $this->hotelData = $hotelData;
        $this->messData = $messData;
        $this->ticketData = $ticketData;
        $this->taxiData = $taxiData;
    }

    public function sheets(): array
    {
        return [
            'Business Trip' => new BusinessTripExport(
                $this->businessTrips,
                $this->caData,
                $this->btApprovalData
            ),
            'CA' => new BusinessTripCAExport($this->caData),
            'Hotel' => new BusinessTripHotelExport($this->hotelData),
            'Mess' => new BusinessTripMessExport($this->messData),
            'Ticket' => new BusinessTripTicketExport($this->ticketData),
            'Taxi' => new BusinessTripTaxiExport($this->taxiData),
        ];
    }
}
