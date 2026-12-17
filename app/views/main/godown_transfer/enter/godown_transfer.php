<?php
$godowns = $data["GODOWNS"];
$transferId = isset($data["TRANSFER_ID"]) ? intval($data["TRANSFER_ID"]) : 0;
$permissions = isset($data["PERMISSIONS"]) ? $data["PERMISSIONS"] : [];
$canDelete = !empty($permissions["CAN_DELETE"]);
require view_path . "/global/head.php";
?>

<style>
    .selectize-control.single .selectize-input {
        border-color: #dcdcdc;
        box-shadow: none;
        border-radius: 5px;
        padding: 8px 12px;
        font-size: 14px;
        line-height: 1.5;
        background: #fff;
    }
    .selectize-control.single .selectize-input.focus {
        border-color: #667eea;
        box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.15);
    }
    .selectize-dropdown {
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        max-height: 380px;
        overflow: hidden;
        z-index: 1050;
    }
    .selectize-dropdown .selectize-dropdown-content {
        max-height: 360px;
        overflow-y: auto;
    }
    .selectize-dropdown .option {
        padding: 8px 14px;
        cursor: pointer;
        border-bottom: 1px solid #f1f5f9;
        transition: background-color 0.15s ease;
    }
    .selectize-dropdown .option:last-child {
        border-bottom: none;
    }
    .selectize-dropdown .option:hover,
    .selectize-dropdown .option.active {
        background-color: #f0f4ff !important;
        color: #1e293b;
    }
    .selectize-dropdown .option.active .text-dark {
        color: #4338ca !important;
    }
    .badge-soft-success {
        background-color: #e8f5e9;
        color: #2e7d32;
        font-size: 11px;
        padding: 3px 8px;
    }
    .badge-soft-danger {
        background-color: #ffebee;
        color: #c62828;
        font-size: 11px;
        padding: 3px 8px;
    }
    kbd {
        padding: 2px 5px;
        font-size: 10px;
        border-radius: 3px;
        box-shadow: inset 0 -1px 0 rgba(0,0,0,.25);
    }
</style>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold"><?= $transferId > 0 ? "Edit Godown Transfer" : "Godown Transfer" ?></h4>
                    <h6><?= $transferId > 0 ? "Update saved stock transfer" : "Move stock from one warehouse to another" ?></h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li><a href="/godown_transfer/datewise" data-bs-toggle="tooltip" data-bs-placement="top" title="Transfer List"><i class="ti ti-list"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>

        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-3 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">Transfer Date</label>
                            <input type="text" class="datetimepicker form-control" id="LONGDATE" value="<?= date('d-m-Y') ?>">
                        </div>
                    </div>
                    <div class="col-lg-3 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">From Godown <span class="text-danger">*</span></label>
                            <select id="FROM_GODOWN_ID" class="form-control">
                                <option value="">Select From Godown</option>
                                <?php foreach ($godowns as $godown) { ?>
                                    <option value="<?= $godown["ID"] ?>"><?= htmlspecialchars($godown["GODOWN_NAME"]) ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-3 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">To Godown <span class="text-danger">*</span></label>
                            <select id="TO_GODOWN_ID" class="form-control">
                                <option value="">Select To Godown</option>
                                <?php foreach ($godowns as $godown) { ?>
                                    <option value="<?= $godown["ID"] ?>"><?= htmlspecialchars($godown["GODOWN_NAME"]) ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-3 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">Remarks</label>
                            <input type="text" class="form-control" id="REMARKS" placeholder="Optional">
                        </div>
                    </div>
                </div>

                <div class="row align-items-end">
                    <div class="col-lg-5 col-sm-12 col-12">
                        <div class="mb-3">
                            <label class="form-label d-flex justify-content-between align-items-center mb-1">
                                <span>Search Item <span class="text-danger">*</span></span>
                                <small class="text-muted"><kbd class="bg-light text-dark border">F2</kbd> or <kbd class="bg-light text-dark border">&darr;</kbd> Focus Search</small>
                            </label>
                            <select id="item_name_search">
                                <option value="">Type to search item name, code, barcode...</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-3 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label d-flex justify-content-between align-items-center mb-1">
                                <span>Barcode</span>
                                <small class="text-muted"><kbd class="bg-light text-dark border">Enter</kbd> to Add</small>
                            </label>
                            <input type="text" class="form-control" id="BARCODE" placeholder="Scan barcode and press Enter">
                        </div>
                    </div>
                    <div class="col-lg-2 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label d-flex justify-content-between align-items-center mb-1">
                                <span>Transfer Qty <span class="text-danger">*</span></span>
                                <small class="text-muted"><kbd class="bg-light text-dark border">Enter</kbd> to Add</small>
                            </label>
                            <input type="number" class="form-control text-end fw-semibold" id="QNTY" min="0" step="0.001" value="1" placeholder="Qty">
                        </div>
                    </div>
                    <div class="col-lg-2 col-sm-6 col-12">
                        <div class="mb-3">
                            <button type="button" class="btn btn-primary w-100" id="ADD_ITEM">
                                <i class="ti ti-circle-plus me-1"></i>Add Item
                            </button>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Item</th>
                                <th>Code</th>
                                <th class="text-end">Available</th>
                                <th class="text-end" style="width: 140px;">Transfer Qty</th>
                                <th>Unit</th>
                                <th class="text-center" style="width: 80px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="TRANSFER_ITEMS"></tbody>
                        <tfoot>
                            <tr>
                                <th colspan="4" class="text-end">Total Qty</th>
                                <th class="text-end" id="TOTAL_QTY">0</th>
                                <th colspan="2"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-light" id="RESET_TRANSFER"><i class="ti ti-restore me-1"></i>Reset <small class="text-muted">(Alt+R)</small></button>
                    <?php if ($transferId > 0 && $canDelete) { ?>
                        <button type="button" class="btn btn-outline-danger" id="CANCEL_TRANSFER"><i class="ti ti-ban me-1"></i>Cancel Transfer</button>
                    <?php } ?>
                    <button type="button" class="btn btn-primary" id="SAVE_TRANSFER"><i class="ti ti-device-floppy me-1"></i><?= $transferId > 0 ? "Update Transfer" : "Save Transfer" ?> <small class="text-white-50">(Ctrl+S)</small></button>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let selectedItem = null;
    let transferItems = [];
    let searchItemMasterList = [];
    let selectizeItemNameSearch = null;
    let timeoutId = null;
    const transferId = <?= $transferId ?>;
    const canDeleteTransfer = <?= $canDelete ? "true" : "false" ?>;

    const authHeaders = {
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    };

    const money = (value) => Number(value || 0).toFixed(2);
    const qty = (value) => Number(value || 0).toFixed(3).replace(/\.?0+$/, '');

    const renderTotals = () => {
        let totalQty = 0;
        transferItems.forEach(item => {
            totalQty += Number(item.QNTY || 0);
        });
        $("#TOTAL_QTY").text(qty(totalQty));
    };

    const renderItems = () => {
        let totalQty = 0;
        const rows = transferItems.map((item, index) => {
            totalQty += Number(item.QNTY);
            return `<tr>
                <td>${index + 1}</td>
                <td><strong class="text-dark">${item.ITEM_NAME}</strong></td>
                <td><span class="badge bg-light text-secondary border">${item.ITEM_CODE || '-'}</span></td>
                <td class="text-end"><span class="badge bg-info-light text-info fw-semibold">${qty(item.CLOSING_STOCK)}</span></td>
                <td class="text-end">
                    <input type="number" class="form-control form-control-sm text-end fw-semibold item-qty-input d-inline-block" style="width: 110px;" data-index="${index}" min="0.001" max="${item.CLOSING_STOCK}" step="0.001" value="${qty(item.QNTY)}">
                </td>
                <td>${item.UNIT || ''}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-item" data-index="${index}" title="Remove Item">
                        <i class="ti ti-trash"></i>
                    </button>
                </td>
            </tr>`;
        }).join('');
        $("#TRANSFER_ITEMS").html(rows || `<tr><td colspan="7" class="text-center text-muted py-4">No items added to transfer list. Use Item Search or Barcode to add items.</td></tr>`);
        $("#TOTAL_QTY").text(qty(totalQty));
    };

    const clearSelectedItem = () => {
        selectedItem = null;
        if (selectizeItemNameSearch) {
            selectizeItemNameSearch.setValue("", true);
        }
        $("#BARCODE").val("");
        $("#QNTY").val("1");
    };

    const focusItemSearch = () => {
        setTimeout(() => {
            if (selectizeItemNameSearch && selectizeItemNameSearch.focus) {
                selectizeItemNameSearch.focus();
            } else {
                $('#item_name_search-selectized').focus();
            }
        }, 50);
    };

    const updateItemNameOption = (items) => {
        if (!selectizeItemNameSearch) return;
        selectizeItemNameSearch.clearOptions();
        items.forEach(item => {
            selectizeItemNameSearch.addOption({
                value: item.ID,
                text: item.ITEM_NAME,
                ITEM_NAME: item.ITEM_NAME,
                ITEM_CODE: item.ITEM_CODE || '',
                SHORT_CODE: item.SHORT_CODE || '',
                HSN_CODE: item.HSN_CODE || '',
                CLOSING_STOCK: item.CLOSING_STOCK || 0,
                UNIT: item.UNIT || '',
                ID: item.ID,
                INV_ID: item.INV_ID
            });
        });
        selectizeItemNameSearch.refreshOptions(false);
    };

    const load_item_master_list = async (searchQuery) => {
        const fromGodownId = $("#FROM_GODOWN_ID").val();
        if (!fromGodownId) {
            return;
        }
        try {
            const resp = await $.ajax({
                url: "/api/godown_transfer_save/search_items",
                type: "POST",
                data: {
                    GODOWN_ID: fromGodownId,
                    TERM: searchQuery || ""
                },
                headers: authHeaders
            });
            const json = JSON.parse(resp);
            if (Number(json.SUCCESS) > 0 && Array.isArray(json.RS)) {
                const newResults = json.RS.filter(newItem =>
                    !searchItemMasterList.some(existingItem => String(existingItem.ID) === String(newItem.ID))
                );
                searchItemMasterList = [...searchItemMasterList, ...newResults];
                updateItemNameOption(json.RS);
            } else if (!searchQuery) {
                updateItemNameOption([]);
            }
        } catch (error) {
            console.error("Error loading item list:", error);
        }
    };

    const chnageSearchItemName = (value) => {
        if (!value) {
            selectedItem = null;
            return;
        }
        const foundItem = searchItemMasterList.find(item => String(item.ID) === String(value));
        if (foundItem) {
            selectedItem = foundItem;
            setTimeout(() => {
                $("#QNTY").focus().select();
            }, 50);
        }
    };

    const addSelectedItem = () => {
        if (!selectedItem) {
            toastr.warning("Please select an item first", "Validation", {closeButton: true});
            focusItemSearch();
            return;
        }
        const quantity = Number($("#QNTY").val());
        if (!quantity || quantity <= 0) {
            toastr.warning("Please enter a valid transfer quantity", "Validation", {closeButton: true});
            $("#QNTY").focus().select();
            return;
        }
        const maxAvailable = Number(selectedItem.CLOSING_STOCK || 0);
        if (quantity > maxAvailable) {
            toastr.warning("Transfer quantity (" + qty(quantity) + ") cannot exceed available stock (" + qty(maxAvailable) + ")", "Stock Limit", {closeButton: true});
            $("#QNTY").focus().select();
            return;
        }
        const existing = transferItems.find(item => Number(item.PRICING_ID) === Number(selectedItem.ID));
        if (existing) {
            const newQty = Number(existing.QNTY) + quantity;
            if (newQty > maxAvailable) {
                toastr.warning("Total transfer quantity (" + qty(newQty) + ") cannot exceed available stock (" + qty(maxAvailable) + ")", "Stock Limit", {closeButton: true});
                $("#QNTY").focus().select();
                return;
            }
            existing.QNTY = newQty;
        } else {
            transferItems.push({
                PRICING_ID: selectedItem.ID,
                INV_ID: selectedItem.INV_ID,
                ITEM_CODE: selectedItem.ITEM_CODE,
                ITEM_NAME: selectedItem.ITEM_NAME,
                UNIT: selectedItem.UNIT,
                CLOSING_STOCK: selectedItem.CLOSING_STOCK,
                QNTY: quantity
            });
        }
        clearSelectedItem();
        renderItems();
        focusItemSearch();
    };

    const loadBarcodeItem = (barcode) => {
        const fromGodownId = $("#FROM_GODOWN_ID").val();
        if (!fromGodownId) {
            toastr.warning("Please select 'From Godown' first");
            $("#BARCODE").val("");
            $("#FROM_GODOWN_ID").focus();
            return;
        }
        if (!barcode) {
            return;
        }
        $.ajax({
            url: "/api/godown_transfer_save/load_item_by_barcode",
            type: "POST",
            data: {GODOWN_ID: fromGodownId, BARCODE: barcode},
            headers: authHeaders,
            success: function (resp) {
                const json = JSON.parse(resp);
                if (Number(json.SUCCESS) > 0 && json.RS) {
                    selectedItem = json.RS;
                    if (!searchItemMasterList.some(item => String(item.ID) === String(selectedItem.ID))) {
                        searchItemMasterList.push(selectedItem);
                    }
                    addSelectedItem();
                    toastr.success(`Added ${selectedItem.ITEM_NAME} by barcode`);
                    $("#BARCODE").val("").focus();
                } else {
                    toastr.warning(json.MASSAGE || "Item not found in selected godown");
                    $("#BARCODE").val("").focus();
                }
            },
            error: function () {
                toastr.error("Barcode lookup failed");
                $("#BARCODE").val("").focus();
            }
        });
    };

    $(document).ready(() => {
        // Initialize Selectize on #item_name_search
        $('#item_name_search').selectize({
            ...(typeof setSelectizeOptions !== 'undefined' ? setSelectizeOptions : {}),
            valueField: 'value',
            labelField: 'text',
            searchField: ['ITEM_NAME', 'ITEM_CODE', 'SHORT_CODE', 'text'],
            placeholder: 'Type item name, code, barcode...',
            maxOptions: 50,
            render: {
                option: function (item, escape) {
                    const stock = parseFloat(item.CLOSING_STOCK || 0);
                    const stockBadge = stock > 0
                        ? `<span class="badge badge-soft-success fw-bold">${qty(stock)} ${escape(item.UNIT || '')}</span>`
                        : `<span class="badge badge-soft-danger fw-bold">0 ${escape(item.UNIT || '')}</span>`;
                    return `
                        <div class="d-flex justify-content-between align-items-center py-2 px-3 border-bottom">
                            <div>
                                <div class="fw-bold text-dark">${escape(item.ITEM_NAME || item.text)}</div>
                                <div class="text-muted fs-12 mt-1">
                                    ${item.ITEM_CODE ? `<span class="me-2"><i class="ti ti-barcode me-1"></i>${escape(item.ITEM_CODE)}</span>` : ''}
                                    ${item.SHORT_CODE ? `<span class="me-2"><i class="ti ti-tag me-1"></i>${escape(item.SHORT_CODE)}</span>` : ''}
                                </div>
                            </div>
                            <div class="text-end ps-3">
                                <div class="fs-11 text-muted mb-1">Available Stock</div>
                                ${stockBadge}
                            </div>
                        </div>
                    `;
                },
                item: function (item, escape) {
                    return `<div><strong>${escape(item.ITEM_NAME || item.text)}</strong> ${item.ITEM_CODE ? `(${escape(item.ITEM_CODE)})` : ''} <span class="text-muted ms-2">— Stock: ${qty(item.CLOSING_STOCK)} ${escape(item.UNIT || '')}</span></div>`;
                }
            }
        });

        selectizeItemNameSearch = $('#item_name_search')[0].selectize;
        selectizeItemNameSearch.on('change', chnageSearchItemName);

        // Debounced Item Search on Keyup (same as sale and purchase entry pages)
        $('#item_name_search-selectized').on('keyup', async function () {
            const searchQuery = $(this).val().trim();
            if (timeoutId) {
                clearTimeout(timeoutId);
            }
            timeoutId = setTimeout(async () => {
                const fromGodownId = $("#FROM_GODOWN_ID").val();
                if (!fromGodownId) {
                    toastr.warning("Please select 'From Godown' first");
                    return;
                }
                if (searchQuery.length > 0) {
                    const cachedResults = searchItemMasterList.filter(item =>
                        (item.ITEM_NAME && item.ITEM_NAME.toLowerCase().includes(searchQuery.toLowerCase())) ||
                        (item.ITEM_CODE && item.ITEM_CODE.toLowerCase().includes(searchQuery.toLowerCase())) ||
                        (item.SHORT_CODE && item.SHORT_CODE.toLowerCase().includes(searchQuery.toLowerCase()))
                    );
                    if (cachedResults.length > 0) {
                        updateItemNameOption(cachedResults);
                    } else {
                        await load_item_master_list(searchQuery);
                    }
                }
            }, 200);
        });

        // Add Item Button click
        $("#ADD_ITEM").on("click", function () {
            addSelectedItem();
        });

        // Qty input Enter key triggers Add Item
        $("#QNTY").on("keydown", function (e) {
            if (e.which === 13) {
                e.preventDefault();
                addSelectedItem();
            }
        });

        // Barcode input Enter key triggers scan lookup
        $("#BARCODE").on("keydown", function (e) {
            if (e.which === 13) {
                e.preventDefault();
                const code = $(this).val().trim();
                if (code) {
                    loadBarcodeItem(code);
                } else {
                    focusItemSearch();
                }
            }
        });

        // Remarks input Enter key moves focus to Item Search
        $("#REMARKS").on("keydown", function (e) {
            if (e.which === 13) {
                e.preventDefault();
                focusItemSearch();
            }
        });

        // From Godown change & Enter navigation
        $("#FROM_GODOWN_ID").on("change", function () {
            transferItems = [];
            searchItemMasterList = [];
            if (selectizeItemNameSearch) {
                selectizeItemNameSearch.clear();
                selectizeItemNameSearch.clearOptions();
            }
            clearSelectedItem();
            renderItems();
            const fromGodownId = $(this).val();
            if (fromGodownId) {
                load_item_master_list("");
                $("#TO_GODOWN_ID").focus();
            }
        }).on("keydown", function (e) {
            if (e.which === 13) {
                e.preventDefault();
                $("#TO_GODOWN_ID").focus();
            }
        });

        // To Godown change & Enter navigation
        $("#TO_GODOWN_ID").on("change", function () {
            if ($(this).val()) {
                focusItemSearch();
            }
        }).on("keydown", function (e) {
            if (e.which === 13) {
                e.preventDefault();
                focusItemSearch();
            }
        });

        // Table inline quantity editing
        $(document).on("change keyup", ".item-qty-input", function (e) {
            const index = Number($(this).data("index"));
            const newQty = Number($(this).val());
            const item = transferItems[index];
            if (!item) return;

            if (e.type === "keyup" && e.which === 13) {
                e.preventDefault();
                focusItemSearch();
                return;
            }

            if (!newQty || newQty <= 0) {
                toastr.warning("Quantity must be greater than 0");
                $(this).val(qty(item.QNTY));
                return;
            }
            if (newQty > Number(item.CLOSING_STOCK)) {
                toastr.warning("Transfer quantity cannot exceed available stock (" + qty(item.CLOSING_STOCK) + ")");
                $(this).val(qty(item.CLOSING_STOCK));
                item.QNTY = Number(item.CLOSING_STOCK);
            } else {
                item.QNTY = newQty;
            }
            renderTotals();
        });

        // Remove item from table
        $(document).on("click", ".remove-item", function () {
            transferItems.splice(Number($(this).data("index")), 1);
            renderItems();
            focusItemSearch();
        });

        // Reset Transfer
        $("#RESET_TRANSFER").on("click", function () {
            transferItems = [];
            clearSelectedItem();
            renderItems();
            focusItemSearch();
        });

        // Save Transfer
        $("#SAVE_TRANSFER").on("click", function () {
            const fromGodownId = $("#FROM_GODOWN_ID").val();
            const toGodownId = $("#TO_GODOWN_ID").val();
            if (!fromGodownId || !toGodownId) {
                toastr.warning("Please select both 'From Godown' and 'To Godown'");
                return;
            }
            if (fromGodownId === toGodownId) {
                toastr.warning("'From Godown' and 'To Godown' cannot be the same");
                return;
            }
            if (transferItems.length === 0) {
                toastr.warning("Please add at least one item to transfer");
                focusItemSearch();
                return;
            }

            $("#SAVE_TRANSFER").prop("disabled", true);
            $.ajax({
                url: transferId > 0 ? "/api/godown_transfer_save/update/" + transferId : "/api/godown_transfer_save/save",
                type: "POST",
                data: JSON.stringify({
                    LONGDATE: $("#LONGDATE").val(),
                    FROM_GODOWN_ID: fromGodownId,
                    TO_GODOWN_ID: toGodownId,
                    REMARKS: $("#REMARKS").val(),
                    ITEMS: transferItems
                }),
                contentType: "application/json",
                headers: authHeaders,
                success: function (resp) {
                    const json = JSON.parse(resp);
                    if (Number(json.SUCCESS) > 0) {
                        toastr.success(transferId > 0 ? "Godown transfer updated successfully" : "Godown transfer saved successfully");
                        if (transferId > 0) {
                            window.location.href = "/godown_transfer/datewise";
                        } else {
                            transferItems = [];
                            clearSelectedItem();
                            $("#REMARKS").val("");
                            renderItems();
                            focusItemSearch();
                        }
                    } else {
                        toastr.error(json.MASSAGE || "Transfer failed");
                    }
                },
                error: function () {
                    toastr.error("Transfer request failed");
                },
                complete: function () {
                    $("#SAVE_TRANSFER").prop("disabled", false);
                }
            });
        });

        // Cancel Transfer (edit mode only)
        $("#CANCEL_TRANSFER").on("click", function () {
            if (!canDeleteTransfer) {
                toastr.error("No permission to cancel transfer");
                return;
            }
            if (transferId <= 0) return;
            if (!confirm("Cancel this transfer and reverse its stock movement?")) return;

            $("#CANCEL_TRANSFER").prop("disabled", true);
            $.ajax({
                url: "/api/godown_transfer_save/cancel/" + transferId,
                type: "POST",
                headers: authHeaders,
                success: function (resp) {
                    const json = JSON.parse(resp);
                    if (Number(json.SUCCESS) > 0) {
                        toastr.success("Godown transfer cancelled successfully");
                        window.location.href = "/godown_transfer/datewise";
                    } else {
                        toastr.error(json.MASSAGE || "Cancel failed");
                    }
                },
                error: function () {
                    toastr.error("Cancel request failed");
                },
                complete: function () {
                    $("#CANCEL_TRANSFER").prop("disabled", false);
                }
            });
        });

        // Global Keyboard Event Listener
        $(document).on("keydown", function (e) {
            // F2: Quick focus to Item Search from anywhere
            if (e.which === 113) {
                e.preventDefault();
                focusItemSearch();
                return;
            }
            // Alt+S or Ctrl+S: Save Transfer
            if ((e.altKey || (e.ctrlKey && !e.shiftKey)) && (e.key === 's' || e.key === 'S')) {
                e.preventDefault();
                $("#SAVE_TRANSFER").click();
                return;
            }
            // Alt+B: Focus Barcode
            if (e.altKey && (e.key === 'b' || e.key === 'B')) {
                e.preventDefault();
                $("#BARCODE").focus().select();
                return;
            }
            // Alt+R: Reset Transfer
            if (e.altKey && (e.key === 'r' || e.key === 'R')) {
                e.preventDefault();
                $("#RESET_TRANSFER").click();
                return;
            }
        });

        // Initial Data Load
        loadTransferForEdit();
    });

    const loadTransferForEdit = () => {
        if (transferId <= 0) {
            renderItems();
            const initialFromGodown = $("#FROM_GODOWN_ID").val();
            if (initialFromGodown) {
                load_item_master_list("");
            }
            focusItemSearch();
            return;
        }
        $.ajax({
            url: "/api/godown_transfer_save/load/" + transferId,
            type: "POST",
            headers: authHeaders,
            success: function (resp) {
                const json = JSON.parse(resp);
                if (Number(json.SUCCESS) <= 0) {
                    toastr.error(json.MASSAGE || "Transfer not found");
                    return;
                }
                const master = json.RS.MASTER;
                $("#LONGDATE").val(formatDate(master.LONGDATE));
                $("#FROM_GODOWN_ID").val(master.GODOWN_ID_OUT);
                $("#TO_GODOWN_ID").val(master.GODOWN_ID_IN);
                $("#REMARKS").val(master.PARTICULARS || "");
                transferItems = (json.RS.ITEMS || []).map(item => ({
                    PRICING_ID: item.PRICING_ID,
                    INV_ID: item.INV_ID,
                    ITEM_CODE: item.ITEM_CODE,
                    ITEM_NAME: item.ITEM_NAME,
                    UNIT: item.UNIT,
                    CLOSING_STOCK: item.CLOSING_STOCK,
                    QNTY: Number(item.QNTY)
                }));
                renderItems();
                if (master.GODOWN_ID_OUT) {
                    load_item_master_list("");
                }
                focusItemSearch();
            }
        });
    };

    const formatDate = (seconds) => {
        const date = new Date(Number(seconds) * 1000);
        return `${String(date.getDate()).padStart(2, '0')}-${String(date.getMonth() + 1).padStart(2, '0')}-${date.getFullYear()}`;
    };
</script>
