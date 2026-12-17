<?php
require view_path . "/global/head.php";
$industry = $data['industry'];
$modules = $data['modules'];

$fix_list = json_decode($industry['FIX_MODULE_LIST'], true) ?: [];
if (!is_array($fix_list) && !empty($industry['FIX_MODULE_LIST']))
    $fix_list = explode(',', $industry['FIX_MODULE_LIST']);

$hide_list = json_decode($industry['HIDE_MODULE_LIST'], true) ?: [];
if (!is_array($hide_list) && !empty($industry['HIDE_MODULE_LIST']))
    $hide_list = explode(',', $industry['HIDE_MODULE_LIST']);

$add_list = json_decode($industry['ADDITIONAL_MODULE_LIST'], true) ?: [];
if (!is_array($add_list) && !empty($industry['ADDITIONAL_MODULE_LIST']))
    $add_list = explode(',', $industry['ADDITIONAL_MODULE_LIST']);

$unassigned = [];
$fix = [];
$hide = [];
$additional = [];

foreach ($modules as $m) {
    if (in_array($m['UUID'], $fix_list)) {
        $fix[] = $m;
    } elseif (in_array($m['UUID'], $hide_list)) {
        $hide[] = $m;
    } elseif (in_array($m['UUID'], $add_list)) {
        $additional[] = $m;
    } else {
        $unassigned[] = $m;
    }
}
?>

<div class="page-wrapper">
    <div class="content settings-content">
        <div class="page-header settings-pg-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Manage Modules for <?= $industry['NAME'] ?></h4>
                    <h6>Drag and drop modules to assign them to different categories</h6>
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
                        <h5 class="card-title text-white mb-0">Unassigned Modules</h5>
                    </div>
                    <div class="card-body p-2 bg-light">
                        <div id="unassigned-list" class="sortable-list" style="min-height: 400px;">
                            <?php foreach ($unassigned as $m): ?>
                                <div class="card mb-2 shadow-sm border sortable-item cursor-move" data-uuid="<?= $m['UUID'] ?>">
                                    <div class="card-body p-2 d-flex align-items-center">
                                        <img src="<?= $m['IMAGE'] ?: '/assets/img/icons/app-icon-01.svg' ?>" alt="icon" style="width:32px; height:32px; object-fit:cover;" class="me-2 rounded">
                                        <div>
                                            <h6 class="mb-0 fs-13"><?= $m['NAME'] ?></h6>
                                            <span class="text-muted fs-11"><?= $m['CATEGORY'] ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-primary">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title text-white mb-0">Fix Modules</h5>
                    </div>
                    <div class="card-body p-2 bg-light">
                        <div id="fix-list" class="sortable-list" style="min-height: 400px;">
                            <?php foreach ($fix as $m): ?>
                                <div class="card mb-2 shadow-sm border sortable-item cursor-move" data-uuid="<?= $m['UUID'] ?>">
                                    <div class="card-body p-2 d-flex align-items-center">
                                        <img src="<?= $m['IMAGE'] ?: '/assets/img/icons/app-icon-01.svg' ?>" alt="icon" style="width:32px; height:32px; object-fit:cover;" class="me-2 rounded">
                                        <div>
                                            <h6 class="mb-0 fs-13"><?= $m['NAME'] ?></h6>
                                            <span class="text-muted fs-11"><?= $m['CATEGORY'] ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-danger">
                    <div class="card-header bg-danger text-white">
                        <h5 class="card-title text-white mb-0">Hide Modules</h5>
                    </div>
                    <div class="card-body p-2 bg-light">
                        <div id="hide-list" class="sortable-list" style="min-height: 400px;">
                            <?php foreach ($hide as $m): ?>
                                <div class="card mb-2 shadow-sm border sortable-item cursor-move" data-uuid="<?= $m['UUID'] ?>">
                                    <div class="card-body p-2 d-flex align-items-center">
                                        <img src="<?= $m['IMAGE'] ?: '/assets/img/icons/app-icon-01.svg' ?>" alt="icon" style="width:32px; height:32px; object-fit:cover;" class="me-2 rounded">
                                        <div>
                                            <h6 class="mb-0 fs-13"><?= $m['NAME'] ?></h6>
                                            <span class="text-muted fs-11"><?= $m['CATEGORY'] ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-info">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title text-white mb-0">Additional Modules</h5>
                    </div>
                    <div class="card-body p-2 bg-light">
                        <div id="additional-list" class="sortable-list" style="min-height: 400px;">
                            <?php foreach ($additional as $m): ?>
                                <div class="card mb-2 shadow-sm border sortable-item cursor-move" data-uuid="<?= $m['UUID'] ?>">
                                    <div class="card-body p-2 d-flex align-items-center">
                                        <img src="<?= $m['IMAGE'] ?: '/assets/img/icons/app-icon-01.svg' ?>" alt="icon" style="width:32px; height:32px; object-fit:cover;" class="me-2 rounded">
                                        <div>
                                            <h6 class="mb-0 fs-13"><?= $m['NAME'] ?></h6>
                                            <span class="text-muted fs-11"><?= $m['CATEGORY'] ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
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
    $(document).ready(function () {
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

        $('#btnSave').click(function () {
            const fixList = [];
            $('#fix-list .sortable-item').each(function () {
                fixList.push($(this).data('uuid'));
            });

            const hideList = [];
            $('#hide-list .sortable-item').each(function () {
                hideList.push($(this).data('uuid'));
            });

            const addList = [];
            $('#additional-list .sortable-item').each(function () {
                addList.push($(this).data('uuid'));
            });

            const data = {
                ID: <?= $industry['ID'] ?>,
                FIX_MODULE_LIST: JSON.stringify(fixList),
                HIDE_MODULE_LIST: JSON.stringify(hideList),
                ADDITIONAL_MODULE_LIST: JSON.stringify(addList)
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
                beforeSend: function () {
                    $('#btnSave').prop('disabled', true).html('<i class="ti ti-loader ti-spin me-2"></i>Saving...');
                },
                success: function (resp) {
                    $('#btnSave').prop('disabled', false).html('<i class="ti ti-device-floppy me-2"></i>Save Changes');
                    try {
                        let json = JSON.parse(resp);
                        if (parseInt(json.SUCCESS) > 0) {
                            toastr.success("Modules assigned successfully!", "Success");
                        } else {
                            toastr.error(json.MASSAGE || "Failed to assign modules", "Error");
                        }
                    } catch (e) {
                        toastr.error("Error parsing response", "Error");
                    }
                },
                error: function () {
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
