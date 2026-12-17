<?php
$rows = $data["rows"];
require view_path . "/global/registration_header.php";
?>
<style>
    .industry-card {
        cursor: pointer;
        transition: transform .12s ease, box-shadow .12s ease, border-color .12s ease;
        border: 1px solid var(--bs-border-color);
        outline: none;
    }
    .industry-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 .5rem 1rem rgba(0,0,0,.08);
    }
    .industry-card:focus-visible {
        box-shadow: 0 0 0 .2rem rgba(var(--bs-primary-rgb), .2);
        border-color: rgba(var(--bs-primary-rgb), .6);
    }

    .industry-card .check { /* hidden until selected */
        opacity: 0;
        transition: opacity .12s ease;
    }

    .industry-card.is-selected {
        border-color: var(--bs-primary);
        box-shadow: 0 .75rem 1.25rem rgba(var(--bs-primary-rgb), .15);
    }
    .industry-card.is-selected .check {
        opacity: 1;
    }

    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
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
                                    <h5 class="mb-1">Setup Industry</h5>
                                    <p class="text-muted mb-0">Create a new company by selecting your industry</p>
                                </div>
                            </div>
                            <div class="pos-products">
                                <div class="row" data-role="industry-grid" role="radiogroup" aria-label="Choose your industry">
                                    <div class="col-12 col-sm-10 col-md-8 col-lg-6 m-auto">
                                        <div class="row g-3">
                                            <?php foreach ($rows as $row) { ?>
                                                <div class="col-xxl-4 col-xl-6 col-lg-12 col-sm-6">
                                                    <button
                                                        type="button"
                                                        class="card bank-box industry-card position-relative text-start w-100"
                                                        data-industry="<?= htmlspecialchars($row['PAGE']) ?>"
                                                        data-name="<?= htmlspecialchars($row['NAME']) ?>"
                                                        aria-checked="false"
                                                        role="radio"
                                                        >
                                                        <div class="card-body">
                                                            <div class="d-flex align-items-start justify-content-between mb-2">
                                                                <h5 class="mb-0 me-2 text-truncate" title="<?= htmlspecialchars($row['NAME']) ?>">
                                                                    <?= $row["NAME"] ?>
                                                                </h5>
                                                                <span class="check badge rounded-pill bg-primary-subtle text-primary fw-semibold d-inline-flex align-items-center gap-1 px-2 py-1">
                                                                    <i class="ti ti-check"></i> Selected
                                                                </span>
                                                            </div>
                                                            <p class="text-muted mb-0 line-clamp-2" title="<?= htmlspecialchars($row['DESCRIPTION']) ?>">
                                                                <?= $row["DESCRIPTION"] ?>
                                                            </p>
                                                        </div>
                                                    </button>
                                                </div>
                                            <?php } ?>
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
                <a href="javascript:void(0);" class="btn btn-primary btn-lg rounded-pill d-flex align-items-center" id="save_industry" title="Save">
                    <i class="ti ti-device-floppy me-2 fs-4"></i> Save
                </a>
            </div>
        </div>
    </div>
</div>
<?php require view_path . "/global/registration_footer.php"; ?>
<script>
    $(document).ready(() => {
        $(document).on("click", "#save_industry", () => {
            // find selected industry
            const selected = $(".industry-card.active");

            if (selected.length === 0) {
                toastr.error("⚠️ Please select an industry before saving.");
                return;
            }

            // collect data attributes
            const industry = selected.data("industry");

            $.ajax({
                url: "/api/company/update_industry",
                type: "POST",
                data: {INDUSTRY_TYPE: industry},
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
                        toastr.success("✅ Industry updated successfully. Redirecting..."); 
                        window.location = "/company/processing/" + json.CONTENTS;
                    }else{
                        toastr.warning("⚠️ Failed to update industry. Please try again.");  
                    }
                }
            });
        });
    });
</script>