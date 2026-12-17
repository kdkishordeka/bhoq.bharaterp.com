<?php
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    if ($report_config[$point] == 1 || $report_config == NULL) {
        echo ' checked ' . ' value="1" ';
    } else {
        echo ' value="0" ';
    }
}

require view_path . "/global/head_mobile.php";
?>

<style>
    /* Base Mobile-First Styles */
    * { box-sizing: border-box; }
    body { -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; }

    .page-wrapper { min-height: 100vh; background: #f5f7fa; }

    /* Mobile Filter/Search Card */
    .card.no-search {
        margin: 0 !important;
        border-radius: 0 !important;
        border: none;
        box-shadow: none;
    }

    .card-header {
        background: #fff;
        border-bottom: 1px solid #e9ecef;
        padding: 10px !important;
    }

    .card-header .form-control {
        height: 44px;
        border-radius: 8px;
        border: 1px solid #dee2e6;
        font-size: 14px;
        padding: 0 12px;
    }

    .input-icon-start { position: relative; }
    .input-icon-left {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #6c757d;
        pointer-events: none;
    }
    .input-icon-start input { padding-left: 40px; }

    /* Mobile List Item Style */
    .mobile-list-view { display: block; padding: 10px; }
    .mobile-list-item {
        background: #fff;
        padding: 12px;
        margin-bottom: 12px;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        border-top: 3px solid #00d084; /* Different color for Margin List */
    }

    .list-item-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
        padding-bottom: 8px;
        border-bottom: 1px solid #f1f1f1;
    }

    .item-code { font-size: 13px; font-weight: 700; color: #1a1a1a; }
    .item-unit { font-size: 11px; color: #6c757d; background: #f8f9fa; padding: 4px 8px; border-radius: 6px; }

    .item-name { font-size: 15px; font-weight: 700; color: #333; margin-bottom: 10px; }

    .list-item-details { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .detail-row { display: flex; flex-direction: column; background: #f8f9fa; padding: 8px; border-radius: 6px; }
    .detail-label { font-size: 10px; color: #6c757d; font-weight: 600; text-transform: uppercase; margin-bottom: 2px; }
    .detail-value { font-size: 13px; font-weight: 700; color: #1a1a1a; }

    .margin-highlight {
        background: #e6fffa;
        border: 1px solid #b2f5ea;
    }
    .margin-value { color: #2c7a7b; }

    .list-item-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 12px;
        padding-top: 10px;
        border-top: 1px solid #f1f1f1;
    }

    .batch-info { font-size: 12px; color: #6c757d; font-weight: 600; }

    /* Offcanvas Management UI Fix */
    @media (max-width: 767.98px) {
        .layout-drop-item {
            width: 310px !important;
            right: -10px !important;
            max-height: 70vh !important;
            padding: 15px !important;
        }
    }
</style>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="card no-search">
            <div class="card-header">
                <div class="row align-items-center">
                    <div class="col-12 mb-2 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0">Margin List</h5>
                        <div class="d-flex gap-2">
                            <div class="layout-hide-box">
                                <a href="javascript:void(0);" class="btn btn-white btn-sm shadow-sm"><i data-feather="layout" style="width:16px"></i></a>
                                <form id="table_columns">
                                    <div class="layout-drop-item card">
                                        <div class="drop-item-head"><h5>Manage Columns</h5></div>
                                        <ul>
                                            <?php
                                            $columns = ["Image", "Name", "Code", "Category", "Sub category", "Unit", "Price", "Closing", "Actions"];
                                            foreach ($columns as $index => $label) {
                                                ?>
                                                <li>
                                                    <div class="status-toggle d-flex justify-content-between align-items-center">
                                                        <span><?= $label ?></span>
                                                        <input type="checkbox" id="option<?= $index ?>" name="<?= $index ?>" data-column="<?= $index ?>" class="check" <?= checked($index, $report_config) ?>>
                                                        <label for="option<?= $index ?>" class="checktoggle"></label>
                                                    </div>
                                                </li>
                                            <?php } ?>
                                            <li><button type="submit" class="btn btn-submit w-100" id="btn_column_datasets" style="background: #28a745; color: #fff;">Submit</button></li>
                                        </ul>
                                    </div>
                                </form>
                            </div>
                            <a href="javascript:void(0);" onclick="location.reload();" class="btn btn-white btn-sm shadow-sm"><i class="ti ti-refresh"></i></a>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="input-icon-start">
                            <span class="input-icon-left"><i class="ti ti-search"></i></span>
                            <input type="text" id="mobileSearch" class="form-control" placeholder="Search product name or code...">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="product-card-container" class="mobile-list-view">
            <div class="text-center p-5 text-muted">
                <div class="spinner-border spinner-border-sm mb-2"></div>
                <div>Loading margins...</div>
            </div>
        </div>

        <div id="pagination-container" class="p-3 text-center"></div>

    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let currentPage = 1;
    $(document).ready(async () => {
        load_product_cards();
        save_dataset_column();
        changetabledata();

        $('#mobileSearch').on('keyup', debounce(() => {
            currentPage = 1;
            load_product_cards();
        }, 500));
    });

    async function load_product_cards() {
        let container = $('#product-card-container');
        let search = $('#mobileSearch').val();

        $.ajax({
            url: "/api/inventory",
            type: "POST",
            dataType: "json",
            contentType: "application/json",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'MOBILE',
                'request-on': Date.now()
            },
            data: JSON.stringify({
                start: (currentPage - 1) * 25,
                length: 25,
                search: {
                    value: search
                }
            }),
            success: (resp) => {
                container.empty();
                if (!resp.data || resp.data.length === 0) {
                    container.append('<div class="text-center p-5 text-muted">No products found</div>');
                    return;
                }

                resp.data.forEach(item => {
                    container.append(createItemCard(item));
                });

                renderPagination(resp.recordsTotal);
                feather.replace();
            }
        });
    }

    function createItemCard(item) {
        const mrp = parseFloat(item.MRP_SU || 0).toFixed(2);
        const cost = parseFloat(item.COST_WITH_TAX || 0).toFixed(2);
        const price = parseFloat(item.PRICE_WITH_TAX || 0).toFixed(2);
        const marginP = parseFloat(item.MIN_MARGIN_P || 0).toFixed(2);
        const marginA = parseFloat(item.MIN_MARGIN_A || 0).toFixed(2);
        return `
        <div class="mobile-list-item">
            <div class="list-item-header">
                <div>
                    <span class="item-code">${item.ITEM_CODE}</span>
                </div>
                <div>
                    <span class="item-unit">${item.UNIT}</span>
                </div>
            </div>
            <div class="item-name">${item.ITEM_NAME}</div>
            <div class="list-item-details">
                <div class="detail-row">
                    <span class="detail-label">MRP</span>
                    <span class="detail-value">₹${mrp}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Cost (W/T)</span>
                    <span class="detail-value text-danger">₹${cost}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Price (W/T)</span>
                    <span class="detail-value text-success">₹${price}</span>
                </div>
                <div class="detail-row margin-highlight">
                    <span class="detail-label">Margin %</span>
                    <span class="detail-value margin-value">${marginP}%</span>
                </div>
                <div class="detail-row margin-highlight">
                    <span class="detail-label">Margin Amt</span>
                    <span class="detail-value margin-value">₹${marginA}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Category</span>
                    <span class="detail-value">${item.CATEGORY_NAME || '-'}</span>
                </div>
            </div>
            <div class="list-item-footer">
                <div class="batch-info">Batch: ${item.BATCH_NO || '-'}</div>
                <div class="batch-info">Exp: ${safeMillisToMMYYYY(parseInt(item.EXP_DATE) * 1000) || '-'}</div>
            </div>
        </div>
    `;
    }

    function renderPagination(total) {
        let wrap = $('#pagination-container');
        wrap.empty();
        let pages = Math.ceil(total / 25);
        if (pages <= 1)
            return;

        let html = `<div class="btn-group">`;
        if (currentPage > 1)
            html += `<button class="btn btn-outline-primary btn-sm" onclick="changePage(${currentPage - 1})">Prev</button>`;
        html += `<span class="btn btn-white btn-sm disabled">Page ${currentPage} of ${pages}</span>`;
        if (currentPage < pages)
            html += `<button class="btn btn-outline-primary btn-sm" onclick="changePage(${currentPage + 1})">Next</button>`;
        html += `</div>`;
        wrap.append(html);
    }

    function changePage(p) {
        currentPage = p;
        load_product_cards();
        window.scrollTo(0, 0);
    }

    function debounce(func, wait) {
        let timeout;
        return function () {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, arguments), wait);
        };
    }

    const save_dataset_column = () => {
        $(document).on("click", "#btn_column_datasets", function (e) {
            e.preventDefault();
            var checkboxes = $("input[type=checkbox]");
            checkboxes.each(function () {
                if (!$(this).is(':checked')) {
                    $(this).after($('<input type="hidden" />').attr('name', this.name).val(0));
                }
            });
            $.ajax({
                url: "/api/tbl_config/setdata/MOBILE_MARGIN_LIST",
                type: 'POST',
                data: $("#table_columns").serialize(),
                headers: auth_headers(),
                success: function (data) {
                    window.location.reload();
                }
            });
        });
    };

    const changetabledata = () => {
        $(document).on("change", ".check", function (e) {
            var getId = $(this).attr('id');
            if ($(this).prop('checked')) {
                $("#" + getId).val("1");
            } else {
                $("#" + getId).val("0");
            }
        });
    };

    function auth_headers() {
        return {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'MOBILE',
            'request-on': Date.now()
        };
    }
</script>
