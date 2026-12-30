<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>CA Transaction</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            font-size: 12px;
        }

        .header {
            width: 100%;
            height: auto;
        }

        .header img {
            width: 100%;
            height: auto;
            margin-bottom: 20px;
        }

        .content {
            padding: 0px;
        }

        h5 {
            font-size: 14px;
            margin: 0;
            padding: 0;
        }

        p {
            margin-top: 4px;
            padding: 2px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        td {
            padding: 1px;
            vertical-align: top;
        }

        .center {
            text-align: center;
        }

        .label {
            width: 30%;
        }

        .colon {
            width: 20px;
            text-align: center;
        }

        .value {
            width: 70%;
        }

        .section-title {
            margin-top: 20px;
        }

        .table-approve {
            border-collapse: collapse;
            width: 100%;
        }

        .table-approve th,
        .table-approve td {
            border: 1px solid black;
            padding: 1px;
            text-align: center;
        }

        .table-approve .head-row {
            font-weight: bold;
        }

        .table-approve th {
            background-color: #d4d4d4;
        }

        .table-approve .total-row {
            text-align: left;
        }

        footer {
            position: fixed;
            bottom: 0cm;
            left: 0cm;
            right: 0cm;
            height: 2cm;
            text-align: right;
            line-height: 1.5cm;
            font-size: 12px;
            color: #555;
        }
    </style>
</head>

<body>
    <div class="header">
        <img src="{{ public_path('images/kop.jpg') }}" alt="Kop Surat">
    </div>
    <h5 class="center">Form Declaration</h5>
    <h5 class="center">{{ $transactions->no_sppd }} - (No. {{ $transactions->no_declaration ?: $transactions->no_ca }})</h5>

    <table>
        <tr>
            <td colspan="3"><b>Employee Data:</b></td>
        </tr>
        <tr>
            <td class="label">Name</td>
            <td class="colon">:</td>
            <td class="value">{{ $transactions->employee->fullname }}
                @if(in_array(strtolower($transactions->employee->group_company), [
                    "plantations",
                    "kpn plantations"
                ]))
                    ({{ $transactions->employee->job_level }})
                @endif
            </td>
        </tr>
        <tr>
            <td class="label">NIK</td>
            <td class="colon">:</td>
            <td class="value">{{ $transactions->employee->employee_id }}</td>
        </tr>
        <tr>
            <td class="label">Email</td>
            <td class="colon">:</td>
            <td class="value">{{ $transactions->employee->email }}</td>
        </tr>
        <tr>
            <td class="label">Account Details</td>
            <td class="colon">:</td>
            <td class="value">{{ $transactions->employee->bank_name }} -
                {{ $transactions->employee->bank_account_number }} - {{ $transactions->employee->bank_account_name }}
            </td>
        </tr>
        <tr>
            <td class="label">Dept</td>
            <td class="colon">:</td>
            <td class="value">{{ $transactions->employee->unit }}</td>
        </tr>
        <tr>
            <td class="label">PT/Location</td>
            <td class="colon">:</td>
            <td class="value">{{ $transactions->employee->contribution_level_code }} /
                {{ $transactions->employee->office_area }}</td>
        </tr>
    </table>

    <table>
        <tr>
            <td colspan="3"><b>CA Declaration Submission Details:</b></td>
        </tr>
        @if (!empty($transactions->no_declaration))
            <tr>
                <td class="label">No CA</td>
                <td class="colon">:</td>
                <td class="value">{{ $transactions->no_ca }}</td>
            </tr>
        @endif
        <tr>
            <td class="label">Costing Company</td>
            <td class="colon">:</td>
            <td class="value">
                {{ $transactions->companies->contribution_level }} ({{ $transactions->contribution_level_code }})
            </td>
        </tr>
        <tr>
            <td class="label">Location</td>
            <td class="colon">:</td>
            <td class="value">
                {{ $transactions->destination == 'Others' ? $transactions->others_location : $transactions->destination }}
            </td>
        </tr>
        <tr>
            <td class="label">Start Date</td>
            <td class="colon">:</td>
            <td class="value">{{ \Carbon\Carbon::parse($transactions->start_date)->format('d-M-y') }} to
                {{ \Carbon\Carbon::parse($transactions->end_date)->format('d-M-y') }}
                ({{ $transactions->total_days + 1 }}
                days)</td>
        </tr>
        <tr>
            <td class="label">Date CA Required</td>
            <td class="colon">:</td>
            <td class="value">{{ \Carbon\Carbon::parse($transactions->date_required)->format('d-M-y') }}</td>
        </tr>
        <tr>
            <td class="label">Purpose</td>
            <td class="colon">:</td>
            <td class="value">{{ $transactions->ca_needs }}</td>
        </tr>
        {{-- <tr>
            <td class="label">Status</td>
            <td class="colon">:</td>
            <td class="value">{{ $transactions->approval_sett }}</td>
        </tr> --}}
    </table>

    @php
        $detailCA = json_decode($transactions->detail_ca, true);
        $declareCA = json_decode($transactions->declare_ca, true);
    @endphp

    @if ($transactions->type_ca == 'dns')
        @if ($transactions->approval_status == 'Rejected')
            <table class="table-approve" style="width: 80%;">
                <tr>
                    <th colspan="3"><b>Detail Cash Advanced Declaration :</b></th>
                </tr>
                <tr class="head-row">
                    <td style="text-align: center;">Types of Cash Advanced Declaration</td>
                    <td>Total Days</td>
                    <td>Amount</td>
                </tr>
                <tr>
                    <td class="label">
                        @if (in_array(strtolower($transactions->employee->group_company), [
                            "plantations",
                            "kpn plantations"
                        ]))
                            Perdiem
                        @else
                            Allowance
                        @endif
                    </td>
                    <td>
                        @if (array_sum(array_column($declareCA['detail_perdiem'], 'total_days')) <= 0)
                            -
                        @else
                            {{ array_sum(array_column($declareCA['detail_perdiem'], 'total_days')) }} Days
                        @endif
                    </td>
                    <td>
                        <span style="float: left; margin-left:4px">Rp.</span>
                        <span
                            style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_perdiem'], 'nominal')), 0, ',', '.') }}</span>
                    </td>
                </tr>

                @if (isset($declareCA['detail_meals']) && !(in_array(strtolower($transactions->employee->group_company), [
                    "plantations",
                    "kpn plantations"
                ]) && $transactions->employee->job_level < '8A')
                    )
                    <tr>
                        <td>Meals</td>
                        <td>
                            -
                        </td>
                        <td>
                            <span style="float: left; margin-left:4px">Rp.</span>
                            <span
                                style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_meals'] ?? [], 'nominal')), 0, ',', '.') }}</span>
                        </td>
                    </tr>
                @endif
                <tr>
                    <td>Transport</td>
                    <td>
                        -
                    </td>
                    <td>
                        <span style="float: left; margin-left:4px">Rp.</span>
                        <span
                            style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_transport'], 'nominal')), 0, ',', '.') }}</span>
                    </td>
                </tr>
                <tr>
                    <td>Accomodation</td>
                    <td>
                        @if (array_sum(array_column($declareCA['detail_penginapan'], 'total_days')) <= 0)
                            -
                        @else
                            {{ array_sum(array_column($declareCA['detail_penginapan'], 'total_days'))-1 }} Night
                        @endif
                    </td>
                    <td>
                        <span
                            style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_penginapan'], 'nominal')), 0, ',', '.') }}</span>
                    </td>
                </tr>
                <tr>
                    <td>Others</td>
                    <td>
                        -
                    </td>
                    <td>
                        <span style="float: left; margin-left:4px">Rp.</span>
                        <span
                            style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_lainnya'], 'nominal')), 0, ',', '.') }}</span>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">Total</td>
                    <td>
                        <span style="float: left; margin-left:4px">Rp.</span>
                        <span style="float: right;">{{ number_format($transactions->total_real, 0, ',', '.') }}</span>
                    </td>
                </tr>
            </table>
        @else
            <table class="table-approve" style="width: 80%;">
                <tr>
                    <th colspan="5"><b>Detail Cash Advanced Declaration :</b></th>
                </tr>
                <tr class="head-row">
                    <td rowspan="2" style="text-align: center;">Types of Cash Advanced Declaration</td>
                    <td colspan="2">Plan</td>
                    <td colspan="2">Declaration</td>
                </tr>
                <tr class="head-row">
                    <td>Total Days</td>
                    <td>Amount</td>
                    <td>Total Days</td>
                    <td>Amount</td>
                </tr>
                <tr>
                    <td class="label">
                        @if (in_array(strtolower($transactions->employee->group_company), [
                            "plantations",
                            "kpn plantations"
                        ]))
                            Perdiem
                        @else
                            Allowance
                        @endif
                    </td>
                    <td>
                        @if (isset($detailCA['detail_perdiem']) &&
                                is_array($detailCA['detail_perdiem']) &&
                                array_sum(array_column($detailCA['detail_perdiem'], 'total_days')) <= 0)
                            -
                        @else
                            {{-- Pastikan validasi dilakukan lagi untuk menghindari error --}}
                            {{ isset($detailCA['detail_perdiem']) && is_array($detailCA['detail_perdiem']) ? array_sum(array_column($detailCA['detail_perdiem'], 'total_days')) : 0 }}
                            Days
                        @endif
                    </td>
                    <td>
                        <span style="float: left; margin-left:4px">Rp.</span>
                        <span
                            style="float: right;">{{ isset($detailCA['detail_perdiem']) && is_array($detailCA['detail_perdiem'])
                                ? number_format(array_sum(array_column($detailCA['detail_perdiem'], 'nominal')), 0, ',', '.')
                                : '0' }}</span>
                    </td>
                    <td>
                        @if (array_sum(array_column($declareCA['detail_perdiem'], 'total_days')) <= 0)
                            -
                        @else
                            {{ array_sum(array_column($declareCA['detail_perdiem'], 'total_days')) }} Days
                        @endif
                    </td>
                    <td>

                        <span
                            style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_perdiem'], 'nominal')), 0, ',', '.') }}</span>
                    </td>
                </tr>
                @if (isset($declareCA['detail_meals']) && !(in_array(strtolower($transactions->employee->group_company), [
                    "plantations",
                    "kpn plantations"
                ]) && $transactions->employee->job_level < '8A')
                    )
                    <tr>
                        <td>Meals</td>
                        <td>
                            -
                        </td>
                        <td>
                            <span style="float: left; margin-left:4px">Rp.</span>
                            <span style="float: right;">
                                {{ isset($detailCA['detail_meals']) && is_array($detailCA['detail_meals'])
                                    ? number_format(array_sum(array_column($detailCA['detail_meals'], 'nominal')), 0, ',', '.')
                                    : '0' }}
                            </span>
                        </td>
                        <td>
                            -
                        </td>
                        <td>

                            <span
                                style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_meals'] ?? [], 'nominal')), 0, ',', '.') }}</span>
                        </td>
                    </tr>
                @endif
                <tr>
                    <td>Transport</td>
                    <td>
                        -
                    </td>
                    <td>
                        <span style="float: left; margin-left:4px">Rp.</span>
                        <span style="float: right;">
                            {{ isset($detailCA['detail_transport']) && is_array($detailCA['detail_transport'])
                                ? number_format(array_sum(array_column($detailCA['detail_transport'], 'nominal')), 0, ',', '.')
                                : '0' }}</span>
                    </td>
                    <td>
                        -
                    </td>
                    <td>

                        <span
                            style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_transport'], 'nominal')), 0, ',', '.') }}</span>
                    </td>
                </tr>
                <tr>
                    <td>Accomodation</td>
                    <td>
                        @if (isset($detailCA['detail_penginapan']) &&
                                is_array($detailCA['detail_penginapan']) &&
                                array_sum(array_column($detailCA['detail_penginapan'], 'total_days')) <= 0)
                            -
                        @else
                            {{ isset($detailCA['detail_penginapan']) && is_array($detailCA['detail_penginapan'])
                                ? array_sum(array_column($detailCA['detail_penginapan'], 'total_days'))-1
                                : 0 }}
                            Night
                        @endif
                    </td>
                    <td>
                        <span style="float: left; margin-left:4px">Rp.</span>
                        <span style="float: right;">
                            {{ isset($detailCA['detail_penginapan']) && is_array($detailCA['detail_penginapan'])
                                ? number_format(array_sum(array_column($detailCA['detail_penginapan'], 'nominal')), 0, ',', '.')
                                : '0' }}
                        </span>
                    </td>
                    <td>
                        @if (array_sum(array_column($declareCA['detail_penginapan'], 'total_days')) <= 0)
                            -
                        @else
                            {{ array_sum(array_column($declareCA['detail_penginapan'], 'total_days'))-1 }} Night
                        @endif
                    </td>
                    <td>

                        <span
                            style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_penginapan'], 'nominal')), 0, ',', '.') }}</span>
                    </td>
                </tr>
                <tr>
                    <td>Others</td>
                    <td>
                        -
                    </td>
                    <td>
                        <span style="float: left; margin-left:4px">Rp.</span>
                        <span style="float: right;">
                            {{ isset($detailCA['detail_lainnya']) && is_array($detailCA['detail_lainnya'])
                                ? number_format(array_sum(array_column($detailCA['detail_lainnya'], 'nominal')), 0, ',', '.')
                                : '0' }}
                        </span>
                    </td>
                    <td>
                        -
                    </td>
                    <td>

                        <span
                            style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_lainnya'], 'nominal')), 0, ',', '.') }}</span>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">Total</td>
                    <td>
                        <span style="float: left; margin-left:4px">Rp.</span>
                        <span style="float: right;">{{ number_format($transactions->total_ca, 0, ',', '.') }}</span>
                    </td>
                    <td></td>
                    <td>
                        <span>Rp.</span>
                        <span style="float: right;">{{ number_format($transactions->total_real, 0, ',', '.') }}</span>
                    </td>
                </tr>
            </table>
        @endif
    @elseif ($transactions->type_ca == 'ndns')
        <table class="table-approve" style="width: 80%;">
            <tr>
                <th colspan="5"><b>Detail Cash Advanced Declaration :</b></th>
            </tr>
            <tr class="head-row">
                <td rowspan="2" style="text-align: center;">Types of Cash Advanced Declaration</td>
                <td colspan="2">Plan</td>
                <td colspan="2">Declaration</td>
            </tr>
            <tr class="head-row">
                <td>Total Days</td>
                <td>Amount</td>
                <td>Total Days</td>
                <td>Amount</td>
            </tr>
            <tr>
                <td class="label">Non Business Travel</td>
                <td>
                    {{ $transactions->total_days }} Days
                </td>
                <td>
                    <span style="float: left; margin-left:4px">Rp.</span>
                    <span
                        style="float: right;">{{ number_format(array_sum(array_column($detailCA, 'nominal_nbt')), 0, ',', '.') }}</span>
                </td>
                <td>
                    {{ $transactions->total_days }} Days
                </td>
                <td>
                    <span>Rp.</span>
                    <span
                        style="float: right;">{{ number_format(array_sum(array_column($declareCA, 'nominal_nbt')), 0, ',', '.') }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="2">Total</td>
                <td>
                    <span style="float: left; margin-left:4px">Rp.</span>
                    <span style="float: right;">{{ number_format($transactions->total_ca, 0, ',', '.') }}</span>
                </td>
                <td></td>
                <td>
                    <span>Rp.</span>
                    <span style="float: right;">{{ number_format($transactions->total_real, 0, ',', '.') }}</span>
                </td>
            </tr>
        </table>
    @elseif ($transactions->type_ca == 'entr')
        <table class="table-approve" style="width: 80%;">
            <tr>
                <th colspan="5"><b>Detail Cash Advanced Declaration :</b></th>
            </tr>
            <tr class="head-row">
                <td rowspan="2" style="text-align: center;">Types of Cash Advanced Declaration</td>
                <td colspan="2">Plan</td>
                <td colspan="2">Declaration</td>
            </tr>
            <tr class="head-row">
                <td>Total Days</td>
                <td>Amount</td>
                <td>Total Days</td>
                <td>Amount</td>
            </tr>
            <tr>
                <td class="label">Detail Entertain</td>
                <td>
                    {{ $transactions->total_days }} Days
                </td>
                <td>
                    <span style="float: left; margin-left:4px">Rp.</span>
                    <span
                        style="float: right;">{{ number_format(array_sum(array_column($detailCA['detail_e'], 'nominal')), 0, ',', '.') }}</span>
                </td>
                <td>
                    {{ $transactions->total_days }} Days
                </td>
                <td>
                    <span>Rp.</span>
                    <span
                        style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_e'], 'nominal')), 0, ',', '.') }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="2">Total</td>
                <td>
                    <span style="float: left; margin-left:4px">Rp.</span>
                    <span style="float: right;">{{ number_format($transactions->total_ca, 0, ',', '.') }}</span>
                </td>
                <td></td>
                <td>
                    <span>Rp.</span>
                    <span style="float: right;">{{ number_format($transactions->total_real, 0, ',', '.') }}</span>
                </td>
            </tr>
        </table>
    @endif

    @if (
        auth()->user()->employee &&
        (
            (
                (
                    strtolower(auth()->user()->employee->group_company ?? '') === 'plantations' ||
                    strtolower(auth()->user()->employee->group_company ?? '') === 'kpn plantations'
                )
                &&
                (
                    strtolower(auth()->user()->employee->office_area ?? '') === 'ho gama tower' ||
                    strtolower(auth()->user()->employee->office_area ?? '') === 'head office - jakarta'
                )
            )
            ||
            auth()->user()->employee->employee_id === '02114020045'
        )
    )
        <div style="page-break-after:always;">

            <!-- ================= BARIS ATAS ================= -->
            <table border="0" style="width: 100%; font-size: 11px;">
                <tr>
                    <!-- Kotak 1: Submitted By -->
                    <td style="width: 25%; vertical-align: top; padding-right: 15px;">
                        <table class="table-approve" style="width: 100%; text-align: center; display: inline-table;">
                            <tr>
                                <th>Submitted By</th>
                            </tr>
                            <tr>
                                <td>User</td>
                            </tr>
                            <tr>
                                <td><br><br><br><br><br></td>
                            </tr>
                            <tr>
                                <td>{{ $transactions->employee->fullname }}</td>
                            </tr>
                            <tr>
                                <td>{{ $transactions->created_at }}</td>
                            </tr>
                        </table>
                    </td>

                    <!-- Kotak 2: Dept Head (L1) & Div Head (L2) -->
                    <td style="width: 75%; vertical-align: top;">
                        <table class="table-approve" style="width: 100%; text-align:center;">
                            <tr>
                                @foreach ($approval as $role)
                                    @if (in_array($role->role_name, ['Dept Head', 'Div Head']))
                                        <th>{{ $role->role_name == 'Dept Head' ? 'Verified by' : 'Approved by' }}</th>
                                    @endif
                                @endforeach
                            </tr>
                            <tr>
                                @foreach ($approval as $role)
                                    @if (in_array($role->role_name, ['Dept Head', 'Div Head']))
                                        <td style="width: 50%;">
                                            @if ($role->role_name == 'Dept Head')
                                                Approval 1
                                            @elseif ($role->role_name == 'Div Head')
                                                Approval 2
                                            @elseif ($role->role_name == 'Director')
                                                Approval 3
                                            @else
                                                @if ($role->role_name == 'Dept Head HC GA' && $employee_data->group_company == 'Plantations' && ($employee_data->location && $employee_data->location->location_type == 'Kebun'))
                                                    HCO Region
                                                @elseif ($role->role_name == 'HC GA' && $employee_data->group_company == 'Plantations' && ($employee_data->location && $employee_data->location->location_type == 'Kebun'))
                                                    HCO Region
                                                @elseif ($role->role_name == 'Dept Head AR & AP' && $employee_data->group_company == 'Plantations' && ($employee_data->location && $employee_data->location->location_type == 'Kebun'))
                                                    KTU
                                                @else
                                                    {{ $role->role_name }}
                                                @endif
                                            @endif
                                        </td>
                                    @endif
                                @endforeach
                            </tr>
                            <tr>
                                @foreach ($approval as $role)
                                    @if (in_array($role->role_name, ['Dept Head', 'Div Head']))
                                        <td>
                                            @if ($role->approval_status == 'Approved')
                                                <br><img src="{{ asset('images/approved_64.png')}}" alt="logo">
                                            @elseif (isset($sppds) && (($role->layer==1 && optional($sppds->latestApprovalL1)->approved_at<>'') || ($role->layer==2 && optional($sppds->latestApprovalL2)->approved_at<>'')))
                                                <br><img src="{{ asset('images/approved_64.png')}}" alt="logo">
                                            @else
                                                <br><br><br><br><br>
                                            @endif
                                        </td>
                                    @endif
                                @endforeach
                            </tr>
                            <tr>
                                @foreach ($approval as $role)
                                    @if (in_array($role->role_name, ['Dept Head', 'Div Head']))
                                        <td>{{ $role->employee ? $role->employee->fullname : '' }}</td>
                                    @endif
                                @endforeach
                            </tr>
                            <tr>
                                @foreach ($approval as $role)
                                    @if (in_array($role->role_name, ['Dept Head', 'Div Head']))
                                        <td style="text-align:center;">
                                            @if ($role->approval_status == 'Approved')
                                                {{ $role->approved_at ? \Carbon\Carbon::parse($role->approved_at) : 'Date : ' }}
                                            @elseif (isset($sppds) && $role->layer==1 && optional($sppds->latestApprovalL1)->approved_at<>'')
                                                {{ $sppds->latestApprovalL1->approved_at }}
                                            @elseif (isset($sppds) && $role->layer==2 && optional($sppds->latestApprovalL2)->approved_at<>'')
                                                {{ $sppds->latestApprovalL2->approved_at }}
                                            @else
                                                &nbsp;
                                            @endif
                                        </td>
                                    @endif
                                @endforeach
                            </tr>
                            @if (auth()->check() && (auth()->user()->employee && in_array(strtolower(auth()->user()->employee->group_company), [
                                "property"
                            ])))
                                @php
                                    $isApprovedByAdmin = false;
                                    foreach ($approval as $role) {
                                        if (isset($role->by_admin) && strtolower($role->by_admin) == "t" && isset($role->admin_id) && !empty($role->admin_id) && isset($role->admin_employee)) {
                                            $isApprovedByAdmin = true;
                                            break;
                                        }
                                    }
                                @endphp
                                @if ($isApprovedByAdmin)
                                    <tr>
                                        @foreach ($approval as $role)
                                            @if (in_array($role->role_name, ['Dept Head', 'Div Head']))
                                                @if (isset($role->by_admin) && strtolower($role->by_admin) == "t" && isset($role->admin_id) && !empty($role->admin_id) && isset($role->admin_employee))
                                                    <td>
                                                        Approved by:
                                                        <br/>
                                                        {{ $role->admin_employee->fullname }}
                                                    </td>
                                                @else
                                                    <td>&nbsp;</td>
                                                @endif
                                            @endif
                                        @endforeach
                                    </tr>
                                @endif
                            @endif
                        </table>
                    </td>
                </tr>
            </table>

            <br>

            <!-- ================= BARIS BAWAH ================= -->
            <table border="0" style="width: 100%; font-size: 11px;">
                <tr>
                    <td style="width: 100%; vertical-align: top;">
                        <table class="table-approve" style="width: 100%; text-align:center;">
                            <tr>
                                @foreach ($approval as $role)
                                    @if (!in_array($role->role_name, ['Dept Head', 'Div Head']))
                                        <th>{{ in_array($role->role_name, ['HC GA', 'Dept Head HC GA', 'Dept Head AR & AP']) ? 'Verified by' : 'Approved by' }}</th>
                                    @endif
                                @endforeach
                            </tr>
                            <tr>
                                @foreach ($approval as $role)
                                    @if (!in_array($role->role_name, ['Dept Head', 'Div Head']))
                                        <td style="width: 20%;">
                                            @if ($role->role_name == 'Dept Head')
                                                Approval 1
                                            @elseif ($role->role_name == 'Div Head')
                                                Approval 2
                                            @elseif ($role->role_name == 'Director')
                                                Approval 3
                                            @else
                                                @if ($role->role_name == 'Dept Head HC GA' && $employee_data->group_company == 'Plantations' && ($employee_data->location && $employee_data->location->location_type == 'Kebun'))
                                                    HCO Region
                                                @elseif ($role->role_name == 'HC GA' && $employee_data->group_company == 'Plantations' && ($employee_data->location && $employee_data->location->location_type == 'Kebun'))
                                                    HCO Region
                                                @elseif ($role->role_name == 'Dept Head AR & AP' && $employee_data->group_company == 'Plantations' && ($employee_data->location && $employee_data->location->location_type == 'Kebun'))
                                                    KTU
                                                @else
                                                    {{ $role->role_name }}
                                                @endif
                                            @endif
                                        </td>
                                    @endif
                                @endforeach
                            </tr>
                            <tr>
                                @foreach ($approval as $role)
                                    @if (!in_array($role->role_name, ['Dept Head', 'Div Head']))
                                        <td>
                                            @if ($role->approval_status == 'Approved')
                                                <br><img src="{{ asset('images/approved_64.png')}}" alt="logo">
                                            @elseif (isset($sppds) && (($role->layer==1 && optional($sppds->latestApprovalL1)->approved_at<>'') || ($role->layer==2 && optional($sppds->latestApprovalL2)->approved_at<>'')))
                                                <br><img src="{{ asset('images/approved_64.png')}}" alt="logo">
                                            @else
                                                <br><br><br><br><br>
                                            @endif
                                        </td>
                                    @endif
                                @endforeach
                            </tr>
                            <tr>
                                @foreach ($approval as $role)
                                    @if (!in_array($role->role_name, ['Dept Head', 'Div Head']))
                                        <td>{{ $role->employee ? $role->employee->fullname : '' }}</td>
                                    @endif
                                @endforeach
                            </tr>
                            <tr>
                                @foreach ($approval as $role)
                                    @if (!in_array($role->role_name, ['Dept Head', 'Div Head']))
                                        <td style="text-align:center;">
                                            @if ($role->approval_status == 'Approved')
                                                {{ $role->approved_at ? \Carbon\Carbon::parse($role->approved_at) : 'Date : ' }}
                                            @elseif (isset($sppds) && $role->layer==1 && optional($sppds->latestApprovalL1)->approved_at<>'')
                                                {{ $sppds->latestApprovalL1->approved_at }}
                                            @elseif (isset($sppds) && $role->layer==2 && optional($sppds->latestApprovalL2)->approved_at<>'')
                                                {{ $sppds->latestApprovalL2->approved_at }}
                                            @else
                                                &nbsp;
                                            @endif
                                        </td>
                                    @endif
                                @endforeach
                            </tr>
                            @if (auth()->check() && (auth()->user()->employee && (strtolower(auth()->user()->employee->group_company) == "property")))
                                @php
                                    $isApprovedByAdmin = false;
                                    foreach ($approval as $role) {
                                        if (isset($role->by_admin) && strtolower($role->by_admin) == "t" && isset($role->admin_id) && !empty($role->admin_id) && isset($role->admin_employee)) {
                                            $isApprovedByAdmin = true;
                                            break;
                                        }
                                    }
                                @endphp
                                @if ($isApprovedByAdmin)
                                    <tr>
                                        @foreach ($approval as $role)
                                            @if (!in_array($role->role_name, ['Dept Head', 'Div Head']))
                                                @if (isset($role->by_admin) && strtolower($role->by_admin) == "t" && isset($role->admin_id) && !empty($role->admin_id) && isset($role->admin_employee))
                                                    <td>
                                                        Approved by:
                                                        <br/>
                                                        {{ $role->admin_employee->fullname }}
                                                    </td>
                                                @else
                                                    <td>&nbsp;</td>
                                                @endif
                                            @endif
                                        @endforeach
                                    </tr>
                                @endif
                            @endif
                        </table>
                    </td>
                </tr>
            </table>
        </div>
    @else
        <div style="page-break-after:always;">
            <table border=0 style="width: 20%; font-size: 11px;">
                <tr>
                    <td style="vertical-align: top;">
                        <table class="table-approve" style="width: 100%; text-align: center; display: inline-table;">
                            <tr>
                                <th>Submitted By</th>
                            </tr>
                            <tr>
                                <td>User</td>
                            </tr>
                            <tr>
                                <td><br><br><br><br><br></td>
                            </tr>
                            <tr>
                                <td>{{ $transactions->employee->fullname }}</td>
                            </tr>
                            <tr>
                                <td>{{ $transactions->declaration_at }}</td>
                            </tr>
                        </table>
                    </td>

                </tr>
            </table>
            <table border=0 style="width: 100%; font-size: 11px;">
                <tr>
                    <td style="width: 100%;">
                        <table class="table-approve" style="text-align:center;">
                            <tr>
                                <th colspan="{{ count($approval) }}">Approval</th>
                            </tr>
                            <tr>
                                @foreach ($approval as $role)
                                    <td style="width: 20%;">
                                        @if ($role->role_name == 'Dept Head')
                                            Approval 1
                                        @elseif ($role->role_name == 'Div Head')
                                            Approval 2
                                        @elseif ($role->role_name == 'Director')
                                            Approval 3
                                        @else
                                            {{ $role->role_name }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                @foreach ($approval as $role)
                                    <td>
                                        @if ($role->approval_status == 'Approved')
                                            {{-- <br><img src="{{ public_path('images/approved_64.png')}}" alt="logo"> --}}
                                            <br><img src="{{ asset('images/approved_64.png')}}" alt="logo">
                                        @elseif (isset($sppds) && (($role->layer==1 && optional($sppds->latestApprovalDecL1)->approved_at<>'') || ($role->layer==2 && optional($sppds->latestApprovalDecL2)->approved_at<>'')))
                                            {{-- <br><img src="{{ public_path('images/approved_64.png')}}" alt="logo"> --}}
                                            <br><img src="{{ asset('images/approved_64.png')}}" alt="logo">
                                        @else
                                            <br><br><br><br><br>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                @foreach ($approval as $role)
                                    <td>{{ $role->employee ? $role->employee->fullname : '' }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                @foreach ($approval as $role)
                                    <td>
                                        @if ($role->approval_status == 'Approved')
                                            {{ $role->approved_at ? \Carbon\Carbon::parse($role->approved_at) : 'Date : ' }}
                                        @elseif (isset($sppds) && $role->layer==1 && optional($sppds->latestApprovalDecL1)->approved_at<>'')
                                            {{ $sppds->latestApprovalDecL1->approved_at }}
                                        @elseif (isset($sppds) && $role->layer==2 && optional($sppds->latestApprovalDecL2)->approved_at<>'')
                                            {{ $sppds->latestApprovalDecL2->approved_at }}
                                        @else
                                            &nbsp;
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            @if (auth()->check() && (auth()->user()->employee && (strtolower(auth()->user()->employee->group_company) == "property")))
                                @php
                                    $isApprovedByAdmin = false;

                                    foreach ($approval as $role) {
                                        if (isset($role->by_admin) && strtolower($role->by_admin) == "t" && isset($role->admin_id) && !empty($role->admin_id) && isset($role->admin_employee)) {
                                            $isApprovedByAdmin = true;
                                            break;
                                        }
                                    }
                                @endphp
                                @if ($isApprovedByAdmin)
                                    <tr>
                                        @foreach ($approval as $role)
                                            @if (isset($role->by_admin) && strtolower($role->by_admin) == "t" && isset($role->admin_id) && !empty($role->admin_id) && isset($role->admin_employee))
                                                <td>
                                                    Approved by:
                                                    <br/>
                                                    {{ $role->admin_employee->fullname }}
                                                </td>
                                            @else
                                                <td>&nbsp;</td>
                                            @endif
                                        @endforeach
                                    </tr>
                                @endif
                            @endif
                        </table>
                    </td>
                </tr>
            </table>
        </div>
    @endif

    <div>
        <h2 style="text-align: center">Cash Advanced Declaration Attachment</h2>
        @if ($transactions->type_ca == 'dns')
            @if ($transactions->approval_status != 'Rejected')
                @if (isset($detailCA['detail_perdiem']) &&
                        count($detailCA['detail_perdiem']) > 0 &&
                        !empty($detailCA['detail_perdiem'][0]['company_code']))
                    <table class="table-approve">
                        <tr>
                            <th colspan="6"><b>Perdiem Plan :</b></th>
                        </tr>
                        <tr class="head-row">
                            <td style="width:12%">Start Date</td>
                            <td style="width:12%">End Date</td>
                            <td>Office Location</td>
                            <td>Company Code</td>
                            <td>Total Days</td>
                            <td style="width:20%">Amount</td>
                        </tr>

                        @foreach ($detailCA['detail_perdiem'] as $perdiem)
                            <tr style="text-align: center">
                                <td>{{ \Carbon\Carbon::parse($perdiem['start_date'])->format('d-M-y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($perdiem['end_date'])->format('d-M-y') }}</td>
                                <td>
                                    @if ($perdiem['location'] == 'Others')
                                        Other ({{ $perdiem['other_location'] }})
                                    @else
                                        {{ $perdiem['location'] }}
                                    @endif
                                </td>
                                <td>{{ $perdiem['company_code'] }}</td>
                                <td>{{ $perdiem['total_days'] }} Days</td>
                                <td>
                                    <span style="float: left; margin-left:4px">Rp.</span>
                                    <span
                                        style="float: right;">{{ number_format($perdiem['nominal'], 0, ',', '.') }}</span>
                                </td>
                            </tr>
                        @endforeach
                        <tr class="total-row">
                            <td colspan="4" class="head-row">Total</td>
                            <td>
                                {{ array_sum(array_column($detailCA['detail_perdiem'], 'total_days')) }} Days
                            </td>
                            <td>
                                <span style="float: left; margin-left:4px">Rp.</span>
                                <span
                                    style="float: right;">{{ number_format(array_sum(array_column($detailCA['detail_perdiem'], 'nominal')), 0, ',', '.') }}</span>
                            </td>
                        </tr>
                    </table>
                @endif
            @endif

            @if (count($declareCA['detail_perdiem']) > 0 && !empty($declareCA['detail_perdiem'][0]['company_code']))
                <table class="table-approve">
                    <tr>
                        <th colspan="6"><b>Perdiem Declaration :</b></th>
                    </tr>
                    <tr class="head-row">
                        <td style="width:12%">Start Date</td>
                        <td style="width:12%">End Date</td>
                        <td>Office Location</td>
                        <td>Company Code</td>
                        <td>Total Days</td>
                        <td style="width:20%">Amount</td>
                    </tr>

                    @foreach ($declareCA['detail_perdiem'] as $perdiem)
                        <tr style="text-align: center">
                            <td>{{ \Carbon\Carbon::parse($perdiem['start_date'])->format('d-M-y') }}</td>
                            <td>{{ \Carbon\Carbon::parse($perdiem['end_date'])->format('d-M-y') }}</td>
                            <td>
                                @if ($perdiem['location'] == 'Others')
                                    Other ({{ $perdiem['other_location'] }})
                                @else
                                    {{ $perdiem['location'] }}
                                @endif
                            </td>
                            <td>{{ $perdiem['company_code'] }}</td>
                            <td>{{ $perdiem['total_days'] }} Days</td>
                            <td>
                                <span style="float: left; margin-left:4px">Rp.</span>
                                <span
                                    style="float: right;">{{ number_format($perdiem['nominal'], 0, ',', '.') }}</span>
                            </td>
                        </tr>
                    @endforeach
                    <tr class="total-row">
                        <td colspan="4" class="head-row">Total</td>
                        <td>
                            {{ array_sum(array_column($declareCA['detail_perdiem'], 'total_days')) }} Days
                        </td>
                        <td>
                            <span style="float: left; margin-left:4px">Rp.</span>
                            <span
                                style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_perdiem'], 'nominal')), 0, ',', '.') }}</span>
                        </td>
                    </tr>
                </table>
            @endif

            @if ($transactions->approval_status != 'Rejected')
                @if (isset($detailCA['detail_meals']) &&
                        count($detailCA['detail_meals']) > 0 &&
                        !empty($detailCA['detail_meals'][0]['company_code']))
                    <table class="table-approve">
                        <tr>
                            <th colspan="6"><b>Meals Plan :</b></th>
                        </tr>
                        <tr class="head-row">
                            <td style="width:12%">Start Date</td>
                            <td style="width:12%">End Date</td>
                            <td style="width:12%">Company Code</td>
                            <td style="width:12%">Total Days</td>
                            <td>Information</td>
                            <td style="width:20%">Amount</td>
                        </tr>

                        @foreach ($detailCA['detail_meals'] as $meals)
                            <tr style="text-align: center">
                                <td>{{ isset($meals['start_date']) ? \Carbon\Carbon::parse($meals['start_date'])->format('d-M-y') : \Carbon\Carbon::parse($meals['tanggal'])->format('d-M-y') }}</td>
                                <td>{{ isset($meals['end_date']) ? \Carbon\Carbon::parse($meals['end_date'])->format('d-M-y') : \Carbon\Carbon::parse($meals['tanggal'])->format('d-M-y') }}</td>
                                <td>{{ $meals['company_code'] }}</td>
                                <td>{{ $meals['total_days'] }} Days</td>
                                <td style="text-align: left">{{ $meals['keterangan'] }}</td>
                                <td>
                                    <span style="float: left; margin-left:4px">Rp.</span>
                                    <span
                                        style="float: right;">{{ number_format($meals['nominal'], 0, ',', '.') }}</span>
                                </td>
                            </tr>
                        @endforeach
                        <tr class="total-row">
                            <td colspan="5" class="head-row">Total</td>
                            <td>
                                <span style="float: left; margin-left:4px">Rp.</span>
                                <span
                                    style="float: right;">{{ number_format(array_sum(array_column($detailCA['detail_meals'], 'nominal')), 0, ',', '.') }}</span>
                            </td>
                        </tr>
                    </table>
                @endif
            @endif

            @if (isset($declareCA['detail_meals']) &&
                    count($declareCA['detail_meals']) > 0 &&
                    !empty($declareCA['detail_meals'][0]['company_code']))
                <table class="table-approve">
                    <tr>
                        <th colspan="6"><b>Meals Declaration :</b></th>
                    </tr>
                    <tr class="head-row">
                        <td style="width:12%">Start Date</td>
                        <td style="width:12%">End Date</td>
                        <td style="width:12%">Company Code</td>
                        <td style="width:12%">Total Days</td>
                        <td>Information</td>
                        <td style="width:20%">Amount</td>
                    </tr>

                    @foreach ($declareCA['detail_meals'] as $meals)
                        <tr style="text-align: center">

                            <td>{{ isset($meals['start_date']) ? \Carbon\Carbon::parse($meals['start_date'])->format('d-M-y') : \Carbon\Carbon::parse($meals['tanggal'])->format('d-M-y') }}</td>
                            <td>{{ isset($meals['end_date']) ? \Carbon\Carbon::parse($meals['end_date'])->format('d-M-y') : \Carbon\Carbon::parse($meals['tanggal'])->format('d-M-y') }}</td>

                            <td>{{ $meals['company_code'] }}</td>
                            <td>{{ $meals['total_days'] }} Days</td>
                            <td style="text-align: left">{{ $meals['keterangan'] }}</td>
                            <td>
                                <span style="float: left; margin-left:4px">Rp.</span>
                                <span style="float: right;">{{ number_format($meals['nominal'], 0, ',', '.') }}</span>
                            </td>
                        </tr>
                    @endforeach
                    <tr class="total-row">
                        <td colspan="5" class="head-row">Total</td>
                        <td>
                            <span style="float: left; margin-left:4px">Rp.</span>
                            <span
                                style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_meals'] ?? [], 'nominal')), 0, ',', '.') }}</span>
                        </td>
                    </tr>
                </table>
            @endif

            @if ($transactions->approval_status != 'Rejected')
                @if (isset($detailCA['detail_transport']) &&
                        count($detailCA['detail_transport']) > 0 &&
                        !empty($detailCA['detail_transport'][0]['company_code']))
                    <table class="table-approve">
                        <tr>
                            <th colspan="4"><b>Transport Plan :</b></th>
                        </tr>
                        <tr class="head-row">
                            <td style="width:12%">Date</td>
                            <td>Information</td>
                            <td style="width:16%">Company Code</td>
                            <td style="width:20%">Amount</td>
                        </tr>

                        @foreach ($detailCA['detail_transport'] as $transport)
                            @if (!empty($transport['company_code']))
                                <tr style="text-align: center">
                                    <td>{{ \Carbon\Carbon::parse($transport['tanggal'])->format('d-M-y') }}</td>
                                    <td style="text-align: left">{{ $transport['keterangan'] }}</td>
                                    <td>{{ $transport['company_code'] }}</td>
                                    <td>
                                        <span style="float: left; margin-left:4px">Rp.</span>
                                        <span
                                            style="float: right;">{{ number_format($transport['nominal'], 0, ',', '.') }}</span>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                        <tr class="total-row">
                            <td colspan="3" class="head-row">Total</td>
                            <td>
                                <span style="float: left; margin-left:4px">Rp.</span>
                                <span
                                    style="float: right;">{{ number_format(array_sum(array_column($detailCA['detail_transport'], 'nominal')), 0, ',', '.') }}</span>
                            </td>
                        </tr>
                    </table>
                @endif
            @endif

            @if (count($declareCA['detail_transport']) > 0 && !empty($declareCA['detail_transport'][0]['company_code']))
                <table class="table-approve">
                    <tr>
                        <th colspan="4"><b>Transport Declaration :</b></th>
                    </tr>
                    <tr class="head-row">
                        <td style="width:12%">Date</td>
                        <td>Information</td>
                        <td style="width:16%">Company Code</td>
                        <td style="width:20%">Amount</td>
                    </tr>

                    @foreach ($declareCA['detail_transport'] as $transport_dec)
                        @if (!empty($transport_dec['company_code']))
                            <tr style="text-align: center">
                                <td>{{ \Carbon\Carbon::parse($transport_dec['tanggal'])->format('d-M-y') }}</td>
                                <td style="text-align: left">{{ $transport_dec['keterangan'] }}</td>
                                <td>{{ $transport_dec['company_code'] }}</td>
                                <td>
                                    <span style="float: left; margin-left:4px">Rp.</span>
                                    <span
                                        style="float: right;">{{ number_format($transport_dec['nominal'], 0, ',', '.') }}</span>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                    <tr class="total-row">
                        <td colspan="3" class="head-row">Total</td>
                        <td>
                            <span style="float: left; margin-left:4px">Rp.</span>
                            <span
                                style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_transport'], 'nominal')), 0, ',', '.') }}</span>
                        </td>
                    </tr>
                </table>
            @endif

            @if ($transactions->approval_status != 'Rejected')
                @if (isset($detailCA['detail_penginapan']) &&
                        count($detailCA['detail_penginapan']) > 0 &&
                        !empty($detailCA['detail_penginapan'][0]['company_code']))
                    <table class="table-approve">
                        <tr>
                            <th colspan="6"><b>Accomodation Plan :</b></th>
                        </tr>
                        <tr class="head-row">
                            <td style="width:12%">Start Date</td>
                            <td style="width:12%">End Date</td>
                            <td>Hotel Name</td>
                            <td>Company Code</td>
                            <td>Total Nights</td>
                            <td style="width:20%">Amount</td>
                        </tr>

                        @foreach ($detailCA['detail_penginapan'] as $penginapan)
                            <tr style="text-align: center">
                                <td>{{ \Carbon\Carbon::parse($penginapan['start_date'])->format('d-M-y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($penginapan['end_date'])->format('d-M-y') }}</td>
                                <td>{{ $penginapan['hotel_name'] }}</td>
                                <td>{{ $penginapan['company_code'] }}</td>
                                <td>{{ $penginapan['total_days']-1 }} Night</td>
                                <td>
                                    <span style="float: left; margin-left:4px">Rp.</span>
                                    <span
                                        style="float: right;">{{ number_format($penginapan['nominal'], 0, ',', '.') }}</span>
                                </td>
                            </tr>
                        @endforeach
                        <tr class="total-row">
                            <td colspan="4" class="head-row">Total</td>
                            <td>
                                {{ array_sum(array_column($detailCA['detail_penginapan'], 'total_days'))-1 }} Night
                            </td>
                            <td>
                                <span style="float: left; margin-left:4px">Rp.</span>
                                <span
                                    style="float: right;">{{ number_format(array_sum(array_column($detailCA['detail_penginapan'], 'nominal')), 0, ',', '.') }}</span>
                            </td>
                        </tr>
                    </table>
                @endif
            @endif

            @if (count($declareCA['detail_penginapan']) > 0 && !empty($declareCA['detail_penginapan'][0]['company_code']))
                <table class="table-approve">
                    <tr>
                        <th colspan="6"><b>Accomodation Declaration :</b></th>
                    </tr>
                    <tr class="head-row">
                        <td style="width:12%">Start Date</td>
                        <td style="width:12%">End Date</td>
                        <td>Hotel Name</td>
                        <td>Company Code</td>
                        <td>Total Nights</td>
                        <td style="width:20%">Amount</td>
                    </tr>

                    @foreach ($declareCA['detail_penginapan'] as $penginapan_dec)
                        <tr style="text-align: center">
                            <td>{{ \Carbon\Carbon::parse($penginapan_dec['start_date'])->format('d-M-y') }}</td>
                            <td>{{ \Carbon\Carbon::parse($penginapan_dec['end_date'])->format('d-M-y') }}</td>
                            <td>{{ $penginapan_dec['hotel_name'] }}</td>
                            <td>{{ $penginapan_dec['company_code'] }}</td>
                            <td>{{ $penginapan_dec['total_days']-1 }} Night</td>
                            <td>
                                <span style="float: left; margin-left:4px">Rp.</span>
                                <span
                                    style="float: right;">{{ number_format($penginapan_dec['nominal'], 0, ',', '.') }}</span>
                            </td>
                        </tr>
                    @endforeach
                    <tr class="total-row">
                        <td colspan="4" class="head-row">Total</td>
                        <td>
                            {{ array_sum(array_column($declareCA['detail_penginapan'], 'total_days'))-1 }} Night
                        </td>
                        <td>
                            <span style="float: left; margin-left:4px">Rp.</span>
                            <span
                                style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_penginapan'], 'nominal')), 0, ',', '.') }}</span>
                        </td>
                    </tr>
                </table>
            @endif

            @if ($transactions->approval_status != 'Rejected')
                @if (isset($detailCA['detail_lainnya']) &&
                        count($detailCA['detail_lainnya']) > 0 &&
                        !empty($detailCA['detail_lainnya'][0]['tanggal']))
                    <table class="table-approve">
                        <tr>
                            <th colspan="3"><b>Others Plan :</b></th>
                        </tr>
                        <tr class="head-row">
                            <td style="width:12%">Date</td>
                            <td style="width:12%">Type of Others</td>
                            <td>Information</td>
                            <td style="width:20%">Amount</td>
                        </tr>

                        @foreach ($detailCA['detail_lainnya'] as $lainnya)
                            <tr style="text-align: center">
                                <td>{{ \Carbon\Carbon::parse($lainnya['tanggal'])->format('d-M-y') }}</td>
                                <td style="text-align: left">@isset($lainnya['type'])
                                    {{ $lainnya['type'] }}
                                @endisset</td>

                                <td style="text-align: left">{{ $lainnya['keterangan'] }}</td>
                                <td>
                                    <span style="float: left; margin-left:4px">Rp.</span>
                                    <span
                                        style="float: right;">{{ number_format($lainnya['nominal'], 0, ',', '.') }}</span>
                                </td>
                            </tr>
                        @endforeach
                        <tr class="total-row">
                            <td colspan="3" class="head-row">Total</td>
                            <td>
                                <span style="float: left; margin-left:4px">Rp.</span>
                                <span
                                    style="float: right;">{{ number_format(array_sum(array_column($detailCA['detail_lainnya'], 'nominal')), 0, ',', '.') }}</span>
                            </td>
                        </tr>
                    </table>
                @endif
            @endif

            @if (count($declareCA['detail_lainnya']) > 0 && !empty($declareCA['detail_lainnya'][0]['tanggal']))
                <table class="table-approve">
                    <tr>
                        <th colspan="4"><b>Others Declaration :</b></th>
                    </tr>
                    <tr class="head-row">
                        <td style="width:12%">Date</td>
                        <td style="width:12%">Type of Others</td>
                        <td>Information</td>
                        <td style="width:20%">Amount</td>
                    </tr>

                    @foreach ($declareCA['detail_lainnya'] as $lainnya_dec)
                        <tr style="text-align: center">
                            <td>{{ \Carbon\Carbon::parse($lainnya_dec['tanggal'])->format('d-M-y') }}</td>
                            <td style="text-align: left">@isset($lainnya_dec['type'])
                                {{ $lainnya_dec['type'] }}
                            @endisset</td>
                            <td style="text-align: left">{{ $lainnya_dec['keterangan'] }}</td>
                            <td>
                                <span style="float: left; margin-left:4px">Rp.</span>
                                <span
                                    style="float: right;">{{ number_format($lainnya_dec['nominal'], 0, ',', '.') }}</span>
                            </td>
                        </tr>
                    @endforeach
                    <tr class="total-row">
                        <td colspan="3" class="head-row">Total</td>
                        <td>
                            <span style="float: left; margin-left:4px">Rp.</span>
                            <span
                                style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_lainnya'], 'nominal')), 0, ',', '.') }}</span>
                        </td>
                    </tr>
                </table>
            @endif
        @elseif ($transactions->type_ca == 'ndns')
            <table class="table-approve">
                <tr>
                    <th colspan="4"><b>Detail Non Business Travel :</b></th>
                </tr>
                <tr class="head-row">
                    <td style="width:12%">Date</td>
                    <td>Information</td>
                    <td style="width:20%">Amount</td>
                </tr>

                @foreach ($detailCA as $item)
                    <tr>
                        <td style="text-align: center">
                            {{ \Carbon\Carbon::parse($item['tanggal_nbt'])->format('d-M-y') }}</td>
                        <td style="text-align: left">{{ $item['keterangan_nbt'] }}</td>
                        <td>
                            <span style="float: left; margin-left:4px">Rp.</span>
                            <span style="float: right;">{{ number_format($item['nominal_nbt'], 0, ',', '.') }}</span>
                        </td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="3" class="head-row">Total</td>
                    <td>
                        <span style="float: left; margin-left:4px">Rp.</span>
                        <span
                            style="float: right;">{{ number_format(array_sum(array_column($detailCA, 'nominal_nbt')), 0, ',', '.') }}</span>
                    </td>
                </tr>
            </table>
            <table class="table-approve">
                <tr>
                    <th colspan="4"><b>Detail Non Business Travel Declaration :</b></th>
                </tr>
                <tr class="head-row">
                    <td style="width:12%">Date</td>
                    <td>Information</td>
                    <td style="width:20%">Amount</td>
                </tr>

                @foreach ($declareCA as $nbt)
                    <tr style="text-align: center">
                        <td>{{ \Carbon\Carbon::parse($nbt['tanggal_nbt'])->format('d-M-y') }}</td>
                        <td style="text-align: left">{{ $nbt['keterangan_nbt'] }}</td>
                        <td>
                            <span style="float: left; margin-left:4px">Rp.</span>
                            <span style="float: right;">{{ number_format($nbt['nominal_nbt'], 0, ',', '.') }}</span>
                        </td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="3" class="head-row">Total</td>
                    <td>
                        <span style="float: left; margin-left:4px">Rp.</span>
                        <span
                            style="float: right;">{{ number_format(array_sum(array_column($declareCA, 'nominal_nbt')), 0, ',', '.') }}</span>
                    </td>
                </tr>
            </table>
        @elseif ($transactions->type_ca == 'entr')
            @if (count($detailCA['detail_e']) > 0 && !empty($detailCA['detail_e'][0]['type']))
                <table class="table-approve">
                    <tr>
                        <td colspan="3"><b>Detail Entertain :</b></td>
                    </tr>
                    <tr class="head-row">
                        <th style="width:23%">Type</th>
                        <th>Information</th>
                        <th style="width:20%">Amount</th>
                    </tr>

                    @foreach ($detailCA['detail_e'] as $detail)
                        <tr style="text-align: center">
                            @php
                                $typeMap = [
                                    'food' => 'Food/Beverages/Souvenir',
                                    'transport' => 'Transport',
                                    'accommodation' => 'Accommodation',
                                    'gift' => 'Gift',
                                    'fund' => 'Fund',
                                    'meeting' => 'Meeting',
                                    'event' => 'Event',
                                ];
                            @endphp
                            <td>{{ $typeMap[$detail['type']] ?? $detail['type'] }}</td>
                            <td style="text-align: left">{{ $detail['fee_detail'] }}</td>
                            <td>
                                <span style="float: left; margin-left:4px">Rp.</span>
                                <span
                                    style="float: right;">{{ number_format($detail['nominal'], 0, ',', '.') }}</span>
                            </td>
                        </tr>
                    @endforeach
                    <tr class="total-row">
                        <td colspan="2" class="head-row">Total</td>
                        <td>
                            <span style="float: left; margin-left:4px">Rp.</span>
                            <span
                                style="float: right;">{{ number_format(array_sum(array_column($detailCA['detail_e'], 'nominal')), 0, ',', '.') }}</span>
                        </td>
                    </tr>
                </table>
            @endif

            @if (count($declareCA['detail_e']) > 0 && !empty($declareCA['detail_e'][0]['type']))
                <table class="table-approve">
                    <tr>
                        <td colspan="3"><b>Detail Entertain Deklarasi :</b></td>
                    </tr>
                    <tr class="head-row">
                        <th style="width:23%">Type</th>
                        <th>Information</th>
                        <th style="width:20%">Amount</th>
                    </tr>

                    @foreach ($declareCA['detail_e'] as $detail_dec)
                        <tr style="text-align: center">
                            @php
                                $typeMap = [
                                    'food' => 'Food/Beverages/Souvenir',
                                    'transport' => 'Transport',
                                    'accommodation' => 'Accommodation',
                                    'gift' => 'Gift',
                                    'fund' => 'Fund',
                                    'meeting' => 'Meeting',
                                    'event' => 'Event',
                                ];
                            @endphp
                            <td>{{ $typeMap[$detail_dec['type']] ?? $detail_dec['type'] }}</td>
                            <td style="text-align: left">{{ $detail_dec['fee_detail'] }}</td>
                            <td>
                                <span style="float: left; margin-left:4px">Rp.</span>
                                <span
                                    style="float: right;">{{ number_format($detail_dec['nominal'], 0, ',', '.') }}</span>
                            </td>
                        </tr>
                    @endforeach
                    <tr class="total-row">
                        <td colspan="2" class="head-row">Total</td>
                        <td>
                            <span style="float: left; margin-left:4px">Rp.</span>
                            <span
                                style="float: right;">{{ number_format(array_sum(array_column($declareCA['detail_e'], 'nominal')), 0, ',', '.') }}</span>
                        </td>
                    </tr>
                </table>
            @endif

            @if (count($detailCA['relation_e']) > 0 && !empty($detailCA['relation_e'][0]['name']))
                <table class="table-approve">
                    <tr>
                        <td colspan="5"><b>Relation Entertain:</b></td>
                    </tr>
                    <tr class="head-row">
                        <th>Name</th>
                        <th>Position</th>
                        <th>Company</th>
                        <th>Purpose</th>
                        <th>Relation Type</th>
                    </tr>

                    @foreach ($detailCA['relation_e'] as $relation)
                        <tr style="text-align: center">
                            <td>{{ $relation['name'] }}</td>
                            <td>{{ $relation['position'] }}</td>
                            <td>{{ $relation['company'] }}</td>
                            <td>{{ $relation['purpose'] }}</td>
                            <td>
                                @php
                                    $relationTypes = [];
                                    $typeMap = [
                                        'Food' => 'Food/Beverages/Souvenir',
                                        'Gift' => 'Gift',
                                        'Transport' => 'Transport',
                                        'Accommodation' => 'Accommodation',
                                        'Fund' => 'Fund',
                                        'Meeting' => 'Meeting',
                                        'Event' => 'Event',
                                    ];

                                    // Mengumpulkan semua tipe relasi yang berstatus true
                                    foreach ($relation['relation_type'] as $type => $status) {
                                        if ($status && isset($typeMap[$type])) {
                                            $relationTypes[] = $typeMap[$type]; // Menggunakan pemetaan untuk mendapatkan deskripsi
                                        }
                                    }
                                @endphp

                                {{ implode(', ', $relationTypes) }} {{-- Menggabungkan tipe relasi yang relevan menjadi string --}}
                            </td>
                        </tr>
                    @endforeach
                </table>
            @endif

            @if (count($declareCA['relation_e']) > 0 && !empty($declareCA['relation_e'][0]['name']))
                <table class="table-approve">
                    <tr>
                        <td colspan="5"><b>Relation Entertain Declaration :</b></td>
                    </tr>
                    <tr class="head-row">
                        <th>Name</th>
                        <th>Position</th>
                        <th>Company</th>
                        <th>Purpose</th>
                        <th>Relation Type</th>
                    </tr>

                    @foreach ($declareCA['relation_e'] as $relation_dec)
                        <tr style="text-align: center">
                            <td>{{ $relation_dec['name'] }}</td>
                            <td>{{ $relation_dec['position'] }}</td>
                            <td>{{ $relation_dec['company'] }}</td>
                            <td>{{ $relation_dec['purpose'] }}</td>
                            <td>
                                @php
                                    $relationTypes = [];
                                    $typeMap = [
                                        'Food' => 'Food/Beverages/Souvenir',
                                        'Gift' => 'Gift',
                                        'Transport' => 'Transport',
                                        'Accommodation' => 'Accommodation',
                                        'Fund' => 'Fund',
                                        'Meeting' => 'Meeting',
                                        'Event' => 'Event',
                                    ];

                                    // Mengumpulkan semua tipe relasi yang berstatus true
                                    foreach ($relation_dec['relation_type'] as $type => $status) {
                                        if ($status && isset($typeMap[$type])) {
                                            $relationTypes[] = $typeMap[$type]; // Menggunakan pemetaan untuk mendapatkan deskripsi
                                        }
                                    }
                                @endphp

                                {{ implode(', ', $relationTypes) }} {{-- Menggabungkan tipe relasi yang relevan menjadi string --}}
                            </td>
                        </tr>
                    @endforeach
                </table>
            @endif
        @endif
    </div>

    <table class="table-approve" style="width: 64%">
        <tr>
            <th colspan="2"><b>Total Attachment :</b></th>
        </tr>
        <tr class="head-row">
            <td class="label" style="width:70%; text-align:right">Total Cash Advanced Declaration</td>
            <td>
                <span style="float: left; margin-left:4px">Rp.</span>
                <span style="float: right;">{{ number_format($transactions->total_ca, 0, ',', '.') }}</span>
            </td>
        </tr>
        <tr class="head-row">
            <td class="label" style="width:70%; text-align:right">Total Declaration</td>
            <td>
                <span style="float: left; margin-left:4px">Rp.</span>
                <span style="float: right;">{{ number_format($transactions->total_real, 0, ',', '.') }}</span>
            </td>
        </tr>
        <tr class="head-row">
            <td class="label" style="width:70%; text-align:right;">Balance</td>
            <td>
                <span style="float: left; margin-left:4px">Rp.</span>
                <span style="float: right;">{{ number_format($transactions->total_cost, 0, ',', '.') }}</span>
            </td>
        </tr>
        @if ($transactions->total_cost > 0)
            <tr>
                <td style="text-align:center" colspan="2">
                    <span><b>Transfer To</b></span>
                    <span style="float: right">{{ $transactions->companies->contribution_level }} /
                        {{ $transactions->companies->account_number }}</span>
                </td>
            </tr>
        @elseif($transactions->total_cost < 0)
            <tr>
                <td style="text-align:center" colspan="2">
                    <span><b>Transfer To</b></span>
                    <span style="float: right">{{ $transactions->employee->bank_name }} -
                        {{ $transactions->employee->bank_account_number }} -
                        {{ $transactions->employee->bank_account_name }}</span>
                </td>
            </tr>
        @endif
    </table>
    <table>
    </table>

    <footer>
        <script type="text/php">
            if (isset($pdf)) {
                $x = {{ !empty($transactions->no_declaration) ? 310 : 360 }};
                $y = 810;
                $text = "Page {PAGE_NUM} of {PAGE_COUNT} Declaration Cash Advanced No. {{ $transactions->no_declaration ?: $transactions->no_ca }}";
                $font = null;
                $size = 8;
                $color = array(0, 0, 0);
                $word_space = 0.0;
                $char_space = 0.0;
                $angle = 0.0;

                // Tambahkan pengecekan PAGE_COUNT
                if ($pdf->get_page_count() > 1) {
                    $pdf->page_text($x, $y, $text, $font, $size, $color, $word_space, $char_space, $angle);
                }
            }
        </script>
    </footer>
</body>

</html>
