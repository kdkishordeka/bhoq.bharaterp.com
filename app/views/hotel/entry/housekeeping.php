<?php
$canUpdateHousekeeping = UserSettings::canUpdate(UserSettings::HOTEL_HOUSEKEEPING);
require view_path . "/global/head.php";
?>
<style>
    .housekeeping-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border: none;
        border-radius: 16px;
        overflow: hidden;
    }
    .housekeeping-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 20px rgba(0,0,0,0.08);
    }
    .status-badge-lg {
        padding: 8px 16px;
        border-radius: 50px;
        font-weight: 600;
        font-size: 12px;
        text-transform: uppercase;
    }
    .btn-clean {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        border: none;
        box-shadow: 0 4px 6px rgba(16, 185, 129, 0.2);
    }
    .btn-clean:hover { color: white; filter: brightness(1.1); }
    
    .room-number-circle {
        width: 50px;
        height: 50px;
        background: #f1f5f9;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        color: #1e293b;
        font-size: 18px;
        margin-right: 15px;
    }
    .empty-state {
        padding: 80px 0;
        text-align: center;
        background: white;
        border-radius: 20px;
    }
    .empty-state i {
        font-size: 60px;
        color: #e2e8f0;
        margin-bottom: 20px;
    }
</style>


<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="row align-items-center">
                <div class="col">
                    <h3 class="fw-bold text-slate-800 mb-1">Housekeeping</h3>
                    <p class="text-muted small">Manage room protocols and cleaning statuses</p>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-primary btn-sm px-3" onclick="loadHousekeeping()">
                        <i class="ti ti-refresh me-1"></i> Refresh List
                    </button>
                </div>
            </div>
        </div>

        <div class="">
            <div id="hk-loader" class="text-center p-5">
                <div class="spinner-grow text-primary" role="status"></div>
            </div>

            <div id="hk-list" class="row g-4 d-none">
                <!-- Data will be injected here -->
            </div>

            <div id="hk-empty" class="empty-state d-none">
                <i class="ti ti-confetti"></i>
                <h4 class="fw-bold">All Rooms are Available!</h4>
                <p class="text-muted">There are no pending cleaning or maintenance tasks.</p>
            </div>
        </div>
    </div>
</div>

<!-- Housekeeping Modal -->
<div class="modal fade" id="cleanModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header bg-light border-0">
                <h5 class="modal-title fw-bold">Room Completion</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="cleanForm">
                    <input type="hidden" id="modal_room_id">
                    <div class=" text-center">
                        <div class="room-number-circle mx-auto " id="modal_room_display" style="width:70px; height:70px; font-size:24px;">-</div>
                        <p class="text-muted small">Confirm this room is ready for the next guest.</p>
                    </div>
                    <div class="">
                        <label class="form-label small fw-bold">Housekeeper Notes</label>
                        <textarea class="form-control" id="modal_notes" rows="2" placeholder="Ex: Mini-bar restocked, curtains fixed..."></textarea>
                    </div>
                    <?php if ($canUpdateHousekeeping): ?>
                    <button type="submit" class="btn btn-clean w-100 py-2 fw-bold">
                        <i class="ti ti-check me-1"></i> MARK AS CLEAN
                    </button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>



<!-- jQuery -->
<script src="/assets/js/jquery-3.7.1.min.js"></script>
<!-- Feather Icon JS -->
<script src="/assets/js/feather.min.js"></script>
<!-- Slimscroll JS -->
<script src="/assets/js/jquery.slimscroll.min.js"></script>
<!-- Bootstrap Core JS -->
<script src="/assets/js/bootstrap.bundle.min.js"></script>
<!-- Chart JS -->
<script src="/assets/plugins/apexchart/apexcharts.min.js"></script>
<script src="/assets/plugins/apexchart/chart-data.js"></script>
<!-- Datatable JS -->
<script src="/assets/js/jquery.dataTables.min.js"></script>
<script src="/assets/js/dataTables.bootstrap5.min.js"></script>
<!-- Daterangepikcer JS -->
<script src="/assets/js/moment.min.js"></script>
<script src="/assets/plugins/daterangepicker/daterangepicker.js"></script>
<!-- Owl JS -->
<script src="/assets/plugins/owlcarousel/owl.carousel.min.js"></script>
<!-- Sweetalert 2 -->
<script src="/assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
<script src="/assets/plugins/sweetalert/sweetalerts.min.js"></script>
<!-- Select2 JS -->
<script src="/assets/plugins/select2/js/select2.min.js"></script>
<!-- Sticky-sidebar -->
<script src="/assets/plugins/theia-sticky-sidebar/ResizeSensor.js"></script>
<script src="/assets/plugins/theia-sticky-sidebar/theia-sticky-sidebar.js"></script>
<!-- Color Picker JS -->
<script src="/assets/plugins/@simonwep/pickr/pickr.es5.min.js"></script>
<!-- Custom JS -->
<script src="/assets/js/toastr.min.js"></script>
<script src="/assets/js/theme-colorpicker.js"></script>
<script src="/assets/js/calculator.js"></script>
<script src="/assets/js/selectize.min.js"></script>
<script src="/assets/js/script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    const CAN_UPDATE_HOUSEKEEPING = <?= $canUpdateHousekeeping ? 'true' : 'false' ?>;
    const housekeepingPermissionDenied = () => toastr.warning("You do not have permission for this action.");

    $(document).ready(() => {
        loadHousekeeping();
    });

    const loadHousekeeping = () => {
        $('#hk-loader').removeClass('d-none');
        $('#hk-list, #hk-empty').addClass('d-none');

        $.ajax({
            url: "/api/housekeeping",
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                const json = JSON.parse(resp);
                if (json.SUCCESS) {
                    renderHKRooms(json.RS);
                } else {
                    toastr.error("Failed to load data");
                }
            },
            complete: () => {
                $('#hk-loader').addClass('d-none');
            }
        });
    };

    const renderHKRooms = (rooms) => {
        const list = $('#hk-list');
        list.empty();

        if (!rooms || rooms.length === 0) {
            $('#hk-empty').removeClass('d-none');
            return;
        }

        rooms.forEach(room => {
            let statusColor = "bg-soft-warning text-warning";
            let statusIcon = "ti ti-brush";
            
            if(room.STATUS === 'Dirty') {
                statusColor = "bg-soft-danger text-danger";
                statusIcon = "ti ti-alert-circle";
            } else if(room.STATUS === 'CheckedOut') {
                statusColor = "bg-soft-warning text-warning";
                statusIcon = "ti ti-logout";
            }

            list.append(`
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <div class="card housekeeping-card shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-start justify-content-between ">
                                <div class="room-number-circle">${room.ROOM_NUMBER}</div>
                                <span class="status-badge-lg ${statusColor}">
                                    <i class="${statusIcon} me-1"></i> ${room.STATUS}
                                </span>
                            </div>
                            <h6 class="fw-bold mb-1">${room.ROOM_NAME || 'Standard Room'}</h6>
                            <p class="text-muted small "><i class="ti ti-map-pin me-1"></i>Floor: ${room.FLOOR || 'G'}</p>
                            
                            ${room.NOTES ? `<div class="bg-light p-2 rounded small  text-truncate italic">"${room.NOTES}"</div>` : ''}
                            
                            <div class="d-flex gap-2">
                                ${CAN_UPDATE_HOUSEKEEPING ? `<button class="btn btn-clean btn-sm flex-fill" onclick="openCleanModal(${room.ID}, '${room.ROOM_NUMBER}')">
                                    <i class="ti ti-check me-1"></i> MARK CLEAN
                                </button>` : ''}
                            </div>
                        </div>
                        <div class="card-footer bg-white border-top-0 pt-0">
                            <small class="text-muted italic" style="font-size:10px;">Last Sync: Just now</small>
                        </div>
                    </div>
                </div>
            `);
        });

        list.removeClass('d-none');
    };

    const openCleanModal = (id, num) => {
        if (!CAN_UPDATE_HOUSEKEEPING) return housekeepingPermissionDenied();
        $('#modal_room_id').val(id);
        $('#modal_room_display').text(num);
        $('#modal_notes').val('');
        new bootstrap.Modal('#cleanModal').show();
    };

    $('#cleanForm').on('submit', function(e) {
        e.preventDefault();
        if (!CAN_UPDATE_HOUSEKEEPING) return housekeepingPermissionDenied();
        const id = $('#modal_room_id').val();
        const notes = $('#modal_notes').val();

        $.ajax({
            url: "/api/housekeeping/mark_clean",
            type: "POST",
            data: { ROOM_ID: id, NOTES: notes },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                const json = JSON.parse(resp);
                if (json.SUCCESS) {
                    toastr.success("Room is now available!");
                    bootstrap.Modal.getInstance('#cleanModal').hide();
                    loadHousekeeping();
                    
                    // Optional: If dashboard is open in another tab, it will auto-update if auto-refresh is on
                } else {
                    toastr.error(json.MESSAGE || "Update failed");
                }
            }
        });
    });
</script>
