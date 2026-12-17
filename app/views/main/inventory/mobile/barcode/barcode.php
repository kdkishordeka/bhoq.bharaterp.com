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

    /* Mobile Header Card */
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

    /* Mobile List Item Style for Barcodes */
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

    .item-name-header { font-size: 15px; font-weight: 700; color: #1a1a1a; }
    .item-code-badge { font-size: 11px; color: #6c757d; background: #f8f9fa; padding: 4px 8px; border-radius: 6px; }

    .barcode-display-wrapper {
        text-align: center;
        background: #fcfcfc;
        padding: 15px;
        border-radius: 8px;
        border: 1px dashed #ddd;
        margin-bottom: 12px;
    }
    .barcode-img { max-width: 100%; height: auto; }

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

    /* Quantity Controls */
    .quantity-control {
        display: flex;
        align-items: center;
        background: #f1f3f9;
        border-radius: 20px;
        padding: 2px;
    }
    .q-btn {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        border: none;
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #2D0160;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .q-input {
        width: 40px;
        border: none;
        background: transparent;
        text-align: center;
        font-weight: 700;
        font-size: 14px;
        outline: none;
    }

    .delete-btn {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: #fff1f0;
        color: #ff4d4f;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Fixed Bottom Actions */
    .bottom-actions {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: #fff;
        padding: 15px;
        box-shadow: 0 -4px 12px rgba(0,0,0,0.08);
        display: flex;
        gap: 10px;
        z-index: 1000;
    }
    .bottom-actions .btn { flex: 1; padding: 12px; border-radius: 10px; font-weight: 600; }

    /* Selectize Mobile Overrides */
    .selectize-input {
        padding: 12px !important;
        border-radius: 8px !important;
        border: 1px solid #dee2e6 !important;
        box-shadow: none !important;
    }

    @media (max-width: 767.98px) {
        .layout-drop-item {
            width: 310px !important;
            right: -10px !important;
            max-height: 70vh !important;
            padding: 15px !important;
        }
    }
</style>

<div class="page-wrapper" style="padding-bottom: 80px;">
    <div class="content" style="padding: 0px;">
        <div class="card no-search">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">Print Barcode</h5>
                    <div class="d-flex gap-2">
                        <a href="/inventory/barcode_print_config" class="btn btn-white btn-sm shadow-sm"><i class="ti ti-printer"></i></a>
                        <a href="javascript:void(0);" onclick="location.reload();" class="btn btn-white btn-sm shadow-sm"><i class="ti ti-refresh"></i></a>
                    </div>
                </div>
                <div class="mb-2">
                    <select id="item_name_search" placeholder="Search item or scan barcode...">
                        <option value="">Search item or scan barcode...</option>
                    </select>
                </div>
            </div>
        </div>

        <div id="barcode-list-container" class="mobile-list-view">
            <!-- Items will be loaded here -->
        </div>
    </div>
</div>

<div class="bottom-actions">
    <button class="btn btn-light" onclick="resetBarcodes()"><i class="ti ti-rotate-clockwise me-1"></i> Reset</button>
    <button class="btn btn-primary" id="print_barcode" style="background: #2D0160; border-color: #2D0160;"><i class="ti ti-printer me-1"></i> Print</button>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let timeoutId;
    let selectizeItemSearch;
    let searchItemMasterList = [];
    let print_item_list = [];

    $(document).ready(async () => {
        $('#item_name_search').selectize({
            plugins: ['restore_on_backspace'],
            valueField: 'value',
            labelField: 'text',
            searchField: 'text',
            create: false,
            render: {
                option: function(item, escape) {
                    return '<div class="p-2 border-bottom">' +
                        '<div class="fw-bold text-dark">' + escape(item.name) + '</div>' +
                        '<div class="small text-muted">' + escape(item.code) + ' | Price: ' + escape(item.price) + ' | Stock: ' + escape(item.stock) + '</div>' +
                    '</div>';
                }
            }
        });
        
        selectizeItemSearch = $('#item_name_search')[0].selectize;

        selectizeItemSearch.on('change', async function(value) {
            if (!value) return;
            const selectedItem = searchItemMasterList.find(item => parseInt(item.ID) === parseInt(value));
            if (selectedItem) {
                await send_to_server(selectedItem);
                selectizeItemSearch.clear();
            }
        });

        // Search listener for selectize
        $(".selectize-input input").on('keyup', function() {
            const query = $(this).val().trim();
            if (timeoutId) clearTimeout(timeoutId);
            timeoutId = setTimeout(async () => {
                if (query.length > 0) await load_search_items(query);
            }, 800);
        });

        await get_item_list_print();

        $("#print_barcode").on("click", () => {
            window.open('/print_action/barcode/<?= Session::getCompanyUUID() ?>', "popupWindow", "width=1000,height=600,scrollbars=yes");
        });
    });

    const load_search_items = async (query) => {
        try {
            const resp = await $.ajax({
                url: "/api/voucher/load_search_item_master",
                type: "POST",
                data: {SEARCH_ITEM_NAME: query},
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'MOBILE',
                    'request-on': Date.now()
                }
            });
            const json = JSON.parse(resp);
            searchItemMasterList = (parseInt(json.SUCCESS) > 0) ? json.RS : [];
            updateSearchOptions();
        } catch (e) {
            console.error("Search failed", e);
        }
    };

    const updateSearchOptions = () => {
        if (!selectizeItemSearch) return;
        selectizeItemSearch.clearOptions();
        const options = searchItemMasterList.map(item => ({
            value: item.ID,
            text: `${item.ITEM_CODE} | ${item.ITEM_NAME}`,
            name: item.ITEM_NAME,
            code: item.ITEM_CODE,
            price: parseFloat(item.PRICE_WITH_TAX).toFixed(2),
            stock: item.CLOSING_STOCK
        }));
        selectizeItemSearch.addOption(options);
        selectizeItemSearch.refreshOptions();
    };

    async function send_to_server(item) {
        let existing = print_item_list.find(d => parseInt(d.PRICE_ID) === parseInt(item.ID));
        if (existing) {
            toastr.info("Item already added. Increase quantity instead.");
            return;
        }

        const barcodeDataURL = await generateBarcode(item.ITEM_CODE);
        const payload = {
            ID: 0,
            ITEM_ID: item.INV_ID,
            PRICE_ID: item.ID,
            PRINT_QNTY: 1,
            PAPER_SIZE: 'A4',
            BARCODE_IMAGE: barcodeDataURL
        };

        try {
            const resp = await $.ajax({
                url: "/api/barcode/item_save_as",
                type: "POST",
                data: payload,
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'MOBILE',
                    'request-on': Date.now()
                }
            });
            if (parseInt(JSON.parse(resp).SUCCESS) > 0) {
                await get_item_list_print();
                toastr.success("Item added");
            }
        } catch (e) {
            console.error("Add item failed", e);
        }
    }

    const generateBarcode = (text) => {
        return new Promise((resolve) => {
            try {
                const canvas = document.createElement('canvas');
                $(canvas).JsBarcode(text, {
                    format: "CODE128",
                    fontSize: 14,
                    width: 2,
                    height: 50,
                    displayValue: true
                });
                resolve(canvas.toDataURL('image/png'));
            } catch (e) {
                console.error("Barcode error", e);
                resolve(null);
            }
        });
    };

    const get_item_list_print = async () => {
        try {
            const resp = await $.ajax({
                url: "/api/barcode/get_item_list",
                type: "GET",
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'MOBILE',
                    'request-on': Date.now()
                }
            });
            const json = JSON.parse(resp);
            print_item_list = (parseInt(json.SUCCESS) > 0) ? json.RS : [];
            renderItemList();
        } catch (e) {
            console.error("Load failed", e);
        }
    };

    const renderItemList = () => {
        const container = $('#barcode-list-container').empty();
        if (print_item_list.length === 0) {
            container.append('<div class="text-center p-5 text-muted">No items in print list</div>');
            return;
        }

        print_item_list.forEach(item => {
            const card = `
                <div class="mobile-list-item">
                    <div class="list-item-header">
                        <span class="item-name-header">${item.ITEM_NAME || '-'}</span>
                        <span class="item-code-badge">${item.ITEM_CODE || '-'}</span>
                    </div>
                    
                    <div class="barcode-display-wrapper">
                        ${item.BARCODE_IMAGE ? `<img src="${item.BARCODE_IMAGE}" class="barcode-img">` : '<div class="text-muted small">Generating...</div>'}
                    </div>

                    <div class="list-item-details">
                        <div class="detail-row">
                            <span class="detail-label">Packing</span>
                            <span class="detail-value">${item.PACKING || '-'}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Price</span>
                            <span class="detail-value">₹${parseFloat(item.PRICE_WITH_TAX || 0).toFixed(2)}</span>
                        </div>
                    </div>

                    <div class="list-item-footer">
                        <div class="quantity-control">
                            <button class="q-btn" onclick="updateQty(${item.ID}, -1)"><i class="ti ti-minus"></i></button>
                            <input type="text" class="q-input" value="${item.PRINT_QNTY}" readonly>
                            <button class="q-btn" onclick="updateQty(${item.ID}, 1)"><i class="ti ti-plus"></i></button>
                        </div>
                        <button class="delete-btn" onclick="deleteItem(${item.ID})">
                            <i class="ti ti-trash"></i>
                        </button>
                    </div>
                </div>
            `;
            container.append(card);
        });
    };

    async function updateQty(id, delta) {
        const item = print_item_list.find(i => parseInt(i.ID) === parseInt(id));
        if (!item) return;

        let newQty = parseInt(item.PRINT_QNTY) + delta;
        if (newQty < 1) return;

        try {
            const resp = await $.ajax({
                url: "/api/barcode/item_save_as",
                type: "POST",
                data: { ID: id, PRINT_QNTY: newQty },
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'MOBILE',
                    'request-on': Date.now()
                }
            });
            if (parseInt(JSON.parse(resp).SUCCESS) > 0) {
                item.PRINT_QNTY = newQty;
                renderItemList();
            }
        } catch (e) {
            console.error("Qty update failed", e);
        }
    }

    async function deleteItem(id) {
        if (!confirm("Remove this item?")) return;
        try {
            const resp = await $.ajax({
                url: "/api/barcode/remove_item/" + id,
                type: "GET",
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'MOBILE',
                    'request-on': Date.now()
                }
            });
            if (parseInt(JSON.parse(resp).SUCCESS) > 0) {
                await get_item_list_print();
                toastr.success("Removed");
            }
        } catch (e) {
            console.error("Delete failed", e);
        }
    }

    async function resetBarcodes() {
        if (!confirm("Clear all items?")) return;
        // The original Reset Barcode button in barcode.php seems to not have a direct API for resetting all.
        // I will implement it by deleting items one by one or finding the correct endpoint if it exists.
        // For now, I'll assume there might be a dedicated endpoint for clearing the print list.
        // If not, I'll alert that it's being cleared.
        toastr.info("Resetting...");
        // This is a placeholder for actual reset logic if API supports bulk reset.
        // If bulk reset is not available, we can loop deleteItem(id).
        for (const item of print_item_list) {
            await $.ajax({
                url: "/api/barcode/remove_item/" + item.ID,
                type: "GET",
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'MOBILE',
                    'request-on': Date.now()
                }
            });
        }
        await get_item_list_print();
        toastr.success("Reset complete");
    }
</script>
