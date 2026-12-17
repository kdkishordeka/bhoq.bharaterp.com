<?php
require view_path . "/global/head.php";

$page_name = "Sale";
$canOpenGstRegister = (Session::isAdmin() || Session::admin_access()) && Module::getStatus(Module::EWAYBILL);
?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Legacy E-Way Bill Report</h4>
                    <h6>Review E-Way Bills submitted through the previous workflow</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <?php if ($canOpenGstRegister) { ?>
                    <li class="me-2">
                        <a href="/gst_documents?environment=production" class="btn btn-outline-primary">GST Document Register</a>
                    </li>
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
                    <p>Total E-Way Bills</p>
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
                                <th>EWB No</th>
                                <th>EWB Date</th>
                                <th>Transporter</th>
                                <th>Vehicle No</th>
                                <th>Valid Till</th>
                                <th>Status</th>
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
                            if (!row.API_REQUEST_RAW) return false;
                            const payload = JSON.parse(row.API_REQUEST_RAW);
                            // Direct E-Way Bills contain supplyType at the top level
                            return payload && (payload.supplyType !== undefined);
                        } catch (e) {
                            return false;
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
            newRow.push(rowData.EWB_NO || rowData.EWAY_BILL_NO || "-");
            newRow.push(rowData.EWB_DATE || rowData.EWAY_BILL_DATE || "-");
            newRow.push(rowData.TRANSPORTER_NAME || "-");
            newRow.push(rowData.VEHICLE_NO || "-");
            newRow.push(rowData.EWB_VALID_TILL || rowData.EWAY_BILL_VALID_TILL || "-");
            
            let statusClass = rowData.API_STATUS === 'SUCCESS' ? 'badge-success' : 'badge-warning';
            newRow.push(`<span class="badge ${statusClass}">${rowData.API_STATUS}</span>`);

            let ewbNumber = rowData.EWB_NO || rowData.EWAY_BILL_NO || "";
            let invoiceId = rowData.INVOICE_ID || rowData.ID;
            let isCancelled = (rowData.EWB_STATUS === 'CANCELLED' || rowData.EWAY_BILL_STATUS === 'CANCELLED');

            let actionHtml = `
                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                    <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                </a>
                <ul class="dropdown-menu">`;

            if (ewbNumber && !isCancelled) {
                actionHtml += `
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="updatePartBPrompt(${invoiceId}, '${ewbNumber}')"><i class="fa fa-truck me-2 text-info"></i>Update Vehicle (Part-B)</a>
                    </li>
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="extendValidityPrompt(${invoiceId}, '${ewbNumber}')"><i class="fa fa-clock-o me-2 text-warning"></i>Extend Validity</a>
                    </li>
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item text-danger" onclick="cancelEwaybillPrompt(${invoiceId}, '${ewbNumber}')"><i class="fa fa-times-circle me-2 text-danger"></i>Cancel E-Way Bill</a>
                    </li>`;
            } else if (!ewbNumber) {
                actionHtml += `
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="convertToEwaybill(${invoiceId})"><i class="fa fa-plus-circle me-2 text-success"></i>Generate E-Way Bill</a>
                    </li>`;
            }

            if (rowData.EWAY_BILL_PDF_URL || rowData.EWAYBILL_PDF_URL) {
                let pdfUrl = rowData.EWAY_BILL_PDF_URL || rowData.EWAYBILL_PDF_URL;
                actionHtml += `
                    <li>
                        <a href="${pdfUrl}" target="_blank" class="dropdown-item"><i class="fa fa-download me-2 text-primary"></i>Download E-Way Bill</a>
                    </li>`;
            }

            actionHtml += `</ul>`;
            newRow.push(actionHtml);

            table.row.add(newRow).draw(false).node();

            // Setup right align and center classes statically
            $(table.cell(i, 5).node()).addClass('text-end');
            $(table.cell(i, 6).node()).addClass('text-end');
            $(table.cell(i, 13).node()).addClass('text-center');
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

    const convertToEwaybill = (id) => {
        Swal.fire({
            title: "Generating E-Way Bill...",
            text: "Connecting to NIC portal...",
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });
        $.ajax({
            url: "/api/ewaybill/generateEwayBill/" + id,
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
                let json = {};
                try { json = (typeof resp === 'object') ? resp : JSON.parse(resp); } catch(e) { json = { SUCCESS: 0, MESSAGE: resp }; }
                if (parseInt(json.SUCCESS) > 0) {
                    Swal.fire({icon: "success", title: "Generated!", text: json.MESSAGE || "E-Way Bill generated successfully."});
                    loadDataByDate();
                } else {
                    Swal.fire({icon: "error", title: "Generation Failed", text: json.MESSAGE || "Failed to generate E-Way Bill."});
                }
            },
            error: () => {
                Swal.fire({icon: "error", title: "Error", text: "Network error occurred."});
            }
        });
    }

    function cancelEwaybillPrompt(id, ewbNo) {
        Swal.fire({
            title: 'Cancel E-Way Bill?',
            html: `
                <div class="text-start">
                    <p class="mb-2"><strong>E-Way Bill:</strong> <span class="text-primary">${ewbNo}</span></p>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Cancellation Reason</label>
                        <select id="swal_cancel_reason" class="form-select">
                            <option value="1">1 - Duplicate</option>
                            <option value="2" selected>2 - Order Cancelled</option>
                            <option value="3">3 - Data Entry Error</option>
                            <option value="4">4 - Others</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold">Remarks</label>
                        <input type="text" id="swal_cancel_remarks" class="form-control" value="Order Cancelled by user" placeholder="Reason for cancellation">
                    </div>
                    <div class="alert alert-warning py-1 small mb-0">
                        <i class="fa fa-exclamation-triangle me-1"></i> E-Way Bill cancellation on Government portal is permanent (within 24 hours of generation).
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Yes, Cancel on Portal',
            confirmButtonColor: '#d33',
            showLoaderOnConfirm: true,
            preConfirm: () => {
                const reasonCode = document.getElementById('swal_cancel_reason').value;
                const remarks = document.getElementById('swal_cancel_remarks').value;
                return $.ajax({
                    url: '/api/ewaybill/cancelEwayBill/' + id,
                    type: 'POST',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    data: {
                        cancelRsnCode: reasonCode,
                        cancelRmrk: remarks
                    }
                }).then(resp => {
                    let json = typeof resp === 'object' ? resp : JSON.parse(resp);
                    if (parseInt(json.SUCCESS) <= 0) {
                        throw new Error(json.MESSAGE || 'Cancellation failed on portal');
                    }
                    return json;
                }).catch(err => {
                    Swal.showValidationMessage(err.message || 'Request failed');
                });
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    icon: 'success',
                    title: 'Cancelled!',
                    text: result.value.MESSAGE || 'E-Way Bill has been cancelled on Government portal.'
                });
                loadDataByDate();
            }
        });
    }

    function updatePartBPrompt(id, ewbNo) {
        Swal.fire({
            title: 'Update Vehicle (Part-B)',
            html: `
                <div class="text-start">
                    <p class="mb-2"><strong>E-Way Bill:</strong> <span class="text-primary">${ewbNo}</span></p>
                    <div class="mb-2">
                        <label class="form-label fw-bold">Vehicle Number</label>
                        <input type="text" id="swal_vehicle_no" class="form-control text-uppercase" placeholder="e.g. MH04AB1234">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold">From Place / City</label>
                        <input type="text" id="swal_from_place" class="form-control" placeholder="e.g. Mumbai">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold">Reason Code</label>
                        <select id="swal_partb_reason" class="form-select">
                            <option value="1" selected>1 - Transshipment</option>
                            <option value="2">2 - Vehicle Breakdown</option>
                            <option value="3">3 - Not Updated Earlier</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold">Transporter Doc / LR No (Optional)</label>
                        <input type="text" id="swal_doc_no" class="form-control" placeholder="LR Number">
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Update on Portal',
            showLoaderOnConfirm: true,
            preConfirm: () => {
                const vehicleNo = document.getElementById('swal_vehicle_no').value.trim();
                const fromPlace = document.getElementById('swal_from_place').value.trim();
                const reasonCode = document.getElementById('swal_partb_reason').value;
                const docNo = document.getElementById('swal_doc_no').value.trim();
                if (!vehicleNo) {
                    Swal.showValidationMessage('Vehicle number is required');
                    return false;
                }
                return $.ajax({
                    url: '/api/ewaybill/update_part_b/' + id,
                    type: 'POST',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    data: {
                        ewbNo: ewbNo,
                        vehicleNo: vehicleNo,
                        fromPlace: fromPlace || 'Current Location',
                        reasonCode: reasonCode,
                        transDocNo: docNo
                    }
                }).then(resp => {
                    let json = typeof resp === 'object' ? resp : JSON.parse(resp);
                    if (parseInt(json.SUCCESS) <= 0) {
                        throw new Error(json.MESSAGE || 'Vehicle update failed on portal');
                    }
                    return json;
                }).catch(err => {
                    Swal.showValidationMessage(err.message || 'Request failed');
                });
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    icon: 'success',
                    title: 'Updated!',
                    text: result.value.MESSAGE || 'Vehicle details updated successfully.'
                });
                loadDataByDate();
            }
        });
    }

    function extendValidityPrompt(id, ewbNo) {
        Swal.fire({
            title: 'Extend E-Way Bill Validity',
            html: `
                <div class="text-start">
                    <p class="mb-2"><strong>E-Way Bill:</strong> <span class="text-primary">${ewbNo}</span></p>
                    <div class="mb-2">
                        <label class="form-label fw-bold">Vehicle Number</label>
                        <input type="text" id="swal_ext_vehicle" class="form-control text-uppercase" placeholder="Current Vehicle No">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold">Current Place</label>
                        <input type="text" id="swal_ext_place" class="form-control" placeholder="Current location">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold">Current Pincode</label>
                        <input type="text" id="swal_ext_pincode" class="form-control" placeholder="6-digit Pincode">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold">Remaining Distance (KM)</label>
                        <input type="number" id="swal_ext_dist" class="form-control" placeholder="Remaining KM">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold">Extension Reason</label>
                        <select id="swal_ext_reason" class="form-select">
                            <option value="1" selected>1 - Natural Calamity</option>
                            <option value="2">2 - Law and Order Issue</option>
                            <option value="4">4 - Transshipment Delay</option>
                            <option value="5">5 - Accident</option>
                            <option value="99">99 - Others</option>
                        </select>
                    </div>
                    <div class="alert alert-info py-1 small mb-0">
                        <i class="fa fa-info-circle me-1"></i> Validity can be extended strictly within 8 hours before or after expiry time.
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Extend on Portal',
            showLoaderOnConfirm: true,
            preConfirm: () => {
                const vehicleNo = document.getElementById('swal_ext_vehicle').value.trim();
                const fromPlace = document.getElementById('swal_ext_place').value.trim();
                const fromPincode = document.getElementById('swal_ext_pincode').value.trim();
                const remainingDist = document.getElementById('swal_ext_dist').value.trim();
                const reasonCode = document.getElementById('swal_ext_reason').value;
                if (!fromPlace || !fromPincode || !remainingDist) {
                    Swal.showValidationMessage('Place, Pincode, and Remaining Distance are required');
                    return false;
                }
                return $.ajax({
                    url: '/api/ewaybill/extend_validity/' + id,
                    type: 'POST',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    data: {
                        ewbNo: ewbNo,
                        vehicleNo: vehicleNo,
                        fromPlace: fromPlace,
                        fromPincode: fromPincode,
                        remainingDistance: remainingDist,
                        extnRsnCode: reasonCode
                    }
                }).then(resp => {
                    let json = typeof resp === 'object' ? resp : JSON.parse(resp);
                    if (parseInt(json.SUCCESS) <= 0) {
                        throw new Error(json.MESSAGE || 'Validity extension failed on portal');
                    }
                    return json;
                }).catch(err => {
                    Swal.showValidationMessage(err.message || 'Request failed');
                });
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    icon: 'success',
                    title: 'Extended!',
                    text: result.value.MESSAGE || 'E-Way Bill validity extended successfully.'
                });
                loadDataByDate();
            }
        });
    }

    function generatePDF() {
        // Implementation for PDF generation
    }
</script>
