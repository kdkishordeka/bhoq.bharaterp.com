<?php
require view_path . "/global/setup_header.php";
$master = $data["industry"];
$module_list = $data["module_list"];
$setting_list = $data["setting_list"];

$selected_modules = isset($master["MODULE_LIST"]) ? explode(",", $master["MODULE_LIST"]) : [];
$selected_settings = isset($master["SETTING_LIST"]) ? explode(",", $master["SETTING_LIST"]) : [];
?>
<div class="page-wrapper" style="margin: 20px;">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="    padding-left: 24px; padding-right: 24px; padding-top: 24px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Pharmacy</h4>
                    <h6>Pharmacy Business Setup as you want.</h6>
                </div>
            </div>
        </div>
        <div class="pos-footer bg-white p-3 border-top">
            <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between">
                <div>
                    <a href="javascript:history.back();" class="btn btn-light btn-lg rounded-pill d-flex align-items-center" id="back_button" title="Back">
                        <i class="ti ti-arrow-back me-2 fs-4"></i> Back
                    </a>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="javascript:void(0);" class="btn btn-outline-secondary btn-lg rounded-pill d-flex align-items-center" id="transpoter_details" title="Skip">
                        <i class="ti ti-arrow-left me-2 fs-4"></i> Skip
                    </a>
                    <a href="javascript:void(0);" class="btn btn-primary btn-lg rounded-pill d-flex align-items-center" id="shipping_details" title="Save">
                        <i class="ti ti-device-floppy me-2 fs-4"></i> Save
                    </a>
                </div>
            </div>
        </div>
        <div class="barcode-content-list">
            <div class="row">
                <div class="col-lg-6">
                    <div class="modal-body-table search-modal-header">
                        <div class="table-responsive">
                            <table class="table  datanew">
                                <thead>
                                    <tr>
                                        <th>Module Name</th>
                                        <th class="text-center no-sort">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    foreach ($module_list as $row) {
                                        $isChecked = $row["STATUS"] == 1 ? "checked" : "";
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="productimgname">
                                                    <a href="javascript:void(0);" class="product-img stock-img">
                                                        <img src="<?= $row["IMAGE"] ?>" alt="product">
                                                    </a>
                                                    <p><strong><?= $row["NAME"] ?></strong><br><?= implode(' ', array_slice(explode(' ', $row["DESCRIPTION"]), 0, 12)) ?></p>
                                                </div>												
                                            </td>
                                            <td class="action-table-data justify-content-center">
                                                <div class="edit-delete-action">
                                                    <div class="status-toggle modal-status d-flex justify-content-between align-items-center ms-2">
                                                        <input type="checkbox" id="module_<?= $row["ID"] ?>" class="check module-check" data-uuid="<?= $row["ID"] ?>" <?= $isChecked ?>>
                                                        <label for="module_<?= $row["ID"] ?>" class="checktoggle"></label>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="modal-body-table search-modal-header">
                        <div class="table-responsive">
                            <table class="table  datanew">
                                <thead>
                                    <tr>
                                        <th>Setting Name</th>
                                        <th class="text-center no-sort">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    foreach ($setting_list as $row) {
                                        $isChecked = $row["STATUS"] == 1 ? "checked" : "";
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="productimgname">
                                                    <p>
                                                        <strong><?= $row["SETTING_NAME"] ?></strong><br>
                                                        <?= implode(' ', array_slice(explode(' ', $row["SETTING_DESCRIPTION"]), 0, 15)) ?>
                                                    </p>
                                                </div>												
                                            </td>
                                            <td class="action-table-data justify-content-center">
                                                <div class="edit-delete-action">
                                                    <div class="status-toggle modal-status d-flex justify-content-between align-items-center ms-2">
                                                        <input type="checkbox" id="setting_<?= $row["ID"] ?>" class="check setting-check" data-uuid="<?= $row["ID"] ?>" <?= $isChecked ?>>
                                                        <label for="setting_<?= $row["ID"] ?>" class="checktoggle"></label>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div                								
    </div>
</div>

</div>
<?php require view_path . "/global/footer.php"; ?>

<script>
    $(document).ready(function () {
        $(document).on("change", ".module-check", function () {
            let uuid = $(this).data('uuid');
            let checked = $(this).is(':checked') ? 1 : 0;
            $.ajax({
                url: "/api/modules/update_status",
                type: "POST",
                data: {ID: uuid, STATUS: checked},
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: function (response) {
                    // Optionally show feedback
                },
                error: function () {
                    alert('Failed to update module status.');
                    $(this).prop('checked', !checked);
                }
            });
        });

        $(document).on("change", ".setting-check", function () {
            let uuid = $(this).data('uuid');
            let checked = $(this).is(':checked') ? 1 : 0;
            $.ajax({
                url: "/api/company_settings/save_as",
                type: "POST",
                data: {ID: uuid, SETTING_VALUE: checked},
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: function (response) {
                    // Optionally show feedback
                },
                error: function () {
                    alert('Failed to update setting status.');
                    $(this).prop('checked', !checked);
                }
            });
        });

    });
</script>
