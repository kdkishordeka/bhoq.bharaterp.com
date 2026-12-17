<?php
require view_path . "/global/head.php";

$page_name = "Sale";
?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>E-Invoice Report</h4>
                    <h6>Manage your e-invoice conversion and status</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <?php if (Session::isAdmin() || Session::admin_access()) { ?>
                    <li class="me-2"><a class="btn btn-outline-primary" href="/gst_documents?environment=production">GST Document Register</a></li>
                <?php } ?>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" id="generate-pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" id="generate-excel"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>
                <li class="">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
        </div>

        <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '10px 10px 0px 10px' : '10px 0px 0px 0px' ?>">
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="TOTAL_INVOICE">0</h3>
                    <p>Total Invoice</p>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="TOTAL_TAXABLE">0.00</h3>
                    <p>Taxable Amount</p>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="TOTAL_TAX">0.00</h3>
                    <p>Tax</p>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="TOTAL_GRAND">0.00</h3>
                    <p>Grand Total</p>
                </div>
            </div>
        </div>

        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px; margin-top: -15px;">
            <div class="card-header" style="padding: 10px;">
                <div class="row align-items-end">
                    <div class="col-lg-10">
                        <div class="row">
                            <div class="col-md-3">
                                <label class="form-label">Choose Date </label>
                                <div class="input-icon-start position-relative">
                                    <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="dd/mm/yyyy - dd/mm/yyyy" readonly>
                                    <span class="input-icon-left">
                                        <i class="ti ti-calendar"></i>
                                    </span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Party</label>
                                <select class="form-control" id="PARTY_FILTER">
                                    <option value="">All Parties</option>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Search</label>
                                <input type="text" class="form-control" id="search" value="" placeholder="Search">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable">
                        <thead class="thead-light">
                            <tr>
                                <th>Sl No</th>
                                <th>Doc Date</th>
                                <th>Doc No</th>
                                <th>Buyer Name</th>
                                <th>Buyer GSTIN</th>
                                <th class="text-end">Taxable Amt</th>
                                <th class="text-end">Total Value</th>
                                <th>Supply Type</th>
                                <th>Rev Charge</th>
                                <th>IRN</th>
                                <th>EWB No</th>
                                <th>Status</th>
                                <th>Ack No</th>
                                <th>Ack Date</th>
                                <th class="text-center">Action</th>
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

    $(document).ready(function () {
        if (!$("#DURATION_DATE").val()) {
            let start = moment().subtract(6, 'days');
            let end = moment();
            $("#DURATION_DATE").val(start.format('MM/DD/YYYY') + ' - ' + end.format('MM/DD/YYYY'));
        }

        loadDataByDate();
        setupAutoDateRefresh();

        $('#generate-pdf').click(function () {
            generatePDF();
        });

        $('#generate-excel').click(function () {
            exportTableToExcel();
        });

        $("#PARTY_FILTER").on("change", function () {
            updateDataTable();
        });

        $("#search").on("keyup", function () {
            var value = $(this).val().toLowerCase();
            $('.datatable').DataTable().search(value).draw();
        });
    });

    function setupAutoDateRefresh() {
        let debounceTimer;
        $("#DURATION_DATE").on('change input blur', function () {
            const dateRange = $(this).val();
            clearTimeout(debounceTimer);
            if (dateRange && dateRange.includes(' - ')) {
                debounceTimer = setTimeout(function () {
                    loadDataByDate();
                }, 500);
            }
        });
    }

    function loadDataByDate() {
        const dateRange = $("#DURATION_DATE").val();
        if (!dateRange)
            return;
        const array = splitting_the_date_range(dateRange);
        if (!array)
            return;

        const url = '/api/einvoice_api_v1/get_report';
        $.ajax({
            url: url,
            type: "POST",
            data: {START_DATE: array[0], END_DATE: array[1]},
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: (resp) => {
                let data = JSON.parse(resp);
                if (data.SUCCESS > 0) {
                    masterList = data.RS.filter(row => {
                        try {
                            if (!row.API_REQUEST_RAW) return true;
                            const payload = JSON.parse(row.API_REQUEST_RAW);
                            // Direct E-Way Bills contain supplyType at the top level
                            return payload && (payload.supplyType === undefined);
                        } catch (e) {
                            return true;
                        }
                    });
                    populatePartyFilter();
                    updateDataTable();
                } else {
                    masterList = [];
                    populatePartyFilter();
                    updateDataTable();
                }
            }
        });
    }

    function updateDataTable() {
        let table = $('.datatable').DataTable();
        table.clear();

        const selectedParty = $("#PARTY_FILTER").val();
        let filteredList = masterList;
        if (selectedParty) {
            filteredList = masterList.filter(row => row.BUYER_LEGAL_NAME === selectedParty);
        }

        for (let i = 0; i < filteredList.length; i++) {
            let rowData = filteredList[i];
            let newRow = [];

            newRow.push(i + 1);
            newRow.push(rowData.DOCUMENT_DATE);
            newRow.push(rowData.DOCUMENT_NUMBER);
            newRow.push(rowData.BUYER_LEGAL_NAME);
            newRow.push(rowData.BUYER_GSTIN);
            newRow.push(parseFloat(rowData.TOTAL_ASSESSABLE_VALUE || 0).toFixed(2));
            newRow.push(parseFloat(rowData.TOTAL_INVOICE_VALUE || 0).toFixed(2));
            newRow.push(rowData.SUPPLY_TYPE);
            newRow.push(rowData.REVERSE_CHARGE);
            newRow.push(rowData.IRN ? rowData.IRN.substring(0, 10) + '...' : '-');
            newRow.push(rowData.EWB_NO || "-");
            
            let statusClass = rowData.API_STATUS === 'SUCCESS' ? 'badge-success' : 'badge-warning';
            newRow.push(`<span class="badge ${statusClass}">${rowData.API_STATUS}</span>`);
            
            newRow.push(rowData.ACK_NO || "-");
            newRow.push(rowData.ACK_DATE || "-");

            let actionHtml = `
                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                    <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                </a>
                <ul class="dropdown-menu">
                    <li>
                        <a href="/einvoice/update/${rowData.UUID}" class="dropdown-item"><i class="fa fa-edit me-2 text-primary"></i>Update Invoice</a>
                    </li>`;

            if (rowData.API_STATUS === 'PENDING') {
                actionHtml += `
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="convertToEinvoice(${rowData.ID})"><i class="fa fa-plus-circle me-2 text-success"></i>Generate E-Invoice</a>
                    </li>`;
            }

            if (rowData.IRN && rowData.IRN.trim() !== '') {
                actionHtml += `
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="getIrnDetails(${rowData.ID})"><i class="fa fa-sync me-2 text-info"></i>Get IRN Details</a>
                    </li>`;
            }

            if (rowData.QR_CODE_URL) {
                actionHtml += `
                    <li>
                        <a href="javascript:void(0);" onclick="showQrCode('${rowData.QR_CODE_URL}')" class="dropdown-item"><i class="fa fa-qrcode me-2 text-dark"></i>View QR Code</a>
                    </li>`;
            }

            if (rowData.EINVOICE_PDF_URL) {
                actionHtml += `
                    <li>
                        <a href="${rowData.EINVOICE_PDF_URL}" target="_blank" class="dropdown-item"><i class="fa fa-download me-2 text-danger"></i>Download E-Invoice</a>
                    </li>`;
            }

            actionHtml += `</ul>`;
            newRow.push(actionHtml);

            table.row.add(newRow).draw(false).node();

            // Setup right align and center classes statically
            $(table.cell(i, 5).node()).addClass('text-end');
            $(table.cell(i, 6).node()).addClass('text-end');
            $(table.cell(i, 14).node()).addClass('text-center');
        }
        table.draw();

        // Update counters
        let totalTaxable = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_ASSESSABLE_VALUE) || 0), 0);
        let totalGrand = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_INVOICE_VALUE) || 0), 0);
        let totalTax = totalGrand - totalTaxable;

        $("#TOTAL_INVOICE").attr('data-count', filteredList.length);
        $("#TOTAL_TAXABLE").attr('data-count', totalTaxable.toFixed(2));
        $("#TOTAL_TAX").attr('data-count', totalTax.toFixed(2));
        $("#TOTAL_GRAND").attr('data-count', totalGrand.toFixed(2));

        if (typeof countersTimer === 'function') {
            countersTimer();
        } else {
            $('.counters').each(function () {
                $(this).text($(this).attr('data-count'));
            });
        }
    }

    function populatePartyFilter() {
        if (!masterList)
            return;
        const partySet = new Set(masterList.map(row => row.BUYER_LEGAL_NAME));
        const $partyFilter = $("#PARTY_FILTER");
        $partyFilter.empty().append('<option value="">All Parties</option>');
        Array.from(partySet).sort().forEach(name => {
            if (name) {
                $partyFilter.append(`<option value="${name}">${name}</option>`);
            }
        });
    }

    const convertToEinvoice = (id) => {
        $.ajax({
            url: "/api/einvoice_api_v1/convert_to_einvoice/" + id,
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
                if (typeof json.SALES_WORKFLOW_URL === 'string' && json.SALES_WORKFLOW_URL.startsWith('/gst_documents/sale_einvoice?')) {
                    window.location.assign(json.SALES_WORKFLOW_URL);
                    return;
                }
                if (json.SUCCESS == 1) {
                    Swal.fire({icon: "success", title: "Success", text: "Invoice converted to E-Invoice successfully."});
                    loadDataByDate();
                } else {
                    Swal.fire({icon: "error", title: "Error", text: json.MESSAGE || "Failed to convert invoice."});
                }
            }
        });
    }

    const getIrnDetails = (id) => {
        Swal.fire({
            title: 'Fetch IRN Details?',
            text: "This will sync the latest E-Invoice data from the IRP.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#6F42C1',
            cancelButtonColor: '#d33',
            confirmButtonText: '<i class="fa fa-sync me-2"></i>Yes, Fetch!',
            showLoaderOnConfirm: true,
            preConfirm: () => {
                return $.ajax({
                    url: "/api/einvoice_api_v1/get_irn_details/" + id,
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    dataType: 'json'
                }).then(res => {
                    if (typeof res.REGISTER_URL === 'string' && res.REGISTER_URL.startsWith('/gst_documents?')) {
                        window.location.assign(res.REGISTER_URL);
                        return false;
                    }
                    if (res.SUCCESS == 1) {
                        return res;
                    }
                    throw new Error(res.MESSAGE || 'Failed to fetch details');
                }).catch(error => {
                    Swal.showValidationMessage(`Error: ${error.message || error}`);
                });
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({icon: "success", title: "Success", text: "IRN Details synchronized successfully.", confirmButtonColor: '#6F42C1'}).then(() => {
                    loadDataByDate();
                });
            }
        });
    }

    const showQrCode = (url) => {
        Swal.fire({
            title: 'E-Invoice QR Code',
            imageUrl: url,
            imageWidth: 300,
            imageHeight: 300,
            imageAlt: 'QR Code',
            confirmButtonColor: '#6F42C1',
            confirmButtonText: 'Close'
        });
    }

    function generatePDF() {
        // Implementation for PDF generation
    }
</script>
