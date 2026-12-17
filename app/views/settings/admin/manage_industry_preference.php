<?php
require view_path . "/global/head.php";
$industry = $data['industry'];
$settings = $data["settings"];

$fix_list = json_decode($industry['FIX_MODULE_PREFARANCE'], true) ?: [];
if(!is_array($fix_list) && !empty($industry['FIX_MODULE_PREFARANCE'])) $fix_list = explode(',', $industry['FIX_MODULE_PREFARANCE']);

$hide_list = json_decode($industry['HIDE_MODULE_PREFARANCE'], true) ?: [];
if(!is_array($hide_list) && !empty($industry['HIDE_MODULE_PREFARANCE'])) $hide_list = explode(',', $industry['HIDE_MODULE_PREFARANCE']);

$add_list = json_decode($industry['ADDITIONAL_MODULE_PREFARANCE'], true) ?: [];
if(!is_array($add_list) && !empty($industry['ADDITIONAL_MODULE_PREFARANCE'])) $add_list = explode(',', $industry['ADDITIONAL_MODULE_PREFARANCE']);

$unassigned = [];
$fix = [];
$hide = [];
$additional = [];

foreach($settings as $s) {
    $uuid = isset($s['UUID']) ? $s['UUID'] : (isset($s['CODE']) ? $s['CODE'] : $s['ID']);
    if (in_array($uuid, $fix_list)) {
        $fix[] = $s;
    } elseif (in_array($uuid, $hide_list)) {
        $hide[] = $s;
    } elseif (in_array($uuid, $add_list)) {
        $additional[] = $s;
    } else {
        $unassigned[] = $s;
    }
}

function render_setting_item($s) {
    $uuid = isset($s['UUID']) ? $s['UUID'] : (isset($s['CODE']) ? $s['CODE'] : $s['ID']);
    $name = isset($s['SETTING_NAME']) ? $s['SETTING_NAME'] : (isset($s['NAME']) ? $s['NAME'] : 'Unknown');
    $category = isset($s['MODULE_NAME']) ? $s['MODULE_NAME'] : (isset($s['CATEGORY']) ? $s['CATEGORY'] : '');
    $image = !empty($s['IMAGE']) ? $s['IMAGE'] : '/assets/img/icons/settings.svg';
    ?>
    <div class="card mb-2 shadow-sm border sortable-item cursor-move" data-uuid="<?= $uuid ?>">
        <div class="card-body p-2 d-flex align-items-center">
            <img src="<?= $image ?>" alt="icon" style="width:32px; height:32px; object-fit:cover;" class="me-2 rounded">
            <div>
                <h6 class="mb-0 fs-13"><?= $name ?></h6>
                <span class="text-muted fs-11"><?= $category ?></span>
            </div>
        </div>
    </div>
    <?php
}
?>

<div class="page-wrapper">
    <div class="content settings-content">
        <div class="page-header settings-pg-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Manage Preferences for <?= $industry['NAME'] ?></h4>
                    <h6>Drag and drop preferences to assign them to different categories</h6>
                </div>
            </div>
            <div class="page-btn">
                <button class="btn btn-primary" id="btnSave"><i class="ti ti-device-floppy me-2"></i>Save Changes</button>
                <a href="javascript:history.back()" class="btn btn-light"><i class="ti ti-arrow-left me-2"></i>Back</a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="card-title text-white mb-0">Unassigned Preferences</h5>
                    </div>
                    <div class="card-body p-2 bg-light">
                        <div id="unassigned-list" class="sortable-list" style="min-height: 400px;">
                            <?php foreach($unassigned as $s) render_setting_item($s); ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-primary">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title text-white mb-0">Fix Preferences</h5>
                    </div>
                    <div class="card-body p-2 bg-light">
                        <div id="fix-list" class="sortable-list" style="min-height: 400px;">
                            <?php foreach($fix as $s) render_setting_item($s); ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-danger">
                    <div class="card-header bg-danger text-white">
                        <h5 class="card-title text-white mb-0">Hide Preferences</h5>
                    </div>
                    <div class="card-body p-2 bg-light">
                        <div id="hide-list" class="sortable-list" style="min-height: 400px;">
                            <?php foreach($hide as $s) render_setting_item($s); ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-info">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title text-white mb-0">Additional Preferences</h5>
                    </div>
                    <div class="card-body p-2 bg-light">
                        <div id="additional-list" class="sortable-list" style="min-height: 400px;">
                            <?php foreach($additional as $s) render_setting_item($s); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script src="/assets/plugins/sortablejs/Sortable.min.js"></script>
<script>
    $(document).ready(function() {
        const lists = ['unassigned-list', 'fix-list', 'hide-list', 'additional-list'];
        
        lists.forEach(id => {
            new Sortable(document.getElementById(id), {
                group: 'shared',
                animation: 150,
                ghostClass: 'bg-primary-light',
                chosenClass: 'border-primary',
                dragClass: 'shadow-lg'
            });
        });

        $('#btnSave').click(function() {
            const fixList = [];
            $('#fix-list .sortable-item').each(function() {
                fixList.push($(this).data('uuid'));
            });

            const hideList = [];
            $('#hide-list .sortable-item').each(function() {
                hideList.push($(this).data('uuid'));
            });

            const addList = [];
            $('#additional-list .sortable-item').each(function() {
                addList.push($(this).data('uuid'));
            });

            const data = {
                ID: <?= $industry['ID'] ?>,
                FIX_MODULE_PREFARANCE: JSON.stringify(fixList),
                HIDE_MODULE_PREFARANCE: JSON.stringify(hideList),
                ADDITIONAL_MODULE_PREFARANCE: JSON.stringify(addList)
            };

            $.ajax({
                url: '/api/industry_company/update',
                type: 'POST',
                data: data,
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': '<?= Session::getAppUserId() ?>',
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                beforeSend: function() {
                    $('#btnSave').prop('disabled', true).html('<i class="ti ti-loader ti-spin me-2"></i>Saving...');
                },
                success: function(resp) {
                    $('#btnSave').prop('disabled', false).html('<i class="ti ti-device-floppy me-2"></i>Save Changes');
                    try {
                        let json = JSON.parse(resp);
                        if (parseInt(json.SUCCESS) > 0) {
                            toastr.success("Preferences assigned successfully!", "Success");
                        } else {
                            toastr.error(json.MASSAGE || "Failed to assign preferences", "Error");
                        }
                    } catch (e) {
                        toastr.error("Error parsing response", "Error");
                    }
                },
                error: function() {
                    $('#btnSave').prop('disabled', false).html('<i class="ti ti-device-floppy me-2"></i>Save Changes');
                    toastr.error("Server error occurred", "Error");
                }
            });
        });
    });
</script>
<style>
    .cursor-move {
        cursor: grab;
    }
    .cursor-move:active {
        cursor: grabbing;
    }
    .bg-primary-light {
        background-color: #e6f0ff !important;
    }
</style>