<?php
$taxs = $data["taxs"];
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
        border-top: 3px solid #667eea;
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

    /* Grid for Bulk Inputs */
    .list-item-details { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
    .detail-row { display: flex; flex-direction: column; }
    .detail-label { font-size: 11px; color: #6c757d; font-weight: 600; text-transform: uppercase; margin-bottom: 4px; }

    .bulk-input {
        height: 38px;
        font-size: 13px;
        border-radius: 6px;
        padding: 8px;
        border: 1px solid #dee2e6;
    }

    .selectize-control.bulk-input { height: auto; padding: 0; }

    .list-item-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 12px;
        padding-top: 10px;
        border-top: 1px solid #f1f1f1;
    }

    /* Action Buttons */
    .action-btn {
        height: 38px;
        border-radius: 8px;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s;
        padding: 0 16px;
        font-weight: 600;
        font-size: 13px;
    }

    .action-btn.primary { background: #667eea; color: #fff; width: 100%; margin-top: 10px; }
    .action-btn i { font-size: 16px; }
</style>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <!-- Header -->
        <div class="card no-search">
            <div class="card-header">
                <div class="row align-items-center">
                    <div class="col-12 mb-2 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0">Bulk Price Update</h5>
                        <div class="d-flex gap-2">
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

<?php require view_path . "/global/footer.php"; ?>

<script>
    let currentPage = 1;
    let taxList = <?= json_encode($taxs) ?>;

    $(document).ready(() => {
        load_product_cards();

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
                    initializeRowEvents(item.ID);
                });

                renderPagination(resp.recordsTotal);
                feather.replace();
            }
        });
    }

    function createItemCard(item) {
        let taxOptions = '';
        taxList.forEach(tax => {
            const selected = (item.TAX_CLASS == tax.ID) ? 'selected' : '';
            taxOptions += `<option value="${tax.ID}" ${selected}>${tax.TAX_NAME}</option>`;
        });

        return `
        <div class="mobile-list-item" id="row_${item.ID}">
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
                    <label class="detail-label">MRP</label>
                    <input type="text" class="form-control bulk-input text-end" id="MRP_SU_${item.ID}" value="${parseFloat(item.MRP_SU || 0).toFixed(2)}" oninput="validateDecimal(event)">
                </div>
                <div class="detail-row">
                    <label class="detail-label">Tax Class</label>
                    <select id="TAX_CLASS_${item.ID}" class="form-control bulk-input">
                        ${taxOptions}
                    </select>
                </div>
                <div class="detail-row">
                    <label class="detail-label">Cost (-Tax)</label>
                    <input type="text" class="form-control bulk-input text-end" id="COST_WITHOUT_TAX_${item.ID}" value="${parseFloat(item.COST_WITHOUT_TAX || 0).toFixed(2)}" oninput="validateDecimal(event)">
                </div>
                <div class="detail-row">
                    <label class="detail-label">Cost (+Tax)</label>
                    <input type="text" class="form-control bulk-input text-end" id="COST_WITH_TAX_${item.ID}" value="${parseFloat(item.COST_WITH_TAX || 0).toFixed(2)}" oninput="validateDecimal(event)">
                </div>
                <div class="detail-row">
                    <label class="detail-label">Price (-Tax)</label>
                    <input type="text" class="form-control bulk-input text-end" id="PRICE_WITHOUT_TAX_${item.ID}" value="${parseFloat(item.PRICE_WITHOUT_TAX || 0).toFixed(2)}" oninput="validateDecimal(event)">
                </div>
                <div class="detail-row">
                    <label class="detail-label">Price (+Tax)</label>
                    <input type="text" class="form-control bulk-input text-end" id="PRICE_WITH_TAX_${item.ID}" value="${parseFloat(item.PRICE_WITH_TAX || 0).toFixed(2)}" oninput="validateDecimal(event)">
                </div>
            </div>
            
            <button class="action-btn primary mt-3" onclick="submitRowData(${item.ID})">
                <i class="ti ti-check me-2"></i> Update Product
            </button>
        </div>
    `;
    }

    function initializeRowEvents(rowId) {

        $(`#COST_WITHOUT_TAX_${rowId}`).on('input', function () {
            const taxId = $(`#TAX_CLASS_${rowId}`).val();
            const costWithoutTax = parseFloat($(this).val()) || 0;
            const taxAmount = calculateTaxAmount(costWithoutTax, taxId);
            $(`#COST_WITH_TAX_${rowId}`).val((costWithoutTax + taxAmount).toFixed(2));
        });

        $(`#COST_WITH_TAX_${rowId}`).on('input', function () {
            const taxId = $(`#TAX_CLASS_${rowId}`).val();
            const costWithTax = parseFloat($(this).val()) || 0;
            const tax = taxList.find(t => t.ID == taxId);
            if (!tax) {
                $(`#COST_WITHOUT_TAX_${rowId}`).val(costWithTax.toFixed(2));
                return;
            }
            const taxRate = 1 + (parseFloat(tax.TOTAL_TAX) / 100);
            $(`#COST_WITHOUT_TAX_${rowId}`).val((costWithTax / taxRate).toFixed(2));
        });

        $(`#PRICE_WITHOUT_TAX_${rowId}`).on('input', function () {
            const taxId = $(`#TAX_CLASS_${rowId}`).val();
            const priceWithoutTax = parseFloat($(this).val()) || 0;
            const taxAmount = calculateTaxAmount(priceWithoutTax, taxId);
            $(`#PRICE_WITH_TAX_${rowId}`).val((priceWithoutTax + taxAmount).toFixed(2));
        });

        $(`#PRICE_WITH_TAX_${rowId}`).on('input', function () {
            const taxId = $(`#TAX_CLASS_${rowId}`).val();
            const priceWithTax = parseFloat($(this).val()) || 0;
            const tax = taxList.find(t => t.ID == taxId);
            if (!tax) {
                $(`#PRICE_WITHOUT_TAX_${rowId}`).val(priceWithTax.toFixed(2));
                return;
            }
            const taxRate = 1 + (parseFloat(tax.TOTAL_TAX) / 100);
            $(`#PRICE_WITHOUT_TAX_${rowId}`).val((priceWithTax / taxRate).toFixed(2));
        });

        // Re-calculate everything when Tax Class changes
        $(`#TAX_CLASS_${rowId}`).on('change', function () {
            $(`#COST_WITHOUT_TAX_${rowId}`).trigger('input');
            $(`#PRICE_WITHOUT_TAX_${rowId}`).trigger('input');
        });
    }

    function calculateTaxAmount(baseAmount, taxId) {
        if (!taxId || !baseAmount)
            return 0;
        const tax = taxList.find(t => t.ID == taxId);
        if (!tax)
            return 0;
        return (baseAmount * parseFloat(tax.TOTAL_TAX)) / 100;
    }

    function submitRowData(rowId) {
        const btn = $(`#row_${rowId} .action-btn.primary`);
        const originalText = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span> Updating...');

        const updatedData = {
            ID: rowId,
            MRP_SU: parseFloat($('#MRP_SU_' + rowId).val()) || 0,
            TAX_CLASS: $('#TAX_CLASS_' + rowId).val(),
            COST_WITHOUT_TAX: parseFloat($('#COST_WITHOUT_TAX_' + rowId).val()) || 0,
            COST_WITH_TAX: parseFloat($('#COST_WITH_TAX_' + rowId).val()) || 0,
            PRICE_WITHOUT_TAX: parseFloat($('#PRICE_WITHOUT_TAX_' + rowId).val()) || 0,
            PRICE_WITH_TAX: parseFloat($('#PRICE_WITH_TAX_' + rowId).val()) || 0
        };

        $.ajax({
            url: '/api/product/bulk_price_update',
            type: 'POST',
            data: updatedData,
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'MOBILE',
                'request-on': Date.now()
            },
            success: (resp) => {
                let response = JSON.parse(resp);
                if (parseInt(response.SUCCESS) > 0) {
                    toastr.success('Product updated');
                } else {
                    toastr.error(response.MASSAGE || 'Update failed');
                }
            },
            error: () => {
                toastr.error('Update request failed');
            },
            complete: () => {
                btn.prop('disabled', false).html(originalText);
            }
        });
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
</script>
