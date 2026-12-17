<?php
$permissions = isset($data["PERMISSIONS"]) ? $data["PERMISSIONS"] : [];
$canCreate = !empty($permissions["CAN_CREATE"]);
$canUpdate = !empty($permissions["CAN_UPDATE"]);
$canDelete = !empty($permissions["CAN_DELETE"]);
$canPrint = !empty($permissions["CAN_PRINT"]);
require view_path . "/global/head.php";
?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Godown Transfer List</h4>
                    <h6>Recently saved stock transfers</h6>
                </div>
            </div>
            <div class="page-btn">
                <a href="/godown_transfer/from_godown_report" class="btn btn-light"><i class="ti ti-building-warehouse me-1"></i>From Report</a>
                <a href="/godown_transfer/to_godown_report" class="btn btn-light"><i class="ti ti-building-store me-1"></i>To Report</a>
                <a href="/godown_transfer/item_report" class="btn btn-light"><i class="ti ti-package me-1"></i>Item Report</a>
                <a href="/godown_transfer/date_summary" class="btn btn-light"><i class="ti ti-calendar-stats me-1"></i>Date Summary</a>
                <?php if ($canCreate) { ?>
                    <a href="/godown_transfer" class="btn btn-primary"><i class="ti ti-circle-plus me-1"></i>New Transfer</a>
                <?php } ?>
            </div>
        </div>

        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header">
                <div class="row align-items-end">
                    <div class="col-lg-3 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">Start Date</label>
                            <input type="text" class="datetimepicker form-control" id="START_DATE" value="<?= date('d-m-Y') ?>">
                        </div>
                    </div>
                    <div class="col-lg-3 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">End Date</label>
                            <input type="text" class="datetimepicker form-control" id="END_DATE" value="<?= date('d-m-Y') ?>">
                        </div>
                    </div>
                    <div class="col-lg-3 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">Search</label>
                            <input type="text" class="form-control" id="SEARCH" placeholder="Voucher, item, godown">
                        </div>
                    </div>
                    <div class="col-lg-3 col-sm-6 col-12">
                        <div class="mb-3">
                            <button type="button" class="btn btn-primary w-100" id="LOAD_TRANSFERS">
                                <i class="ti ti-search me-1"></i>Load Transfers
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table" id="TRANSFER_TABLE">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Voucher No</th>
                                <th>From Godown</th>
                                <th>To Godown</th>
                                <th class="text-end">Total Qty</th>
                                <th>Status</th>
                                <th>Remarks</th>
                                <th class="text-center">Action</th>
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

<?php require view_path . "/global/footer.php"; ?>

<script>
    const godownNames = <?= json_encode(array_column(Session::LocationList(), "GODOWN_NAME", "ID")) ?>;
    const canUpdateTransfer = <?= $canUpdate ? "true" : "false" ?>;
    const canDeleteTransfer = <?= $canDelete ? "true" : "false" ?>;
    const canPrintTransfer = <?= $canPrint ? "true" : "false" ?>;

    const authHeaders = {
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    };

    const formatDate = (seconds) => {
        const date = new Date(Number(seconds) * 1000);
        return `${String(date.getDate()).padStart(2, '0')}-${String(date.getMonth() + 1).padStart(2, '0')}-${date.getFullYear()}`;
    };

    const loadTransfers = () => {
        $("#LOAD_TRANSFERS").prop("disabled", true);
        $.ajax({
            url: "/api/godown_transfer_save/datewise",
            type: "POST",
            data: {
                START_DATE: $("#START_DATE").val(),
                END_DATE: $("#END_DATE").val(),
                SEARCH: $("#SEARCH").val()
            },
            headers: authHeaders,
            success: function (resp) {
                const json = JSON.parse(resp);
                const rows = json.RS || [];
                const html = rows.map((row, index) => {
                    const isActive = Number(row.IS_ACTIVE) === 1;
                    const status = row.VCH_STATUS || (isActive ? 'Active' : 'Cancelled');
                    return `<tr>
                <td>${index + 1}</td>
                <td>${formatDate(row.LONGDATE)}</td>
                <td>${row.VCH_NO}</td>
                <td>${godownNames[row.GODOWN_ID_OUT] || row.GODOWN_ID_OUT}</td>
                <td>${godownNames[row.GODOWN_ID_IN] || row.GODOWN_ID_IN}</td>
                <td class="text-end">${Number(row.TOTAL_QNTY || 0).toFixed(3).replace(/\.?0+$/, '')}</td>
                <td><span class="badge ${isActive ? 'bg-success' : 'bg-danger'}">${status}</span></td>
                <td>${row.PARTICULARS || ''}</td>
                <td class="text-center">
                    <a href="/godown_transfer/view/${row.ID}" class="btn btn-sm btn-outline-secondary me-1"><i class="ti ti-eye"></i></a>
                    ${isActive && canPrintTransfer ? `<a href="/print_action/godown_transfer/<?= Session::getCompanyUUID() ?>/${row.UUID}" target="_blank" class="btn btn-sm btn-outline-dark me-1"><i class="ti ti-printer"></i></a>` : ''}
                    ${isActive && canUpdateTransfer ? `<a href="/godown_transfer/edit/${row.ID}" class="btn btn-sm btn-outline-primary me-1"><i class="ti ti-edit"></i></a>` : ''}
                    ${isActive && canDeleteTransfer ? `<button type="button" class="btn btn-sm btn-outline-danger cancel-transfer" data-id="${row.ID}"><i class="ti ti-ban"></i></button>` : ''}
                </td>
            </tr>`;
                }).join("");
                $("#TRANSFER_TABLE tbody").html(html || `<tr><td colspan="9" class="text-center text-muted">No transfer found</td></tr>`);
            },
            error: function () {
                toastr.error("Unable to load transfers");
            },
            complete: function () {
                $("#LOAD_TRANSFERS").prop("disabled", false);
            }
        });
    };

    $("#LOAD_TRANSFERS").on("click", loadTransfers);
    $("#SEARCH").on("keydown", function (e) {
        if (e.which === 13) {
            e.preventDefault();
            loadTransfers();
        }
    });
    loadTransfers();

    $(document).on("click", ".cancel-transfer", function () {
        const id = $(this).data("id");
        if (!confirm("Cancel this transfer and reverse its stock movement?")) {
            return;
        }
        $.ajax({
            url: "/api/godown_transfer_save/cancel/" + id,
            type: "POST",
            headers: authHeaders,
            success: function (resp) {
                const json = JSON.parse(resp);
                if (Number(json.SUCCESS) > 0) {
                    toastr.success("Godown transfer cancelled");
                    location.reload();
                } else {
                    toastr.error(json.MASSAGE || "Cancel failed");
                }
            },
            error: function () {
                toastr.error("Cancel failed");
            }
        });
    });
</script>
