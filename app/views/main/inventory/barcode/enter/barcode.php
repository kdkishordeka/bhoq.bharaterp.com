<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="background: #2D0160; padding: 10px; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 style="color: #ffffff;">Print Barcode</h4>
                    <h6 style="color: #ffffff;">Manage your barcodes</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="WhatsApp"><i class="ti ti-brand-whatsapp"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="SMS"><i class="ti ti-message-circle-2"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Email"><i class="ti ti-mail"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a href="/inventory/barcode_print_config" data-bs-toggle="tooltip" data-bs-placement="top" title="Change Print Format"><i class="ti ti-printer"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
        </div>
        <div class="barcode-content-list">
            <div class="row">
                <div class="col-lg-6 col-sm-4 col-12">
                    <div class="mb-3">
                        <label class="form-label">Item name or barcode search</label>
                        <select id="item_name_search">
                            <option value="">Item name or barcode search</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="col-lg-12">
                <div class="p-3 bg-light rounded border mb-3">
                    <div class="table-responsive rounded border">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Barcode</th>
                                    <th>Packing</th>
                                    <th>MRP</th>
                                    <th>price</th>
                                    <th>Qty</th>
                                    <th class="text-center no-sort bg-secondary-transparent"></th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="search-barcode-button">                            
                <a href="javascript:void(0);" class="btn btn-cancel btn-secondary fs-13 me-2">
                    <span><i class="fas fa-power-off me-1"></i></span>Reset Barcode
                </a>
                <a href="javascript:void(0);" class="btn btn-cancel btn-danger close-btn" id="print_barcode">
                    <span><i class="fas fa-print me-1"></i></span>Print Barcode
                </a>
            </div>
        </div>                   								
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let timeoutId;
    let selectizeItemNameSearch;
    let searchItemMasterList = [];
    let print_item_list = [];
    $(document).ready(async() => {
        $('#item_name_search').selectize(setSelectizeOptions);
        selectizeItemNameSearch = $('#item_name_search')[0].selectize;

        selectizeItemNameSearch.on('change', async function (value) {
            if (!value)
                return;

            const selectedItem = searchItemMasterList.find(item => parseInt(item.ID) === parseInt(value));
            if (!selectedItem)
                return;

            await send_to_server(selectedItem);
            selectizeItemNameSearch.clear();
        });

        await get_item_list_print();

        $("#item_name_search-selectized").on('keyup', async function () {
            const searchQuery = $(this).val().trim();
            if (timeoutId) {
                clearTimeout(timeoutId);
            }
            timeoutId = setTimeout(async () => {
                if (searchQuery.length > 0) {
                    await load_item_master_list(searchQuery);
                }
            }, 1000);
        });

        $("#print_barcode").on("click", () => {
            window.open('/print_action/barcode/<?= Session::getCompanyUUID() ?>', "popupWindow", "width=1000,height=600,scrollbars=yes");
        });

    });

    const load_item_master_list = async (searchQuery) => {
        try {
            const resp = await $.ajax({
                url: "/api/voucher/load_search_item_master",
                type: "POST",
                data: {SEARCH_ITEM_NAME: searchQuery},
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            const json = JSON.parse(resp);
            searchItemMasterList = parseInt(json.SUCCESS) > 0 ? json.RS : [];
            updateItemNameOption();
        } catch (e) {
            console.error("Error loading item master list:", e);
        }
    };

    const updateItemNameOption = () => {
        if (!selectizeItemNameSearch)
            return;

        selectizeItemNameSearch.clearOptions();

        const options = searchItemMasterList.map(item => ({
                value: item.ID,
                text: `${item.ITEM_CODE} | ${item.ITEM_NAME} | Price. ${parseFloat(item.PRICE_WITH_TAX).toFixed(2)} | Stock ${item.CLOSING_STOCK}`
            }));

        selectizeItemNameSearch.addOption(options);
        selectizeItemNameSearch.refreshOptions();
    };

    async function send_to_server(item) {
        let existingItemIndex = print_item_list.findIndex(data => parseInt(data.PRICE_ID) === parseInt(item.ID));
        let entry_data = null;

        if (existingItemIndex === -1) {
            entry_data = await create_new_item(item);
        }

        if (entry_data) {
            try {
                const resp = await $.ajax({
                    url: "/api/barcode/item_save_as",
                    type: "POST",
                    data: entry_data,
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    }
                });
                const json = JSON.parse(resp);
                const success = parseInt(json.SUCCESS);
                if (success > 0) {
                    await get_item_list_print();
                }
            } catch (e) {
                console.error("Error loading item master list:", e);
            }
        }
    }

    const create_new_item = async (item) => {
        const barcodeImage = await generateBarcodeImage(item.ITEM_CODE);

        return {
            ID: 0,
            ITEM_ID: item.INV_ID,
            PRICE_ID: item.ID,
            PRINT_QNTY: 1,
            PAPER_SIZE: 'A4',
            SHOW_COMPANY_NAME: 0,
            SHOW_ITEM_NAME: 0,
            SHOW_CATEGORY_NAME: 0,
            SHOW_SUBCATEGORY_NAME: 0,
            SHOW_BRAND_NAME: 0,
            SHOW_MFG_NAME: 0,
            SHOW_MRP: 0,
            SHOW_SALE_PRICE: 0,
            SHOW_DISCOUNT_P: 0,
            SHOW_DISCOUNT_A: 0,
            SHOW_OFFER_PRICE: 0,
            BARCODE_IMAGE: barcodeImage
        };
    };

    // Helper function to generate barcode image
    const generateBarcodeImage = (barcodeText) => {
        return new Promise((resolve) => {
            try {
                // Create temporary canvas (not added to DOM)
                const canvas = document.createElement('canvas');

                // Generate barcode on canvas
                $(canvas).JsBarcode(barcodeText, {
                    format: "CODE128",
                    fontSize: 14,
                    margin: 5,
                    width: 2,
                    height: 60,
                    displayValue: true
                });

                // Convert to base64 data URL
                const dataURL = canvas.toDataURL('image/png');
                resolve(dataURL);
            } catch (error) {
                console.error("Barcode generation failed:", error);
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
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            const json = JSON.parse(resp);
            const success = parseInt(json.SUCCESS);
            print_item_list = success > 0 ? json.RS : [];
            await  load_item_on_table();
        } catch (e) {
            console.error("Error loading item master list:", e);
        }
    };

    const load_item_on_table = async () => {
        const tableBody = $('table tbody');
        tableBody.empty();

        if (!print_item_list || print_item_list.length === 0) {
            tableBody.append('<tr><td colspan="7" class="text-center">No items found</td></tr>');
            return;
        }

        for (const item of print_item_list) {
            const barcodeId = `barcode-${item.ID}`;
            // Create row with img tag instead of canvas
            const row = `
        <tr data-id="${item.ID}">
            <td>${item.ITEM_NAME || ''}</td>
            <td>
                ${item.BARCODE_IMAGE ?
                    `<img src="${item.BARCODE_IMAGE}" alt="Barcode for ${item.ITEM_CODE}" class="barcode-img">` :
                    `<div id="${barcodeId}"></div>`
                    }
            </td>
            <td>${item.PACKING || ''}</td>
            <td>${parseFloat(item.MRP_SU || 0).toFixed(2)}</td>
            <td>${parseFloat(item.PRICE_WITH_TAX || 0).toFixed(2)}</td>
            <td>
                <div class="product-quantity border-secondary-transparent">
                    <span class="quantity-btn minus-btn"><i data-feather="minus-circle" class="feather-search"></i></span>                                                        
                    <input type="text" class="quntity-input" value="${item.PRINT_QNTY || 1}" data-item-id="${item.ID}">
                    <span class="quantity-btn plus-btn"><i data-feather="plus-circle" class="plus-circle"></i></span>                                                       
                </div>
            </td>
            <td class="action-table-data">
                <div class="edit-delete-action">                                                        
                    <a class="barcode-delete-icon" href="javascript:void(0);" onclick="delete_action(${item.ID})">
                        <i data-feather="trash-2" class="feather-trash-2"></i>
                    </a>
                </div>
            </td>
        </tr>`;

            tableBody.append(row);

            // Only generate client-side barcode if server image doesn't exist
            if (!item.BARCODE_IMAGE && item.ITEM_CODE) {
                try {
                    $(`#${barcodeId}`).JsBarcode(item.ITEM_CODE, {
                        format: "CODE128",
                        fontSize: 20,
                        margin: 10
                    });
                } catch (e) {
                    console.error(`Failed to generate barcode for item ${item.ID}:`, e);
                }
            }
        }

        feather.replace();

        // Use event delegation for dynamically added elements
        $(document).off('click', '.minus-btn').on('click', '.minus-btn', function () {
            const input = $(this).siblings('.quntity-input');
            let currentVal = parseInt(input.val()) || 0;
            if (currentVal > 1) {
                input.val(currentVal - 1).trigger('change');
            }
        });

        $(document).off('click', '.plus-btn').on('click', '.plus-btn', function () {
            const input = $(this).siblings('.quntity-input');
            let currentVal = parseInt(input.val()) || 0;
            input.val(currentVal + 1).trigger('change');
        });

        $(document).off('change', '.quntity-input').on('change', '.quntity-input', async function () {
            const itemId = $(this).data('item-id');
            let newQuantity = parseInt($(this).val()) || 1;

            if (newQuantity < 1) {
                newQuantity = 1;
                $(this).val(1);
            }

            try {
                const item = print_item_list.find(item => parseInt(item.ID) === parseInt(itemId));
                if (!item) {
                    console.error('Item not found in local list');
                    return;
                }

                item.PRINT_QNTY = newQuantity;

                const response = await $.ajax({
                    url: "/api/barcode/item_save_as",
                    type: "POST",
                    data: {
                        ID: item.ID,
                        PRINT_QNTY: newQuantity
                    },
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    }
                });

                const json = typeof response === 'string' ? JSON.parse(response) : response;
                if (parseInt(json.SUCCESS) > 0) {
                    await get_item_list_print();
                } else {
                    console.warn('Server update failed:', json);
                }
            } catch (error) {
                console.error("Error updating quantity:", error);
            }
        });
    };

    const delete_action = (id) => {
        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, delete it!",
            customClass: {
                confirmButton: "btn btn-primary",
                cancelButton: "btn btn-danger ml-1"
            },
            buttonsStyling: false
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/api/barcode/remove_item/" + id,
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now(),
                        contentType: 'application/json'
                    },
                    success: (resp) => {
                        let json = JSON.parse(resp);
                        let success = parseInt(json.SUCCESS);
                        if (success > 0) {
                            Swal.fire({
                                icon: "success",
                                title: "Deleted!",
                                text: "The item has been deleted.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            get_item_list_print();
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Error",
                                text: "There was an issue deleting the item.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                        }
                    },
                    error: function (xhr, status, error) {
                        Swal.fire({
                            icon: "error",
                            title: "Error",
                            text: "There was an issue deleting the item.",
                            customClass: {
                                confirmButton: "btn btn-success"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "The item is safe :)",
                    icon: "error",
                    customClass: {
                        confirmButton: "btn btn-success"
                    }
                });
            }
        });
    };
</script>
