<?php
$current_page = system_settings::getSetting(system_settings::SALE_WINDOW);
$list = $data["rows"];
require view_path . "/global/registration_header.php";
?>
<style>
    .card {
        border: 2px solid transparent;
        transition: all 0.3s ease;
        position: relative;
        cursor: pointer;
        overflow: hidden;
        border-radius: 8px;
    }

    .card:hover {
        border-color: #2D0160;
        box-shadow: 0 0 12px rgba(45, 1, 96, 0.3);
    }

    /* Hover overlay (centered text) */
    .hover-text {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(45, 1, 96, 0.75);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 18px;
        font-weight: 600;
        opacity: 0;
        transition: all 0.3s ease;
        text-transform: uppercase;
        border-radius: 8px;
        letter-spacing: 0.5px;
    }

    /* Show on hover */
    .card:hover .hover-text {
        opacity: 1;
    }

    /* Always visible for active card */
    .card.active {
        border-color: #2D0160;
        box-shadow: 0 0 15px rgba(45, 1, 96, 0.3);
    }

    .card.active .hover-text {
        opacity: 1;
    }
</style>
<div class="page-wrapper pos-pg-wrapper ms-0">
    <div class="content pos-design p-0">
        <div class="row pos-wrapper">
            <div class="col-12 d-flex">
                <div class="pos-categories tabs_wrapper p-0 flex-fill">
                    <div class="content-wrap">
                        <div class="tab-content-wrap">
                            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3">
                                <div class="mb-3">
                                    <h5 class="mb-1">Sales Windows</h5>
                                    <p class="text-muted mb-0">Manage your point of sale display options</p>
                                </div>
                            </div>
                            <div class="pos-products">
                                <div class="row">
                                    <?php
                                    foreach ($list as $i) {
                                        $isActive = ($current_page == $i["PAGE"]);
                                        ?>
                                        <div class="col-xxl-6 col-md-6">
                                            <div class="card <?= $isActive ? 'active' : '' ?>">
                                                <div class="card-body">
                                                    <div class="img-sec w-100 position-relative mb-3">
                                                        <a href="javascript:void(0);">
                                                            <img src="<?= $i["IMAGE"] !== NULL ? $i["IMAGE"] : '/assets/img/sale.png' ?>" class="img-fluid rounded w-100" alt="img">
                                                        </a>

                                                        <!-- Hover overlay text -->
                                                        <div class="hover-text">Active</div>

                                                        <?php if ($isActive) { ?>
                                                            <span class="badge badge-success dot-icon"><i class="ti ti-point-filled"></i> Active</span>
                                                        <?php } ?>
                                                    </div>

                                                    <div class="d-flex align-items-center justify-content-between mb-3">
                                                        <div class="d-flex align-items-center">
                                                            <span class="me-2 d-flex align-items-center">
                                                                <i class="ti ti-calendar me-1"></i><?= $i["NAME"] ?>
                                                            </span>
                                                            <a href="javascript:void(0);" class="border-start link-default fs-14 fw-normal ps-2 me-2 text-truncate d-inline-flex align-items-center">
                                                                <img src="/assets/img/users/user-05.jpg" class="avatar avatar-xs rounded-circle me-2 flex-shrink-0" alt="Img">
                                                                <?= $i["CODE"] ?>
                                                            </a>
                                                        </div>
                                                        <div class="form-check form-check-lg form-switch">
                                                            <input class="form-check-input page-switch" type="checkbox" role="switch" 
                                                                   id="switch-<?= $i['PAGE'] ?>" 
                                                                   data-page="<?= $i['PAGE'] ?>" 
                                                                   <?= $isActive ? 'checked' : '' ?>>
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
    // 🔹 Handle the switch toggle logic
    $(document).on('change', '.page-switch', function () {
        const $switch = $(this);
        const page = $switch.data('page');
        const turningOn = $switch.is(':checked');

        if (!turningOn) {
            $switch.prop('checked', true);
            return;
        }

        const $prev = $('.page-switch:checked').not($switch).first();

        $('.page-switch').not($switch).prop('checked', false);
        updateActiveBadge($switch);

        $('.page-switch').prop('disabled', true);

        $.ajax({
            url: "/api/system_setting/update_config",
            type: "POST",
            dataType: "json",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            data: {
                SETTING_KEY: "SALE_WINDOW",
                SETTING_VALUE: page
            }
        })
                .done((json) => {
                    const success = parseInt(json?.SUCCESS || 0, 10);
                    if (success <= 0)
                        throw new Error('Update rejected');
                })
                .fail(() => {
                    if ($prev.length) {
                        $prev.prop('checked', true);
                        updateActiveBadge($prev);
                    } else {
                        $switch.prop('checked', true);
                        updateActiveBadge($switch);
                    }
                })
                .always(() => {
                    $('.page-switch').prop('disabled', false);
                });
    });

    // 🔹 Update badge display
    function updateActiveBadge($switchEl) {
        $('.pos-products .dot-icon').remove();
        $('.card').removeClass('active');

        const $card = $switchEl.closest('.card');
        $card.addClass('active');

        const $badgeSlot = $card.find('.img-sec > div').first();
        $badgeSlot.append('<span class="badge badge-success dot-icon"><i class="ti ti-point-filled"></i> Active</span>');
    }

    // 🔹 Add click event for entire card
    $(document).on('click', '.card', function (e) {
        // Avoid double triggering when clicking directly on the switch
        if ($(e.target).is('.page-switch, .form-check-input, label'))
            return;

        const $switch = $(this).find('.page-switch');
        if ($switch.length) {
            // Toggle switch ON if it’s not already checked
            if (!$switch.is(':checked')) {
                $switch.prop('checked', true).trigger('change');
            }
        }
    });

    // 🔹 Handle next button click
    $(document).on("click", "#next_button", () => {
        $.ajax({
            url: '/api/system_setting/update_config',
            type: "POST",
            data: {
                SETTING_KEY: "INDUSTRY_SETUP",
                SETTING_VALUE: "UPDATE_SALE_WINDOW"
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
                    toastr.success("✅ Sale entry window set successfully. Redirecting...");
                    window.location = "/company/setup_invoice/SALE";
                } else {
                    toastr.warning("⚠️ Failed to set sale entry window. Please try again.");
                }
            },
            error: () => {
                toastr.error("❌ Server error! Unable to set sale entry window. Please contact support.");
            }
        });
    });
</script>
