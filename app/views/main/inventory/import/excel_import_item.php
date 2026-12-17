<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="page-title">
                <h4>Import Item Master</h4>
            </div>
            <div class="page-btn d-flex align-items-center">
                <button href="javascript:void(0);" id="LOAD_EXCEL_BTN" class="btn btn-added me-2">
                    <img src="/assets/img/icons/plus.svg" alt="img" class="me-1">Load Excel
                </button>
                <button href="javascript:void(0);" id="ADD_BTN" class="btn btn-added" disabled="true">
                    <img src="/assets/img/icons/plus.svg" alt="img" class="me-1">Import Items
                </button>
            </div>
        </div>
        <div class="progress mb-3">
            <div id="progress-bar" class="progress-bar bg-success" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table" id="dataTable">
                        <thead>
                            <tr>
                                <th>Sl No</th>
                                <th>Item Code</th>
                                <th>Item Name</th>
                                <th>Packing</th>
                                <th>HSN</th>
                                <th>Tax%</th>
                                <th>Cess%</th>
                                <th>Group</th>
                                <th>Category</th>
                                <th>MRP</th>
                                <th>Pr. Price</th>
                                <th>Sl. Price</th>
                                <th>Unit</th>
                                <th>Alt Unit</th>
                                <th>Conv</th>
                                <th>Batch No</th>
                                <th>Exp Date</th>
                                <th>Stock</th>
                            </tr>
                        </thead>
                        <tbody id="excelData">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<!--start select excel sidebar -->
<div class="sidebar-themesettings offcanvas offcanvas-end" id="select_excel_sidebar">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Excel Import</h3>
            <p class="text-light">Select Excel</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
    <div class="themecard-body offcanvas-body">
        <div class="col-12">
            <div class="row">
                <div class="col-12 mt-4">
                    <div class="form-group">
                        <label>	Upload Excel File:</label>
                        <div class="image-upload">
                            <input type="file" id="excelUpload" accept=".xls,.xlsx" style="height: 140px">
                            <div class="image-uploads">
                                <img src="/assets/img/icons/upload.svg" alt="img">
                                <h4>Drag and drop a file to upload</h4>
                                <small class="text-muted">Only .xls format is allowed.</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="form-group">
                        <a class="btn btn-submit w-100" id="download_sample_btn">Download Sample File</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- end select excel sidebar -->
<?php require view_path . "/global/footer.php"; ?>

<script>
    let sample_item_list = [];
    let item_list = [];
    let inc_per = 0;
    let prog = 0;

    $(document).ready(() => {
        console.log(inc_per);
        load_excel_sidebar();
        excel_upload_event();
        import_item_list();
        download_sample_event();
    });

    const import_item_list = async () => {
        $("#ADD_BTN").on("click", async () => {
            if (item_list.length > 0) {
                console.log("Importing items...");
                toastr.info("Import process started. Please wait...", "Info");

                inc_per = 100 / item_list.length;
                prog = 0;

                $('#ADD_BTN').prop('disabled', true);

                for (let i = 0; i < item_list.length; i++) {
                    await insert_to_server(item_list[i]);
                }

                toastr.success("All items have been successfully imported!", "Success");
            } else {
                toastr.error("No items to import. Please load an Excel file first!", "Error");
            }
        });
    };

    const insert_to_server = async (item) => {
        try {
            const resp = await $.ajax({
                url: '/api/product/excel_import_item',
                type: 'POST',
                data: item,
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            let json = JSON.parse(resp);
            let success = parseInt(json.SUCCESS);
            if (success === 1) {
                prog = prog + inc_per;
                console.log(item.ITEM_NAME + " insert successfully!");
            } else if (success === 2) {
                prog = prog + inc_per;
                console.log(item.ITEM_NAME + " update successfully!");
            }
            updateProgressBar(prog);
        } catch (e) {
            console.error(`Error checking ${item.val1} item:`, e);
        }
    };

    const load_excel_sidebar = () => {
        $("#LOAD_EXCEL_BTN").on("click", () => {
            $("#select_excel_sidebar").offcanvas("show");
        });
    };

    const excel_upload_event = () => {
        $('#excelUpload').on('change', function (e) {
            const file = e.target.files[0];
            if (file) {
                const fileExtension = file.name.split('.').pop().toLowerCase();
                if (fileExtension !== 'xls' && fileExtension !== 'xlsx') {
                    alert('Invalid file format. Please upload a .xls or .xlsx file.');
                    $(this).val(''); // Reset input
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (event) {
                    const data = event.target.result;
                    let workbook;

                    try {
                        if (fileExtension === 'xls') {
                            // Handle .xls file (older Excel format)
                            workbook = XLSX.read(data, {type: 'binary'});
                        } else {
                            // Handle .xlsx file (modern Excel format)
                            workbook = XLSX.read(data, {type: 'array'});
                        }

                        workbook.SheetNames.forEach(sheetName => {
                            const sheetData = XLSX.utils.sheet_to_json(workbook.Sheets[sheetName], {header: 1});
                            if (sheetData.length) {
                                populateItemList(sheetData);
                                displayData(sheetData);
                            }
                        });
                    } catch (error) {
                        console.error('Error reading Excel file:', error);
                        alert('An error occurred while processing the file.');
                    }
                };

                if (fileExtension === 'xls') {
                    reader.readAsBinaryString(file); // .xls files require binary string reading
                } else {
                    reader.readAsArrayBuffer(file); // .xlsx files should be read as ArrayBuffer
                }
            }
        });
    };


    const populateItemList = (sheetData) => {
        // Clear the existing item_list
        item_list = [];

        // Start from the second row (index 1) to skip headers
        for (let i = 1; i < sheetData.length; i++) {
            const row = sheetData[i];
            if (row.length > 0) {
                item_list.push({
                    ITEM_CODE: row[0] || '',
                    ITEM_NAME: row[1] || '',
                    PACKING: parseInt(row[2]) || 0,
                    HSN: row[3] || '',
                    TAX: parseFloat(row[4]) || 0.00,
                    CESS: parseFloat(row[5]) || 0.00,
                    GROUP_NAME: row[6] || '',
                    CATEGORY: row[7] || '',
                    MRP: parseFloat(row[8]) || 0.00,
                    PURCHASE: parseFloat(row[9]) || 0.00,
                    SALE: parseFloat(row[10]) || 0.00,
                    UNIT: row[11] || '',
                    ALT_UNIT: row[12] || '',
                    SUBUNIT_VALUE: parseInt(row[13]) || 0,
                    BATCH_NO: row[14] || '',
                    EXP_DATE: row[15] || '',
                    STOCK: parseInt(row[16]) || 0
                });
            }
        }
    };

    function displayData(sheetData) {
        let table = '';

        for (let i = 1; i < sheetData.length; i++) {
            const row = sheetData[i];
            table += '<tr>';
            table += `<td>${i}</td>`;
            row.forEach(cell => {
                table += `<td>${cell}</td>`;
            });
            table += '</tr>';
        }
        $('#excelData').html(table);
        $("#select_excel_sidebar").offcanvas("hide");
        $("#LOAD_EXCEL_BTN").prop("disabled", true);
        $("#ADD_BTN").prop("disabled", false);
    }

    const updateProgressBar = (progress) => {
        var $progressBar = $('.progress-bar');
        $progressBar.css('width', progress + '%');
        $progressBar.attr('aria-valuenow', progress);
        $progressBar.text(progress.toFixed(2) + '%');
    };

    const download_sample_event = () => {
        const $btn = $("#download_sample_btn");

        $("#download_sample_btn").on("click", () => {
            const origHtml = $btn.html();
            $btn.prop("disabled", true)
                    .data("orig-html", origHtml)
                    .html(`<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Preparing…`);

            $.ajax({
                url: "/api/product/load_sample_items",
                type: "GET",
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    const success = parseInt(json.SUCCESS);
                    if (success === 0) {
                        toastr.warning("Please create at least one item in your item list.");
                        return;
                    }
                    sample_item_list = json.RS;
                    exportTableToExcel();
                },
                error: () => {
                    toastr.warning("Failed to load sample items. Please try again.");
                },
                complete: () => {
                    $btn.prop("disabled", false)
                            .html($btn.data("orig-html"));
                }
            });
        });
    };

    const exportTableToExcel = () => {
        const rows = sample_item_list.map((item) => ({
                'CODE': item.ITEM_CODE,
                'ITEM NAME': item.ITEM_NAME,
                'PACKING': item.PACKING,
                'HSN CODE': item.HSN_CODE,
                'TAX%': (parseFloat(item.TAX_PERCENTAGE) || 0).toFixed(2),
                'CESS%': (parseFloat(item.CESS_PERCENTAGE) || 0).toFixed(2),
                'GROUP': item.GROUP_NAME,
                'CATEGORY': item.CATEGORY_NAME,
                'MRP': (parseFloat(item.MRP_SU) || 0).toFixed(2),
                'PURCHASE PRICE': (parseFloat(item.COST_WITH_TAX) || 0).toFixed(2),
                'SALE PRICE': (parseFloat(item.PRICE_WITH_TAX) || 0).toFixed(2),
                'UNIT': item.UNIT,
                'ALT-UNIT': item.ALT_UNIT,
                'CONVERSION': item.UNIT_CONVERSION,
                'BATCH NO': item.BATCH_NO,
                'EXPIRY': safeMillisToMMYYYY((item.EXP_DATE || 0) * 1000),
                'STOCK': item.CLOSING_STOCK
            }));

        if (!rows.length) {
            toastr.warning("No rows to export.");
            return;
        }

        const worksheet = XLSX.utils.json_to_sheet(rows);
        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "sheet");

        const fileName = `sample_item_list_${_nowStamp()}.xlsx`;
        XLSX.writeFile(workbook, fileName);
    };

    const _nowStamp = () => {
        const d = new Date();
        const p = n => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}_${p(d.getHours())}:${p(d.getMinutes())}`;
    };
</script>

