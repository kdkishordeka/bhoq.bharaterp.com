<?php
$current_page = system_settings::getSetting(system_settings::SALE_INVOICE);
$list = $data["row"];
require view_path . "/global/head.php";


$name = "Sale";
$name_key = system_settings::SALE_INVOICE;
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4><?=$name?> Invoice Setup</h4>
                    <h6>Manage your point of <?=$name?> display options</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" id="sync_invoice_config_btn" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
        </div>
        <!-- /product list -->
        <div class="card" style="margin-bottom: 10px;">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                    <div class="position-relative input-icon me-3">
                        <span class="input-icon-addon">
                            <i class="ti ti-search"></i>
                        </span>
                        <input type="text" class="form-control" placeholder="Search" id="search-input">
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <?php foreach ($list as $i) { ?>
                <div class="col-xxl-4 col-md-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="img-sec w-100 position-relative mb-3">
                                <a href="javascript:void(0);"><img src="<?= $i["IMAGE"] !== NULL ? $i["IMAGE"] : '/assets/img/sale.png' ?>" class="img-fluid rounded w-100" alt="img"></a>
                                <div>
                                    
                                    <?php
                                    
                                    if($current_page == $i["PAGE"]){
                                     ?>
                                    <span class="badge badge-success dot-icon"><i class="ti ti-point-filled"></i> Active</span>
                                         <?php   
                                    }?>
                                    
                                    
                                </div>
                            </div>   
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="d-flex align-items-center">
                                    <span class="me-2 d-flex align-items-center"><i class="ti ti-calendar me-1"></i><?= $i["NAME"] ?></span>
                                    <a href="javascript:void(0);" class="border-start link-default fs-14 fw-normal ps-2 me-2 text-truncate d-inline-flex align-items-center"><img src="/assets/img/users/user-05.jpg" class="avatar avatar-xs rounded-circle me-2 flex-shrink-0" alt="Img"><?= $i["CODE"] ?></a>
                                </div>
                                <div class="d-flex align-items-center">
                                    <div class="form-check form-check-lg form-switch">
                                        <input class="form-check-input page-switch" type="checkbox" role="switch" id="switch-<?= $i['PAGE'] ?>" data-page="<?= $i['PAGE'] ?>" <?= $current_page == $i["PAGE"] ? 'checked' : '' ?>>
                                    </div>
                                </div>
                            </div>
                            <h5>
                                <a href="javascript:void(0);" class="fs-16 text-truncate"><?= $i["DESCRIPTION"] ?></a>
                            </h5>                        
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
        <!-- /product list -->
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>
    $(document).ready(() => {
        sync_window_config_data();
        setupSearch();
        $('.page-switch').on('change', function () {
        handlePageSwitch($(this));
        });
    });
    
   function setupSearch() {
        $('#search-input').on('keyup', function() {
            const searchTerm = $(this).val().toLowerCase().trim();

            $('.col-xxl-4.col-md-4').each(function() {
                const $card = $(this);
                const name = $card.find('.ti-calendar').parent().text().toLowerCase();
                const code = $card.find('.link-default').text().toLowerCase();
                const description = $card.find('.fs-16').text().toLowerCase();

                const matches = name.includes(searchTerm) || 
                               code.includes(searchTerm) || 
                               description.includes(searchTerm);

                if (matches) {
                    $card.show();
                } else {
                    $card.hide();
                }
            });

            // Show "no results" message if needed
            const visibleCards = $('.col-xxl-4.col-md-4:visible').length;
            if (visibleCards === 0 && searchTerm !== '') {
                if ($('#no-results').length === 0) {
                    $('.row').append('<div id="no-results" class="col-12 text-center py-5"><p class="text-muted">No <?=$name?> windows found matching your search.</p></div>');
                }
            } else {
                $('#no-results').remove();
            }
        });
    }
    
    
    
    function handlePageSwitch($switch) {
    const page = $switch.data('page');
    const status = $switch.is(':checked') ? 1 : 0;

    $.ajax({
        url: '/api/system_setting/update_config',
        method: 'POST',
        headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
        data: {
            SETTING_KEY: "<?=$name_key?>",
            SETTING_VALUE: page
        },
        
        success: function (response) {
            console.log('✅ Page status updated:', response);
            location.reload();
        },
        error: function (xhr, status, error) {
            console.error('❌ Error updating page status:', error);
        }
    });
}

    const sync_window_config_data = () => {
        $(document).on("click", "#sync_invoice_config_btn", (e) => {
            e.preventDefault();
            toastr.info("Syncing window config to the server, please wait...", "Processing", {
                closeButton: true,
                tapToDismiss: false,
                timeOut: 0,
                extendedTimeOut: 0
            });
            $.ajax({
                url: '/api/global_database/sync_invoice_config_data',
                type: 'GET',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    toastr.clear();
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        toastr.success("Window config successfully synced to the server!", "Success", {
                            closeButton: true,
                            tapToDismiss: true
                        });
                        location.reload();
                    } else {
                        toastr.error("Failed to sync window config to the server. Please try again.", "Error", {
                            closeButton: true,
                            tapToDismiss: true
                        });
                    }
                },
                error: () => {
                    toastr.clear();
                    toastr.error("An error occurred while syncing the window config. Please try again later.", "Error", {
                        closeButton: true,
                        tapToDismiss: true
                    });
                }
            });
        });
    };
</script>

