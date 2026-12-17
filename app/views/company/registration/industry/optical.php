<?php
$master = $data["industry"];
$module_list = $data["module_list"];
$setting_list = $data["setting_list"];
$selected_modules = isset($master["MODULE_LIST"]) ? explode(",", $master["MODULE_LIST"]) : [];
$selected_settings = isset($master["SETTING_LIST"]) ? explode(",", $master["SETTING_LIST"]) : [];
require view_path . "/global/registration_header.php";
?>
<div class="page-wrapper pos-pg-wrapper ms-0">
    <div class="content pos-design p-0">
        <div class="row pos-wrapper">
            <div class="col-12 d-flex">
                <div class="pos-categories tabs_wrapper p-0 flex-fill">
                    <div class="content-wrap">
                        <div class="tab-content-wrap">
                            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3">
                                <div class="mb-3">
                                    <h5 class="mb-1">Optical</h5>
                                    <p class="text-muted mb-0">Optical Store Management System helps manage eyeglass frames, lenses, contact lenses, customer eye prescription records, sales billing, stock tracking, supplier purchases, lens orders, repairs, and daily optical store operations.</p>
                                </div>
                            </div>
                            <div class="pos-products">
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
                                                                        <p><strong><?= $row["NAME"] ?></strong><br><?= mb_strimwidth($row["DESCRIPTION"], 0, 60, "...") ?></p>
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
                                                            $isChecked = $row["SETTING_VALUE"] == 1 ? "checked" : "";
                                                            ?>
                                                            <tr>
                                                                <td>
                                                                    <div class="productimgname">
                                                                        <p>
                                                                            <strong><?= $row["SETTING_NAME"] ?></strong><br>
                                                                            <?= mb_strimwidth($row["SETTING_DESCRIPTION"], 0, 60, "...") ?>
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
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="pos-footer bg-white p-2 border-top">
            <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between">
                <a href="javascript:history.back();" class="btn btn-light btn-lg rounded-pill d-flex align-items-center" id="back_button" title="Back">
                    <i class="ti ti-arrow-back me-2 fs-4"></i> Back
                </a>
                <a href="javascript:void(0);" class="btn btn-primary btn-lg rounded-pill d-flex align-items-center" id="next_button" title="Next">
                    <i class="ti ti-arrow-right me-2 fs-4"></i> Next
                </a>
            </div>
        </div>
    </div>
</div>
<?php require view_path . "/global/registration_footer.php"; ?>
<script>
    $(document).ready(() => {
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
                success: (resp) => {
                    let json;
                    try {
                        json = JSON.parse(resp);
                    } catch (e) {
                        toastr.error("❌ Invalid response from server.");
                        return;
                    }

                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        if (checked === 1) {
                            toastr.success("✅ Module enabled successfully.");
                        } else {
                            toastr.info("ℹ️ Module disabled successfully.");
                        }
                    } else {
                        toastr.warning("⚠️ Failed to update module status. Please try again.");
                    }
                },
                error: () => {
                    toastr.error("❌ Server error while updating module status.");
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
                success: function (resp) {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);

                    if (success > 0) {
                        if (checked === 1) {
                            toastr.success("✅ Setting enabled successfully.");
                        } else {
                            toastr.info("ℹ️ Setting disabled successfully.");
                        }
                    } else {
                        toastr.warning("⚠️ Failed to update setting. Please try again.");
                        $this.prop("checked", !checked); // revert checkbox
                    }
                },
                error: function () {
                    toastr.error("❌ Server error while updating setting.");
                    $this.prop("checked", !checked); // revert checkbox
                }
            });
        });
        
        $(document).on("click", "#next_button", () => {
            $.ajax({
                url: '/api/system_setting/update_config',
                type: "POST",
                data: {
                    SETTING_KEY: "INDUSTRY_SETUP",
                    SETTING_VALUE: "UPDATE_INDUSTRY_CONFIG"
                },
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        toastr.success("✅ Industry configuration updated successfully. Redirecting...");
                        window.location = "/company/setup_window/SALE";
                    } else {
                        toastr.warning("⚠️ Failed to update industry configuration. Please retry.");
                    }
                },
                error: () => {
                    toastr.error("❌ Server error! Unable to update industry configuration.");
                }

            });
        });
    });
</script>