<?php
$taxs = $data["taxs"];
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Product price bulk update</h4>
                    <h6>Manage your product price</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
            </ul>
        </div>
        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set">
                    <div class="search-input">
                        <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table" id="datatable">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 20px;">Sl No </th>
                                <th>Product Name</th>
                                <th>Category <br/> Sub Category</th>
                                <th>Unit</th>
                                <th>Batch</th>
                                <th>Expiry</th>
                                <th>MRP</th>
                                <th>Tax</th>
                                <th>Cost</th>
                                <th>Cost With Tax</th>
                                <th>Price</th>
                                <th>Price With Tax</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>
    let masterList = [];
    let taxList = <?= json_encode($taxs) ?>;
    let selectizeInstances = [];
    let currentTable;

    $(document).ready(() => {
        currentTable = $("#datatable").DataTable({
            "processing": true,
            "serverSide": true,
            "ajax": {
                "url": "/api/inventory",
                "type": "POST",
                "data": function (d) {
                    return JSON.stringify(d);
                },
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                "contentType": "application/json",
                "dataType": "json"
            },
            "columns": [
                {"data": null, "render": (data, type, row, meta) => meta.row + 1},
                {"data": "ITEM_NAME", "defaultContent": ""},
                {
                    "data": null,
                    "render": (data, type, row) => `${row.GROUP_NAME || ''}<br/>${row.CATEGORY_NAME || ''}`
                },
                {"data": "UNIT", "defaultContent": ""},
                {
                    "data": null,
                    "defaultContent": "",
                    "render": (data, type, row) => row.BATCH_NO
                },
                {
                    "data": null,
                    "render": (data, type, row) => safeMillisToMMYYYY(parseInt(row.EXP_DATE) * 1000)
                },
                {
                    "data": null,
                    "render": (data, type, row) => `<input style="width: 100px;" type="text" class="form-control text-end mrp-input" oninput="validateDecimal(event)" name="MRP_SU" id="MRP_SU_${row.ID}" value="${parseFloat(row.MRP_SU || 0).toFixed(2)}"/>`
                },
                {
                    "data": "TAX_CLASS",
                    "render": function (data, type, row) {
                        let select = `<select  style="width: 100px;" name="TAX_CLASS" id="TAX_CLASS_${row.ID}" class="form-control">`;
                        taxList.forEach(tax => {
                            const selected = (data == tax.ID) ? 'selected' : '';
                            select += `<option value="${tax.ID}" ${selected}>${tax.TAX_NAME}</option>`;
                        });
                        select += '</select>';
                        return select;
                    }
                },
                {
                    "data": null,
                    "render": (data, type, row) => `<input style="width: 100px;" type="text" class="form-control text-end cost-input" oninput="validateDecimal(event)" name="COST_WITHOUT_TAX" id="COST_WITHOUT_TAX_${row.ID}" value="${parseFloat(row.COST_WITHOUT_TAX || 0).toFixed(2)}"/>`
                },
                {
                    "data": null,
                    "render": (data, type, row) => `<input style="width: 100px;" type="text" class="form-control text-end cost-input" oninput="validateDecimal(event)" name="COST_WITH_TAX" id="COST_WITH_TAX_${row.ID}" value="${parseFloat(row.COST_WITH_TAX || 0).toFixed(2)}"/>`
                },
                {
                    "data": null,
                    "render": (data, type, row) => `<input style="width: 100px;" type="text" class="form-control text-end price-input" oninput="validateDecimal(event)" name="PRICE_WITHOUT_TAX" id="PRICE_WITHOUT_TAX_${row.ID}" value="${parseFloat(row.PRICE_WITHOUT_TAX || 0).toFixed(2)}"/>`
                },
                {
                    "data": null,
                    "render": (data, type, row) => `<input style="width: 100px;" type="text" class="form-control text-end price-input" oninput="validateDecimal(event)" name="PRICE_WITH_TAX" id="PRICE_WITH_TAX_${row.ID}" value="${parseFloat(row.PRICE_WITH_TAX || 0).toFixed(2)}"/>`
                }
            ],
            "sDom": 'fBtlpi',
            "pageLength": 25,
            "ordering": true,
            "bFilter": true,
            "language": {
                search: ' ',
                sLengthMenu: 'Row Per Page _MENU_ Entries',
                searchPlaceholder: "Search Item Name...",
                info: "_START_ - _END_ of _TOTAL_ items",
                paginate: {
                    next: '<i class="fa fa-angle-right"></i>',
                    previous: '<i class="fa fa-angle-left"></i>'
                }
            },
            "initComplete": function (settings, json) {
                $('.dataTables_filter').appendTo('#tableSearch');
                $('.dataTables_filter').appendTo('.search-input');

                // Reinitialize Enter key navigation
                initializeEnterKeyNavigation();

                // Initialize Feather icons
                if (feather) {
                    feather.replace();
                }
            },
            "drawCallback": function () {
                // Reinitialize Enter key navigation
                initializeEnterKeyNavigation();

                // Refresh Feather icons
                if (feather) {
                    feather.replace();
                }

                // If we changed pages via Enter key, focus first input of first row
                if (window.focusFirstInputOnPage) {
                    $('tr:first input, tr:first select').first().focus().select();
                    window.focusFirstInputOnPage = false;
                }
            }
        });

        $('#tableSearch input').on('keyup', function () {
            table.search(this.value).draw();
        });

        function initializeEnterKeyNavigation() {
            $('input, select').off('keydown').on('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const $row = $(this).closest('tr');
                    const $inputs = $row.find('input, select');
                    const currentIndex = $inputs.index(this);

                    if (currentIndex < $inputs.length - 1) {
                        $inputs.eq(currentIndex + 1).focus().select();
                    } else {
                        submitRowData($row);

                        const $nextRow = $row.next('tr').not('.child');

                        if ($nextRow.length) {
                            $nextRow.find('input, select').first().focus().select();
                        } else {
                            const info = currentTable.page.info();
                            if (info.page < info.pages - 1) {
                                currentTable.page('next').draw('page');
                            } else {
                                currentTable.page('first').draw('page');
                            }
                        }
                    }
                }
            });
        }

        function submitRowData($row) {
            const rowData = currentTable.row($row).data();
            const rowId = rowData.ID;

            // Collect updated data from inputs
            const updatedData = {
                ID: rowId,
                MRP_SU: parseFloat($('#MRP_SU_' + rowId).val()) || 0,
                TAX_CLASS: $('#TAX_CLASS_' + rowId).val(),
                COST_WITHOUT_TAX: parseFloat($('#COST_WITHOUT_TAX_' + rowId).val()) || 0,
                COST_WITH_TAX: parseFloat($('#COST_WITH_TAX_' + rowId).val()) || 0,
                PRICE_WITHOUT_TAX: parseFloat($('#PRICE_WITHOUT_TAX_' + rowId).val()) || 0,
                PRICE_WITH_TAX: parseFloat($('#PRICE_WITH_TAX_' + rowId).val()) || 0
            };

            // Send update request
            $.ajax({
                url: '/api/product/bulk_price_update',
                type: 'POST',
                data: updatedData,
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: function (resp) {
                    let response = JSON.parse(resp);
                    if (parseInt(response.SUCCESS) > 0) {
                        // If we're moving to a new page, set flag to focus first input
                        const info = currentTable.page.info();
                        const isLastRow = $row.index() === info.length - 1;
                        const isLastPage = info.page === info.pages - 1;

                        if (isLastRow && !isLastPage) {
                            window.focusFirstInputOnPage = true;
                        }
                    } else {
                        toastr.error(response.MASSAGE || 'Update failed');
                    }
                },
                error: function (xhr) {
                    toastr.error(xhr.responseJSON?.message || 'Update request failed');
                }
            });
        }

        window.validateDecimal = function (event) {
            const input = event.target;
            let value = input.value;

            // Remove any non-digit or non-decimal characters
            value = value.replace(/[^0-9.]/g, '');

            // Ensure only one decimal point
            const decimalCount = value.split('.').length - 1;
            if (decimalCount > 1) {
                value = value.substring(0, value.lastIndexOf('.'));
            }

            // Limit to 2 decimal places
            if (value.indexOf('.') !== -1) {
                const decimalPart = value.split('.')[1];
                if (decimalPart.length > 2) {
                    value = value.substring(0, value.indexOf('.') + 3);
                }
            }

            input.value = value;
        };

        // When COST_WITHOUT_TAX changes, calculate COST_WITH_TAX
        $(document).on('input', 'input[name="COST_WITHOUT_TAX"]', function () {
            const rowId = this.id.split('_')[3];
            const taxId = $('#TAX_CLASS_' + rowId).val();
            const costWithoutTax = parseFloat($(this).val()) || 0;
            const taxAmount = calculateTaxAmount(costWithoutTax, taxId);
            $('#COST_WITH_TAX_' + rowId).val((costWithoutTax + taxAmount).toFixed(2));
        });

        // When COST_WITH_TAX changes, calculate COST_WITHOUT_TAX
        $(document).on('input', 'input[name="COST_WITH_TAX"]', function () {
            const rowId = this.id.split('_')[3];
            const taxId = $('#TAX_CLASS_' + rowId).val();
            const costWithTax = parseFloat($(this).val()) || 0;
            const tax = taxList.find(t => t.ID == taxId);

            if (!tax) {
                $('#COST_WITHOUT_TAX_' + rowId).val(costWithTax.toFixed(2));
                return;
            }

            const taxRate = 1 + (parseFloat(tax.TOTAL_TAX) / 100);
            const costWithoutTax = costWithTax / taxRate;
            $('#COST_WITHOUT_TAX_' + rowId).val(costWithoutTax.toFixed(2));
        });

        // When PRICE_WITHOUT_TAX changes, calculate PRICE_WITH_TAX
        $(document).on('input', 'input[name="PRICE_WITHOUT_TAX"]', function () {
            const rowId = this.id.split('_')[3];
            const taxId = $('#TAX_CLASS_' + rowId).val();
            const priceWithoutTax = parseFloat($(this).val()) || 0;
            const taxAmount = calculateTaxAmount(priceWithoutTax, taxId);
            $('#PRICE_WITH_TAX_' + rowId).val((priceWithoutTax + taxAmount).toFixed(2));
        });

        // When PRICE_WITH_TAX changes, calculate PRICE_WITHOUT_TAX
        $(document).on('input', 'input[name="PRICE_WITH_TAX"]', function () {
            const rowId = this.id.split('_')[3];
            const taxId = $('#TAX_CLASS_' + rowId).val();
            const priceWithTax = parseFloat($(this).val()) || 0;
            const tax = taxList.find(t => t.ID == taxId);

            if (!tax) {
                $('#PRICE_WITHOUT_TAX_' + rowId).val(priceWithTax.toFixed(2));
                return;
            }

            const taxRate = 1 + (parseFloat(tax.TOTAL_TAX) / 100);
            const priceWithoutTax = priceWithTax / taxRate;
            $('#PRICE_WITHOUT_TAX_' + rowId).val(priceWithoutTax.toFixed(2));
        });

        // When tax class changes, recalculate the "with tax" fields
        $(document).on('change', 'select[name="TAX_CLASS"]', function () {
            const rowId = this.id.split('_')[2];
            const costWithoutTax = parseFloat($('#COST_WITHOUT_TAX_' + rowId).val()) || 0;
            const priceWithoutTax = parseFloat($('#PRICE_WITHOUT_TAX_' + rowId).val()) || 0;

            // Trigger the input events to recalculate
            $('#COST_WITHOUT_TAX_' + rowId).trigger('input');
            $('#PRICE_WITHOUT_TAX_' + rowId).trigger('input');
        });
    });

    // Add this function to calculate tax amounts
    function calculateTaxAmount(baseAmount, taxId) {
        if (!taxId || !baseAmount)
            return 0;

        const tax = taxList.find(t => t.ID == taxId);
        if (!tax)
            return 0;

        return (baseAmount * parseFloat(tax.TOTAL_TAX)) / 100;
    }
</script>