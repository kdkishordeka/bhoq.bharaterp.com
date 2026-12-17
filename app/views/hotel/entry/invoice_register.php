<?php require view_path . "/global/head.php"; ?>

<style>
    .invoice-kpi-card {
        border: 0;
        border-radius: 0px;
        margin-bottom: 10px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
    }
    .invoice-kpi-label {
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .invoice-kpi-value {
        color: #0f172a;
        font-size: 22px;
        font-weight: 800;
    }
    .invoice-filter-card {
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        margin-bottom: 10px;
    }
    .table td, .table th {
        vertical-align: middle;
    }
</style>


<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="row align-items-center">
                <div class="col">
                    <h3 class="fw-bold mb-1">Hotel Invoice Register</h3>
                    <p class="text-muted mb-0">Final bills created from checked-out hotel bookings.</p>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-secondary btn-sm" id="btn_export_invoice_csv">
                        <i class="ti ti-file-spreadsheet me-1"></i> Export CSV
                    </button>
                    <button class="btn btn-primary btn-sm" onclick="reloadInvoiceRegister()">
                        <i class="ti ti-refresh me-1"></i> Refresh
                    </button>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-3 col-md-6">
                <div class="card invoice-kpi-card">
                    <div class="card-body">
                        <div class="invoice-kpi-label">Invoices</div>
                        <div class="invoice-kpi-value" id="kpi_invoice_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card invoice-kpi-card">
                    <div class="card-body">
                        <div class="invoice-kpi-label">Invoice Total</div>
                        <div class="invoice-kpi-value" id="kpi_invoice_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card invoice-kpi-card">
                    <div class="card-body">
                        <div class="invoice-kpi-label">Collection</div>
                        <div class="invoice-kpi-value" id="kpi_collection_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card invoice-kpi-card">
                    <div class="card-body">
                        <div class="invoice-kpi-label">Balance</div>
                        <div class="invoice-kpi-value" id="kpi_balance_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card invoice-filter-card">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">From Date</label>
                        <input type="date" class="form-control" id="filter_from_date">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">To Date</label>
                        <input type="date" class="form-control" id="filter_to_date">
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-dark w-100" onclick="reloadInvoiceRegister()">
                            <i class="ti ti-filter me-1"></i> Apply Filter
                        </button>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-outline-secondary w-100" onclick="clearInvoiceFilters()">
                            <i class="ti ti-x me-1"></i> Clear
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="invoice_register_table">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Invoice</th>
                                <th>Booking</th>
                                <th>Guest</th>
                                <th>Stay</th>
                                <th class="text-end">Invoice Total</th>
                                <th class="text-end">Collection</th>
                                <th class="text-end">Balance</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>



<?php require view_path . "/global/footer.php"; ?>

<script src="/assets/js/jquery.dataTables.min.js"></script>
<script src="/assets/js/dataTables.bootstrap5.min.js"></script>

<script>
let invoiceRegisterTable = null;
let invoiceRegisterRows = [];

const formatInvoiceMoney = (amount) => {
    return 'Rs ' + (parseFloat(amount) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};

const escapeInvoiceHtml = (value) => {
    return String(value === null || value === undefined ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
};

const updateInvoiceSummary = (summary) => {
    summary = summary || {};
    $('#kpi_invoice_count').text(summary.invoice_count || 0);
    $('#kpi_invoice_total').text(formatInvoiceMoney(summary.invoice_total || 0));
    $('#kpi_collection_total').text(formatInvoiceMoney(summary.collection_total || 0));
    $('#kpi_balance_total').text(formatInvoiceMoney(summary.balance_total || 0));
};

const initInvoiceRegister = () => {
    invoiceRegisterTable = $('#invoice_register_table').DataTable({
        processing: true,
        serverSide: true,
        pageLength: 25,
        ajax: {
            url: '/api/bookings/invoice_register',
            type: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            data: function(d) {
                d.from_date = $('#filter_from_date').val() || '';
                d.to_date = $('#filter_to_date').val() || '';
                return JSON.stringify(d);
            },
            dataSrc: function(json) {
                invoiceRegisterRows = json.data || [];
                updateInvoiceSummary(json.SUMMARY || {});
                return invoiceRegisterRows;
            }
        },
        columns: [
            {
                data: null,
                render: function(data, type, row, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                }
            },
            {
                data: null,
                render: function(row) {
                    return '<strong>' + escapeInvoiceHtml(row.VCH_NO || '') + '</strong><small class="d-block text-muted">' + escapeInvoiceHtml(row.INVOICE_DATE || '') + '</small>';
                }
            },
            {
                data: null,
                render: function(row) {
                    return '<strong>' + escapeInvoiceHtml(row.BOOKING_CODE || '') + '</strong><small class="d-block text-muted">' + escapeInvoiceHtml(row.BOOKING_STATUS || '') + '</small>';
                }
            },
            {
                data: null,
                render: function(row) {
                    return '<strong>' + escapeInvoiceHtml(row.CUSTOMER_NAME || '') + '</strong><small class="d-block text-muted">' + escapeInvoiceHtml(row.MOBILE_NUMBER || '') + '</small>';
                }
            },
            {
                data: null,
                render: function(row) {
                    return escapeInvoiceHtml(row.CHECK_IN_DATE || '') + '<br>' + escapeInvoiceHtml(row.CHECK_OUT_DATE || '') + '<small class="d-block text-muted">Room: ' + escapeInvoiceHtml(row.ROOM_NUMBERS || '-') + '</small>';
                }
            },
            {
                data: 'INVOICE_TOTAL',
                className: 'text-end',
                render: function(value) {
                    return formatInvoiceMoney(value);
                }
            },
            {
                data: 'NET_COLLECTION',
                className: 'text-end',
                render: function(value, type, row) {
                    let html = formatInvoiceMoney(value);
                    if (parseFloat(row.REFUND_TOTAL || 0) > 0) {
                        html += '<small class="d-block text-danger">Refund ' + formatInvoiceMoney(row.REFUND_TOTAL) + '</small>';
                    }
                    return html;
                }
            },
            {
                data: 'BALANCE_AMOUNT',
                className: 'text-end',
                render: function(value) {
                    const balance = parseFloat(value || 0);
                    const cls = balance > 0 ? 'text-danger fw-bold' : 'text-success fw-bold';
                    return '<span class="' + cls + '">' + formatInvoiceMoney(balance) + '</span>';
                }
            },
            {
                data: null,
                className: 'text-center',
                orderable: false,
                render: function(row) {
                    return `
                        <div class="dropdown">
                            <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown">
                                <i class="ti ti-dots-vertical"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="/hmbooking/invoice/${row.BOOKING_ID}/final" target="_blank"><i class="ti ti-printer me-2"></i>Print Final Bill</a></li>
                                <li><a class="dropdown-item" href="/hmbooking?id=${row.BOOKING_ID}"><i class="ti ti-file-description me-2"></i>Booking Details</a></li>
                            </ul>
                        </div>
                    `;
                }
            }
        ]
    });
};

const reloadInvoiceRegister = () => {
    if (invoiceRegisterTable) {
        invoiceRegisterTable.ajax.reload();
    }
};

const clearInvoiceFilters = () => {
    $('#filter_from_date').val('');
    $('#filter_to_date').val('');
    reloadInvoiceRegister();
};

const exportInvoiceRegisterCsv = () => {
    const rows = invoiceRegisterRows || [];
    if (!rows.length) {
        if (window.toastr) toastr.warning('No invoice rows available to export.');
        return;
    }
    const escapeCsv = (value) => {
        value = String(value === null || value === undefined ? '' : value);
        return '"' + value.replace(/"/g, '""') + '"';
    };
    const csv = [
        ['Invoice No', 'Invoice Date', 'Booking Code', 'Guest', 'Mobile', 'Rooms', 'Check In', 'Check Out', 'Invoice Total', 'Collection', 'Refund', 'Balance']
    ];
    rows.forEach(function(row) {
        csv.push([
            row.VCH_NO || '',
            row.INVOICE_DATE || '',
            row.BOOKING_CODE || '',
            row.CUSTOMER_NAME || '',
            row.MOBILE_NUMBER || '',
            row.ROOM_NUMBERS || '',
            row.CHECK_IN_DATE || '',
            row.CHECK_OUT_DATE || '',
            parseFloat(row.INVOICE_TOTAL || 0).toFixed(2),
            parseFloat(row.NET_COLLECTION || 0).toFixed(2),
            parseFloat(row.REFUND_TOTAL || 0).toFixed(2),
            parseFloat(row.BALANCE_AMOUNT || 0).toFixed(2)
        ]);
    });
    const blob = new Blob([csv.map(function(line) { return line.map(escapeCsv).join(','); }).join('\n')], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'hotel_invoice_register.csv';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};

$(document).ready(function() {
    initInvoiceRegister();
    $('#btn_export_invoice_csv').on('click', exportInvoiceRegisterCsv);
});
</script>

