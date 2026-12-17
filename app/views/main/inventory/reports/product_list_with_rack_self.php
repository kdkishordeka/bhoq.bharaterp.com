<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Product List With Rack And Self</h4>
                    <h6>Manage your products</h6>
                </div>
            </div>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="bulk_update_btn"><i class="ti ti-circle-plus me-1"></i>bulk update</a>
            </div>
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
                                <th>Category</th>
                                <th>Sub Category</th>
                                <th>Unit</th>
                                <th>Rack</th>
                                <th>Self</th>
                                <th>Price</th>
                                <th>Stock</th>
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
    let isEdit = false;
    let currentTable;

    $(document).ready(() => {
        $(document).on("click", "#bulk_update_btn", changeDataTable);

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
                {
                    "data": null,
                    "render": function (data, type, row, meta) {
                        if (type === 'display') {
                            return meta.settings._iDisplayStart + meta.row + 1;
                        }
                        return '';
                    }
                },
                {"data": "ITEM_NAME", "defaultContent": ""},
                {"data": "GROUP_NAME", "defaultContent": ""},
                {"data": "CATEGORY_NAME", "defaultContent": ""},
                {"data": "UNIT", "defaultContent": ""},
                {
                    "data": null,
                    "render": (data, type, row) => isEdit ? `<input style="width: 100px;" type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" name="RACK_NO" id="RACK_NO_${row.INV_ID}" value="${row.RACK_NO === null ? '' : row.RACK_NO}"/>` : row.RACK_NO
                },
                {
                    "data": null,
                    "render": (data, type, row) => isEdit ? `<input style="width: 100px;" type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" name="SELF_NO" id="SELF_NO_${row.INV_ID}" value="${row.SELF_NO === null ? '' : row.SELF_NO}"/>` : row.SELF_NO
                },
                {
                    "data": null,
                    "className": "text-end",
                    "render": (data, type, row) => parseFloat(row.PRICE_WITH_TAX).toFixed(2)
                },
                {
                    "data": 'CLOSING_STOCK',
                    "render": (data, type, row) => formatStock(data, row)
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
                initializeEnterKeyNavigation();
            },
            "drawCallback": function () {
                initializeEnterKeyNavigation();
            }
        });
    });

    function initializeEnterKeyNavigation() {
        currentTable.off('keydown', 'input');

        currentTable.on('keydown', 'input', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const $row = $(this).closest('tr');
                const $inputs = $row.find('input');
                const currentIndex = $inputs.index(this);
                const rowData = currentTable.row($row).data();

                if (currentIndex < $inputs.length - 1) {
                    $inputs.eq(currentIndex + 1).focus().select();
                } else {
                    submitRowData(rowData.INV_ID);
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

    function submitRowData(itemId) {
        const rackNo = $('#RACK_NO_' + itemId).val();
        const selfNo = $('#SELF_NO_' + itemId).val();

        const data = {
            ID: itemId,
            RACK_NO: rackNo,
            SELF_NO: selfNo
        };

        $.ajax({
            url: '/api/product/bulk_rack_self_update',
            type: 'POST',
            data: data,
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: () => toastr.success('Updated!'),
            error: () => toastr.error('Failed!')
        });
    }

    const changeDataTable = () => {
        isEdit = !isEdit;
        currentTable.ajax.reload(null, false);
    };
</script>