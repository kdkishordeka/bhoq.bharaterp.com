<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Coupons</h4>
                    <h6>Manage Your Coupons</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh-coupons"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="add_coupon_btn"><i class="ti ti-circle-plus me-1"></i>Add Coupon</a>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set">
                    <div class="search-input">
                        <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                    </div>
                </div>
                <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
                    <div class="dropdown me-2">
                        <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
                            Type
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end p-3">
                            <li><a href="javascript:void(0);" class="dropdown-item rounded-1 coupon-filter-type" data-type="">All</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item rounded-1 coupon-filter-type" data-type="FIXED">Fixed</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item rounded-1 coupon-filter-type" data-type="PERCENTAGE">Percentage</a></li>
                        </ul>
                    </div>
                    <div class="dropdown me-2">
                        <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
                            Status
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end p-3">
                            <li><a href="javascript:void(0);" class="dropdown-item rounded-1 coupon-filter-status" data-status="">All</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item rounded-1 coupon-filter-status" data-status="1">Active</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item rounded-1 coupon-filter-status" data-status="0">Inactive</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable" id="coupon_table">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Code</th>
                                <th>Description</th>
                                <th>Type</th>
                                <th>Discount</th>
                                <th>Usage Limit</th>
                                <th>Valid Till</th>
                                <th>Status</th>
                                <th class="no-sort"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<div class="sidebar-themesettings offcanvas offcanvas-end" id="coupon_offcanvas">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white" id="coupon_form_title">Add Coupon</h3>
            <p class="text-light">Create sale coupon rules for checkout and POS.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>

    <form id="coupon_form">
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-12 col-sm-12">
                    <div class="input-blocks">
                        <label class="form-label">Coupon Name<span class="text-danger ms-1">*</span></label>
                        <input type="text" class="form-control" id="NAME" name="NAME" placeholder="New Year Blast">
                    </div>
                </div>
                <div class="col-12 col-sm-12">
                    <div class="input-blocks">
                        <label class="form-label">Coupon Code<span class="text-danger ms-1">*</span></label>
                        <input type="text" class="form-control text-uppercase" id="CODE" name="CODE" placeholder="NEWYEAR30">
                    </div>
                </div>
                <div class="col-12 col-sm-12">
                    <div class="input-blocks">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" id="DESCRIPTION" name="DESCRIPTION" rows="3" placeholder="30% off on New Year sale"></textarea>
                    </div>
                </div>
                <div class="col-12 col-sm-12">
                    <div class="input-blocks">
                        <label class="form-label">Discount Type<span class="text-danger ms-1">*</span></label>
                        <select class="form-select" id="DISCOUNT_TYPE" name="DISCOUNT_TYPE">
                            <option value="PERCENTAGE">Percentage</option>
                            <option value="FIXED">Fixed Amount</option>
                        </select>
                    </div>
                </div>
                <div class="col-12 col-sm-12">
                    <div class="input-blocks">
                        <label class="form-label">Discount Value<span class="text-danger ms-1">*</span></label>
                        <input type="number" step="0.01" min="0" class="form-control" id="DISCOUNT_VALUE" name="DISCOUNT_VALUE" placeholder="10">
                    </div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="input-blocks">
                        <label class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="START_DATE" name="START_DATE">
                    </div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="input-blocks">
                        <label class="form-label">End Date</label>
                        <input type="date" class="form-control" id="END_DATE" name="END_DATE">
                    </div>
                </div>
                <div class="col-12 col-sm-12">
                    <div class="input-blocks">
                        <label class="form-label">Minimum Order Amount</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="MIN_ORDER_AMOUNT" name="MIN_ORDER_AMOUNT" value="0">
                    </div>
                </div>
                <div class="col-12 col-sm-12">
                    <div class="input-blocks">
                        <label class="form-label">Max Discount Amount</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="MAX_DISCOUNT_AMOUNT" name="MAX_DISCOUNT_AMOUNT" value="0">
                    </div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="input-blocks">
                        <label class="form-label">Usage Limit</label>
                        <input type="number" min="0" class="form-control" id="USAGE_LIMIT" name="USAGE_LIMIT" value="1">
                    </div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="input-blocks">
                        <label class="form-label">Usage Per Customer</label>
                        <input type="number" min="0" class="form-control" id="USAGE_PER_USER" name="USAGE_PER_USER" value="0">
                    </div>
                </div>
                <div class="col-12 col-sm-12">
                    <div class="input-blocks">
                        <label class="form-label">Status</label>
                        <select class="form-select" id="IS_ACTIVE" name="IS_ACTIVE">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>

                <input type="hidden" id="ID" name="ID" value="0">
                <div class="p-3 pt-0">
                    <div class="row gx-3">
                        <div class="col-6">
                            <a href="javascript:void(0);" id="resetbutton" class="btn btn-light close-theme w-100">
                                <i class="ti ti-restore me-1"></i>Reset
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="javascript:void(0);" id="submitbutton" class="btn btn-primary w-100">
                                <i class="ti ti-check me-1"></i>Submit
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<div class="modal fade" id="delete-modal">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="page-wrapper-new p-0">
                <div class="content p-5 px-3 text-center">
                    <span class="rounded-circle d-inline-flex p-2 bg-danger-transparent mb-2"><i class="ti ti-trash fs-24 text-danger"></i></span>
                    <h4 class="fs-20 fw-bold mb-2 mt-1">Delete Coupon</h4>
                    <p class="mb-0 fs-16">This will deactivate the coupon. You can create it again later if needed.</p>
                    <input type="hidden" id="DELETE_ID" value="0">
                    <div class="modal-footer-btn mt-3 d-flex justify-content-center gap-2">
                        <button type="button" class="btn me-2 btn-secondary fs-13 fw-medium p-2 px-3 shadow-none" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary fs-13 fw-medium p-2 px-3" id="confirm_delete_btn">Yes Delete</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let masterList = [];
    let filterType = "";
    let filterStatus = "";

    const couponHeaders = {
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    };

    $(document).ready(() => {
        load_data();
        bindCouponEvents();
        if (typeof setupFormKeyEvents === "function") {
            setupFormKeyEvents("#coupon_form");
        }
    });

    const bindCouponEvents = () => {
        $(document).on("click", "#add_coupon_btn", () => openCouponForm());
        $(document).on("click", "#refresh-coupons", () => load_data());
        $(document).on("click", "#resetbutton", () => openCouponForm($("#ID").val()));
        $(document).on("click", "#submitbutton", submitCouponForm);
        $(document).on("click", ".edit-coupon", function () {
            openCouponForm($(this).data("id"));
        });
        $(document).on("click", ".delete-coupon", function () {
            $("#DELETE_ID").val($(this).data("id"));
            $("#delete-modal").modal("show");
        });
        $(document).on("click", "#confirm_delete_btn", removeCoupon);
        $(document).on("click", ".coupon-filter-type", function () {
            filterType = $(this).data("type").toString();
            updateDataTable();
        });
        $(document).on("click", ".coupon-filter-status", function () {
            filterStatus = $(this).data("status").toString();
            updateDataTable();
        });
    };

    const submitCouponForm = (e) => {
        e.preventDefault();

        if ($("#NAME").val().trim() === "") {
            toastr.error("Coupon name is required.", "Form Validation", {closeButton: true, tapToDismiss: false});
            return;
        }
        if ($("#CODE").val().trim() === "") {
            toastr.error("Coupon code is required.", "Form Validation", {closeButton: true, tapToDismiss: false});
            return;
        }
        if (parseFloat($("#DISCOUNT_VALUE").val() || 0) <= 0) {
            toastr.error("Discount value must be greater than zero.", "Form Validation", {closeButton: true, tapToDismiss: false});
            return;
        }

        $("#submitbutton").prop("disabled", true);
        $.ajax({
            url: "/api/cupons/coupon_save",
            type: "POST",
            data: $("#coupon_form").serialize(),
            headers: couponHeaders,
            success: (resp) => {
                let json = JSON.parse(resp);
                let success = parseInt(json.SUCCESS);
                if (success > 0) {
                    $("#coupon_form")[0].reset();
                    $("#coupon_offcanvas").offcanvas("hide");
                    toastr.success("Coupon saved successfully.", "Success", {closeButton: true, tapToDismiss: false});
                    load_data();
                } else {
                    toastr.error(json.MASSAGE || "Failed to save coupon.", "Error", {closeButton: true, tapToDismiss: false});
                }
            },
            error: () => {
                toastr.error("An error occurred while saving the coupon.", "Error", {closeButton: true, tapToDismiss: false});
            },
            complete: () => {
                $("#submitbutton").prop("disabled", false);
            }
        });
    };

    const load_data = () => {
        $.ajax({
            url: "/api/cupons/coupon_list",
            type: "GET",
            headers: couponHeaders,
            success: (resp) => {
                let json = JSON.parse(resp);
                masterList = parseInt(json.SUCCESS) > 0 ? json.RS : [];
                updateDataTable();
            },
            error: () => {
                masterList = [];
                updateDataTable();
            }
        });
    };

    const updateDataTable = () => {
        let table = $("#coupon_table").DataTable();
        table.clear();

        let rows = masterList.filter((item) => {
            let typeOk = filterType === "" || normalizeType(item.DISCOUNT_TYPE) === filterType;
            let statusOk = filterStatus === "" || parseInt(item.IS_ACTIVE) === parseInt(filterStatus);
            return typeOk && statusOk;
        });

        for (let i = 0; i < rows.length; i++) {
            let data = rows[i];
            let discountType = normalizeType(data.DISCOUNT_TYPE);
            let status = parseInt(data.IS_ACTIVE) > 0
                    ? `<span class="badge table-badge bg-success fw-medium fs-10">Active</span>`
                    : `<span class="badge table-badge bg-danger fw-medium fs-10">Inactive</span>`;

            table.row.add([
                i + 1,
                escapeHtml(data.NAME || ""),
                `<span class="badge purple-badge">${escapeHtml(data.CODE || "")}</span>`,
                escapeHtml(data.DESCRIPTION || ""),
                discountType === "FIXED" ? "Fixed Amount" : "Percentage",
                formatDiscount(data.DISCOUNT_VALUE, discountType),
                parseInt(data.USAGE_LIMIT || 0),
                formatDate(data.END_DATE),
                status,
                `<div class="edit-delete-action">
                    <a class="me-2 p-2 edit-coupon" href="javascript:void(0);" data-id="${data.ID}">
                        <i data-feather="edit" class="feather-edit"></i>
                    </a>
                    <a class="p-2 delete-coupon" href="javascript:void(0);" data-id="${data.ID}">
                        <i data-feather="trash-2" class="feather-trash-2"></i>
                    </a>
                </div>`
            ]);
        }

        table.draw();
        if (typeof feather !== "undefined") {
            feather.replace();
        }
    };

    const openCouponForm = (id = 0) => {
        $("#coupon_form")[0].reset();
        $("#ID").val("0");
        $("#IS_ACTIVE").val("1");
        $("#DISCOUNT_TYPE").val("PERCENTAGE");
        $("#MIN_ORDER_AMOUNT").val("0");
        $("#MAX_DISCOUNT_AMOUNT").val("0");
        $("#USAGE_LIMIT").val("1");
        $("#USAGE_PER_USER").val("0");
        $("#coupon_form_title").text("Add Coupon");

        if (parseInt(id) > 0) {
            let coupon = masterList.find(item => parseInt(item.ID) === parseInt(id));
            if (coupon) {
                $("#coupon_form_title").text("Edit Coupon");
                $("#ID").val(coupon.ID);
                $("#NAME").val(coupon.NAME || "");
                $("#CODE").val(coupon.CODE || "");
                $("#DESCRIPTION").val(coupon.DESCRIPTION || "");
                $("#DISCOUNT_TYPE").val(normalizeType(coupon.DISCOUNT_TYPE));
                $("#DISCOUNT_VALUE").val(coupon.DISCOUNT_VALUE || 0);
                $("#START_DATE").val(formatDateInput(coupon.START_DATE));
                $("#END_DATE").val(formatDateInput(coupon.END_DATE));
                $("#MIN_ORDER_AMOUNT").val(coupon.MIN_ORDER_AMOUNT || 0);
                $("#MAX_DISCOUNT_AMOUNT").val(coupon.MAX_DISCOUNT_AMOUNT || 0);
                $("#USAGE_LIMIT").val(coupon.USAGE_LIMIT || 0);
                $("#USAGE_PER_USER").val(coupon.USAGE_PER_USER || 0);
                $("#IS_ACTIVE").val(parseInt(coupon.IS_ACTIVE) > 0 ? "1" : "0");
            }
        }

        $("#coupon_offcanvas").offcanvas("show");
    };

    const removeCoupon = () => {
        let id = parseInt($("#DELETE_ID").val() || 0);
        if (id <= 0) {
            return;
        }

        $("#confirm_delete_btn").prop("disabled", true);
        $.ajax({
            url: "/api/cupons/remove_coupon/" + id,
            type: "POST",
            headers: couponHeaders,
            success: (resp) => {
                let json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    $("#delete-modal").modal("hide");
                    toastr.success("Coupon deleted successfully.", "Success", {closeButton: true, tapToDismiss: false});
                    load_data();
                } else {
                    toastr.error(json.MASSAGE || "Failed to delete coupon.", "Error", {closeButton: true, tapToDismiss: false});
                }
            },
            error: () => {
                toastr.error("An error occurred while deleting the coupon.", "Error", {closeButton: true, tapToDismiss: false});
            },
            complete: () => {
                $("#confirm_delete_btn").prop("disabled", false);
            }
        });
    };

    const normalizeType = (type) => {
        type = (type || "PERCENTAGE").toString().toUpperCase();
        if (type === "FIXED AMOUNT" || type === "FLAT") {
            return "FIXED";
        }
        return type === "FIXED" ? "FIXED" : "PERCENTAGE";
    };

    const formatDiscount = (value, type) => {
        let amount = parseFloat(value || 0).toFixed(2);
        return type === "FIXED" ? amount : amount + "%";
    };

    const formatDate = (value) => {
        let date = parseCouponDate(value);
        if (!date) {
            return "-";
        }
        return date.toLocaleDateString("en-IN", {day: "2-digit", month: "short", year: "numeric"});
    };

    const formatDateInput = (value) => {
        let date = parseCouponDate(value);
        if (!date) {
            return "";
        }
        let month = String(date.getMonth() + 1).padStart(2, "0");
        let day = String(date.getDate()).padStart(2, "0");
        return date.getFullYear() + "-" + month + "-" + day;
    };

    const parseCouponDate = (value) => {
        let raw = parseInt(value || 0);
        if (raw <= 0) {
            return null;
        }
        if (raw < 10000000000) {
            raw = raw * 1000;
        }
        return new Date(raw);
    };

    const escapeHtml = (value) => {
        return $("<div>").text(value || "").html();
    };
</script>
