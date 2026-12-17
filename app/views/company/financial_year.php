<?php require view_path . "/global/head.php"; ?>
<style>
    .fy-card {
        border-radius: 12px;
        overflow: hidden;
        border: none;
        box-shadow: 0 4px 25px rgba(0,0,0,0.1);
    }
    .fy-header {
        background: linear-gradient(90deg, #5b6cf9 0%, #7e52b5 100%);
        padding: 20px;
        text-align: center;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .fy-header i { font-size: 1.5rem; }
    .fy-item-card {
        background: #fff;
        border: 1px solid #f0f0f0;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 15px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.3s ease;
    }
    .fy-item-card:hover { border-color: #5b6cf9; box-shadow: 0 5px 15px rgba(91, 108, 249, 0.1); }
    .fy-year-title { font-weight: 800; font-size: 1.2rem; color: #333; margin-bottom: 5px; }
    .fy-meta { font-size: 0.9rem; color: #888; display: flex; align-items: center; gap: 5px; }
    .status-active-badge {
        background: #e0faff;
        color: #00bcd4;
        padding: 2px 10px;
        border-radius: 4px;
        font-weight: 700;
        font-size: 0.75rem;
        text-transform: uppercase;
    }
    .status-inactive-badge {
        background: #f5f5f5;
        color: #999;
        padding: 2px 10px;
        border-radius: 4px;
        font-weight: 700;
        font-size: 0.75rem;
        text-transform: uppercase;
    }
    .btn-selected {
        background: #50bda1 !important;
        color: #fff !important;
        border: none;
        padding: 8px 20px;
        border-radius: 50px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .btn-use-this {
        border: 1.5px solid #7e52b5;
        color: #7e52b5;
        padding: 8px 25px;
        border-radius: 50px;
        font-weight: 600;
        background: transparent;
        transition: all 0.2s;
    }
    .btn-use-this:hover { background: #7e52b5; color: #fff; }
    .action-row {
        margin-top: 30px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
    }
    .btn-add-fy {
        background-color: #28a745;
        background-image: linear-gradient(to bottom, #28a745, #218838);
        border: none;
        padding: 12px;
        border-radius: 8px;
        font-weight: 700;
        color: #fff;
    }
    .btn-merge {
        background-color: #17a2b8;
        background-image: linear-gradient(to bottom, #17a2b8, #138496);
        border: none;
        padding: 12px;
        border-radius: 8px;
        font-weight: 700;
        color: #fff;
    }
</style>
<div class="page-wrapper">
    <div class="content">
        <div class="card fy-card">
            <div class="fy-header">
                <i class="far fa-calendar-alt text-white me-2"></i>
                <h4 class="text-white fw-bold mb-0">Financial Year Settings</h4>
            </div>
            <div class="card-body p-4">
                <div id="view_financial_year">
                    <!-- List populated by JS -->
                </div>

                <div class="action-row">
                    <button class="btn btn-add-fy" id="add_new_fyear">
                        <i class="fas fa-plus-circle me-2"></i> Add New FY
                    </button>
                    <button class="btn btn-merge" id="marge_closing_btn">
                        <i class="fas fa-sync-alt me-2"></i> Merge Closing
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="offcanvas offcanvas-end" tabindex="-1" id="financial_year_sidebar" aria-labelledby="offcanvasRightLabel" style="max-width: 650px !important">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Add New Financial Year</h3>
            <p class="text-light">Create a new fiscal period for your company.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas">
            <i class="ti ti-x"></i>
        </a>
    </div>
    <div class="themecard-body offcanvas-body">
        <form id="new_financial_year_form">
            <div class="mb-3">
                <label class="form-label">Financial Year Name</label>
                <input type="text" class="form-control" value="2026-27" name="FYEAR_NAME" id="FYEAR_NAME" placeholder="e.g. 2025-2026">
            </div>
            <div class="mb-3">
                <label class="form-label">Start Date</label>
                <div class="input-groupicon calender-input">
                    <i data-feather="calendar" class="info-img"></i>
                    <input type="text" class="datetimepicker form-control" value="01-04-2026" name="START_DATE" id="START_DATE" placeholder="DD-MM-YYYY">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">End Date</label>
                <div class="input-groupicon calender-input">
                    <i data-feather="calendar" class="info-img"></i>
                    <input type="text" class="datetimepicker form-control" value="31-03-2027" name="END_DATE" id="END_DATE" placeholder="DD-MM-YYYY">
                </div>
            </div>
        </form>
    </div>
    <div class="p-3 pt-0">
        <div class="row gx-3">
            <div class="col-6">
                <button type="button" data-bs-dismiss="offcanvas" class="btn btn-light close-theme w-100">
                    <i class="ti ti-x me-1"></i>Close
                </button>
            </div>
            <div class="col-6">
                <button type="button" class="btn btn-primary w-100" id="submit_btn_financial_year">
                    <i class="ti ti-check me-1"></i>Submit
                </button>
            </div>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="marge_closing_sidebar" aria-labelledby="offcanvasMargeLabel" style="max-width: 650px !important">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Merge/Closing</h3>
            <p class="text-light">Synchronize data across financial years.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas">
            <i class="ti ti-x"></i>
        </a>
    </div>
    <div class="themecard-body offcanvas-body">
        <form id="marge_closing_form">
            <div class="mb-3">
                <label class="form-label">Import Data From</label>
                <select class="form-select" name="IMPORT_DATA_FORM" id="IMPORT_DATA_FORM">
                    <!-- Options populated by JS -->
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Import Data To (Target)</label>
                <select class="form-select" name="SELECTED_FYEAR_ID" id="SELECTED_FYEAR_ID">
                    <!-- Options populated by JS -->
                </select>
            </div>
            <div class="mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="IS_LEDGER_OPENING" value="1" id="IS_LEDGER_OPENING" checked>
                    <label class="form-check-label" for="IS_LEDGER_OPENING">
                        Carry forward ledger opening balances
                    </label>
                </div>
            </div>
        </form>
    </div>
    <div class="p-3 pt-0">
        <div class="row gx-3">
            <div class="col-6">
                <button type="button" data-bs-dismiss="offcanvas" class="btn btn-light close-theme w-100">
                    <i class="ti ti-x me-1"></i>Close
                </button>
            </div>
            <div class="col-6">
                <button type="button" class="btn btn-primary w-100" id="submit_btn_marge_closing">
                    <i class="ti ti-check me-1"></i>Submit
                </button>
            </div>
        </div>
    </div>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>
    let masterList = [];
    let is_datebase = <?= Session::getArr(Session::COMPANY_DETAIL)["IS_DATABASE"] ?>;

    $(document).ready(() => {
        get_financial_year();
        open_sidebar_new_financial();
        submit_form_financial_year();
        open_sidebar_marge_closing();
        submit_marge_closing_form();
    });

    const submit_form_financial_year = () => {
        $(document).on("click", "#submit_btn_financial_year", (e) => {
            e.preventDefault();
            $('#submit_btn_financial_year').attr('disabled', true);
            if ($("#FYEAR_NAME").val() === "") {
                toastr.warning("Financial year name are required!", "Form validation");
                $('#submit_btn_financial_year').attr('disabled', false);
                return;
            }
            if ($("#START_DATE").val() === "") {
                toastr.warning("Start date are required!", "Form validation");
                $('#submit_btn_financial_year').attr('disabled', false);
                return;
            }
            if ($("#END_DATE").val() === "") {
                toastr.warning("End date are required!", "Form validation");
                $('#submit_btn_financial_year').attr('disabled', false);
                return;
            }
            $.ajax({
                url: "/api/company/submit_new_financial_year",
                type: "POST",
                data: $("#new_financial_year_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        toastr.success("Form submitted successful!", "Success");
                        $('#submit_btn_financial_year').attr('disabled', false);
                        bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('financial_year_sidebar')).hide();
                        get_financial_year();
                    }
                }
            });
        });
    };

    const submit_marge_closing_form = () => {
        $(document).on("click", "#submit_btn_marge_closing", (e) => {
            e.preventDefault();

            const fromYear = $("#IMPORT_DATA_FORM").val();
            const toYear = $("#SELECTED_FYEAR_ID").val();

            if (fromYear === toYear) {
                toastr.error("Source and Target financial years must be different!", "Validation Error");
                return;
            }

            const $submitBtn = $("#submit_btn_marge_closing");
            $submitBtn.prop("disabled", true);
            $submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Processing...');

            const waitMessage = `
                    <div class="alert alert-info alert-dismissible fade show mt-2" id="processing_alert">
                        <strong>Please wait!</strong> Your request is being processed.
                        <div class="progress mt-2">
                            <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                 id="submit_progress" role="progressbar" style="width: 0%"></div>
                        </div>
                    </div>`;
            $("#marge_closing_form").append(waitMessage);

            let progress = 0;
            const progressInterval = setInterval(() => {
                progress = Math.min(progress + 5, 90);
                $("#submit_progress").css("width", progress + "%");
            }, 1000);

            $.ajax({
                url: "/api/company/submit_marge_closing_form",
                type: "POST",
                data: $("#marge_closing_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    clearInterval(progressInterval);
                    $("#submit_progress").css("width", "100%");

                    if (json.SUCCESS === 1) {
                        $("#processing_alert").removeClass("alert-info").addClass("alert-success").find("strong").text("Success!");
                        setTimeout(() => {
                            bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('marge_closing_sidebar')).hide();
                        }, 2000);
                    } else {
                        $("#processing_alert").removeClass("alert-info").addClass("alert-danger").find("strong").text("Error!");
                    }
                },
                error: () => {
                    clearInterval(progressInterval);
                    $("#processing_alert").removeClass("alert-info").addClass("alert-danger").find("strong").text("System Error!");
                },
                complete: function () {
                    $submitBtn.prop("disabled", false).text("Submit");
                    setTimeout(() => {
                        $("#processing_alert").remove();
                    }, 5000);
                }
            });
        });
    };

    const open_sidebar_new_financial = () => {
        $(document).on("click", "#add_new_fyear", () => {
            bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('financial_year_sidebar')).show();
        });
    };

    const open_sidebar_marge_closing = () => {
        $(document).on("click", "#marge_closing_btn", () => {
            populate_merge_dropdowns();
            bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('marge_closing_sidebar')).show();
        });
    };

    const populate_merge_dropdowns = () => {
        let htmlAll = ``;
        masterList.forEach(item => {
            htmlAll += `<option value='${item.ID}'>${item.FYEAR_NAME}</option>`;
        });

        $("#SELECTED_FYEAR_ID").html(htmlAll);
        $("#IMPORT_DATA_FORM").html(htmlAll);

        let current = masterList.find(item => parseInt(item.DATABASE_ID) === parseInt(is_datebase));
        if (current) {
            $("#IMPORT_DATA_FORM").val(current.ID);

            // Default: Source is some other year (e.g. the first one that isn't current)
            let other = masterList.find(item => parseInt(item.ID) !== parseInt(current.ID));
            if (other) {
                $("#SELECTED_FYEAR_ID").val(other.ID);
            }
        }
    };

    const get_financial_year = () => {
        $.ajax({
            url: "/api/company/get_financial_year",
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                let success = parseInt(json.SUCCESS);
                masterList = success > 0 ? json.RS : [];
                set_financial_year_list();
            }
        });
    };

    const set_financial_year_list = () => {
        let html = ``;
        masterList.forEach(data => {
            const isSelected = parseInt(data.DATABASE_ID) === parseInt(is_datebase);
            const statusClass = isSelected ? 'status-active-badge' : 'status-inactive-badge';
            const statusLabel = isSelected ? 'ACTIVE' : 'INACTIVE';

            html += `
                <div class="fy-item-card">
                    <div class="fy-info">
                        <div class="fy-year-title">${data.FYEAR_NAME}</div>
                        <div class="fy-meta">
                            <i class="far fa-calendar-alt"></i> ${data.START_DATE} to ${data.END_DATE}
                        </div>
                        <div class="mt-2 d-flex align-items-center gap-2">
                            <span class="${statusClass}">${statusLabel}</span>
                            <span class="text-muted small">Last active: ${data.LAST_ACTIVE > 0 ? new Date(parseInt(data.LAST_ACTIVE)).toLocaleDateString('en-GB').replace(/\//g, '-') : 'Never'}</span>
                        </div>
                    </div>
                    <div class="fy-actions">
                        ${isSelected ?
                    `<button class="btn btn-selected" disabled><i class="fas fa-check-circle"></i> Selected</button>` :
                    `<button class="btn btn-use-this" onclick="change_financial_year(${data.ID})">Use This</button>`
                    }
                    </div>
                </div>`;
        });
        $("#view_financial_year").html(html || '<div class="text-center p-4 text-muted">No financial years found.</div>');
    };

    const change_financial_year = (id) => {
        let financial = masterList.find(item => parseInt(item.ID) === parseInt(id));
        Swal.fire({
            title: "Are you sure?",
            text: "You are about to change the active financial year.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Yes, change it!",
            customClass: {confirmButton: "btn btn-primary", cancelButton: "btn btn-danger ml-1"},
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/api/company/change_financial_year",
                    type: "POST",
                    data: {ID: financial.ID, DATABASE_ID: financial.DATABASE_ID},
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    success: (resp) => {
                        let json = JSON.parse(resp);
                        if (parseInt(json.SUCCESS) > 0) {
                            Swal.fire("Changed!", "Financial year changed.", "success");
                            window.location = "/company/processing/<?= Session::getCompanyUUID() ?>";
                        }
                    }
                });
            }
        });
    };
</script>

