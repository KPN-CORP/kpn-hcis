@extends('layouts_.vertical', ['page_title' => 'Ticket (Admin)'])

@section('css')
    @vite(['node_modules/select2/dist/css/select2.min.css', 'node_modules/daterangepicker/daterangepicker.css', 'node_modules/bootstrap-touchspin/dist/jquery.bootstrap-touchspin.css', 'node_modules/bootstrap-datepicker/dist/css/bootstrap-datepicker.min.css', 'node_modules/bootstrap-timepicker/css/bootstrap-timepicker.min.css', 'node_modules/flatpickr/dist/flatpickr.min.css'])
    <style>
        th {
            color: white !important;
            text-align: center;
        }

        .dt-search {
            display: none;
        }

        .table {
            border-collapse: separate;
            width: 100%;
            position: relative;
            overflow: auto;
        }

        .table thead th {
            position: -webkit-sticky !important;
            /* For Safari */
            position: sticky !important;
            top: 0 !important;
            z-index: 2 !important;
            background-color: #AB2F2B !important;
            border-bottom: 2px solid #AB2F2B !important;
            padding-right: 6px;
            box-shadow: inset 2px 0 0 #AB2F2B;
        }

        .table tbody td {
            background-color: #fff !important;
            padding-right: 10px;
            position: relative;
        }

        .table th.sticky-col-header {
            position: -webkit-sticky !important;
            /* For Safari */
            position: sticky !important;
            left: 0 !important;
            z-index: 3 !important;
            background-color: #AB2F2B !important;
            border-right: 2px solid #AB2F2B !important;
            padding-right: 10px;
            box-shadow: inset 2px 0 0 #AB2F2B;
        }

        .table td.sticky-col {
            position: -webkit-sticky !important;
            /* For Safari */
            position: sticky !important;
            left: 0 !important;
            z-index: 1 !important;
            background-color: #fff !important;
            border-right: 2px solid #ddd !important;
            padding-right: 10px;
            box-shadow: inset 6px 0 0 #fff;
        }

        /* Penataan kotak processing (overlay, posisi titik) sudah ada di
           _preloader.scss, jadi TIDAK diulang di sini. Yang belum tertangani
           cuma satu hal: _preloader.scss berasumsi markup language.processing
           kita yang jadi "> div:last-child". Ternyata tidak - DataTables
           membangun kotaknya dengan .html(language.processing) lalu
           .append("<div>...4 div...</div>"), jadi anak terakhirnya adalah
           spinner biru bawaannya sendiri dan ikut tampil di samping titik
           .bouncing-loader kita.

           Specificity-nya lewat div.dt-container karena blok style ini
           dirender di <head> SEBELUM dataTables.bootstrap5.min.css. */
        div.dt-container div.dt-processing > div:last-child {
            display: none;
        }
    </style>
@endsection

@section('content')
    <!-- Begin Page Content -->
    <div class="container-fluid">
        <!-- Page Heading -->
        <div class="row">
            <div class="col-12">
                <div class="page-title-box">
                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item">{{ $parentLink }}</li>
                            <li class="breadcrumb-item active">{{ $link }}</li>
                        </ol>
                    </div>
                    <a href="{{ route('travel') }}" class="page-title"><i class="ri-arrow-left-circle-line"></i></a>
                    {{-- <button type="button" class="page-title btn btn-warning rounded-pill">Back</button> --}}
                </div>
            </div>
        </div>
        <!-- Content Row -->
        <div class="row">
            <div class="col-md-12">
                <div class="card shadow mb-4">
                    <div class="card-body">
                        <form action="{{ route('ticket.admin') }}" method="GET">
                            <div class="row align-items-center g-3">
                                <!-- Date Range Section -->
                                <div class="col-md-7">
                                    <div class="d-flex align-items-center mt-3">
                                        <label class="form-label me-2 mb-0" style="width: 80px;">Departure</label>
                                        <div class="input-group">
                                            <input type="date" class="form-control ml-3" id="start_date" name="start_date"
                                                placeholder="Start Date" title="Start Date" value="{{ request()->get('start_date') }}" onchange="updateEndDate()">
                                            <span class="px-2 mt-1">-</span>
                                            <input type="date" class="form-control" id="end_date" name="end_date"
                                                placeholder="End Date" title="End Date" value="{{ request()->get('end_date') }}" disabled>
                                        </div>
                                    </div>
                                </div>

                                <!-- Location Dropdown -->
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="tkt_type" class="form-label">Ticket Type</label>
                                        <select class="form-select select2" aria-label="Ticket Type" id="tkt_type"
                                            name="tkt_type">
                                            <option value=""
                                                {{ request()->get('tkt_type') == '-' ? 'selected' : '' }}>All Type</option>
                                            <option value="Cuti"
                                                {{ request()->get('tkt_type') == 'Cuti' ? 'selected' : '' }}>Cuti</option>
                                            <option value="Dinas"
                                                {{ request()->get('tkt_type') == 'Dinas' ? 'selected' : '' }}>Dinas</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Buttons -->
                                <div class="col-md-2">
                                    <div class="d-flex gap-2" style="margin-top: 24px;">
                                        <button class="btn btn-primary btn-sm" type="submit">Filter</button>
                                        @if (
                                            (isset($_GET['start_date']) && $_GET['start_date'] !== '') ||
                                                (isset($_GET['tkt_type']) && $_GET['tkt_type'] !== '-'))
                                            <button class="btn btn-success btn-sm" type="button"
                                                onclick="redirectToExportExcel()">
                                                <i class="ri-file-excel-2-line"></i> Export
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div class="card shadow mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h3 class="card-title mb-2">{{ $link }}</h3>
                                <div class="text-muted small">
                                    <span class="me-3 fs-5"><i
                                            class="ri-user-line me-1"></i>{{ Auth::user()->name }}</span>
                                    <span class="me-3 fs-5"><i
                                            class="ri-calendar-line me-1"></i>{{ date('l, d F Y') }}</span>
                                    <span class="me-3"><i class="ri-time-line me-1"></i><span id="currentTime"></span>
                                        WIB</span>
                                </div>
                            </div>
                            <div class="input-group" style="width: 30%;">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-white w-border-dark-subtle"><i
                                            class="ri-search-line"></i></span>
                                </div>
                                <input type="text" name="customsearch" id="customsearch"
                                    class="form-control w-border-dark-subtle border-left-0" placeholder="Search.."
                                    aria-label="search" aria-describedby="search">
                                {{-- &nbsp;&nbsp;&nbsp; --}}
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover dt-responsive nowrap mt-2" id="defaultTable"
                                width="100%" cellspacing="0">
                                <thead class="thead-light">
                                    <tr class="text-center">
                                        <th>No</th>
                                        <th>No. SPPD</th>
                                        <th>No. Ticket</th>
                                        <th>Requestor Name</th>
                                        <th>Total Tickets</th>
                                        <th>Purposes</th>
                                        <th>From/To</th>
                                        <th>Details</th>
                                        <th>Status</th>
                                        <th>Approval</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {{-- Baris tabel diisi DataTables server-side dari
                                         ticket.admin.data. Versi lama di bawah merender
                                         SELURUH tiket hasil filter sekaligus, lengkap
                                         dengan JSON detail per baris. Disimpan utuh
                                         sebagai pembanding.

                                    @foreach ($transactions as $transaction)
                                        <tr>
                                            <td style="text-align: center">{{ $loop->index + 1 }}</td>
                                            <td>{{ $transaction->no_sppd }}</td>
                                            <td>{{ $transaction->no_tkt }}</td>
                                            <td>{{ $transaction->employee->fullname ?? '-' }}</td>
                                            <td style="text-align: left">
                                                {{ $ticketCounts[$transaction->no_tkt]['total'] ?? 1 }} Tickets</td>
                                            <td>{{ $transaction->jns_dinas_tkt }}</td>
                                            <td>{{ $transaction->dari_tkt . '/' . $transaction->ke_tkt }}</td>
                                            <td class="text-info">
                                                <a class="text-info btn-detail" data-toggle="modal"
                                                    data-target="#detailModal" style="cursor: pointer"
                                                    data-tiket="{{ json_encode(
                                                        $ticket[$transaction->no_tkt]->map(function ($ticket) {
                                                            return [
                                                                // 'No. Ticket' => $ticket->no_tkt ?? 'No Data',
                                                                'No. SPPD' => $ticket->no_sppd,
                                                                'No. Ticket' => $ticket->no_tkt,
                                                                'Passengers Name' => $ticket->np_tkt,
                                                                'Unit' => $ticket->unit,
                                                                'Gender' => $ticket->jk_tkt,
                                                                'NIK' => $ticket->noktp_tkt,
                                                                'Phone No.' => $ticket->tlp_tkt,
                                                                'Transport Type.' => $ticket->jenis_tkt,
                                                                'From' => $ticket->dari_tkt,
                                                                'To' => $ticket->ke_tkt,
                                                                'Information' => $ticket->ket_tkt ?? 'No Data',
                                                                'Purposes' => $ticket->jns_dinas_tkt,
                                                                'Ticket Type' => $ticket->type_tkt,
                                                                'Departure Date' => date('d-M-Y', strtotime($ticket->tgl_brkt_tkt)),
                                                                'Time' => !empty($ticket->jam_brkt_tkt) ? date('H:i', strtotime($ticket->jam_brkt_tkt)) : 'No Data',
                                                                'Return Date' => isset($ticket->tgl_plg_tkt) ? date('d-M-Y', strtotime($ticket->tgl_plg_tkt)) : 'No Data',
                                                                'Return Time' => !empty($ticket->jam_plg_tkt) ? date('H:i', strtotime($ticket->jam_plg_tkt)) : 'No Data',
                                                            ];
                                                        }),
                                                    ) }}">
                                                    <u>Details</u>
                                                </a>
                                            </td>

                                            <td style="align-content: center">
                                                <span
                                                    class="badge rounded-pill bg-{{ $transaction->approval_status == 'Approved' ||
                                                    $transaction->approval_status == 'Declaration Approved' ||
                                                    $transaction->approval_status == 'Verified'
                                                        ? 'success'
                                                        : ($transaction->approval_status == 'Rejected' ||
                                                        $transaction->approval_status == 'Return/Refund' ||
                                                        $transaction->approval_status == 'Declaration Rejected'
                                                            ? 'danger'
                                                            : (in_array($transaction->approval_status, [
                                                                'Pending L1',
                                                                'Pending L2',
                                                                'Declaration L1',
                                                                'Declaration L2',
                                                                'Waiting Submitted',
                                                            ])
                                                                ? 'warning'
                                                                : ($transaction->approval_status == 'Draft'
                                                                    ? 'secondary'
                                                                    : (in_array($transaction->approval_status, ['Doc Accepted', 'Request Revision'])
                                                                        ? 'info'
                                                                        : 'secondary')))) }}"
                                                    style="font-size: 12px; padding: 0.5rem 1rem; cursor: {{ ($transaction->approval_status == 'Rejected' || $transaction->approval_status == 'Declaration Rejected') && isset($ticketApprovals[$transaction->id]) ? 'pointer' : 'default' }};"
                                                    @if (
                                                        ($transaction->approval_status == 'Rejected' || $transaction->approval_status == 'Declaration Rejected') &&
                                                            isset($ticketApprovals[$transaction->id])) onclick="showRejectInfo('{{ $transaction->id }}')"
                                                    title="Click to see rejection reason" @endif
                                                    @if ($transaction->approval_status == 'Pending L1') title="L1 Manager: {{ $transaction->manager_l1_name ?? 'Unknown' }}"
                                                    @elseif ($transaction->approval_status == 'Pending L2')
                                                    title="L2 Manager: {{ $transaction->manager_l2_name ?? 'Unknown' }}" @endif>
                                                    {{ $transaction->approval_status == 'Approved' ? 'Approved' : $transaction->approval_status }}
                                                </span>
                                            </td>
                                            <td class="text-center">

                                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill"
                                                    data-bs-toggle="modal" data-bs-target="#approvalModal"
                                                    data-id="{{ $transaction->id }}"
                                                    data-no="{{ $transaction->no_tkt }}"
                                                    data-sppd="{{ $transaction->no_sppd }}"
                                                    data-status="{{ $transaction->approval_status }}"
                                                    data-manager-l1="{{ $transaction->manager_l1_name }}"
                                                    data-manager-l2="{{ $transaction->manager_l2_name }}">
                                                    <i class="bi bi-list-check"></i>
                                                </button>
                                            </td>
                                            <td class="text-center">

                                                @php
                                                    $eTicketFiles = collect($transaction->e_tickets ?? [])->map(function ($file) {
                                                        return [
                                                            'path' => $file,
                                                            'url' => route('ticket.e-ticket', ['filename' => basename($file)]),
                                                        ];
                                                    })->values();
                                                @endphp

                                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill"
                                                    data-bs-toggle="modal" data-bs-target="#bookingModal"
                                                    data-no-id="{{ $transaction->id }}"
                                                    data-no-tkt="{{ $transaction->no_tkt }}"
                                                    data-booking-code="{{ $transaction->booking_code }}"
                                                    data-tkt-price="{{ $transaction->tkt_price }}"
                                                    data-e-ticket-files="{{ $eTicketFiles->toJson() }}"
                                                >

                                                    <i class="bi bi-ticket-perforated"></i>
                                                </button>
                                                <a href="{{ route('ticket.export', ['id' => $transaction->id]) }}"
                                                    class="btn btn-sm btn-outline-info rounded-pill" target="_blank"
                                                    title="Download PDF">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                                <form
                                                    action="{{ route('ticket.delete.admin', encrypt($transaction->id)) }}"
                                                    method="POST" style="display:inline;"
                                                    id="deleteForm_{{ $transaction->no_tkt }}">
                                                    @csrf
                                                    <input type="hidden" id="no_sppd_{{ $transaction->no_tkt }}"
                                                        value="{{ $transaction->no_tkt }}">
                                                    <button
                                                        class="btn btn-sm rounded-pill btn-outline-danger delete-button"
                                                        title="Delete" data-id="{{ $transaction->no_tkt }}">
                                                        <i class="ri-delete-bin-line"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                    --}}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('hcis.reimbursements.ticket.navigation.modalTicket')

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.3/js/dataTables.min.js"></script>
@endsection
@section('script')
    {{-- @vite(['resources/js/pages/demo.form-advanced.js']) --}}

    <!-- Include jQuery -->
    {{-- <script src="{{ asset('vendor/bootstrap/js/jquery-3.6.0.min.js') }}"></script> --}}

    <!-- Include Bootstrap Date Range Picker -->
    <script src="https://cdn.jsdelivr.net/npm/moment@2.29.1/min/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>

    {{-- <script src="{{ asset('/js/cashAdvanced/adminPage.js') }}"></script> --}}
    {{-- @include('js.hcis.cashAdvanced.adminPage') --}}
@endsection
@push('scripts')
    <script>
        $('#bookingModal').on('show.bs.modal', function(event) {
            var button = $(event.relatedTarget);
            var noId = button.data('no-id');
            var noTkt = button.data('no-tkt');
            var bookingCode = button.data('booking-code');
            var tktPrice = button.data('tkt-price');

            // Update the modal's input fields
            var modal = $(this);
            modal.find('#book_no_id').val(noId);
            modal.find('#booking_code').val(bookingCode);
            modal.find('#no_tkt').val(noTkt);
            modal.find('#tkt_price').val(tktPrice);
        });


        document.addEventListener('DOMContentLoaded', function() {
            const rejectModal = new bootstrap.Modal(document.getElementById('rejectReasonModal'), {
                keyboard: true,
                backdrop: 'static'
            });

            const closeButtons = document.querySelectorAll('[data-bs-dismiss="modal"]');
            closeButtons.forEach(button => {
                button.addEventListener('click', () => {
                    rejectModal.hide();
                });
            });

            function formatDate(dateTimeString) {
                // Create a new Date object from the dateTimeString
                var date = new Date(dateTimeString);

                // Extract day, month, year, hours, and minutes
                var day = ('0' + date.getDate()).slice(-2); // Ensure two digits
                var month = ('0' + (date.getMonth() + 1)).slice(-2); // Month is 0-based, so we add 1
                var year = date.getFullYear();
                var hours = ('0' + date.getHours()).slice(-2);
                var minutes = ('0' + date.getMinutes()).slice(-2);

                // Format the date as d/m/Y H:I
                return `${day}/${month}/${year} ${hours}:${minutes}`;
            }

            window.showRejectInfo = function(transactionId) {
                // Versi lama mencetak json_encode($ticketApprovals) dan
                // json_encode($employeeName) di sini. $employeeName itu
                // SELURUH isi tabel employees, ikut tercetak di HTML
                // halaman. Sekarang keduanya datang per halaman bersama
                // baris tabelnya.
                var ticketApprovals = (window.tktApprovalData || {}).rejected || {};
                var employeeName = (window.tktApprovalData || {}).employeeNames || {};

                var approval = ticketApprovals[transactionId];
                if (approval) {
                    var rejectedBy = employeeName[approval.employee_id] || 'N/A'; // Retrieve fullname
                    document.getElementById('rejectedBy').textContent = ': ' + rejectedBy;
                    document.getElementById('rejectionReason').textContent = ': ' + (approval.reject_info ||
                        'N/A');
                    var rejectionDate = approval.approved_at ? formatDate(approval.approved_at) : 'N/A';
                    document.getElementById('rejectionDate').textContent = ': ' + rejectionDate;

                    rejectModal.show();
                } else {
                    console.error('Approval information not found for transaction ID:', transactionId);
                }
            };

            // Add event listener for modal hidden event
            document.getElementById('rejectReasonModal').addEventListener('hidden.bs.modal', function() {
                console.log('Modal closed');
            });
        });

        $(document).ready(function() {
            // Delegated: baris tabel datang dari DataTables sesudah ready,
            // jadi $('.btn-detail').click() versi lama tidak akan kebagian.
            $(document).on('click', '.btn-detail', function() {
                var tiket = $(this).data('tiket');

                function createTableHtml(data, title) {
                    var tableHtml = '<h5>' + title + '</h5>';
                    tableHtml += `<div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>`;
                    var isArray = Array.isArray(data) && data.length > 0;

                    // Create headers
                    if (isArray) {
                        for (var key in data[0]) {
                            if (data[0].hasOwnProperty(key)) {
                                tableHtml += '<th>' + key + '</th>';
                            }
                        }
                    } else if (typeof data === 'object') {
                        for (var key in data) {
                            if (data.hasOwnProperty(key)) {
                                tableHtml += '<th>' + key + '</th>';
                            }
                        }
                    }

                    tableHtml += '</tr></thead><tbody>';

                    // Create rows
                    if (isArray) {
                        data.forEach(function(row) {
                            tableHtml += '<tr>';
                            for (var key in row) {
                                if (row.hasOwnProperty(key)) {
                                    tableHtml += '<td>' + row[key] + '</td>';
                                }
                            }
                            tableHtml += '</tr>';
                        });
                    } else if (typeof data === 'object') {
                        tableHtml += '<tr>';
                        for (var key in data) {
                            if (data.hasOwnProperty(key)) {
                                tableHtml += '<td>' + data[key] + '</td>';
                            }
                        }
                        tableHtml += '</tr>';
                    }

                    tableHtml += '</tbody></table></div>';
                    return tableHtml;
                }

                // Saat menggunakan fungsi createTableHtml dan menginisialisasi DataTable
                $(document).ready(function() {
                    var data = [ /* array atau objek data */ ];
                    var title = "Table Title";

                    // 1. Generate HTML tabel
                    var tableHtml = createTableHtml(data, title);

                    // 2. Masukkan tabel ke dalam DOM
                    $('#tableContainer').html(tableHtml);

                    // 3. Inisialisasi DataTable setelah tabel ada di DOM
                    $('.scheduleTable').DataTable({
                        paging: false,
                        searching: false,
                    });
                });


                // $('#detailTypeHeader').text('Detail Information');
                $('#detailContent').empty();

                try {
                    var content = '';

                    if (tiket && tiket !== 'undefined') {
                        var tiketData = typeof tiket === 'string' ? JSON.parse(tiket) : tiket;
                        content += createTableHtml(tiketData, 'Ticket Detail');
                    }

                    if (content !== '') {
                        $('#detailContent').html(content);
                    } else {
                        $('#detailContent').html('<p>No detail information available.</p>');
                    }

                    $('#detailModal').modal('show');
                } catch (e) {
                    $('#detailContent').html('<p>Error loading data</p>');
                }
            });

            $('#detailModal').on('hidden.bs.modal', function() {
                $('body').removeClass('modal-open').css({
                    overflow: '',
                    padding: ''
                });
                $('.modal-backdrop').remove();
            });
        });

        // Diisi ulang tiap kali DataTables menarik halaman baru.
        window.tktApprovalData = {
            approvals: [],
            rejected: {},
            employeeNames: {},
        };

        // Tabel Ticket (Admin): DataTables server-side. Versi lama di bawah
        // memaging di sisi browser atas seluruh baris yang sudah dirender.
        // $(document).ready(function() {
        //     var table = $('#defaultTable').DataTable({
        //         "pageLength": 10 // Set default page length
        //     });
        //
        //     $('#customsearch').on('input', function () {
        //         table.search(this.value).draw();
        //     });
        //
        //     $('#dt-length-0').val(10);
        //     $('#dt-length-0').trigger('change');
        // });
        var tktReportTable = $('#defaultTable').DataTable({
            dom: "lrtip",
            processing: true,
            serverSide: true,
            searchDelay: 400,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            order: [],
            ajax: {
                // URL relatif (absolute: false): di belakang reverse proxy
                // yang menterminasi TLS, route() absolut bisa keluar sebagai
                // http:// walau halamannya https:// sehingga ajax-nya
                // diblokir browser ("mixed active content").
                url: @json(route('ticket.admin.data', [], false)),
                data: function(d) {
                    // Ikut filter yang sedang aktif di URL halaman.
                    d.start_date = @json(request()->get('start_date'));
                    d.end_date = @json(request()->get('end_date'));
                    d.tkt_type = @json(request()->get('tkt_type'));
                },
                dataSrc: function(json) {
                    window.tktApprovalData = json.approvals || {
                        approvals: [],
                        rejected: {},
                        employeeNames: {},
                    };

                    return json.data;
                },
            },
            columnDefs: [
                // No, Total Tickets, Details, Approval dan Actions tidak bisa
                // diurutkan di SQL.
                {
                    orderable: false,
                    targets: [0, 4, 7, 9, 10]
                },
                {
                    className: "text-center align-middle",
                    targets: [0, 9, 10]
                },
                {
                    className: "align-middle",
                    targets: [1, 2, 3, 4, 5, 6, 7, 8]
                },
            ],
            language: {
                // Titik-titik yang sama seperti #preloader. Penataan kotak
                // processing-nya ada di _preloader.scss; spinner bawaan
                // DataTables disembunyikan lewat CSS di blok style halaman.
                processing: '<div class="dt-loader"><div class="bouncing-loader"><div></div><div></div><div></div></div></div>',
            },
        });

        $('#customsearch').on('input', function() {
            tktReportTable.search(this.value).draw();
        });

        // #preloader (loader.blade.php) memakai .bouncing-loader yang sama
        // dengan kotak processing tabel, dan app.js baru menyembunyikannya di
        // window.load + delay 350ms + fade "slow", jadi dua animasi yang
        // identik tampil bersamaan. Dimatikan begitu tabelnya dibuat.
        //
        // Ini TIDAK bisa lewat .on("processing.dt"): DataTables menyalakan
        // processing secara sinkron di dalam .DataTable() di atas, jadi event
        // pertamanya sudah lewat sebelum listener-nya sempat terpasang.
        if (typeof hideLoader === "function") {
            hideLoader();
        } else {
            $("#preloader").hide();
        }

        function redirectToExportExcel() {
            const route = "{{ route('ticket.excel') }}";

            const startDate = document.getElementById("start_date").value;
            const endDate = document.getElementById("end_date").value;
            const tktType = document.getElementById("tkt_type").value;

            // Create a form element
            const form = document.createElement("form");
            form.method = "GET";
            form.action = route;

            const startDateInput = document.createElement("input");
            startDateInput.type = "hidden";
            startDateInput.name = "start_date";
            startDateInput.value = startDate;

            const endDateInput = document.createElement("input");
            endDateInput.type = "hidden";
            endDateInput.name = "end_date";
            endDateInput.value = endDate;

            const tktTypeInput = document.createElement("input");
            tktTypeInput.type = "hidden";
            tktTypeInput.name = "tkt_type";
            tktTypeInput.value = tktType;

            form.appendChild(startDateInput);
            form.appendChild(endDateInput);
            form.appendChild(tktTypeInput);

            // Append the form to the body and submit it
            document.body.appendChild(form);
            form.submit();
        }

        const bookButtons = document.querySelectorAll('[data-bs-toggle="modal"]');
        bookButtons.forEach(button => {
            button.addEventListener('click', function() {
                const tktNumber = this.getAttribute('data-no-tkt');
                const idNumber = this.getAttribute('data-no-id');

                document.getElementById('book_no_tkt').textContent = tktNumber;
                document.getElementById('book_no_id').value = idNumber; // Mengisi input no_id
            });
        });

        function updateDateTime() {
            const now = new Date();

            // Format time
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');

            // Update DOM elements
            document.getElementById('currentTime').textContent = `${hours}:${minutes}:${seconds}`;
        }

        // Update immediately and then every second
        updateDateTime();
        setInterval(updateDateTime, 1000);
    </script>

    <script>
        function updateEndDate() {
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            const startDate = new Date(startDateInput.value);

            // Set min attribute for end date to the selected start date + 1 day
            if (startDateInput.value) {
                const minDate = new Date(startDate);
                minDate.setDate(minDate.getDate() + 1); // Disable the start date

                // Enable end date input
                endDateInput.disabled = false;
                // Set min and max for end date
                endDateInput.min = minDate.toISOString().split('T')[0];

                // Set max to 3 months from the start date
                const maxDate = new Date(startDate);
                maxDate.setMonth(startDate.getMonth() + 3);

                // Set max attribute for end date
                endDateInput.max = maxDate.toISOString().split('T')[0];

                // Optionally reset the end date if it is before the new min date
                if (new Date(endDateInput.value) < minDate) {
                    endDateInput.value = '';
                }
            } else {
                // Disable end date input if no start date is selected
                endDateInput.disabled = true;
                endDateInput.value = ''; // Clear the end date input
            }
        }

        // Initial call to set dates if there are pre-filled values
        updateEndDate();
    </script>
@endpush
