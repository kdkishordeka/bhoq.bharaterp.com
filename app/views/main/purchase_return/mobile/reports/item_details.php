<?php


require view_path . "/global/head_mobile.php";

$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked value="1" ' : ' value="0" ';
}
$item = $data["item"];


$page_name = "Purchase Return";

?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="summary-card-wrapper">
            <div class="page-title d-flex justify-content-between align-items-center" style="margin-bottom: 10px;">
                <h4><b><?= $item["ITEM_NAME"] ?></b> <?=$page_name?></h4>
                <ul class="table-top-head d-flex list-unstyled mb-0">
                    <li class="me-2">
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" id="generate-pdf">
                            <img src="/assets/img/icons/pdf.svg" alt="img">
                        </a>
                    </li>
                    <li class="">
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" id="generate-excel">
                            <img src="/assets/img/icons/excel.svg" alt="img">
                        </a>
                    </li>
              
                </ul>
            </div>
            <ul class="summary-list">
                <li class="summary-item">
                    <h3 class="counters" id="TOTAL_LEDGER">0</h3>
                    <p>Total Invoice</p>
                </li>
                <?php if (Session::isRreportConfig(4, $report_config)) { ?>
                    <li class="summary-item">
                        <h3 class="counters" id="TOTAL_DEBIT">0</h3>
                        <p>Item Total</p>
                    </li>
                <?php } ?>

                <?php if (Session::isRreportConfig(5, $report_config)) { ?>
                    <li class="summary-item">
                        <h3 class="counters" id="TOTAL_DISC">0</h3>
                        <p>Discount</p>
                    </li>
                <?php } ?>

                <?php if (Session::isRreportConfig(6, $report_config)) { ?>
                    <li class="summary-item">
                        <h3 class="counters" id="TOTAL_TAXABLE">0</h3>
                        <p>Taxable Amount</p>
                    </li>
                <?php } ?>

                <?php if (Session::isRreportConfig(7, $report_config)) { ?>
                    <li class="summary-item">
                        <h3 class="counters" id="TOTAL_CREDIT">0.00</h3>
                        <p>Tax</p>
                    </li>
                <?php } ?>

                <li class="summary-item">
                    <h3 class="counters" id="TOTAL_BALANCE">0.00</h3>
                    <p>Grand Total</p>
                </li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header">
                <div class="row">
                    <div class="col-md-2 mb-2" style="margin-bottom: 0px;">
                        <label class="form-label d-flex justify-content-between align-items-center">
                            Choose Date
                            <div class="layout-hide-box">
                                <a href="javascript:void(0);" class="layout-box" style="width: 200px; height: 25px;">Customised Column</a>
                                <form id="table_columns">
                                    <div class="layout-drop-item card">
                                        <div class="drop-item-head">
                                            <h5>Want to manage report?</h5>
                                            <p>Please drag and drop your columns to reorder your table and enable/disable visibility as you wish.</p>
                                        </div>
                                        <ul id="sortable-columns">
                                            <?php
                                            $columns = [
                                                "Serial No",
                                                "Date",
                                                "Invoice No",
                                                "Party Name",
                                                "Rate",
                                                "Qnty",
                                                "Item Total",
                                                "Discount",
                                                "Taxable",
                                                "Tax",
                                                "Total Amount",
                                                "Action"
                                            ];
                                            foreach ($columns as $index => $label) {
                                                ?>
                                                <li class="sortable-item">
                                                    <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                        <span class="status-label">
                                                            <i data-feather="menu" class="feather-menu"></i> <?= htmlspecialchars($label) ?>
                                                        </span>
                                                        <input type="checkbox" 
                                                               id="option<?= $index ?>" 
                                                               name="<?= $index ?>" 
                                                               data-column="<?= $index ?>" 
                                                               class="check" 
                                                               <?= checked($index, $report_config) ?>>
                                                        <label for="option<?= $index ?>" class="checktoggle"></label>
                                                    </div>
                                                </li>
                                            <?php } ?>
                                            <li>
                                                <button type="submit" class="btn btn-submit w-100" id="btn_column_datasets">Submit</button>
                                            </li>
                                        </ul>
                                    </div>
                                </form>
                            </div>
                        </label>
                        <div class="input-icon-start position-relative">
                            <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="dd/mm/yyyy - dd/mm/yyyy" readonly>
                            <span class="input-icon-left">
                                <i class="ti ti-calendar"></i>
                            </span>
                        </div>
                    </div>
                    
                    
                            <div class="col-md-4">
                                <select class="form-control" id="PARTY_FILTER">
                                    <option value="">All Item</option>
                                    <!-- Options will be populated dynamically -->
                                </select>
                            </div>
                    
                    <div class="col-md-3"  style="margin-bottom: 0px;">
                        <input type="text" class="form-control" id="search" value=""  placeholder="Search">
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <!-- Mobile List View -->
                <div class="mobile-list-view">
                    <ul id="mobile-list-container">
                        <!-- List items will be populated by JavaScript -->
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>
    let config              = <?php echo json_encode($report_config); ?>;
    col_sl = config         === null ? 1 : parseInt(config[0]);
    col_date = config       === null ? 1 : parseInt(config[1]);
    col_vch_no = config     === null ? 1 : parseInt(config[2]);
    col_ledger_ac = config  === null ? 1 : parseInt(config[3]);
    col_rate = config       === null ? 1 : parseInt(config[4]);
    col_quantity = config   === null ? 1 : parseInt(config[5]);
    col_item_total = config === null ? 1 : parseInt(config[6]);
    col_discount = config   === null ? 1 : parseInt(config[7]);
    col_taxable = config    === null ? 1 : parseInt(config[8]);
    col_tax = config        === null ? 1 : parseInt(config[9]);
    col_total_amount = config === null ? 1 : parseInt(config[10]);
    col_action = config     === null ? 1 : parseInt(config[11]);

    let master = <?= json_encode($item) ?>;
    let masterList = [];
    let filteredList = [];

    $(document).ready(function () {
        loadDataByDate();
        save_dataset_column();
        changetabledata();
        setupAutoDateRefresh();

        $('#generate-pdf').click(function () {
            generatePDF();
        });

        $('#generate-excel').click(function () {
            exportTableToExcel();
        });

                // Item filter change event
        $("#PARTY_FILTER").on("change", function () {
            filterByItem();
        });


        $("#search").on("keyup", function () {
            var value = $(this).val().toLowerCase();
            filterMobileList(value);
        });

        // Direct click handlers
        $(document).on('click', 'a.action-print', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const uuid = $(this).attr('data-uuid');
            console.log('Print clicked, UUID:', uuid);
            if (uuid) {
                printInvoice(uuid);
            }
            $(this).closest('.dropdown-menu').removeClass('show');
            return false;
        });

        $(document).on('click', 'a.action-edit', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const id = parseInt($(this).attr('data-id'));
            console.log('Edit clicked, ID:', id);
            if (id) {
                editBtnClick(id);
            }
            $(this).closest('.dropdown-menu').removeClass('show');
            return false;
        });
        
        $(document).on('shown.bs.dropdown', '.list-item-actions', function () {
            console.log('Dropdown opened');
        });
    });

    const changetabledata = () => {
        $(document).on("change", ".check", function (e) {
            console.log("clicked");
            var getId = $(this).attr('id');
            if ($(this).prop('checked')) {
                $("#" + getId).val("1");
            } else {
                $("#" + getId).val("0");
            }
        });
    };

    function filterMobileList(searchValue) {
        const $listItems = $('#mobile-list-container .mobile-list-item');

        if (!searchValue) {
            $listItems.show();
            return;
        }

        $listItems.each(function () {
            const $item = $(this);
            const text = $item.text().toLowerCase();

            if (text.includes(searchValue)) {
                $item.show();
            } else {
                $item.hide();
            }
        });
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
                url: "/api/tbl_config/setdata/<?= strtoupper(str_replace(' ', '_', $page_name));?>_ITEM_DETAILS",
                type: 'POST',
                data: $("#table_columns").serialize(),
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                datatype: "json",
                success: function (data) {
                    window.location.reload();
                    let resp = JSON.parse(data);
                    console.log(resp);
                }
            });
        });
    };

    function setupAutoDateRefresh() {
        let debounceTimer;
        $("#DURATION_DATE").on('change input blur', function () {
            const dateRange = $(this).val();
            clearTimeout(debounceTimer);
            if (dateRange && dateRange.includes(' - ')) {
                debounceTimer = setTimeout(function () {
                    console.log('Date range changed, loading data...');
                    loadDataByDate();
                }, 500);
            }
        });

        $("#DURATION_DATE").on('apply.daterangepicker', function (ev, picker) {
            console.log('Date range applied, loading data...');
            loadDataByDate();
        });
    }

    function loadDataByDate() {
        const dateRange = $("#DURATION_DATE").val();
        if (!dateRange) {
            toastr.warning("Please enter a date range!", "Form validation", {closeButton: true, tapToDismiss: false});
            return;
        }
        const array = splitting_the_date_range(dateRange);
        if (!array) {
            toastr.warning("Invalid date range. Please enter a valid date range in the format MM/DD/YYYY - MM/DD/YYYY.", "Form validation", {closeButton: true, tapToDismiss: false});
            return;
        }
        $.ajax({
            url: "/api/voucher_report/item_wise_invoice_summary",
            type: "POST",
            data: {PRICING_ID: master.ID, START_DATE: array[0], END_DATE: array[1], VCH_TYPE: "<?= strtoupper(str_replace(' ', ' ', $page_name));?>"},
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': '<?= Session::getUserId() ?>',
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: (resp) => {
                let data = JSON.parse(resp);
                let success = parseInt(data.SUCCESS);
                if (success > 0) {
                    masterList = data.RS;
                    populateItemFilter();
                    updateDataTable();
                } else {
                    masterList = [];
                    populateItemFilter();
                    updateDataTable();
                }
            }
        });
    }

    function updateDataTable() {
        // Get selected party from filter
        const selectedParty = $("#PARTY_FILTER").val();

        // Filter masterList by selected party if any
        let filteredList = masterList;
        if (selectedParty) {
            filteredList = masterList.filter(row => row.ITEM_NAME === selectedParty);
        }

        // Clear mobile list view
        const mobileList = $('#mobile-list-container');
        mobileList.empty();

        // Check if no data
        if (filteredList.length === 0) {
            mobileList.html(`
                <div class="empty-state">
                    <i class="ti ti-file-invoice"></i>
                    <h5>No Items Found</h5>
                    <p>Try adjusting your filters or date range</p>
                </div>
            `);
        }

        for (let i = 0; i < filteredList.length; i++) {
            
            let rowData = filteredList[i];
            let dropdownId = `dropdownMenu${rowData.ITEM_ID}`;

            let listItem = `
        <li class="mobile-list-item" data-id="${rowData.ITEM_ID}">
            <div class="list-item-header">
                <div class="invoice-number">${col_ledger_ac ? rowData.LEDGER_NAME : ''}</div>
                ${col_action ? `
                    <div class="list-item-actions dropdown">
                        <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true" aria-controls="${dropdownId}">
                            <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" id="${dropdownId}">
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item" onclick="editBtnClick(${rowData.MASTER_ID})"><img src="/assets/img/icons/edit.svg" class="me-2" alt="img">View Invoice</a>
                            </li>
                        </ul>
                    </div>` : ''}
            </div>
            <div class="list-item-details">
                ${col_vch_no ? `
                <div class="detail-row">
                    <span class="detail-label">${millisToDate(rowData.LONGDATE * 1000)}</span>
                    <span class="detail-value">${rowData.VCH_NO}</span>
                </div>` : ''}
                ${col_rate ? `
                <div class="detail-row">
                    <span class="detail-label">Price</span>
                    <span class="detail-value">${parseFloat(rowData.PRICE || 0).toFixed(2)}</span>
                </div>` : ''}
                ${col_quantity ? `
                <div class="detail-row">
                    <span class="detail-label">Qnty</span>
                    <span class="detail-value">₹${parseFloat(rowData.QNTY_BILLED || 0).toFixed(2)}</span>
                </div>` : ''}
                ${col_item_total ? `
                <div class="detail-row">
                    <span class="detail-label">Item Total</span>
                    <span class="detail-value">₹${parseFloat(rowData.ITEM_TOTAL_EXCL_TAX || 0).toFixed(2)}</span>
                </div>` : ''}
                ${col_discount ? `
                <div class="detail-row">
                    <span class="detail-label">Discount</span>
                    <span class="detail-value">₹${parseFloat(rowData.TOTAL_DISC_AMOUNT || 0).toFixed(2)}</span>
                </div>` : ''}
                ${col_taxable ? `
                <div class="detail-row">
                    <span class="detail-label">Taxable</span>
                    <span class="detail-value">₹${parseFloat(rowData.BILLED_AMOUNT_EXCL_TAX || 0).toFixed(2)}</span>
                </div>` : ''}
                ${col_tax ? `
                <div class="detail-row">
                    <span class="detail-label">Tax</span>
                    <span class="detail-value">₹${parseFloat(rowData.TOTAL_TAX_AMOUNT || 0).toFixed(2)}</span>
                </div>` : ''}
                ${col_total_amount ? `
                <div class="detail-row">
                    <span class="detail-label">Total Amount</span>
                    <span class="detail-value grand-total">₹${parseFloat(rowData.TOTAL_AMOUNT || 0).toFixed(2)}</span>
                </div>` : ''}
            </div>
        </li>`;

            mobileList.append(listItem);
        }
        
        
        let invoice_count = filteredList.length;
        let qnty_count = filteredList.reduce((acc, row) => acc + (parseFloat(row.QNTY_BILLED) || 0), 0);
        let item_total = filteredList.reduce((acc, row) => acc + (parseFloat(row.ITEM_TOTAL_EXCL_TAX) || 0), 0);
        let discount = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_DISC_AMOUNT) || 0), 0);
        let taxable = filteredList.reduce((acc, row) => acc + (parseFloat(row.BILLED_AMOUNT_EXCL_TAX) || 0), 0);
        let tax_amount = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_TAX_AMOUNT) || 0), 0);
        let total_amount = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_AMOUNT) || 0), 0);

        let amounts = [
            parseInt(invoice_count),
            parseInt(qnty_count),
            item_total.toFixed(2),
            discount.toFixed(2),
            taxable.toFixed(2),
            tax_amount.toFixed(2),
            total_amount.toFixed(2)
        ];
        $('.counters').each((index, elem) => $(elem).attr('data-count', amounts[index]));
        countersTimer();
    }
    
    const editBtnClick = (id) => {
            window.location = "/voucher/<?= strtolower(str_replace(' ', '_', $page_name));?>/" + id;
            return;
    }
    
    function populateItemFilter() {
        const itemFilter = $("#PARTY_FILTER");
        itemFilter.empty();
        itemFilter.append('<option value="">All Items</option>');
        const uniqueItems = [...new Set(masterList.map(item => item.ITEM_NAME))];
        uniqueItems.sort((a, b) => a.localeCompare(b));
        uniqueItems.forEach(itemName => {
            itemFilter.append(`<option value="${itemName}">${itemName}</option>`);
        });
    }

    function filterByItem() {
        const selectedItem = $("#PARTY_FILTER").val();
        if (selectedItem === "") {
            filteredList = [...masterList];
        } else {
            filteredList = masterList.filter(item => item.ITEM_NAME === selectedItem);
        }
        updateDataTable();
    }
    
    const millisToDate = (longDate) => {
        // Check if longDate is a valid number
        if (isNaN(longDate) || typeof longDate !== 'number') {
            return "00-00-0000";
        }

        var date = new Date(longDate);


        // Check if the created date is valid
        if (isNaN(date.getTime())) {
            return "00-00-0000";
        }

        var day = ("0" + date.getDate()).slice(-2);
        var month = ("0" + (date.getMonth() + 1)).slice(-2); // Months are zero-based
        var year = date.getFullYear();

        var formattedDate = day + '-' + month + '-' + year;

        return formattedDate;
    };

</script>