<?php
$transferId = isset($data["TRANSFER_ID"]) ? intval($data["TRANSFER_ID"]) : 0;
$permissions = isset($data["PERMISSIONS"]) ? $data["PERMISSIONS"] : [];
$canUpdate = !empty($permissions["CAN_UPDATE"]);
$canPrint = !empty($permissions["CAN_PRINT"]);
require view_path . "/global/head.php";
?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Godown Transfer Details</h4>
                    <h6>Read-only transfer view</h6>
                </div>
            </div>
            <div class="page-btn">
                <a href="/godown_transfer/datewise" class="btn btn-light"><i class="ti ti-list me-1"></i>Transfer List</a>
                <?php if ($canPrint) { ?>
                    <a href="javascript:void(0)" target="_blank" class="btn btn-light" id="PRINT_TRANSFER"><i class="ti ti-printer me-1"></i>Print</a>
                <?php } ?>
                <?php if ($canUpdate) { ?>
                    <a href="/godown_transfer/edit/<?= $transferId ?>" class="btn btn-primary" id="EDIT_TRANSFER"><i class="ti ti-edit me-1"></i>Edit</a>
                <?php } ?>
            </div>
        </div>

        <div class="card" style="margin-bottom: 10px; border-radius: 0px;">
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-3 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">Voucher No</label>
                            <input type="text" class="form-control" id="VCH_NO" readonly>
                        </div>
                    </div>
                    <div class="col-lg-3 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">Transfer Date</label>
                            <input type="text" class="form-control" id="LONGDATE" readonly>
                        </div>
                    </div>
                    <div class="col-lg-3 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">From Godown</label>
                            <input type="text" class="form-control" id="FROM_GODOWN" readonly>
                        </div>
                    </div>
                    <div class="col-lg-3 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <input type="text" class="form-control" id="VCH_STATUS" readonly>
                        </div>
                    </div>
                    <div class="col-lg-3 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">To Godown</label>
                            <input type="text" class="form-control" id="TO_GODOWN" readonly>
                        </div>
                    </div>
                    <div class="col-lg-12 col-sm-12 col-12">
                        <div class="mb-0">
                            <label class="form-label">Remarks</label>
                            <input type="text" class="form-control" id="PARTICULARS" readonly>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Item</th>
                                <th>Code</th>
                                <th class="text-end">Qty</th>
                                <th>Unit</th>
                            </tr>
                        </thead>
                        <tbody id="TRANSFER_ITEMS"></tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Total Qty</th>
                                <th class="text-end" id="TOTAL_QTY">0</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    const transferId = <?= $transferId ?>;
    const godownNames = <?= json_encode(array_column(Session::LocationList(), "GODOWN_NAME", "ID")) ?>;
    const canUpdateTransfer = <?= $canUpdate ? "true" : "false" ?>;
    const canPrintTransfer = <?= $canPrint ? "true" : "false" ?>;
    const authHeaders = {
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    };

    const qty = (value) => Number(value || 0).toFixed(3).replace(/\.?0+$/, '');
    const formatDate = (seconds) => {
        const date = new Date(Number(seconds) * 1000);
        return `${String(date.getDate()).padStart(2, '0')}-${String(date.getMonth() + 1).padStart(2, '0')}-${date.getFullYear()}`;
    };

    const renderItems = (items) => {
        let totalQty = 0;
        const html = items.map((item, index) => {
            totalQty += Number(item.QNTY || 0);
            return `<tr>
                <td>${index + 1}</td>
                <td>${item.ITEM_NAME || ''}</td>
                <td>${item.ITEM_CODE || ''}</td>
                <td class="text-end">${qty(item.QNTY)}</td>
                <td>${item.UNIT || ''}</td>
            </tr>`;
        }).join("");
        $("#TRANSFER_ITEMS").html(html || `<tr><td colspan="5" class="text-center text-muted">No items found</td></tr>`);
        $("#TOTAL_QTY").text(qty(totalQty));
    };

    $.ajax({
        url: "/api/godown_transfer_save/load/" + transferId,
        type: "POST",
        headers: authHeaders,
        success: function (resp) {
            const json = JSON.parse(resp);
            if (Number(json.SUCCESS) <= 0) {
                toastr.error(json.MASSAGE || "Transfer not found");
                return;
            }

            const master = json.RS.MASTER;
            const isActive = Number(master.IS_ACTIVE) === 1;
            if (isActive && canPrintTransfer) {
                $("#PRINT_TRANSFER").attr("href", "/print_action/godown_transfer/<?= Session::getCompanyUUID() ?>/" + master.UUID).show();
            } else {
                $("#PRINT_TRANSFER").hide();
            }
            if (isActive && canUpdateTransfer) {
                $("#EDIT_TRANSFER").show();
            } else {
                $("#EDIT_TRANSFER").hide();
            }
            $("#VCH_NO").val(master.VCH_NO || "");
            $("#LONGDATE").val(formatDate(master.LONGDATE));
            $("#FROM_GODOWN").val(godownNames[master.GODOWN_ID_OUT] || master.GODOWN_ID_OUT);
            $("#TO_GODOWN").val(godownNames[master.GODOWN_ID_IN] || master.GODOWN_ID_IN);
            $("#VCH_STATUS").val(master.VCH_STATUS || (isActive ? "Active" : "Cancelled"));
            $("#PARTICULARS").val(master.PARTICULARS || "");
            renderItems(json.RS.ITEMS || []);
        },
        error: function () {
            toastr.error("Unable to load transfer");
        }
    });
</script>
