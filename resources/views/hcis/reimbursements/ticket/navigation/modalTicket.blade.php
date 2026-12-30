<!-- Rejection Reason Modal -->
<div class="modal fade" id="rejectReasonModal" tabindex="-1" aria-labelledby="rejectReasonModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h5 class="modal-title text-white" id="rejectReasonModalLabel">Rejection Information</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4">
                        <strong>Rejected by</strong>
                    </div>
                    <div class="col-md-8">
                        <span id="rejectedBy"></span>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-4">
                        <strong>Rejection reason</strong>
                    </div>
                    <div class="col-md-8">
                        <span id="rejectionReason"></span>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-4">
                        <strong>Rejection date</strong>
                    </div>
                    <div class="col-md-8">
                        <span id="rejectionDate"></span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary rounded-pill"
                    data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div class="modal fade" id="detailModal" tabindex="-1" role="dialog" aria-labelledby="detailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h4 class="modal-title text-white" id="detailModalLabel">Detail Information</h4>
                <button type="button" class="btn-close btn-close-white" data-dismiss="modal" aria-label="Close">
                </button>
            </div>
            <div class="modal-body">
                <h6 id="detailTypeHeader" class="mb-3"></h6>
                <div id="detailContent"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary rounded-pill"
                    data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Booking Modal -->
<div class="modal fade" id="bookingModal" tabindex="-1" aria-labelledby="bookingModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h1 class="modal-title fs-5 text-white" id="bookingModalLabel">Booking Detail - <label id="book_no_tkt" style="font-weight: bold"></label></h1>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="" id="bookingForm" enctype="multipart/form-data">@csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12 mb-2">
                            <label class="form-label" for="booking_codes">Booking Code</label>
                            <input name="booking_code" id="booking_code" class="form-control" placeholder="Write Booking Code ..." required>
                        </div>
                        <div class="col-md-12 mb-2">
                            <label class="form-label" for="booking_price">Ticket Price</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">Rp</span>
                                </div>
                                <input class="form-control form-control-sm" name="booking_price" id="booking_price" type="text" value="0"
                                    onfocus="this.value = this.value === '0' ? '' : this.value;"
                                    oninput="formatNumber(this)"
                                    onblur="removeFormatting(this)"
                                    placeholder="0">
                            </div>
                        </div>
                        <div class="col-md-12 mb-2">
                            <label class="form-label" for="e_tickets">Upload E-tickets</label>

                            <div id="current_e_tickets_container" class="mb-3" style="display: none;">
                                <div id="current_e_tickets_list" class="d-flex flex-wrap gap-2"></div>
                            </div>

                            <div id="deleted_e_ticket_inputs"></div>

                            <input
                                type="file"
                                class="form-control form-control-sm"
                                name="e_tickets[]"
                                id="e_tickets"
                                accept=".pdf,.jpg,.jpeg,.png"
                                multiple
                            >

                            <small class="text-muted">
                                PDF, JPG, PNG (Maximum 2 MB per file)
                            </small>
                        </div>
                        <input type="hidden" name="book_no_id" id="book_no_id">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="action_tkt_book" value="Submit" class=" btn btn-primary btn-pill px-4 me-2">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Request Approval --}}
<div class="modal fade" id="approvalModal" tabindex="-1" aria-labelledby="approvalModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="approvalModalLabel">Approval Ticket - <span id="modalSPPD"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <form id="approveForm" action="{{ route('changeStatus.ticket.admin', ':id') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <!-- Manager L1 -->
                        <div class="col-md-12 mb-3">
                            <div
                                class="d-flex flex-column align-items-start p-2 mr-2">
                                <label class="col-form-label mb-2 text-dark">Approval Request:</label>

                                <!-- Manager L1 Name & Buttons -->
                                <div class="mb-3 w-100">
                                    <div>
                                        <strong>Manager L1:</strong>
                                        <span id="managerL1Name"></span>
                                    </div>
                                    <div class="mt-2 d-flex justify-content-start" id="l1ActionContainer">
                                        <!-- Will be populated by JavaScript -->
                                    </div>
                                </div>

                                <!-- Manager L2 Name & Buttons -->
                                <div class="mb-3 w-100">
                                    <div>
                                        <strong>Manager L2:</strong>
                                        <span id="managerL2Name"></span>
                                    </div>
                                    <div class="mt-2 d-flex justify-content-start" id="l2ActionContainer">
                                        <!-- Will be populated by JavaScript -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-primary rounded-pill"
                        data-bs-dismiss="modal">Close</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Request Reject --}}
<div class="modal fade" id="rejectApprovalModal" tabindex="-1" aria-labelledby="rejectApprovalModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom-0">
                <h5 class="modal-title" id="rejectApprovalModalLabel" style="color: #333; font-weight: 600;">Rejection Reason - <span id="rejectionTKT"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="rejectApprovalForm" method="POST"
                    action="{{ route('changeStatus.ticket.admin', ':id') }}">
                    @csrf
                    <input type="hidden" name="status_approval" value="Rejected">

                    <div class="mb-3">
                        <label for="reject_info" class="form-label" style="color: #555; font-weight: 500;">Please
                            provide a reason for rejection:</label>
                        <textarea class="form-control border-2" name="reject_info" id="reject_info" rows="4" required
                            style="resize: vertical; min-height: 100px;"></textarea>
                    </div>

                    <div class="d-flex justify-content-end mt-4">
                        <button type="button" class="btn btn-outline-primary rounded-pill me-2"
                            data-bs-dismiss="modal" style="min-width: 100px;">Cancel</button>
                        <button type="submit" class="btn btn-primary rounded-pill"
                            style="min-width: 100px;">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Request Revision --}}
<div class="modal fade" id="revisionApprovalModal" tabindex="-1" aria-labelledby="revisionApprovalModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom-0">
                <h5 class="modal-title" id="revisionApprovalModalLabel" style="color: #333; font-weight: 600;">Revision Reason - <span id="revisionTKT"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="revisionApprovalForm" method="POST"
                    action="{{ route('changeStatus.ticket.admin', ':idrev') }}">
                    @csrf
                    <input type="hidden" name="status_approval" value="Request Revision">

                    <div class="mb-3">
                        <label for="revision_info" class="form-label" style="color: #555; font-weight: 500;">Please
                            provide a reason for Revision:</label>
                        <textarea class="form-control border-2" name="revision_info" id="revision_info" rows="4" required
                            style="resize: vertical; min-height: 100px;"></textarea>
                    </div>

                    <div class="d-flex justify-content-end mt-4">
                        <button type="button" class="btn btn-outline-primary rounded-pill me-2"
                            data-bs-dismiss="modal" style="min-width: 100px;">Cancel</button>
                        <button type="submit" class="btn btn-primary rounded-pill"
                            style="min-width: 100px;">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Success --}}
@if (session('success'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            Swal.fire({
                title: "Success!",
                text: "{{ session('success') }}",
                icon: "success",
                confirmButtonColor: "#9a2a27",
                confirmButtonText: 'OK'
            });
        });
    </script>
@endif

@if ($errors->any())
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                html: `
                    @foreach ($errors->all() as $error)
                        {{ $error }}
                    @endforeach
                `,
                confirmButtonColor: "#9a2a27",
                confirmButtonText: 'OK'
            });
        });
    </script>
@endif

<script>
    // Delegated di document. Versi lama memasang listener satu per satu di
    // DOMContentLoaded lewat querySelectorAll('.delete-button'); sekarang
    // baris tabelnya datang dari DataTables sesudah itu, jadi tombolnya tidak
    // akan kebagian listener - dan karena <button> di dalam <form> defaultnya
    // type=submit, formnya langsung terkirim TANPA konfirmasi.
    document.addEventListener('click', function(event) {
        const button = event.target.closest('.delete-button');

        if (!button) {
            return;
        }

        event.preventDefault(); // Prevent form from submitting immediately

        const transactionId = button.getAttribute('data-id');
        const form = document.getElementById(`deleteForm_${transactionId}`);
        const noSppdInput = document.getElementById(`no_sppd_${transactionId}`);
        const noSppd = noSppdInput ? noSppdInput.value : transactionId;

        Swal.fire({
            title: `Do you want to delete this request?\n (${noSppd})`,
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#AB2F2B", // Confirm button color
            cancelButtonColor: "#CCCCCC", // Cancel button color
            confirmButtonText: "Yes, delete it!"
        }).then((result) => {
            if (result.isConfirmed && form) {
                form.submit(); // Only submit the form if the user confirms
            }
        });
    });

    function showPendingAlert() {
        Swal.fire({
            title: 'Cannot Add Data!',
            text: 'You still have 2 Outstanding CA Please Check Your Request or Declaration',
            icon: 'warning',
            confirmButtonColor: "#9a2a27",
            confirmButtonText: 'Ok'
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const bookingModal = document.getElementById('bookingModal');

        bookingModal.addEventListener('show.bs.modal', function (event) {
            // Tombol yang memicu modal
            const button = event.relatedTarget;
            const noId = button.getAttribute('data-no-id');
            const noTkt = button.getAttribute('data-no-tkt');
            const bookingCode = button.getAttribute('data-booking-code');
            const tktPrice = button.getAttribute('data-tkt-price');
            const eTicketUrl = button.getAttribute('data-e-ticket-files');

            // Isi form modal dengan nilai dari tombol
            const bookNoTktLabel = document.getElementById('book_no_tkt');
            const bookNoIdInput = document.getElementById('book_no_id');
            const bookingForm = document.getElementById('bookingForm');
            const bookingCodeInput = document.getElementById('booking_code');
            const bookingPriceInput = document.getElementById('booking_price');

            bookNoTktLabel.textContent = noTkt;
            bookNoIdInput.value = noId;
            bookingCodeInput.value = bookingCode;
            bookingPriceInput.value = tktPrice;

            // E-ticket sebelumnya
            const eTicketInput = document.getElementById('e_tickets');
            const eTicketContainer = document.getElementById('current_e_tickets_container');
            const eTicketList = document.getElementById('current_e_tickets_list');
            const deletedETicketInputs = document.getElementById('deleted_e_ticket_inputs');

            eTicketInput.value = '';
            eTicketList.innerHTML = '';
            deletedETicketInputs.innerHTML = '';

            let eTicketFiles = [];

            try {
                eTicketFiles = eTicketUrl ? JSON.parse(eTicketUrl) : [];
            } catch (error) {
                console.error(error);
            }

            if (eTicketFiles.length > 0) {
                eTicketContainer.style.display = 'block';

                eTicketFiles.forEach(function (file, index) {
                    const fileUrl = file.url;
                    const filePath = file.path;

                    const extension = fileUrl.split('?')[0].split('.').pop().toLowerCase();

                    const item = document.createElement('div');

                    item.style.cssText = `
                        width: 100px;
                        text-align: center;
                        position: relative;
                    `;

                    const link = document.createElement('a');
                    link.href = fileUrl;
                    link.target = '_blank';

                    if (['jpg', 'jpeg', 'png', 'webp'].includes(extension)) {
                        const img = document.createElement('img');

                        img.src = fileUrl;
                        img.alt = `E-ticket ${index + 1}`;

                        img.style.cssText = `
                            width: 100px;
                            height: 100px;
                            object-fit: cover;
                            border: 1px solid #dee2e6;
                            border-radius: 6px;
                            cursor: pointer;
                        `;

                        link.appendChild(img);

                    } else {
                        const pdfIcon = document.createElement('div');

                        pdfIcon.innerHTML = '<i class="ri-file-pdf-line"></i>';

                        pdfIcon.style.cssText = `
                            width: 100px;
                            height: 100px;
                            border: 1px solid #dee2e6;
                            border-radius: 6px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            background: #f8f9fa;
                            font-size: 40px;
                            color: #dc3545;
                        `;

                        link.appendChild(pdfIcon);
                    }

                    // Tombol hapus
                    const deleteButton = document.createElement('button');

                    deleteButton.type = 'button';
                    deleteButton.innerHTML = '&times;';

                    deleteButton.style.cssText = `
                        position: absolute;
                        top: -8px;
                        right: -8px;
                        width: 24px;
                        height: 24px;
                        border: none;
                        border-radius: 50%;
                        background: #dc3545;
                        color: white;
                        font-size: 18px;
                        line-height: 20px;
                        cursor: pointer;
                        z-index: 2;
                    `;

                    deleteButton.addEventListener('click', function () {
                        // Tandai file yang akan dihapus
                        const input = document.createElement('input');

                        input.type = 'hidden';
                        input.name = 'e_ticket_remove[]';
                        input.value = filePath;

                        deletedETicketInputs.appendChild(input);

                        // Hapus thumbnail dari tampilan
                        item.remove();

                        // Sembunyikan container jika sudah tidak ada file
                        if (eTicketList.children.length === 0) {
                            eTicketContainer.style.display = 'none';
                        }
                    });

                    const fileName = document.createElement('div');

                    fileName.textContent = `E-ticket ${index + 1}`;
                    fileName.style.cssText = `
                        font-size: 11px;
                        margin-top: 5px;
                        overflow-wrap: anywhere;
                    `;

                    item.appendChild(link);
                    item.appendChild(deleteButton);
                    item.appendChild(fileName);

                    eTicketList.appendChild(item);
                });

            } else {
                eTicketContainer.style.display = 'none';
            }

            // Set action form dengan ID yang dinamis
            bookingForm.action = `${window.location.origin}/ticket/admin/booking/${noId}`;
        });
    });

    const bookingModal = document.getElementById('bookingModal');
    bookingModal.addEventListener('hidden.bs.modal', function () {
        // Mengatur nilai default input kembali seperti semula
        document.getElementById('bookingForm').reset();
        document.getElementById('booking_price').value = '0';
    });

    function formatNumber(element) {
        let num = element.value.replace(/\./g, '');

        element.value = num.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }

    function removeFormatting(element) {
        element.value = element.value.replace(/\./g, '');
    }

    document.addEventListener('DOMContentLoaded', function () {
        const approvalModal = document.getElementById('approvalModal');
        const form = document.getElementById('approveForm'); // Tambahkan baris ini

        if (approvalModal) {
            approvalModal.addEventListener('show.bs.modal', function (event) {
                // Ambil data dari tombol yang memicu modal
                const button = event.relatedTarget;
                const tktId = button.getAttribute('data-id');
                const tktNo = button.getAttribute('data-no');
                const status = button.getAttribute('data-status');
                const managerL1Name = button.getAttribute('data-manager-l1') || 'Unknown';
                const managerL2Name = button.getAttribute('data-manager-l2') || 'Unknown';

                // Update modal dengan data manager
                document.getElementById('modalSPPD').textContent = tktNo;
                document.getElementById('managerL1Name').textContent = managerL1Name;
                document.getElementById('managerL2Name').textContent = managerL2Name;

                // Ganti :id dengan tktId
                let action = form.getAttribute('action');
                form.setAttribute('action', action.replace(':id', tktId));

                // Kontainer untuk aksi dan data approval
                const l1Container = document.getElementById('l1ActionContainer');
                const l2Container = document.getElementById('l2ActionContainer');

                // Hapus konten sebelumnya
                l1Container.innerHTML = '';
                l2Container.innerHTML = '';

                // Fungsi untuk mengisi kontainer aksi
                function populateContainer(container, status, layer) {
                    if (status === `Pending ${layer}`) {
                        container.innerHTML = `
                            <button type="submit" class="btn btn-success btn-sm rounded-pill me-2">Approve</button>
                            <button type="button" class="btn btn-outline-info btn-sm rounded-pill me-2"
                                    data-bs-toggle="modal"
                                    data-bs-target="#revisionApprovalModal"
                                    data-id-rev="${tktId}"
                                    data-no-rev="${tktNo}">Revision</button>
                            <button type="button" class="btn btn-outline-danger btn-sm rounded-pill"
                                    data-bs-toggle="modal"
                                    data-bs-target="#rejectApprovalModal"
                                    data-id="${tktId}"
                                    data-no="${tktNo}">Reject</button>
                        `;
                    } else {
                        container.innerHTML = `<div id="approvalData${layer}" class="w-100"></div>`;
                    }
                }

                // Isi kontainer aksi untuk L1 dan L2
                populateContainer(l1Container, status, 'L1');
                populateContainer(l2Container, status, 'L2');

                // Versi lama mencetak seluruh $approvalTicket di sini,
                // langsung ke dalam HTML halaman. Sekarang hanya approval
                // milik tiket yang sedang tampil, dibawa response DataTables
                // (lihat dataSrc di ticketAdmin.blade.php).
                const approvals = (window.tktApprovalData || {}).approvals || [];

                // Filter data approval berdasarkan tktId
                const filteredApprovals = approvals.filter(approval => approval.tkt_id === tktId);

                const approvalDataL1 = document.getElementById('approvalDataL1');
                if (approvalDataL1) {
                    const l1Approvals = filteredApprovals.filter(a => a.layer === 1);
                    if (l1Approvals.length > 0) {
                        approvalDataL1.innerHTML = l1Approvals.map(approval => {
                            let alertClass = '';
                            // Menentukan kelas berdasarkan status approval
                            if (approval.approval_status === 'Request Revision') {
                                alertClass = 'alert alert-info';
                            } else if (approval.approval_status === 'Rejected') {
                                alertClass = 'alert alert-danger';
                            } else {
                                alertClass = 'border rounded'; // Kelas default untuk status lain
                            }

                            return `
                                <div class="${alertClass} p-2 mb-2">
                                    <strong>Status:</strong> ${approval.approval_status}<br>
                                    <strong>Approved By:</strong> ${approval.employee_id} ${approval.by_admin === 'T' ? '(Admin)' : ''}<br>
                                    <strong>Approved At:</strong> ${moment(approval.approved_at).format('DD-MMM-YY')}
                                </div>
                            `;
                        }).join('');
                    } else {
                        approvalDataL1.innerHTML = '<p class="text-muted">No L1 Request found</p>';
                    }
                }

                const approvalDataL2 = document.getElementById('approvalDataL2');
                if (approvalDataL2) {
                    const l2Approvals = filteredApprovals.filter(a => a.layer === 2);
                    if (l2Approvals.length > 0) {
                        approvalDataL2.innerHTML = l2Approvals.map(approval => {
                            let alertClass = '';
                            // Menentukan kelas berdasarkan status approval
                            if (approval.approval_status === 'Request Revision') {
                                alertClass = 'alert alert-info';
                            } else if (approval.approval_status === 'Rejected') {
                                alertClass = 'alert alert-danger';
                            } else {
                                alertClass = 'border rounded'; // Kelas default untuk status lain
                            }

                            return `
                                <div class="${alertClass} p-2 mb-2">
                                    <strong>Status:</strong> ${approval.approval_status}<br>
                                    <strong>Approved By:</strong> ${approval.employee_id} ${approval.by_admin === 'T' ? '(Admin)' : ''}<br>
                                    <strong>Approved At:</strong> ${moment(approval.approved_at).format('DD-MMM-YY')}
                                </div>
                            `;
                        }).join('');
                    } else {
                        approvalDataL2.innerHTML = '<p class="text-muted">No L2 Request found</p>';
                    }
                }
            });
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const rejectApprovalModal = document.getElementById('rejectApprovalModal');
        const form = document.getElementById('rejectApprovalForm'); // Tambahkan baris ini

        if (rejectApprovalModal) {
            rejectApprovalModal.addEventListener('show.bs.modal', function (event) {
                // Ambil data dari tombol yang memicu modal
                const button = event.relatedTarget;
                const tktId = button.getAttribute('data-id');
                const tktNo = button.getAttribute('data-no');

                // Update modal dengan data manager
                document.getElementById('rejectionTKT').textContent = tktNo;

                let action = form.getAttribute('action');
                form.setAttribute('action', action.replace(':id', tktId));
            });
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const revisionApprovalModal = document.getElementById('revisionApprovalModal');
        const formRev = document.getElementById('revisionApprovalForm'); // Tambahkan baris ini

        if (revisionApprovalModal) {
            revisionApprovalModal.addEventListener('show.bs.modal', function (event) {
                // Ambil data dari tombol yang memicu modal
                const button = event.relatedTarget;
                const tktIdRev = button.getAttribute('data-id-rev');
                const tktNoRev = button.getAttribute('data-no-rev');

                // Update modal dengan data manager
                document.getElementById('revisionTKT').textContent = tktNoRev;

                let action = formRev.getAttribute('action');
                formRev.setAttribute('action', action.replace(':idrev', tktIdRev));
            });
        }
    });
</script>
