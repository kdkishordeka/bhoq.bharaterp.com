<?php
require view_path . "/global/head.php";

$master = $data["industry"];
$module_list = $data["module_list"];
$setting_list = $data["setting_list"];

$selected_modules = isset($master["MODULE_LIST"]) ? explode(",", $master["MODULE_LIST"]) : [];
$selected_settings = isset($master["SETTING_LIST"]) ? explode(",", $master["SETTING_LIST"]) : [];


?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="    padding-left: 24px; padding-right: 24px; padding-top: 24px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Retails</h4>
                    <h6>Retails Business Setup as you want.</h6>
                </div>
            </div>
            <div class="d-flex align-items-center">
                <ul class="table-top-head">
                    <li>
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i data-feather="rotate-ccw" class="feather-rotate-ccw"></i></a>
                    </li>
                    <li>
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i data-feather="chevron-up" class="feather-chevron-up"></i></a>
                    </li>
                </ul>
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

                                        
                                        
                                        <?php foreach ($module_list as $row) { 
    $isChecked = $row["STATUS"]==1 ? "checked" : "";
?>
<tr>
    <td>
        <div class="productimgname">
            <a href="javascript:void(0);" class="product-img stock-img">
                <img src="<?=$row["IMAGE"]?>" alt="product">
            </a>
            <p><strong><?=$row["NAME"]?></strong><br><?=implode(' ', array_slice(explode(' ', $row["DESCRIPTION"]), 0, 12))?></p>
        </div>												
    </td>
    <td class="action-table-data justify-content-center">
        <div class="edit-delete-action">                                                       
            <div class="status-toggle d-flex justify-content-evenly align-items-center">
                <input type="checkbox" id="module_<?=$row["ID"]?>" class="module-check" <?=$isChecked?> data-uuid="<?=$row["ID"]?>">
                <label for="module_<?=$row["ID"]?>" class="checktoggle"></label>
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
                                        <?php foreach ($setting_list as $row) { 
    $isChecked = $row["STATUS"]==1 ? "checked" : "";
?>
<tr>
    <td>
        <div class="productimgname">
            <p><strong><?=$row["SETTING_NAME"]?></strong><br><?=$row["SETTING_DESCRIPTION"]?></p>
        </div>												
    </td>
    <td class="action-table-data justify-content-center">
        <div class="edit-delete-action">                                                       
            <div class="status-toggle d-flex justify-content-evenly align-items-center">
                <input type="checkbox" id="setting_<?=$row["ID"]?>" class="setting-check" <?=$isChecked?> data-uuid="<?=$row["ID"]?>">
                <label for="setting_<?=$row["ID"]?>" class="checktoggle"></label>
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

            <div class="search-barcode-button">                            
                <a href="javascript:void(0);" class="btn btn-submit me-2" data-bs-toggle="modal" data-bs-target="#prints-barcode">
                    <span><i class="fas fa-eye me-2"></i></span>                                
                    Continue
                </a>
                <a href="javascript:void(0);" class="btn btn-primary" data-bs-toggle="offcanvas" data-bs-target="#config_offcanvas">
                    <span><i class="fas fa-cog me-2"></i></span>
                    Config
                </a>
            </div>

            <!-- Config Offcanvas -->
                
<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="config_offcanvas" style="width: 50%;">
                
                <div class="offcanvas-header">
                    <h5 class="offcanvas-title" id="config_offcanvasLabel">Configuration</h5>
                    <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                </div>
                <div class="offcanvas-body">
                    <form id="config_form">
                        <div class="mb-3">
                            <input name="ID" value="<?=$master["ID"]?>" type="hidden">
                            <label for="MODULE_LIST" class="form-label">Module List</label>
                            <select id="MODULE_LIST" name="MODULE_LIST[]" class="form-select" multiple>
                                <!-- Options will be loaded by JS -->
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="SETTING_LIST" class="form-label">Setting List</label>
                            <select id="SETTING_LIST" name="SETTING_LIST[]" class="form-select" multiple>
                                <!-- Options will be loaded by JS -->
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success w-100" id="config_save">Save Config</button>
                    </form>
                </div>
            </div>

        </div>                								
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
$(document).ready(function() {
    
    var selectedModules = <?php echo json_encode($selected_modules); ?>;
    var selectedSettings = <?php echo json_encode($selected_settings); ?>;

    $('#config_offcanvas').on('show.bs.offcanvas', function () {
        // Load module list from API with headers
        $.ajax({
            url: '/api/modules',
            type: 'GET',
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(response) {
                let data = (typeof response === "string") ? JSON.parse(response) : response;
                let options = '';
                if (data && data.RS) {
                    data.RS.forEach(function(module) {
                        options += `<option value="${module.UUID}">
                            ${module.NAME} - ${module.DESCRIPTION}
                        </option>`;
                    });
                }
                $('#MODULE_LIST').html(options);
                $('#MODULE_LIST').select2({
                    width: '100%',
                    placeholder: 'Select modules'
                });
                // Set selected modules
                $('#MODULE_LIST').val(selectedModules).trigger('change');
            }
        });

        // Load setting list from API with headers
        $.ajax({
            url: '/api/company_settings/company',
            type: 'GET',
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(response) {
                let data = (typeof response === "string") ? JSON.parse(response) : response;
                let options = '';
                if (data && data.RS) {
                    data.RS.forEach(function(setting) {
                        options += `<option value="${setting.UUID}">
                            ${setting.SETTING_NAME} - ${setting.SETTING_DESCRIPTION}
                        </option>`;
                    });
                }
                $('#SETTING_LIST').html(options);
                $('#SETTING_LIST').select2({
                    width: '100%',
                    placeholder: 'Select settings'
                });
                // Set selected settings
                $('#SETTING_LIST').val(selectedSettings).trigger('change');
            }
        });
    });

    $('#config_offcanvas').on('hide.bs.offcanvas', function () {
        $('#MODULE_LIST').select2('destroy');
        $('#SETTING_LIST').select2('destroy');
    });

    $('#config_save').on('click', function(e) {
        e.preventDefault();
        $.ajax({
            url: '/api/industry_company/update', // Change to your actual save API endpoint
            type: 'POST',
            data: $("#config_form").serialize(),
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(response) {
                alert('Configuration saved successfully!');
                $('#config_offcanvas').offcanvas('hide');
            },
            error: function() {
                alert('Failed to save configuration.');
            }
        });
    });

    $(document).on("change", ".module-check", function () {
        let uuid = $(this).data('uuid');
        let checked = $(this).is(':checked') ? 1 : 0;
        $.ajax({
            url: "/api/modules/update_status",
            type: "POST",
            data: { ID: uuid, STATUS: checked },
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(response) {
                // Optionally show feedback
            },
            error: function() {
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
            data: { ID: uuid, STATUS: checked },
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(response) {
                // Optionally show feedback
            },
            error: function() {
                alert('Failed to update setting status.');
                $(this).prop('checked', !checked);
            }
        });
    });
    
});
</script>
