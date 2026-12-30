<?php

namespace App\Exports;

use App\Models\CATransaction;
use App\Helpers\CalculateDays as CalculateDaysHelper;
use App\Helpers\GetCAEstimate as GetCAEstimateHelper;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;

class CashAdvancedExport implements WithMultipleSheets
{
    protected $startDate;
    protected $endDate;
    protected $fromDate;
    protected $untilDate;
    protected $stat;
    protected $ca_status;
    protected $filterDestination;
    protected $filterCompanyCode;
    protected $permissionCompanies;
    protected $permissionGroupCompanies;
    protected $roles;

    // Data hasil query disimpan agar tidak diproses ulang oleh setiap sheet.
    protected $mainData;
    protected $isPrepared = false;

    protected $detailData = [
        "detail_perdiem" => [],
        "detail_transport" => [],
        "detail_penginapan" => [],
        "detail_lainnya" => [],
        "detail_e" => [],
        "relation_e" => [],
    ];

    protected $detailDataDeklarasi = [
        "detail_perdiem" => [],
        "detail_transport" => [],
        "detail_penginapan" => [],
        "detail_lainnya" => [],
        "detail_e" => [],
        "relation_e" => [],
    ];

    public function __construct(
        $startDate,
        $endDate,
        $fromDate,
        $untilDate,
        $stat,
        $ca_status,
        $permissionCompanies,
        $permissionGroupCompanies,
    ) {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->fromDate = $fromDate;
        $this->untilDate = $untilDate;
        $this->stat = $stat;
        $this->ca_status = $ca_status;
        $this->permissionCompanies = $permissionCompanies;
        $this->permissionGroupCompanies = $permissionGroupCompanies;

        $this->roles = Auth()->user()->roles;

        $restrictionData = [];
        if (!is_null($this->roles) && $this->roles->isNotEmpty()) {
            $restrictionData = json_decode(
                $this->roles->first()->restriction,
                true,
            );
        }

        $this->permissionGroupCompanies =
            $restrictionData["group_company"] ?? [];
        $this->permissionCompanies =
            $restrictionData["contribution_level_code"] ?? [];
    }

    public function sheets(): array
    {
        // Jalankan query dan pembentukan data utama hanya satu kali.
        $mainData = $this->collection();

        return [
            'Cash Advanced' => $this->makeMainSheet($mainData),
            'Detail Perdiem' => $this->makeDetailSheet('detail_perdiem'),
            'Detail Transport' => $this->makeDetailSheet('detail_transport'),
            'Detail Penginapan' => $this->makeDetailSheet('detail_penginapan'),
            'Detail Lainnya' => $this->makeDetailSheet('detail_lainnya'),
            'Detail Entertain' => $this->makeDetailSheet('detail_e'),
            'Relation Entertain' => $this->makeDetailSheet('relation_e'),
            'Deklarasi - Detail Perdiem' => $this->makeDetailDeklarasiSheet('detail_perdiem'),
            'Deklarasi - Detail Transport' => $this->makeDetailDeklarasiSheet('detail_transport'),
            'Deklarasi - Detail Penginapan' => $this->makeDetailDeklarasiSheet('detail_penginapan'),
            'Deklarasi - Detail Lainnya' => $this->makeDetailDeklarasiSheet('detail_lainnya'),
            'Deklarasi - Detail Entertain' => $this->makeDetailDeklarasiSheet('detail_e'),
            'Deklarasi - Relation Entertain' => $this->makeDetailDeklarasiSheet('relation_e'),
        ];
    }

    protected function makeMainSheet($data)
    {
        $parent = $this;

        return new class($parent, $data) implements
            FromCollection,
            WithHeadings,
            WithStyles,
            WithEvents,
            WithTitle
        {
            protected $parent;
            protected $data;

            public function __construct($parent, $data)
            {
                $this->parent = $parent;
                $this->data = $data;
            }

            public function collection()
            {
                return $this->data;
            }

            public function headings(): array
            {
                return $this->parent->headings();
            }

            public function styles(Worksheet $sheet)
            {
                return $this->parent->styles($sheet);
            }

            public function registerEvents(): array
            {
                return $this->parent->registerEvents();
            }

            public function title(): string
            {
                return 'Cash Advanced';
            }
        };
    }

    protected function makeDetailSheet($detailType)
    {
        $detailData = $this->detailData[$detailType] ?? [];

        $sheetTitles = [
            'detail_perdiem' => 'Detail Perdiem',
            'detail_transport' => 'Detail Transport',
            'detail_penginapan' => 'Detail Penginapan',
            'detail_lainnya' => 'Detail Lainnya',
            'detail_e' => 'Detail Entertain',
            'relation_e' => 'Relation Entertain',
        ];

        return new class($detailData, $sheetTitles[$detailType]) implements
            FromCollection,
            WithHeadings,
            WithStyles,
            WithTitle
        {
            protected $data;
            protected $sheetTitle;

            public function __construct($data, $sheetTitle)
            {
                $this->data = $data;
                $this->sheetTitle = $sheetTitle;
            }

            public function collection()
            {
                return collect($this->data);
            }

            public function headings(): array
            {
                return [
                    'No CA',
                    'Employee ID',
                    'Employee Name',
                    'Tanggal',
                    'Keterangan',
                    'Company Code',
                    'Type',
                    'Fee Detail',
                    'Name',
                    'Position',
                    'Company',
                    'Purpose',
                    'Relation Type',
                    'Nominal',
                    'Total Lainnya',
                    'Other Details',
                ];
            }

            public function styles(Worksheet $sheet)
            {
                return [
                    1 => [
                        'font' => [
                            'bold' => true,
                            'color' => ['argb' => 'FFFFFFFF'],
                        ],
                        'fill' => [
                            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => ['argb' => '228B22'],
                        ],
                        'alignment' => [
                            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                            'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                        ],
                    ],
                ];
            }

            public function title(): string
            {
                return $this->sheetTitle;
            }
        };
    }

    protected function makeDetailDeklarasiSheet($detailType)
    {
        $detailData = $this->detailDataDeklarasi[$detailType] ?? [];

        $sheetTitles = [
            'detail_perdiem' => 'Deklarasi - Detail Perdiem',
            'detail_transport' => 'Deklarasi - Detail Transport',
            'detail_penginapan' => 'Deklarasi - Detail Penginapan',
            'detail_lainnya' => 'Deklarasi - Detail Lainnya',
            'detail_e' => 'Deklarasi - Detail Entertain',
            'relation_e' => 'Deklarasi - Relation Entertain',
        ];

        return new class($detailData, $sheetTitles[$detailType]) implements
            FromCollection,
            WithHeadings,
            WithStyles,
            WithTitle
        {
            protected $data;
            protected $sheetTitle;

            public function __construct($data, $sheetTitle)
            {
                $this->data = $data;
                $this->sheetTitle = $sheetTitle;
            }

            public function collection()
            {
                return collect($this->data);
            }

            public function headings(): array
            {
                return [
                    'No CA',
                    'Employee ID',
                    'Employee Name',
                    'Tanggal',
                    'Keterangan',
                    'Company Code',
                    'Type',
                    'Fee Detail',
                    'Name',
                    'Position',
                    'Company',
                    'Purpose',
                    'Relation Type',
                    'Nominal',
                    'Total Lainnya',
                    'Other Details',
                ];
            }

            public function styles(Worksheet $sheet)
            {
                return [
                    1 => [
                        'font' => [
                            'bold' => true,
                            'color' => ['argb' => 'FFFFFFFF'],
                        ],
                        'fill' => [
                            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => ['argb' => '228B22'],
                        ],
                        'alignment' => [
                            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                            'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                        ],
                    ],
                ];
            }

            public function title(): string
            {
                return $this->sheetTitle;
            }
        };
    }

    protected function appendDetailRows($row)
    {
        // TODO: Ganti 'detail_ca' dengan nama kolom JSON sebenarnya di ca_transactions.
        $details = $row->detail_ca ?? [];

        if (is_string($details)) {
            $details = json_decode($details, true) ?? [];
        }

        if (!is_array($details)) {
            return;
        }

        foreach ($this->detailData as $detailType => $existingData) {
            $items = $details[$detailType] ?? [];

            if (!is_array($items)) {
                continue;
            }

            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $relationType = '';
                if (isset($item['relation_type']) && is_array($item['relation_type'])) {
                    $relationType = implode(', ', array_keys(array_filter($item['relation_type'])));
                }

                $knownFields = [
                    'tanggal',
                    'keterangan',
                    'company_code',
                    'type',
                    'fee_detail',
                    'name',
                    'position',
                    'company',
                    'purpose',
                    'relation_type',
                    'nominal',
                    'totalLainnya',
                ];

                $otherDetails = array_diff_key($item, array_flip($knownFields));

                $this->detailData[$detailType][] = [
                    'No CA' => $row->no_ca ?? '',
                    'Employee ID' => $row->employee_id ?? '',
                    'Employee Name' => $row->fullname ?? '',
                    'Tanggal' => $item['tanggal'] ?? '',
                    'Keterangan' => $item['keterangan'] ?? '',
                    'Company Code' => $item['company_code'] ?? '',
                    'Type' => $item['type'] ?? '',
                    'Fee Detail' => $item['fee_detail'] ?? '',
                    'Name' => $item['name'] ?? '',
                    'Position' => $item['position'] ?? '',
                    'Company' => $item['company'] ?? '',
                    'Purpose' => $item['purpose'] ?? '',
                    'Relation Type' => $relationType,
                    'Nominal' => $item['nominal'] ?? '',
                    'Total Lainnya' => $item['totalLainnya'] ?? '',
                    'Other Details' => !empty($otherDetails)
                        ? json_encode($otherDetails, JSON_UNESCAPED_UNICODE)
                        : '',
                ];
            }
        }
    }

    protected function appendDetailDeklarasiRows($row)
    {
        $details = $row->declare_ca ?? [];

        if (is_string($details)) {
            $details = json_decode($details, true) ?? [];
        }

        if (!is_array($details)) {
            return;
        }

        foreach ($this->detailDataDeklarasi as $detailType => $existingData) {
            $items = $details[$detailType] ?? [];

            if (!is_array($items)) {
                continue;
            }

            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $relationType = '';
                if (isset($item['relation_type']) && is_array($item['relation_type'])) {
                    $relationType = implode(', ', array_keys(array_filter($item['relation_type'])));
                }

                $knownFields = [
                    'tanggal',
                    'keterangan',
                    'company_code',
                    'type',
                    'fee_detail',
                    'name',
                    'position',
                    'company',
                    'purpose',
                    'relation_type',
                    'nominal',
                    'totalLainnya',
                ];

                $otherDetails = array_diff_key($item, array_flip($knownFields));

                $this->detailDataDeklarasi[$detailType][] = [
                    'No CA' => $row->no_ca ?? '',
                    'Employee ID' => $row->employee_id ?? '',
                    'Employee Name' => $row->fullname ?? '',
                    'Tanggal' => $item['tanggal'] ?? '',
                    'Keterangan' => $item['keterangan'] ?? '',
                    'Company Code' => $item['company_code'] ?? '',
                    'Type' => $item['type'] ?? '',
                    'Fee Detail' => $item['fee_detail'] ?? '',
                    'Name' => $item['name'] ?? '',
                    'Position' => $item['position'] ?? '',
                    'Company' => $item['company'] ?? '',
                    'Purpose' => $item['purpose'] ?? '',
                    'Relation Type' => $relationType,
                    'Nominal' => $item['nominal'] ?? '',
                    'Total Lainnya' => $item['totalLainnya'] ?? '',
                    'Other Details' => !empty($otherDetails)
                        ? json_encode($otherDetails, JSON_UNESCAPED_UNICODE)
                        : '',
                ];
            }
        }
    }

    public function collection()
    {
        if ($this->isPrepared) {
            return $this->mainData;
        }

        // Definisikan kategori dengan nomor romawi
        $categories = [
            "dns" => ["I", "Dinas"],
            "ndns" => ["II", "Non Dinas"],
            "entr" => ["III", "Entertain"],
        ];
        $data = collect();
        $grandTotalCA = 0;
        $grandTotalReal = 0;
        $grandTotalBalance = 0;

        $startDate = $this->startDate;
        $endDate = $this->endDate;
        $fromDate = $this->fromDate;
        $untilDate = $this->untilDate;
        $stat = $this->stat;
        $ca_status = $this->ca_status;
        $filterDestination = $this->filterDestination;
        $filterCompanyCode = $this->filterCompanyCode;

        foreach ($categories as $key => [$categoryNumber, $categoryName]) {
            // Menggunakan eager loading untuk mengoptimalkan pengambilan data dari relasi
            $permissionGroupCompanies = $this->permissionGroupCompanies;
            $permissionCompanies = $this->permissionCompanies;

            $categoryData = CATransaction::query()
                ->leftJoin(
                    "bt_transaction as bt",
                    "bt.no_sppd",
                    "=",
                    "ca_transactions.no_sppd",
                )
                ->leftJoin(
                    "employees as emp",
                    "emp.id",
                    "=",
                    "ca_transactions.user_id",
                )
                ->leftJoin(
                    DB::raw("(SELECT ca_id, employee_id
                            FROM ca_approvals
                            WHERE role_name = 'Dept Head'
                            GROUP BY ca_id, role_name, employee_id) as cp"),
                    "cp.ca_id",
                    "=",
                    "ca_transactions.id",
                )
                ->leftJoin(
                    "employees as dph",
                    "dph.employee_id",
                    "=",
                    "cp.employee_id",
                )
                ->leftJoin(
                    DB::raw("(SELECT ca_id, employee_id
                            FROM ca_approvals
                            WHERE role_name = 'Div Head'
                            GROUP BY ca_id, role_name, employee_id) as cp2"),
                    "cp2.ca_id",
                    "=",
                    "ca_transactions.id",
                )
                ->leftJoin(
                    "employees as dvh",
                    "dvh.employee_id",
                    "=",
                    "cp2.employee_id",
                )
                ->leftJoin(
                    DB::raw("(SELECT ca_id, employee_id
                            FROM ca_sett_approvals
                            WHERE role_name = 'Dept Head'
                            GROUP BY ca_id, role_name, employee_id) as cp_st"),
                    "cp_st.ca_id",
                    "=",
                    "ca_transactions.id",
                )
                ->leftJoin(
                    "employees as dph_st",
                    "dph_st.employee_id",
                    "=",
                    "cp_st.employee_id",
                )
                ->leftJoin(
                    DB::raw("(SELECT ca_id, employee_id
                            FROM ca_sett_approvals
                            WHERE role_name = 'Div Head'
                            GROUP BY ca_id, role_name, employee_id) as cp2_st"),
                    "cp2_st.ca_id",
                    "=",
                    "ca_transactions.id",
                )
                ->leftJoin(
                    "employees as dvh_st",
                    "dvh_st.employee_id",
                    "=",
                    "cp2_st.employee_id",
                )
                ->select(
                    DB::raw("'$categoryNumber' AS type_ca_number"),
                    DB::raw("'$categoryName' AS type_ca_name"),
                    "ca_transactions.*",
                    "emp.employee_id",
                    "emp.fullname",
                    "emp.group_company",
                    "bt.status as travel_status",
                    "dph.fullname as approval1",
                    "dvh.fullname as approval2",
                    "dph_st.fullname as approval_sett1",
                    "dvh_st.fullname as approval_sett2",
                    DB::raw("CASE
                        WHEN ca_transactions.total_cost = '' OR ca_transactions.total_cost IS NULL THEN 0
                        ELSE ca_transactions.total_cost
                    END AS ca_transactions_total_cost"),
                    DB::raw(
                        "DATE_FORMAT(ca_transactions.created_at, '%d-%M-%Y') as formatted_created_at",
                    ),
                    DB::raw(
                        "DATE_FORMAT(ca_transactions.ca_paid_date, '%d-%M-%Y') as formatted_date_required",
                    ),
                    DB::raw(
                        "DATE_FORMAT(ca_transactions.start_date, '%d-%M-%Y') as formatted_start_date",
                    ),
                    DB::raw(
                        "DATE_FORMAT(ca_transactions.end_date, '%d-%M-%Y') as formatted_end_date",
                    ),
                    DB::raw(
                        "DATE_FORMAT(ca_transactions.declare_estimate, '%d-%M-%Y') as formatted_declare_estimate",
                    ),
                    DB::raw(
                        "DATE_FORMAT(ca_transactions.paid_date, '%d-%M-%Y') as formatted_paid_date",
                    ),
                )
                ->whereNull("ca_transactions.deleted_at")
                ->where("ca_transactions.type_ca", $key);

            // Tambahkan kondisi permission jika ada data di $permissionCompanies
            if (!empty($permissionCompanies)) {
                $categoryData->whereIn(
                    "ca_transactions.contribution_level_code",
                    $permissionCompanies,
                );
            }
            if (!empty($permissionGroupCompanies)) {
                $categoryData->whereIn(
                    "emp.group_company",
                    $permissionGroupCompanies,
                );
            }

            if (!empty($startDate) && !empty($endDate)) {
                $categoryData->whereBetween("ca_transactions.start_date", [
                    $startDate,
                    $endDate,
                ]);
            }

            if (!empty($fromDate) && !empty($untilDate)) {
                $categoryData->whereBetween("ca_transactions.created_at", [
                    $fromDate,
                    $untilDate,
                ]);
            }

            if (!empty($stat)) {
                if ($stat === "On Progress") {
                    $categoryData->where(
                        "ca_transactions.ca_status",
                        "!=",
                        "Done",
                    );
                } elseif ($stat === "Done") {
                    $categoryData->where("ca_transactions.ca_status", "Done");
                }
            }

            if (!empty($ca_status)) {
                if ($ca_status == "nonca") {
                    $categoryData->where("ca_transactions.total_ca", 0);
                } else {
                    $categoryData->where("ca_transactions.total_ca", ">", 0);
                }
            }

            if (!empty($filterDestination)) {
                $categoryData->where("ca_transactions.destination", $filterDestination);
            }

            if (!empty($filterCompanyCode)) {
                $categoryData->where("ca_transactions.contribution_level_code", $filterCompanyCode);
            }

            $categoryData = $categoryData->get();

            // Hitung total per kategori
            $totalCA = $categoryData->sum("total_ca");
            $totalReal = $categoryData->sum("total_real");
            $totalBalance = $categoryData->sum("ca_transactions_total_cost");

            // Tambahkan ke grand total
            $grandTotalCA += $totalCA;
            $grandTotalReal += $totalReal;
            $grandTotalBalance += $totalBalance;

            // Tambahkan baris header untuk kategori (misalnya "I - Dinas")
            $data->push([
                "Type_CA" => $categoryNumber,
                "Unit" => $categoryName,
                "Company" => "",
                "Total CA" => "",
                "Total Settlement" => "",
                "Balance" => "",
            ]);

            // NEW LOGIC
            // Tambahkan data kategori dengan nomor urut
            $categoryData->each(function ($row) use ($data) {
                // Ambil detail JSON dari row yang sama; tidak membuat query tambahan.
                $this->appendDetailRows($row);
                $this->appendDetailDeklarasiRows($row);

                $declare_estimate_date = GetCAEstimateHelper::declare_estimate_exclude_holiday(
                    $row->end_date,
                );
                $formatted_declare_estimate_date = $declare_estimate_date->format(
                    "d-F-Y",
                );
                $declare_estimate_days_overdue = CalculateDaysHelper::different_days_exclude_holiday(
                    $declare_estimate_date,
                    now(),
                );

                $total_ca = $row->total_ca ?? 0;

                $total_ca_adjusted = 0;
                $overdue_status = "Overdue";

                if ($declare_estimate_days_overdue < 1) {
                    $total_ca_adjusted = $total_ca;
                    $overdue_status = "Not Overdue";
                }

                $total_ca_within_6_days = 0;
                $total_ca_within_14_days = 0;
                $total_ca_within_30_days = 0;
                $total_ca_within_99_days = 0;

                if (
                    $declare_estimate_days_overdue >= 0 &&
                    $declare_estimate_days_overdue <= 6
                ) {
                    $total_ca_within_6_days = $total_ca;
                }

                if (
                    $declare_estimate_days_overdue >= 7 &&
                    $declare_estimate_days_overdue <= 14
                ) {
                    $total_ca_within_14_days = $total_ca;
                }

                if (
                    $declare_estimate_days_overdue >= 15 &&
                    $declare_estimate_days_overdue <= 30
                ) {
                    $total_ca_within_30_days = $total_ca;
                }

                if (
                    $declare_estimate_days_overdue >= 30 &&
                    $declare_estimate_days_overdue <= 999
                ) {
                    $total_ca_within_99_days = $total_ca;
                }

                if (strtoupper($row->ca_status) == "DONE") {
                    $data->push([
                        "Type_CA" => "", // Nomor urut
                        "Employee ID" => $row->employee_id,
                        "Employee Name" => $row->fullname,
                        "Dept Head" => $row->approval1,
                        "Div Head" => $row->approval2,
                        "Unit" => $row->unit,
                        "Level Code" => $row->contribution_level_code,
                        "No CA" => $row->no_ca,
                        "CA Status" => $row->ca_status,
                        "No SPPD" => $row->no_sppd,
                        "Travel Status" => $row->travel_status,
                        "Total CA" => (string) $total_ca,
                        "Date Required" => $row->formatted_date_required,
                        "Declaration Paid Date" => $row->formatted_paid_date,
                        "Created At" => $row->formatted_created_at,
                        "Start Date" => $row->formatted_start_date,
                        "End Date" => $row->formatted_end_date,
                        "Declare Estimate" => $formatted_declare_estimate_date,
                        "Total Settlement" => (string) ($row->total_real ?? 0),
                        "Balance" =>
                            (string) ($row->ca_transactions_total_cost ?? 0),
                        "Approval Stat" => $row->approval_status,
                        "Approval Sett" => $row->approval_sett,
                        "Approval Ext" => $row->approval_extend,
                        "Days" => "0",
                        "Overdue" => "",
                        "CA Adjust" => "",
                        "CA 6Days" => "",
                        "CA 14Days" => "",
                        "CA 30Days" => "",
                        "CA 99Days" => "",
                    ]);
                } else {
                    $data->push([
                        "Type_CA" => "", // Nomor urut
                        "Employee ID" => $row->employee_id,
                        "Employee Name" => $row->fullname,
                        "Dept Head" => $row->approval1,
                        "Div Head" => $row->approval2,
                        "Unit" => $row->unit,
                        "Level Code" => $row->contribution_level_code,
                        "No CA" => $row->no_ca,
                        "CA Status" => $row->ca_status,
                        "No SPPD" => $row->no_sppd,
                        "Travel Status" => $row->travel_status,
                        "Total CA" => (string) $total_ca,
                        "Date Required" => $row->formatted_date_required,
                        "Declaration Paid Date" => $row->formatted_paid_date,
                        "Created At" => $row->formatted_created_at,
                        "Start Date" => $row->formatted_start_date,
                        "End Date" => $row->formatted_end_date,
                        "Declare Estimate" => $formatted_declare_estimate_date,
                        "Total Settlement" => (string) ($row->total_real ?? 0),
                        "Balance" =>
                            (string) ($row->ca_transactions_total_cost ?? 0),
                        "Approval Stat" => $row->approval_status,
                        "Approval Sett" => $row->approval_sett,
                        "Approval Ext" => $row->approval_extend,
                        "Days" => (string) ($declare_estimate_days_overdue ?? 0),
                        "Overdue" => $overdue_status,
                        "CA Adjust" => $total_ca_adjusted,
                        "CA 6Days" => $total_ca_within_6_days,
                        "CA 14Days" => $total_ca_within_14_days,
                        "CA 30Days" => $total_ca_within_30_days,
                        "CA 99Days" => $total_ca_within_99_days,
                    ]);
                }
            });

            // Tambahkan baris subtotal setelah data kategori
            $data->push([
                "Type_CA" => "Total $categoryName",
                "Employee ID" => "",
                "Employee Name" => "",
                "Dept Head" => "",
                "Div Head" => "",
                "Unit" => "",
                "Level Code" => "",
                "No CA" => "",
                "CA Status" => "",
                "No SPPD" => "",
                "Travel Status" => "",
                "Total CA" => (string) ($totalCA ?? 0),
                "Date Required" => "",
                "Declaration Paid Date" => "",
                "Created At" => "",
                "Start Date" => "",
                "End Date" => "",
                "Declare Estimate" => "",
                "Total Settlement" => (string) ($totalReal ?? 0),
                "Balance" => (string) ($totalBalance ?? 0),
            ]);
        }

        // Tambahkan baris total keseluruhan setelah semua kategori
        $data->push([
            "Type_CA" => "Total Employee Advanced",
            "Employee ID" => "",
            "Employee Name" => "",
            "Dept Head" => "",
            "Div Head" => "",
            "Unit" => "",
            "Level Code" => "",
            "No CA" => "",
            "CA Status" => "",
            "No SPPD" => "",
            "Travel Status" => "",
            "Total CA" => (string) ($grandTotalCA ?? 0),
            "Date Required" => "",
            "Declaration Paid Date" => "",
            "Created At" => "",
            "Start Date" => "",
            "End Date" => "",
            "Declare Estimate" => "",
            "Total Settlement" => (string) ($grandTotalReal ?? 0),
            "Balance" => (string) ($grandTotalBalance ?? 0),
        ]);

        $this->mainData = $data;
        $this->isPrepared = true;

        return $this->mainData;
    }

    public function headings(): array
    {
        // Base headings
        return [
            "No",
            "Employee ID",
            "Employee Name",
            "Dept Head",
            "Div Head",
            "Unit",
            "Company",
            "Doc No",
            "CA Status",
            "Assignment",
            "Travel Status",
            "Total CA",
            "CA Paid Date",
            "Declaration Paid Date",
            "Submitted Date",
            "Start Date",
            "End Date",
            "Est. Settlement Date",
            "Total Settlement",
            "Balance",
            "Request Status",
            "Settlement Status",
            "Extend Status",
            "Days",
            "Overdue",
            "Current",
            "< 7 Days",
            "7 - 14 Days",
            "15 - 30 Days",
            "> 30 Days",
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                "font" => [
                    "bold" => true,
                    "color" => [
                        "argb" => "FFFFFFFF", // Warna putih
                    ],
                ],
                "fill" => [
                    "fillType" =>
                        \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    "startColor" => [
                        "argb" => "228B22", // Warna hijau
                    ],
                ],
                "alignment" => [
                    "horizontal" =>
                        \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, // Center horizontal
                    "vertical" =>
                        \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER, // Center vertical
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
                $event->sheet->getColumnDimension("A")->setWidth(7.45);
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow(); // Get highest row number
                $highestColumn = $sheet->getHighestColumn(); // Get highest column letter

                // Apply border to the entire data range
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

                // Adjust column widths automatically
                $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
                    $highestColumn,
                ); // Get highest column index
                for ($col = 1; $col <= $highestColumnIndex; $col++) {
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
                        $col,
                    ); // Convert to letter
                    $sheet
                        ->getColumnDimension($columnLetter)
                        ->setAutoSize(true);
                }

                $sheet
                    ->getStyle("B1:B" . $highestRow)
                    ->getNumberFormat()
                    ->setFormatCode(
                        \PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT,
                    );
            },
        ];
    }
}
