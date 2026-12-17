<?php
$canCreateRoom = UserSettings::canCreate(UserSettings::HOTEL_ROOMS);
$canUpdateRoom = UserSettings::canUpdate(UserSettings::HOTEL_ROOMS);
$canDeleteRoom = UserSettings::canDelete(UserSettings::HOTEL_ROOMS);
require view_path . "/global/head.php";
?>


<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Hotel Room Management</h4>
                    <h6>Create and Manage Hotel Rooms</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" onclick="roomDataTable.ajax.reload(); updateSummaryStats();"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Print Housekeeping List" onclick="printHousekeepingList()"><i class="ti ti-printer"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Export" onclick="alert('Export feature coming soon!')"><i class="ti ti-download"></i></a></li>
            </ul>
            <div class="page-btn d-flex align-items-center gap-2">
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-outline-primary active btn-view-toggle" id="btn_list_view" title="List View"><i class="ti ti-list"></i></button>
                    <button type="button" class="btn btn-outline-primary btn-view-toggle" id="btn_grid_view" title="Visual Map"><i class="ti ti-layout-grid"></i></button>
                </div>
                <?php if ($canCreateRoom): ?>
                    <a href="javascript:void(0);" class="btn btn-primary" id="add_room_btn"><i class="ti ti-circle-plus me-1"></i>NEW ROOM</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Summary Stats Section -->
        <div class="row g-3 mb-2">
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card border-0 shadow-sm mb-0 bg-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="text-muted mb-1 small">TOTAL ROOMS</h6>
                                <h4 class="mb-0 fw-bold" id="stat_total">0</h4>
                            </div>
                            <div class="avatar avatar-md bg-soft-primary text-primary rounded"><i class="ti ti-door-enter fs-20"></i></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card border-0 shadow-sm mb-0 bg-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="text-muted mb-1 small">AVAILABLE</h6>
                                <h4 class="mb-0 fw-bold text-success" id="stat_available">0</h4>
                            </div>
                            <div class="avatar avatar-md bg-soft-success text-success rounded"><i class="ti ti-circle-check fs-20"></i></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card border-0 shadow-sm mb-0 bg-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="text-muted mb-1 small">OCCUPIED</h6>
                                <h4 class="mb-0 fw-bold text-danger" id="stat_booked">0</h4>
                            </div>
                            <div class="avatar avatar-md bg-soft-danger text-danger rounded"><i class="ti ti-user-check fs-20"></i></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card border-0 shadow-sm mb-0 bg-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="text-muted mb-1 small">DIRTY / CHECKED OUT</h6>
                                <h4 class="mb-0 fw-bold text-warning" id="stat_maint">0</h4>
                            </div>
                            <div class="avatar avatar-md bg-soft-warning text-warning rounded"><i class="ti ti-tool fs-20"></i></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header border-0 pb-0" style="margin-bottom: 15px;">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="text-muted small fw-bold me-2">FILTER BY STATUS:</span>
                        <a href="javascript:void(0);" class="btn btn-sm btn-outline-secondary filter-status active" data-status="">All</a>
                        <a href="javascript:void(0);" class="btn btn-sm btn-outline-success filter-status" data-status="Available">Available</a>
                        <a href="javascript:void(0);" class="btn btn-sm btn-outline-danger filter-status" data-status="Occupied">Occupied</a>
                        <a href="javascript:void(0);" class="btn btn-sm btn-outline-info filter-status" data-status="Dirty">Dirty</a>
                        <a href="javascript:void(0);" class="btn btn-sm btn-outline-warning filter-status" data-status="CheckedOut">Checked Out</a>
                    </div>

                    <!-- Bulk Actions (Hidden by default) -->
                    <div id="bulk_actions_container" class="d-none align-items-center gap-2 fade-in">
                        <span class="text-primary fw-bold small" id="selected_count">0 selected</span>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                Bulk Actions
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item bulk-action-item" href="javascript:void(0);" data-action="Available"><i class="ti ti-circle-check text-success me-2"></i>Mark Available</a></li>
                                <li><a class="dropdown-item bulk-action-item" href="javascript:void(0);" data-action="Dirty"><i class="ti ti-brush text-info me-2"></i>Mark Dirty</a></li>
                                <li><a class="dropdown-item bulk-action-item" href="javascript:void(0);" data-action="CheckedOut"><i class="ti ti-logout text-warning me-2"></i>Mark Checked Out</a></li>
                            </ul>
                        </div>
                    </div>

                    <div class="search-set"><div class="search-input"></div></div>
                </div>
            </div>
            <div class="card-body p-0">
                <!-- List View (DataTable) -->
                <div id="list_view_container" class="table-responsive">
                    <table class="table datatable1">
                        <thead class="thead-light">
                            <tr>
                                <th class="text-center no-sort" style="width: 20px">
                                    <div class="form-check" style="min-height:0; margin-bottom:0;">
                                        <input class="form-check-input" type="checkbox" id="checkAllRooms">
                                    </div>
                                </th>
                                <th>Room Number / Name</th>
                                <th>Type / Category</th>
                                <th>Floor</th>
                                <th>Bed Type</th>
                                <th>Base Rate</th>
                                <th>Occupancy</th>
                                <th style="width: 20px;">Status</th>
                                <th style="width: 20px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <!-- Grid View (Visual Map) -->
                <div id="grid_view_container" class="p-4 d-none" style="min-height: 400px; background: #f8fafc;">
                    <div id="floor_groups_wrapper">
                        <!-- Floor-wise room blocks will be injected here -->
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<!-- Add/Edit Room Sidebar -->
<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="room_details_sidebar" style="width: 50%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <div class="page-title"><h4 id="sidebar_title">Add New Room</h4></div>
                    <div class="page-btn"><a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a></div>
                </div>
                <form id="room_form">
                    <input type="hidden" name="ID" id="ID" value="0" />
                    <div class="row">
                        <!-- Basic Info -->
                        <div class="col-md-4"><div class="input-blocks"><label>Room Number <span class="text-danger">*</span></label><input type="text" class="form-control" name="ROOM_NUMBER" id="ROOM_NUMBER"></div></div>
                        <div class="col-md-5"><div class="input-blocks"><label>Room Name</label><input type="text" class="form-control" name="ROOM_NAME" id="ROOM_NAME"></div></div>
                        <div class="col-md-3"><div class="input-blocks"><label>Floor</label><input type="text" class="form-control" name="FLOOR" id="FLOOR"></div></div>

                        <!-- Type and Category -->
                        <div class="col-md-4"><div class="input-blocks"><label>Type</label>
                                <select class="form-control" name="TYPE" id="TYPE">
                                    <option value="" disabled selected>Select Type</option>
                                    <option value="AC_ROOM">AC Room</option>
                                    <option value="NON-AC_ROOM">Non AC room</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4"><div class="input-blocks"><label>Category</label>
                                <select class="form-control" name="CATEGORY" id="CATEGORY">
                                    <option value="" disabled selected>Select Category</option>
                                    <option value="STANDARD">Standard</option>
                                    <option value="DELUXE">Deluxe</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4"><div class="input-blocks"><label>Bed Type</label>
                                <select class="form-control" name="BED_TYPE" id="BED_TYPE">
                                    <option value="" disabled selected>Select Bed Type</option>
                                    <option value="SINGLE">Single</option>
                                    <option value="DOUBLE">Double</option>
                                    <option value="QUEEN">Queen</option>
                                    <option value="KING">King</option>
                                    <option value="TWIN">Twin</option>
                                </select>
                            </div>
                        </div>
                        <!-- Rates and Occupancy -->
                        <div class="col-md-4"><div class="input-blocks"><label>Base Rate <span class="text-danger">*</span></label><input type="number" step="0.01" class="form-control" name="BASE_RATE" id="BASE_RATE"></div></div>
                        <div class="col-md-4"><div class="input-blocks"><label>Base Occupancy (PAX)</label><input type="number" class="form-control" name="PAX" id="PAX" value="2"></div></div>
                        <div class="col-md-4"><div class="input-blocks"><label>Max Occupancy</label><input type="number" class="form-control" name="MAX_OCCUPANCY" id="MAX_OCCUPANCY" value="2"></div></div>

                        <!-- Extra Bed -->
                        <div class="col-md-6"><div class="input-blocks"><label>Extra Bed Charge</label><input type="number" step="0.01" class="form-control" name="EXTRA_BED_CHARGE" id="EXTRA_BED_CHARGE"></div></div>
                        <div class="col-md-6 d-flex align-items-center pt-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="EXTRA_BED_ALLOWED" id="EXTRA_BED_ALLOWED" value="1" checked><label class="form-check-label ms-2" for="EXTRA_BED_ALLOWED">Extra Bed Allowed</label></div></div>

                        <!-- Description -->
                        <div class="col-12"><div class="input-blocks"><label>Room Description</label><textarea class="form-control" name="ROOM_DESCRIPTION" id="ROOM_DESCRIPTION" rows="3"></textarea></div></div>
                        <div class="col-12"><div class="input-blocks"><label>Amenities (comma-separated)</label><input type="text" class="form-control" name="AMENITIES" id="AMENITIES" placeholder="e.g., Hair Dryer, Iron, Coffee Maker"></div></div>
                        <div class="col-12"><div class="input-blocks"><label>Notes</label><textarea class="form-control" name="NOTES" id="NOTES" rows="2"></textarea></div></div>

                        <!-- Features (Checkboxes) -->
                        <div class="col-12 mt-3 ">
                            <h6>Room Features</h6>
                            <div class="row">
                                <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="HAS_WIFI" id="HAS_WIFI" value="1" checked><label class="form-check-label ms-2" for="HAS_WIFI">Has Wi-Fi</label></div></div>
                                <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="HAS_AC" id="HAS_AC" value="1" checked><label class="form-check-label ms-2" for="HAS_AC">Has AC</label></div></div>
                                <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="HAS_TV" id="HAS_TV" value="1" checked><label class="form-check-label ms-2" for="HAS_TV">Has TV</label></div></div>
                                <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="ATTACHED_BATHROOM" id="ATTACHED_BATHROOM" value="1" checked><label class="form-check-label ms-2" for="ATTACHED_BATHROOM">Attached Bathroom</label></div></div>
                                <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="BALCONY" id="BALCONY" value="1"><label class="form-check-label ms-2" for="BALCONY">Has Balcony</label></div></div>
                                <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="HAS_MINIBAR" id="HAS_MINIBAR" value="1"><label class="form-check-label ms-2" for="HAS_MINIBAR">Has Minibar</label></div></div>
                                <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="IS_SMOKING_ALLOWED" id="IS_SMOKING_ALLOWED" value="1"><label class="form-check-label ms-2" for="IS_SMOKING_ALLOWED">Smoking Allowed</label></div></div>
                            </div>
                        </div>

                        <!-- Submit -->
                        <div class="col-12 text-end mt-4">
                            <button type="button" class="btn btn-cancel" data-bs-dismiss="offcanvas">Cancel</button>
                            <?php if ($canCreateRoom || $canUpdateRoom): ?>
                                <button type="submit" class="btn btn-submit" id="submit_btn">Save Room</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!--/ Add/Edit Room Sidebar -->

<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="Room_details" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <h4 id="sidebar_title">Room Details</h4>
                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>
                <div class="row">
                    <div class="col-12">
                        <div class="card border-0 bg-soft-primary mb-4">
                            <div class="card-body p-3">
                                <div class="row align-items-center">
                                    <div class="col-auto"><div class="avatar avatar-lg bg-primary rounded text-white"><i class="ti ti-door-enter fs-24"></i></div></div>
                                    <div class="col">
                                        <h4 class="fw-bold mb-0" id="room_title_display">Room Details</h4>
                                        <p class="text-muted mb-0" id="room_status_display"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4">
                            <!-- Room Basics -->
                            <div class="col-md-6">
                                <h5 class="fw-bold  border-bottom pb-2 text-primary"><i class="ti ti-info-circle me-1"></i> Room Basics</h5>
                                <div class="">
                                    <label class="text-muted small d-block">Room Number / Name</label>
                                    <span class="fw-bold" id="room_number_display">-</span>
                                </div>
                                <div class="">
                                    <label class="text-muted small d-block">Type & Category</label>
                                    <span class="fw-bold" id="room_type_cat_display">-</span>
                                </div>
                                <div class="">
                                    <label class="text-muted small d-block">Floor</label>
                                    <span class="fw-bold" id="room_floor_display">-</span>
                                </div>
                                <div class="">
                                    <label class="text-muted small d-block">Occupancy</label>
                                    <span class="fw-bold" id="room_occ_display">-</span>
                                </div>
                                <div class="">
                                    <label class="text-muted small d-block">Base Rate (Per Night)</label>
                                    <span class="fw-bold text-success" id="room_rate_display">₹0.00</span>
                                </div>
                            </div>

                            <!-- Facilities & Rules -->
                            <div class="col-md-6">
                                <h5 class="fw-bold  border-bottom pb-2 text-primary"><i class="ti ti-settings me-1"></i> Facilities & Rules</h5>
                                <div class="">
                                    <label class="text-muted small d-block mb-1">Status Amenities</label>
                                    <div id="room_amenity_badges" class="d-flex flex-wrap gap-2"></div>
                                </div>
                                <div class="">
                                    <label class="text-muted small d-block">Bathroom</label>
                                    <span class="fw-bold" id="room_bathroom_display">-</span>
                                </div>
                                <div class="">
                                    <label class="text-muted small d-block">Extra Bed Policy</label>
                                    <span class="fw-bold" id="room_extrabed_display">-</span>
                                </div>
                                <div class="">
                                    <label class="text-muted small d-block">Accessibility</label>
                                    <span class="fw-bold" id="room_access_display">-</span>
                                </div>
                            </div>

                            <!-- Description -->
                            <div class="col-12">
                                <h5 class="fw-bold  border-bottom pb-2 text-primary"><i class="ti ti-notes me-1"></i> Description</h5>
                                <p class="text-muted" id="room_desc_display">No description provided for this room.</p>
                            </div>

                            <!-- Quick Actions Footer -->
                            <div class="col-12 mt-4 pt-3 border-top">
                                <h6 class="fw-bold ">Quick Room Actions</h6>
                                <div class="d-flex flex-wrap gap-2">
                                    <input type="hidden" id="details_room_id" value="">
                                    <button class="btn btn-soft-success btn-sm quick-action-btn" data-action="Available" id="btn_mark_available">
                                        <i class="ti ti-circle-check me-1"></i>Mark Available
                                    </button>
                                    <button class="btn btn-soft-info btn-sm quick-action-btn" data-action="Dirty" id="btn_mark_dirty">
                                        <i class="ti ti-brush me-1"></i>Mark Dirty
                                    </button>
                                    <button class="btn btn-soft-warning btn-sm quick-action-btn" data-action="CheckedOut" id="btn_mark_checkedout">
                                        <i class="ti ti-logout me-1"></i>Mark Checked Out
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>



<?php require view_path . "/global/footer.php"; ?>

<script>
    const CAN_CREATE_ROOM = <?= $canCreateRoom ? 'true' : 'false' ?>;
    const CAN_UPDATE_ROOM = <?= $canUpdateRoom ? 'true' : 'false' ?>;
    const CAN_DELETE_ROOM = <?= $canDeleteRoom ? 'true' : 'false' ?>;
    const roomPermissionDenied = () =>
      toastr.warning("You do not have permission for this action.");
    // Global variables to hold room data and DataTable instance
    let roomDataTable;
    let globalRoomsList = [];
    let currentStatusFilter = "";
    $(document).ready(() => {
      load_room_table();
      handleFormSubmission();
      updateSummaryStats();
      // Handle Status filtering
      $(document).on("click", ".filter-status", function () {
        $(".filter-status")
          .removeClass("active btn-primary text-white")
          .addClass("btn-outline-secondary");
        $(this)
          .addClass("active btn-primary text-white")
          .removeClass("btn-outline-secondary");
        currentStatusFilter = $(this).data("status");
        // 1. Filter the List View (DataTable)
        roomDataTable.column(6).search(currentStatusFilter).draw();
        // 2. Filter the Grid View
        const filteredRooms = currentStatusFilter
          ? globalRoomsList.filter((r) => r.STATUS === currentStatusFilter)
          : globalRoomsList;
        renderGridView(filteredRooms);
      });
      // Quick Action Buttons
      $(document).on("click", ".quick-action-btn", function () {
        if (!CAN_UPDATE_ROOM) return roomPermissionDenied();
        const roomId = $("#details_room_id").val();
        const newStatus = $(this).data("action");
        if (!roomId) return;
        updateRoomStatus(roomId, newStatus);
      });
      // View Toggle Logic
      $("#btn_list_view").on("click", function () {
        $(".btn-view-toggle")
          .removeClass("active btn-primary text-white")
          .addClass("btn-outline-primary");
        $(this)
          .addClass("active btn-primary text-white")
          .removeClass("btn-outline-primary");
        $("#grid_view_container").addClass("d-none");
        $("#list_view_container").removeClass("d-none");
      });
      $("#btn_grid_view").on("click", function () {
        $(".btn-view-toggle")
          .removeClass("active btn-primary text-white")
          .addClass("btn-outline-primary");
        $(this)
          .addClass("active btn-primary text-white")
          .removeClass("btn-outline-primary");
        $("#list_view_container").addClass("d-none");
        $("#grid_view_container").removeClass("d-none");
        // Data is already synced globally from updateSummaryStats which calls the list API
      });
      $("#add_room_btn").on("click", function () {
        if (!CAN_CREATE_ROOM) return roomPermissionDenied();
        $("#sidebar_title").text("Add New Room");
        $("#room_form")[0].reset();
        $("#ID").val(0);
        // Set default checked states for new rooms
        $(
          "#HAS_WIFI, #HAS_AC, #HAS_TV, #ATTACHED_BATHROOM, #EXTRA_BED_ALLOWED",
        ).prop("checked", true);
        $("#room_details_sidebar").offcanvas("show");
      });
      // Bulk Selection Logic
      $("#checkAllRooms").on("change", function () {
        $(".room-checkbox").prop("checked", $(this).is(":checked"));
        updateBulkActionUI();
      });
      $(document).on("change", ".room-checkbox", function () {
        updateBulkActionUI();
        // Update 'checkAll' state
        const allChecked =
          $(".room-checkbox").length === $(".room-checkbox:checked").length;
        $("#checkAllRooms").prop("checked", allChecked);
      });
      // Bulk Action Click
      $(".bulk-action-item").on("click", function () {
        const status = $(this).data("action");
        const selectedIds = [];
        $(".room-checkbox:checked").each(function () {
          selectedIds.push($(this).val());
        });
        if (selectedIds.length === 0) return;
        if (
          confirm(
            `Are you sure you want to mark ${selectedIds.length} room(s) as ${status}?`,
          )
        ) {
          performBulkUpdate(selectedIds, status);
        }
      });
      setupFormKeyEvents("#room_form", "#submit_btn");
    });
    const updateBulkActionUI = () => {
      const count = $(".room-checkbox:checked").length;
      if (count > 0) {
        $("#selected_count").text(`${count} selected`);
        $("#bulk_actions_container").removeClass("d-none").addClass("d-flex");
      } else {
        $("#bulk_actions_container").addClass("d-none").removeClass("d-flex");
      }
    };
    const performBulkUpdate = (ids, status) => {
      if (!CAN_UPDATE_ROOM) return roomPermissionDenied();
      $.ajax({
        url: "/api/rooms/bulk_update",
        type: "POST",
        data: { IDS: ids, STATUS: status },
        headers: {
          Authorization: 'Bearer <?= Session::getAppKey() ?>',
          mid: <?= Session::getCompanyId() ?>,
          uid: <?= Session::getAppUserId() ?>,
          channel: "WEB",
          "request-on": Date.now(),
        },
        success: (resp) => {
          const json = JSON.parse(resp);
          if (parseInt(json.SUCCESS) === 1) {
            toastr.success(json.MESSAGE, "Bulk Update");
            roomDataTable.ajax.reload();
            updateSummaryStats();
            $("#checkAllRooms").prop("checked", false);
            updateBulkActionUI();
          } else {
            toastr.error(json.MESSAGE || "Update failed", "Error");
          }
        },
        error: () => {
          toastr.error("API Error", "Error");
        },
      });
    };
    const load_room_table = () => {
      $(".datatable1").parent().addClass("table-responsive");
      if ($(".datatable1").length > 0) {
        roomDataTable = $(".datatable1").DataTable({
          processing: true,
          serverSide: true,
          ajax: {
            url: "/api/rooms",
            type: "POST",
            data: function (d) {
              return JSON.stringify(d); // Send data as JSON
            },
            headers: {
              Authorization: 'Bearer <?= Session::getAppKey() ?>',
              mid: <?= Session::getCompanyId() ?>,
              uid: <?= Session::getAppUserId() ?>,
              channel: "WEB",
              "request-on": Date.now(),
            },
            contentType: "application/json",
            dataType: "json",
          },
          columns: [
            {
              data: "ID",
              orderable: false,
              className: "text-center",
              render: (data, type, row) => `
                                <div class="form-check" style="min-height:0; margin-bottom:0;">
                                    <input class="form-check-input room-checkbox" type="checkbox" value="${data}">
                                </div>
                            `,
            },
            {
              data: "ROOM_NUMBER",
              render: (data, type, row) =>
                `<div>${data ?? ""}</div><small>${row.ROOM_NAME ?? ""}</small>`,
            },
            {
              data: "TYPE",
              render: (data, type, row) =>
                `<div>${data || "N/A"}</div><small>${row.CATEGORY || ""}</small>`,
            },
            { data: "FLOOR", render: (data) => data || "N/A" },
            { data: "BED_TYPE", render: (data) => data || "N/A" },
            {
              data: "BASE_RATE",
              render: (data) => (data ? `${parseFloat(data).toFixed(2)}` : "N/A"),
            },
            {
              data: "PAX",
              render: (data, type, row) =>
                `${data || 0} / ${row.MAX_OCCUPANCY || 0}`,
            },
            {
              data: "STATUS",
              render: (data) => {
                let color = "secondary";
                const s = data;
                if (s === "Available") {
                  color = "success";
                } else if (["Booked", "Reserved"].includes(s)) {
                  color = "info";
                } else if (["Occupied", "CheckedIn"].includes(s)) {
                  color = "danger";
                } else if (["CheckedOut", "Dirty"].includes(s)) {
                  color = "warning";
                }

                return `<span class="badge bg-${color}">${s}</span>`;
              },
            },
            {
              data: null,
              className: "text-center",
              render: (data, type, row) => `
                                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown">
                                    <i class="fa fa-ellipsis-v"></i>
                                </a>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a href="javascript:void(0);" class="dropdown-item" onclick="viewRoomBtnClick(${row.ID ?? ""})">
                                            <i class="ti ti-eye me-2"></i>View Details
                                        </a>
                                    </li>
                                    ${
                                      CAN_UPDATE_ROOM
                                        ? `<li>
                                        <a href="javascript:void(0);" class="dropdown-item" onclick="editRoomBtnClick(${row.ID ?? ""})">
                                            <img src="/assets/img/icons/edit.svg" class="me-2">Edit
                                        </a>
                                    </li>`
                                        : ""
                                    }
                                    ${
                                      CAN_DELETE_ROOM
                                        ? `<li>
                                        <a href="javascript:void(0);" class="dropdown-item" onclick="deleteRoomBtnClick(${row.ID ?? ""})">
                                            <img src="/assets/img/icons/delete1.svg" class="me-2">Delete
                                        </a>
                                    </li>`
                                        : ""
                                    }
                                </ul>
                            `,
            },
          ],
          sDom: "fBtlpi",
          pageLength: 25,
          ordering: true,
          order: [[1, "asc"]],
          bFilter: true,
          language: {
            search: " ",
            sLengthMenu: "Row Per Page _MENU_ Entries",
            searchPlaceholder: "Search Room Number, Name, Type...",
            info: "_START_ - _END_ of _TOTAL_ rooms",
            paginate: {
              next: '<i class="fa fa-angle-right"></i>',
              previous: '<i class="fa fa-angle-left"></i>',
            },
          },
          initComplete: (settings, json) => {
            $(".dataTables_filter").appendTo("#tableSearch");
            $(".dataTables_filter").appendTo(".search-input");
          },
        });
        $("#tableSearch input").on("keyup", function () {
          roomDataTable.search(this.value).draw();
        });
      }
    };
    const handleFormSubmission = () => {
      $("#room_form").on("submit", function (e) {
        e.preventDefault();
        const id = parseInt($("#ID").val() || 0, 10);
        if (id > 0 && !CAN_UPDATE_ROOM) return roomPermissionDenied();
        if (id <= 0 && !CAN_CREATE_ROOM) return roomPermissionDenied();
        if (
          $("#ROOM_NUMBER").val().trim() === "" ||
          $("#BASE_RATE").val().trim() === ""
        ) {
          toastr.warning("Room Number and Base Rate are required.", "Validation");
          return;
        }
        const submitBtn = $("#submit_btn");
        submitBtn.prop("disabled", true).text("Saving...");
        $.ajax({
          url: "/api/rooms/save",
          type: "POST",
          data: $(this).serialize(),
          headers: {
            Authorization: 'Bearer <?= Session::getAppKey() ?>',
            mid: <?= Session::getCompanyId() ?>,
            uid: <?= Session::getAppUserId() ?>,
            channel: "WEB",
            "request-on": Date.now(),
          },
          success: (resp) => {
            let json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) {
              toastr.success(json.SUB_MESSAGE, "Success");
              $("#room_details_sidebar").offcanvas("hide");
              roomDataTable.ajax.reload();
            } else {
              toastr.error(json.SUB_MESSAGE, "Error");
            }
          },
          error: () => {
            toastr.error("An API error occurred.", "Error");
          },
          complete: () => {
            submitBtn.prop("disabled", false).text("Save Room");
          },
        });
      });
    };
    const editRoomBtnClick = (id) => {
      if (!CAN_UPDATE_ROOM) return roomPermissionDenied();
      $.ajax({
        url: `/api/rooms/getById/${id}`,
        type: "GET",
        headers: {
          Authorization: 'Bearer <?= Session::getAppKey() ?>',
          mid: <?= Session::getCompanyId() ?>,
          uid: <?= Session::getAppUserId() ?>,
          channel: "WEB",
          "request-on": Date.now(),
        },
        success: function (resp) {
          let json = JSON.parse(resp);
          if (parseInt(json.SUCCESS) === 1 && json.RS) {
            let room = json.RS;
            $("#sidebar_title").text(`Edit Room: ${room.ROOM_NUMBER}`);
            for (const key in room) {
              const field = $(`#${key}`);
              if (field.length) {
                if (field.is(":checkbox")) {
                  field.prop("checked", parseInt(room[key]) === 1);
                } else {
                  field.val(room[key]);
                }
              }
            }
            $("#ID").val(room.ID);
            $("#room_details_sidebar").offcanvas("show");
          } else {
            toastr.error("Could not find room data.", "Error");
          }
        },
      });
    };
    const viewRoomBtnClick = (id) => {
      $.ajax({
        url: `/api/rooms/getById/${id}`,
        type: "GET",
        headers: {
          Authorization: 'Bearer <?= Session::getAppKey() ?>',
          mid: <?= Session::getCompanyId() ?>,
          uid: <?= Session::getAppUserId() ?>,
          channel: "WEB",
          "request-on": Date.now(),
        },
        success: function (resp) {
          let json = JSON.parse(resp);
          if (parseInt(json.SUCCESS) === 1 && json.RS) {
            let room = json.RS;
            // Display Basics
            $("#room_title_display").text(`Room ${room.ROOM_NUMBER}`);
            $("#room_number_display").text(
              `${room.ROOM_NUMBER} ${room.ROOM_NAME ? "(" + room.ROOM_NAME + ")" : ""}`,
            );
            $("#room_type_cat_display").text(
              `${room.TYPE || "N/A"} - ${room.CATEGORY || "N/A"}`,
            );
            $("#room_floor_display").text(room.FLOOR || "N/A");
            $("#room_occ_display").text(
              `Base PAX: ${room.PAX} | Max Occupancy: ${room.MAX_OCCUPANCY}`,
            );
            $("#room_rate_display").text(
              `₹${parseFloat(room.BASE_RATE).toFixed(2)}`,
            );
            $("#room_desc_display").text(
              room.ROOM_DESCRIPTION || "No description provided.",
            );
            // Status Badge
            let color = "secondary";
            const s = room.STATUS;
            if (s === "Available") {
              color = "success";
            } else if (["Booked", "Reserved"].includes(s)) {
              color = "info";
            } else if (["Occupied", "CheckedIn"].includes(s)) {
              color = "danger";
            } else if (["CheckedOut", "Dirty"].includes(s)) {
              color = "warning";
            }

            $("#room_status_display").html(
              `<span class="badge bg-${color}">${room.STATUS}</span>`,
            );
            // Amenities Badges
            let amenHtml = "";
            if (parseInt(room.HAS_WIFI))
              amenHtml +=
                '<span class="badge bg-soft-primary text-primary"><i class="ti ti-wifi me-1"></i>WiFi</span>';
            if (parseInt(room.HAS_AC))
              amenHtml +=
                '<span class="badge bg-soft-info text-info"><i class="ti ti-wind me-1"></i>AC</span>';
            if (parseInt(room.HAS_TV))
              amenHtml +=
                '<span class="badge bg-soft-secondary text-secondary"><i class="ti ti-device-tv me-1"></i>TV</span>';
            if (parseInt(room.HAS_MINIBAR))
              amenHtml +=
                '<span class="badge bg-soft-warning text-warning"><i class="ti ti-glass-full me-1"></i>Minibar</span>';
            $("#room_amenity_badges").html(
              amenHtml ||
                '<span class="text-muted small">No special amenities</span>',
            );
            // Facilities & Rules
            $("#room_bathroom_display").text(
              parseInt(room.ATTACHED_BATHROOM)
                ? "Attached Bathroom Available"
                : "No Attached Bathroom",
            );
            $("#room_extrabed_display").text(
              parseInt(room.EXTRA_BED_ALLOWED)
                ? `Allowed (Charge: ₹${parseFloat(room.EXTRA_BED_CHARGE).toFixed(2)})`
                : "Not Allowed",
            );
            $("#room_access_display").text(
              parseInt(room.IS_SMOKING_ALLOWED)
                ? "Smoking Permitted"
                : "Non-Smoking Room",
            );
            // Set Room ID for quick actions
            $("#details_room_id").val(room.ID);
            // Show/Hide quick action buttons based on current status
            $(".quick-action-btn").show();
            if (s === "Available") $("#btn_mark_available").hide();
            if (s === "Dirty") $("#btn_mark_dirty").hide();
            if (s === "CheckedOut") $("#btn_mark_checkedout").hide();
            // Hide all for Booked/Occupied states - state can only change via checkout
            if (["Booked", "Occupied", "CheckedIn", "Reserved"].includes(s)) {
              $(".quick-action-btn").hide();
            }

            $("#Room_details").offcanvas("show");
          } else {
            toastr.error("Could not find room data.", "Error");
          }
        },
      });
    };
    const updateRoomStatus = (id, status) => {
      if (!CAN_UPDATE_ROOM) return roomPermissionDenied();
      let updateData = { ID: id, STATUS: status };
      // If marking as available, also update cleaning timestamp
      if (status === "Available") {
        updateData.LAST_CLEANED_AT = new Date()
          .toISOString()
          .slice(0, 19)
          .replace("T", " ");
      }

      $.ajax({
        url: "/api/rooms/update",
        type: "POST",
        data: updateData,
        headers: {
          Authorization: 'Bearer <?= Session::getAppKey() ?>',
          mid: <?= Session::getCompanyId() ?>,
          uid: <?= Session::getAppUserId() ?>,
          channel: "WEB",
          "request-on": Date.now(),
        },
        success: (resp) => {
          const json = JSON.parse(resp);
          if (json.SUCCESS) {
            toastr.success(`Room status updated to ${status}`);
            roomDataTable.ajax.reload(null, false);
            updateSummaryStats();
            $("#Room_details").offcanvas("hide");
          } else {
            toastr.error(json.MESSAGE || "Update failed");
          }
        },
      });
    };
    const updateSummaryStats = () => {
      $.ajax({
        url: "/api/rooms/lists",
        type: "GET",
        headers: {
          Authorization: 'Bearer <?= Session::getAppKey() ?>',
          mid: <?= Session::getCompanyId() ?>,
          uid: <?= Session::getAppUserId() ?>,
          channel: "WEB",
          "request-on": Date.now(),
        },
        success: (resp) => {
          const json = JSON.parse(resp);
          if (json.SUCCESS && Array.isArray(json.RS)) {
            globalRoomsList = json.RS;
            const stats = {
              total: globalRoomsList.length,
              available: globalRoomsList.filter((r) => r.STATUS === "Available")
                .length,
              booked: globalRoomsList.filter((r) =>
                ["Booked", "Occupied", "CheckedIn", "Reserved"].includes(r.STATUS),
              ).length,
              maint: globalRoomsList.filter((r) =>
                ["CheckedOut", "Dirty"].includes(r.STATUS),
              ).length,
            };
            $("#stat_total").text(stats.total);
            $("#stat_available").text(stats.available);
            $("#stat_booked").text(stats.booked);
            $("#stat_maint").text(stats.maint);
            // Re-render grid with current filter
            const filteredRooms = currentStatusFilter
              ? globalRoomsList.filter((r) => r.STATUS === currentStatusFilter)
              : globalRoomsList;
            renderGridView(filteredRooms);
          }
        },
      });
    };
    const renderGridView = (rooms) => {
      const wrapper = $("#floor_groups_wrapper");
      wrapper.empty();
      if (!rooms || rooms.length === 0) {
        wrapper.html(
          '<div class="text-center p-5 text-muted">No rooms found to display in map.</div>',
        );
        return;
      }

      // Group rooms by floor
      const floors = {};
      rooms.forEach((room) => {
        const floor = room.FLOOR || "G";
        if (!floors[floor]) floors[floor] = [];
        floors[floor].push(room);
      });
      // Sort floor keys numerically if possible
      const sortedFloors = Object.keys(floors).sort();
      sortedFloors.forEach((floor) => {
        const floorRooms = floors[floor];
        let floorHtml = `
                    <div class="floor-section mb-5">
                        <div class="d-flex align-items-center ">
                            <div class="bg-primary text-white px-3 py-1 rounded-pill small fw-bold me-2">FLOOR ${floor}</div>
                            <div class="flex-grow-1 border-bottom"></div>
                        </div>
                        <div class="d-flex flex-wrap gap-3">
                `;
        floorRooms.forEach((room) => {
          let statusColor = "secondary";
          let icon = "ti-door-enter";
          const s = room.STATUS;
          if (s === "Available") {
            statusColor = "success";
            icon = "ti-door-enter";
          } else if (["Booked", "Reserved"].includes(s)) {
            statusColor = "info";
            icon = "ti-bookmark";
          } else if (["Occupied", "CheckedIn"].includes(s)) {
            statusColor = "danger";
            icon = "ti-user-check";
          } else if (["CheckedOut", "Dirty"].includes(s)) {
            statusColor = "warning";
            icon = "ti-brush";
          }

          floorHtml += `
                        <div class="room-block-wrapper" onclick="viewRoomBtnClick(${room.ID})" style="cursor:pointer;">
                            <div class="card border-0 shadow-sm mb-0 bg-${statusColor}" style="width: 140px; transition: transform 0.2s;">
                                <div class="card-body p-3 text-center text-white">
                                    <div class="fs-24 mb-1"><i class="ti ${icon}"></i></div>
                                    <h5 class="fw-bold mb-0">${room.ROOM_NUMBER}</h5>
                                    <small style="display:block; opacity: 0.9; font-size:10px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${room.TYPE || "Room"}</small>
                                </div>
                            </div>
                        </div>
                    `;
        });
        floorHtml += `</div></div>`;
        wrapper.append(floorHtml);
      });
    };
    const deleteRoomBtnClick = (id) => {
      if (!CAN_DELETE_ROOM) return roomPermissionDenied();
      if (
        confirm("Are you sure you want to delete this room? This cannot be undone.")
      ) {
        $.ajax({
          url: `/api/rooms/delete/${id}`,
          type: "POST",
          headers: {
            Authorization: 'Bearer <?= Session::getAppKey() ?>',
            mid: <?= Session::getCompanyId() ?>,
            uid: <?= Session::getAppUserId() ?>,
            channel: "WEB",
            "request-on": Date.now(),
          },
          success: (resp) => {
            let json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) === 1) {
              toastr.success("Room deleted successfully.", "Deleted");
              roomDataTable.ajax.reload();
            } else {
              toastr.error("Failed to delete room.", "Error");
            }
          },
          error: () => {
            toastr.error("API error during deletion.", "Error");
          },
        });
      }
    };
    const printHousekeepingList = () => {
      // Filter rooms that need attention
      const taskList = globalRoomsList.filter((r) =>
        ["CheckedOut", "Dirty"].includes(r.STATUS),
      );
      if (taskList.length === 0) {
        toastr.info("No rooms currently require housekeeping.");
        return;
      }

      // Create a printable window
      const printWindow = window.open("", "", "height=600,width=800");
      const dateStr = new Date().toLocaleString();
      let html = `
                <html>
                <head>
                    <title>Housekeeping Task List - ${dateStr}</title>
                    <style>
                        body { font-family: sans-serif; padding: 20px; }
                        h2 { margin-bottom: 5px; }
                        .meta { color: #666; font-size: 12px; margin-bottom: 20px; border-bottom: 2px solid #ddd; padding-bottom: 10px;}
                        table { width: 100%; border-collapse: collapse; }
                        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
                        th { background-color: #f2f2f2; }
                        .status-CheckedOut { color: #ffc107; font-weight: bold; }
                        .status-Dirty { color: #dc3545; font-weight: bold; }
                        .checkbox-col { width: 30px; text-align: center; }
                        .check-box { width: 15px; height: 15px; border: 1px solid #000; display: inline-block; }
                    </style>
                </head>
                <body>
                    <h2>Housekeeping Task List</h2>
                    <div class="meta">Generated on: ${dateStr}</div>
                    <table>
                        <thead>
                            <tr>
                                <th class="checkbox-col">Done</th>
                                <th>Room</th>
                                <th>Floor</th>
                                <th>Current Status</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
      taskList.sort((a, b) => (a.FLOOR || 0) - (b.FLOOR || 0)); // Sort by floor

      taskList.forEach((room) => {
        html += `
                    <tr>
                        <td class="checkbox-col"><div class="check-box"></div></td>
                        <td><strong>${room.ROOM_NUMBER}</strong></td>
                        <td>${room.FLOOR || "G"}</td>
                        <td class="status-${room.STATUS.replace(/\s+/g, "-")}">${room.STATUS}</td>
                        <td>${room.ROOM_DESCRIPTION || ""}</td>
                    </tr>
                `;
      });
      html += `
                        </tbody>
                    </table>
                    <div style="margin-top: 30px; font-size: 12px; color: #888;">
                        <p>Instructions: Mark check box when task is complete. Return this sheet to the front desk.</p>
                    </div>
                </body>
                </html>
            `;
      printWindow.document.write(html);
      printWindow.document.close();
      printWindow.print();
    };

</script>
