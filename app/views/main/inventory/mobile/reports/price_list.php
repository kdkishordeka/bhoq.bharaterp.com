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
    /* Base Mobile-First Styles from product_list.php */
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
        border-top: 3px solid #2D0160;
    }

    .list-item-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
        padding-bottom: 8px;
        border-bottom: 1px solid #f1f1f1;
    }

    .invoice-number { font-size: 14px; font-weight: 700; color: #1a1a1a; }
    .invoice-date { font-size: 11px; color: #6c757d; background: #f8f9fa; padding: 4px 8px; border-radius: 6px; }

    .party-name { font-size: 15px; font-weight: 700; color: #333; margin-bottom: 10px; }

    .list-item-details { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .detail-row { display: flex; flex-direction: column; background: #f8f9fa; padding: 8px; border-radius: 6px; }
    .detail-label { font-size: 10px; color: #6c757d; font-weight: 600; text-transform: uppercase; margin-bottom: 2px; }
    .detail-value { font-size: 13px; font-weight: 700; color: #1a1a1a; }

    .list-item-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 12px;
        padding-top: 10px;
        border-top: 1px solid #f1f1f1;
    }

    .serial-number { font-size: 12px; color: #6c757d; font-weight: 600; }

    /* Action Buttons */
    .action-btn {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s;
    }

    .action-btn.primary { background: #667eea; color: #fff; }
    .action-btn i { font-size: 16px; }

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
        <!-- Search & Actions in .card.no-search & .card-header structure -->
        <div class="card no-search">
            <div class="card-header">
                <div class="row align-items-center">
                    <div class="col-12 mb-2 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0">Price List</h5>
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
                            <a href="/inventory/bulk_price_update" class="btn btn-primary btn-sm shadow-sm"><i class="ti ti-circle-plus"></i> Bulk</a>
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

        <!-- Card Container -->
        <div id="product-card-container" class="mobile-list-view">
            <div class="text-center p-5 text-muted">
                <div class="spinner-border spinner-border-sm mb-2"></div>
                <div>Loading items...</div>
            </div>
        </div>

        <!-- Pagination -->
        <div id="pagination-container" class="p-3 text-center"></div>

    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<!-- Price Update Offcanvas -->
<form id="update_price_form">
    <div class="offcanvas offcanvas-bottom" id="update_item_price_offcanvas" style="height: 70vh; border-radius: 20px 20px 0 0;">
        <div class="offcanvas-header bg-dark text-white rounded-top-4">
            <h5 class="offcanvas-title">Update Price</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            <div class="row g-3">
                <?php if (settings::getSetting(settings::GODOWN)) { ?> 
                    <div class="col-12">
                        <label class="form-label">Warehouse</label>
                        <select id="GODOWN_ID" name="GODOWN_ID" class="form-select"></select>
                    </div>
                <?php } ?>

                <div class="col-12">
                    <label class="form-label">Tax Class</label>
                    <select id="TAX_CLASS" name="TAX_CLASS" class="form-select"></select>
                </div>

                <?php if (settings::getSetting(settings::BATCH_NO)) { ?>
                    <div class="col-6">
                        <label class="form-label">Batch No</label>
                        <input type="text" id="BATCH_NO" name="BATCH_NO" class="form-control" oninput="this.value = this.value.toUpperCase();">
                    </div>
                <?php } ?>

                <?php if (settings::getSetting(settings::BATCH_EXPIRY)) { ?>
                    <div class="col-6">
                        <label class="form-label">Expiry (mm-yyyy)</label>
                        <input type="text" id="EXP_DATE" name="EXP_DATE" class="form-control" placeholder="mm-yyyy">
                    </div>
                <?php } ?>

                <div class="col-6">
                    <label class="form-label">MRP</label>
                    <input type="text" id="MRP_SU" name="MRP_SU" class="form-control" oninput="validateDecimal(event)">
                </div>

                <div class="col-6">
                    <label class="form-label">Margin (%)</label>
                    <input type="text" id="MIN_MARGIN_P" name="MIN_MARGIN_P" class="form-control" oninput="validateDecimal(event)">
                </div>

                <div class="col-6">
                    <label class="form-label">Cost Unit</label>
                    <input type="text" id="COST_WITH_TAX" name="COST_WITH_TAX" class="form-control" oninput="validateDecimal(event)">
                </div>

                <div class="col-6">
                    <label class="form-label">Price Unit</label>
                    <input type="text" id="PRICE_WITH_TAX" name="PRICE_WITH_TAX" class="form-control" oninput="validateDecimal(event)">
                </div>
            </div>

            <!-- Hidden Fields -->
            <input type="hidden" name="TAX_TYPE" id="TAX_TYPE">
            <input type="hidden" name="TAX_CAL_TYPE" id="TAX_CAL_TYPE">
            <input type="hidden" name="TAX_PERCENTAGE" id="TAX_PERCENTAGE">
            <input type="hidden" name="GST_PERCENTAGE" id="GST_PERCENTAGE">
            <input type="hidden" name="VAT_PERCENTAGE" id="VAT_PERCENTAGE">
            <input type="hidden" name="UNIT_CONVERSION" id="UNIT_CONVERSION" value="1">
            <input type="hidden" name="PRICE_WITH_TAX_SU" id="PRICE_WITH_TAX_SU">
            <input type="hidden" name="COST_WITH_TAX_SU" id="COST_WITH_TAX_SU">
            <input type="hidden" name="ID" id="ID">
            <input type="hidden" name="INV_ID" id="INV_ID">
        </div>
        <div class="p-3 border-top">
            <button type="button" id="pricebutton" class="btn btn-primary w-100 py-3">Update Now</button>
        </div>
    </div>
</form>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let currentPage = 1;
    let _tax_class_list = [];
    let _godownList = [];

    $(document).ready(async () => {
        $('#TAX_CLASS').selectize(setSelectizeOptions);
        let selectizeTaxClass = $('#TAX_CLASS')[0].selectize;

<?php if (settings::getSetting(settings::GODOWN)) { ?>
            $('#GODOWN_ID').selectize(setSelectizeOptions);
            let selectizeWarehouse = $('#GODOWN_ID')[0].selectize;
            await load_godown_list(selectizeWarehouse);
<?php } ?>

        await load_tax_class_list(selectizeTaxClass);
        load_product_cards();
        save_dataset_column();
        changetabledata();

        $("#COST_WITH_TAX, #MIN_MARGIN_P, #PRICE_WITH_TAX").on('change', function () {
            calculate_prices();
        });

        $('#mobileSearch').on('keyup', debounce(() => {
            currentPage = 1;
            load_product_cards();
        }, 500));

        $('#pricebutton').on('click', submit_price_update);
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
                search: {value: search}
            }),
            success: (resp) => {
                container.empty();
                if (resp.data.length === 0) {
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
        return `
        <div class="mobile-list-item">
            <div class="list-item-header">
                <div>
                    <span class="invoice-number">${item.ITEM_CODE}</span>
                </div>
                <div>
                    <span class="invoice-date">${item.UNIT}</span>
                </div>
            </div>
            <div class="party-name">${item.ITEM_NAME}</div>
            <div class="list-item-details">
                <div class="detail-row">
                    <span class="detail-label">MRP</span>
                    <span class="detail-value">₹${parseFloat(item.MRP_SU || 0).toFixed(2)}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Price</span>
                    <span class="detail-value text-success">₹${parseFloat(item.PRICE_WITH_TAX || 0).toFixed(2)}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Cost</span>
                    <span class="detail-value text-danger">₹${parseFloat(item.COST_WITH_TAX || 0).toFixed(2)}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Stock</span>
                    <span class="detail-value">${item.CLOSING_STOCK || 0}</span>
                </div>
            </div>
            <div class="list-item-footer">
                <div class="serial-number">Batch: ${item.BATCH_NO || '-'}</div>
                <div class="list-item-actions">
                    <button class="action-btn primary" onclick="editPrice(${item.ID})">
                        <i class="ti ti-edit"></i>
                    </button>
                </div>
            </div>
        </div>
    `;
    }

    async function editPrice(id) {
        $.ajax({
            url: "/api/product/get_product_by_id/" + id,
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'MOBILE',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (json.SUCCESS > 0) {
                    let data = json.RS;
                    const selectizeWarehouse = $('#GODOWN_ID')[0] ? $('#GODOWN_ID')[0].selectize : null;
                    const selectizeTaxClass = $('#TAX_CLASS')[0].selectize;

                    if (selectizeWarehouse)
                        selectizeWarehouse.setValue(data.GODOWN_ID);
                    selectizeTaxClass.setValue(data.TAX_CLASS);

                    $("#BATCH_NO").val(data.BATCH_NO);
                    $("#EXP_DATE").val(safeMillisToMMYYYY(parseInt(data.EXP_DATE) * 1000));
                    $("#MRP_SU").val(parseFloat(data.MRP_SU).toFixed(2));
                    $("#MIN_MARGIN_P").val(parseFloat(data.MIN_MARGIN_P).toFixed(2));
                    $("#COST_WITH_TAX").val(parseFloat(data.COST_WITH_TAX).toFixed(2));
                    $("#PRICE_WITH_TAX").val(parseFloat(data.PRICE_WITH_TAX).toFixed(2));

                    $("#ID").val(data.ID);
                    $("#INV_ID").val(data.INV_ID);
                    $("#UNIT_CONVERSION").val(data.UNIT_CONVERSION);

                    $("#update_item_price_offcanvas").offcanvas("show");
                }
            }
        });
    }

    async function submit_price_update() {
        let btn = $(this);
        btn.prop('disabled', true).text('Updating...');

        $.ajax({
            url: "/api/product/update_price",
            type: "POST",
            data: $("#update_price_form").serialize(),
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'MOBILE',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (json.SUCCESS > 0) {
                    toastr.success("Price updated");
                    $("#update_item_price_offcanvas").offcanvas("hide");
                    load_product_cards();
                } else {
                    toastr.error(json.MESSAGE);
                }
            },
            complete: () => {
                btn.prop('disabled', false).text('Update Now');
            }
        });
    }

    function calculate_prices() {
        let unit_conv = parseFloat($("#UNIT_CONVERSION").val()) || 1;
        let cost = parseFloat($("#COST_WITH_TAX").val()) || 0;
        let margin = parseFloat($("#MIN_MARGIN_P").val()) || 0;
        let price = parseFloat($("#PRICE_WITH_TAX").val()) || 0;

        if (price === 0 && cost > 0) {
            price = cost + (cost * (margin / 100));
            $("#PRICE_WITH_TAX").val(price.toFixed(2));
        } else if (cost > 0 && price > cost) {
            margin = ((price - cost) / cost) * 100;
            $("#MIN_MARGIN_P").val(margin.toFixed(2));
        }

        $("#COST_WITH_TAX_SU").val((cost / unit_conv).toFixed(2));
        $("#PRICE_WITH_TAX_SU").val((price / unit_conv).toFixed(2));
    }

    async function load_tax_class_list(selectize) {
        const resp = await $.ajax({
            url: "/api/product/load_tax_class_list",
            headers: auth_headers()
        });
        let json = JSON.parse(resp);
        _tax_class_list = json.RS || [];
        selectize.addOption(_tax_class_list.map(t => ({value: t.ID, text: t.TAX_NAME})));
    }

    async function load_godown_list(selectize) {
        const resp = await $.ajax({
            url: "/api/product/load_godown_list",
            headers: auth_headers()
        });
        let json = JSON.parse(resp);
        _godownList = json.RS || [];
        selectize.addOption(_godownList.map(g => ({value: g.ID, text: g.GODOWN_NAME})));
    }

    function auth_headers() {
        return {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'MOBILE',
            'request-on': Date.now()
        };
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
                url: "/api/tbl_config/setdata/MOBILE_PRICE_LIST",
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
</script>
