<?php
$current_page = system_settings::getSetting(system_settings::SALE_INVOICE);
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

    /* Overlay with centered text */
    .hover-text {
        position: absolute; inset: 0;
        background: rgba(45, 1, 96, 0.75);
        display: flex; align-items: center; justify-content: center;
        color: #fff; font-size: 18px; font-weight: 600;
        text-transform: uppercase; letter-spacing: .5px;
        opacity: 0; transition: opacity .25s ease;
        border-radius: 8px;
        pointer-events: none;
    }
    /* Show on hover */
    .card:hover .hover-text { opacity: 1; }

    /* Persistently visible for the active card */
    .card.active { border-color: #2D0160; box-shadow: 0 0 15px rgba(45,1,96,.3); }
    .card.active .hover-text { opacity: 1; }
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
                                    <h5 class="mb-1">Sales Invoice</h5>
                                    <p class="text-muted mb-0">Manage your point of sale display options</p>
                                </div>
                            </div>
                            <div class="pos-products">
                                <div class="row">
                                    <?php
                                    foreach ($list as $i) {
                                        $isActive = ($current_page == $i["PAGE"]);
                                        ?>
                                        <div class="col-xxl-4 col-md-4">
                                            <div class="card <?= $isActive ? 'active' : '' ?>">
                                                <div class="card-body">
                                                    <div class="img-sec w-100 position-relative mb-3">
                                                        <a href="javascript:void(0);">
                                                            <img src="<?= $i["IMAGE"] !== NULL ? $i["IMAGE"] : '/assets/img/sale.png' ?>" class="img-fluid rounded w-100" alt="img">
                                                        </a>

                                                        <!-- Centered overlay -->
                                                        <div class="hover-text">Active</div>

                                                        <div>
                                                            <?php if ($isActive) { ?>
                                                                <span class="badge badge-success dot-icon"><i class="ti ti-point-filled"></i> Active</span>
                                                            <?php } ?>
                                                        </div>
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
                                                                   id="switch-<?= $i['PAGE'] ?>" data-page="<?= $i['PAGE'] ?>"
                                                                   <?= $isActive ? 'checked' : '' ?>>
                                                        </div>
                                                    </div>
                                                    <h5><a href="javascript:void(0);" class="fs-16 text-truncate"><?= $i["DESCRIPTION"] ?></a></h5>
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
    // Your existing change handler (unchanged except we call .active toggling)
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
        updateActiveUI($switch); // <-- updated function name & behavior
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
            data: {SETTING_KEY: "SALE_INVOICE", SETTING_VALUE: page}
        })
                .done((json) => {
                    const success = parseInt(json?.SUCCESS || 0, 10);
                    if (success <= 0)
                        throw new Error('Update rejected');
                })
                .fail(() => {
                    if ($prev.length) {
                        $prev.prop('checked', true);
                        updateActiveUI($prev);
                    } else {
                        $switch.prop('checked', true);
                        updateActiveUI($switch);
                    }
                })
                .always(() => {
                    $('.page-switch').prop('disabled', false);
                });
    });

    // Update badge + .active class + ensure overlay is present
    function updateActiveUI($switchEl) {
        // badges
        $('.pos-products .dot-icon').remove();
        // active card styling
        $('.pos-products .card').removeClass('active');

        const $card = $switchEl.closest('.card');
        $card.addClass('active');

        // ensure overlay node exists (in case of future template changes)
        if (!$card.find('.hover-text').length) {
            $card.find('.img-sec').append('<div class="hover-text">Active</div>');
        }

        // re-add Active badge
        const $badgeSlot = $card.find('.img-sec > div').first();
        $badgeSlot.append('<span class="badge badge-success dot-icon"><i class="ti ti-point-filled"></i> Active</span>');
    }

    // Click anywhere on the card to activate it (avoid double trigger if clicking the switch)
    $(document).on('click', '.pos-products .card', function (e) {
        if ($(e.target).is('.page-switch, .form-check-input, label'))
            return;
        const $switch = $(this).find('.page-switch');
        if ($switch.length && !$switch.is(':checked')) {
            $switch.prop('checked', true).trigger('change');
        }
    });

    // Next button (unchanged)
    $(document).on("click", "#next_button", () => {
        $.ajax({
            url: '/api/system_setting/update_config',
            type: "POST",
            data: {SETTING_KEY: "INDUSTRY_SETUP", SETTING_VALUE: "UPDATE_SALE_INVOICE"},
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
                    toastr.success("✅ Sale invoice format set successfully. Redirecting...");
                    window.location = "/";
                } else {
                    toastr.warning("⚠️ Failed to set sale invoice format. Please try again.");
                }
            },
            error: () => {
                toastr.error("❌ Server error! Unable to set sale invoice format. Please contact support.");
            }
        });
    });
</script>
