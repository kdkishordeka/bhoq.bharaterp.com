<?php
require view_path . "/global/head.php";
$categories = isset($data["categories"]) && is_array($data["categories"]) ? $data["categories"] : array();
?>
<link rel="stylesheet" href="/assets/css/rms-module.css">
<style>
    .rms-report-home {
        display: grid;
        gap: 12px;
        grid-template-columns: repeat(5, minmax(0, 1fr));
    }
    .rms-report-home-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        color: #111827;
        display: block;
        min-height: 160px;
        padding: 16px;
        text-decoration: none;
        transition: box-shadow .15s ease, transform .15s ease;
    }
    .rms-report-home-card:hover {
        box-shadow: 0 10px 24px rgba(15, 23, 42, .08);
        color: #111827;
        transform: translateY(-1px);
    }
    .rms-report-home-card i {
        font-size: 26px;
    }
    .rms-report-home-card strong {
        display: block;
        font-size: 15px;
        margin-top: 12px;
    }
    .rms-report-home-card span {
        color: #667085;
        display: block;
        font-size: 12px;
        line-height: 1.35;
        margin-top: 6px;
    }
    .rms-report-home-card em {
        color: #1F123F;
        display: block;
        font-style: normal;
        font-weight: 700;
        margin-top: 12px;
    }
    @media (max-width: 1199px) {
        .rms-report-home {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    @media (max-width: 767px) {
        .rms-report-home {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
</style>
<div class="page-wrapper rms-module-shell">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header rms-module-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Restaurant Report Center</h4>
                    <h6>Select a category to open only the reports needed for that work.</h6>
                </div>
            </div>
        </div>

        <div class="card rms-module-panel mb-3">
            <div class="card-body">
                <div class="row g-2 align-items-center">
                    <div class="col-12">
                        <div class="input-group">
                            <span class="input-group-text"><i class="ti ti-search"></i></span>
                            <input type="text" class="form-control" id="rms_report_home_search" placeholder="Search report category">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="rms-module-card-grid rms-report-home" id="rms_report_home_grid" style="--rms-card-columns: 5;">
            <?php foreach ($categories as $key => $category) { ?>
                <a class="rms-module-card-link rms-report-home-card" href="<?= htmlspecialchars($category["url"], ENT_QUOTES, "UTF-8") ?>" data-report-search="<?= htmlspecialchars(strtolower($key . " " . $category["title"] . " " . $category["summary"]), ENT_QUOTES, "UTF-8") ?>">
                    <i class="<?= htmlspecialchars($category["icon"], ENT_QUOTES, "UTF-8") ?>"></i>
                    <strong><?= htmlspecialchars($category["title"], ENT_QUOTES, "UTF-8") ?></strong>
                    <span><?= htmlspecialchars($category["summary"], ENT_QUOTES, "UTF-8") ?></span>
                    <em>Open reports</em>
                </a>
            <?php } ?>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>
    $(document).ready(() => {
        $("#rms_report_home_search").on("keyup change", function () {
            const search = ($(this).val() || "").toLowerCase().trim();
            $(".rms-report-home-card").each(function () {
                const text = ($(this).attr("data-report-search") || "").toLowerCase();
                $(this).toggleClass("d-none", search !== "" && text.indexOf(search) < 0);
            });
        });
    });
</script>
