<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="page-title">
                <h4>Day Book</h4>
                <h6>Daily Transaction Record</h6>
            </div>
            <div class="page-btn d-flex align-items-center">
                 <div class="input-group me-3" style="width: 300px;">
                    <span class="input-group-text">From</span>
                     <input type="date" class="form-control" id="start_date" value="<?= date('Y-m-d') ?>">
                    <span class="input-group-text">To</span>
                    <input type="date" class="form-control" id="end_date" value="<?= date('Y-m-d') ?>">
                 </div>
                 <a href="javascript:void(0);" class="btn btn-primary me-2" onclick="loadDayBook()"><i class="ti ti-filter me-2"></i>Filter</a>
                 <a href="javascript:void(0);" class="btn btn-secondary" onclick="window.print()"><i class="ti ti-printer me-2"></i>Print</a>
            </div>
        </div>
        
        <!-- Summary Stats for the Day/Period -->
        <div class="row">
             <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4">
                    <div class="card-body">
                        <h3 class="text-white" id="day_count">0</h3>
                        <p class="text-white">Total Vouchers</p>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-success mb-4">
                    <div class="card-body">
                        <h3 class="text-white" id="day_total">0.00</h3>
                        <p class="text-white">Total Value</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable" id="daybook_table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Particulars</th>
                                <th>Vch Type</th>
                                <th>Vch No</th>
                                <th class="text-end">Debit Amount</th>
                                <th class="text-end">Credit Amount</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>

<script>
    $(document).ready(() => {
        loadDayBook();
    });

    const loadDayBook = () => {
        $.ajax({
            url: "/api/acvoucher/get_day_book",
            type: "POST",
            data: {
                START_DATE: $('#start_date').val(),
                END_DATE: $('#end_date').val()
            },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (json.SUCCESS >= 0) {
                    renderDayBook(json.RS);
                } else {
                    toastr.error(json.MESSAGE, "Error");
                }
            },
            error: () => toastr.error("Failed to load data", "Error")
        });
    };

    const renderDayBook = (data) => {
        if ($.fn.DataTable.isDataTable('#daybook_table')) $('#daybook_table').DataTable().destroy();

        let html = '';
        let totalVal = 0;
        
        data.forEach(row => {
            let amount = parseFloat(row.TOTAL_AMOUNT || 0);
            totalVal += amount;
            
            let date = moment(parseInt(row.LONGDATE)).format('DD-MM-YYYY');
            let type = row.VCH_TYPE;
            
            // Badge Color Logic
            let badgeClass = 'bg-secondary';
            if(type === 'SALES') badgeClass = 'bg-success';
            else if(type === 'PURCHASE') badgeClass = 'bg-primary';
            else if(type === 'PAYMENT') badgeClass = 'bg-danger';
            else if(type === 'RECEIPT') badgeClass = 'bg-info';
            
            // Debit/Credit Column Logic
            // Simplified: Receipt/Sales -> Credit? No, depends on perspective.
            // Let's just show Amount for now. In a true T-format Day Book:
            // Receipts (Incoming) -> Debit side of Cash Book (Technically). 
            // Payments (Outgoing) -> Credit side of Cash Book.
            // But this is a Voucher List.
            
            let dr = 0, cr = 0;
            // Rough heuristic for column placement to look like a Register
            if (['PAYMENT', 'PURCHASE', 'DEBIT NOTE'].includes(type)) {
                 dr = amount; 
            } else {
                 cr = amount;
            }
            
            html += `<tr>
                <td>${date}</td>
                <td>
                    <span class="fw-bold text-dark">${row.PARTICULARS}</span>
                    ${row.NOTES ? `<br><small class="text-muted"><i class="ti ti-notes me-1"></i>${row.NOTES}</small>` : ''}
                </td>
                <td><span class="badge ${badgeClass}">${type}</span></td>
                <td>${row.VCH_NO}</td>
                <td class="text-end">${dr > 0 ? formatMoney(dr) : '-'}</td>
                <td class="text-end">${cr > 0 ? formatMoney(cr) : '-'}</td>
                <td>
                    <a href="/voucher/view?id=${row.ID}" class="btn btn-sm btn-white text-primary"><i class="ti ti-eye"></i></a>
                </td>
            </tr>`;
        });
        
        $('#daybook_table tbody').html(html);
        
        $('#day_count').text(data.length);
        $('#day_total').text(formatCurrency(totalVal));

        if (data.length > 0) {
            $('#daybook_table').DataTable({
                "pageLength": 50,
                "ordering": true
            });
        }
    };

    const formatMoney = (amount) => {
        return parseFloat(amount).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    };
    
    const formatCurrency = (amount) => {
        return '₹ ' + formatMoney(amount);
    };
</script>
