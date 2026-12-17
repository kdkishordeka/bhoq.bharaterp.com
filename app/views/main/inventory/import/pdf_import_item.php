<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="page-title">
                <h4>Import Item Master From PDF</h4>
            </div>
            <div class="page-btn d-flex align-items-center">
                <button href="javascript:void(0);" id="LOAD_EXCEL_BTN" class="btn btn-added me-2">
                    <img src="/assets/img/icons/plus.svg" alt="img" class="me-1">Upload PDF
                </button>
            </div>
        </div>
        <div class="progress mb-3">
            <div id="progress-bar" class="progress-bar bg-success" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
        </div>
        <div class="card">

            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set">
                    <div class="search-input">
                        <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                    </div>
                </div>
                <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
                    <div class="dropdown">
                        <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
                            Active
                        </a>
                        <ul class="dropdown-menu  dropdown-menu-end p-3">
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item rounded-1">Active</a>
                            </li>
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item rounded-1">Inactive</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table datatable">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Process Info</th>
                                <th>File Type</th>
                                <th class="text-center">File</th>
                                <th class="text-center">Processing Status</th>
                                <th>Last Updated</th>
                                <th class="text-center">Item</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Actions</th>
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
                <div class="col-12">
                    <div class="form-group">
                        <label>	Upload pdf ot image File:</label>
                        <div class="image-upload">
                            <input type="file" name="file" id="excelUpload" accept=".pdf" style="height: 140px">
                            <div class="image-uploads">
                                <img src="/assets/img/icons/upload.svg" alt="img">
                                <h4>Drag and drop a file to upload</h4>
                                <small class="text-muted">Only PDF format is allowed.</small>
                            </div>
                        </div>
                    </div>
                </div>



                <div class="row">

                    <div class="col-12 mt-2">
                        <button type="button" class="btn btn-submit w-100" id="btnSubmit">Submit</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- end select excel sidebar -->
<?php require view_path . "/global/footer.php"; ?>

<script>

    let masterList = [];
    let currentStatus = 1;

    $(document).ready(() => {
        load_excel_sidebar();
        load_data();
        $('#btnSubmit').click(function () {
            uploadDocumentFile('excelUpload', 'btnSubmit');
        });
    });


    const load_excel_sidebar = () => {
        $("#LOAD_EXCEL_BTN").on("click", () => {
            $("#select_excel_sidebar").offcanvas("show");
        });
    };

    function uploadDocumentFile(fileInputId, submitButtonId) {
        const fileInput = $('#' + fileInputId)[0];
        const file = fileInput.files[0];

        if (!file) {
            alert("Please select a PDF file to upload.");
            return;
        }

        const allowedTypes = ['application/pdf'];
        if (!allowedTypes.includes(file.type)) {
            alert("Invalid file type. Only PDF files are allowed.");
            return;
        }

        const formData = new FormData();
        formData.append('file', file);

        const $submitButton = $('#' + submitButtonId);
        const $progressBar = $('#progress-bar');

        $.ajax({
            url: '/api/documents/fileUpload',
            type: 'POST',
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            data: formData,
            processData: false,
            contentType: false,
            xhr: function () {
                const xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener("progress", function (evt) {
                    if (evt.lengthComputable) {
                        const percent = Math.round((evt.loaded / evt.total) * 100);
                        $progressBar.css("width", percent + "%").attr("aria-valuenow", percent).text(percent + "%");
                    }
                }, false);
                return xhr;
            },
            beforeSend: function () {
                $submitButton.text('Uploading...').prop('disabled', true);
                $progressBar.css("width", "0%").attr("aria-valuenow", 0).text("0%");
            },
            success: function (response) {
                const json = JSON.parse(response);
                const success = parseInt(json.SUCCESS);
                if (success === 1) {
                    $("#select_excel_sidebar").offcanvas("hide");
               //     alert("Upload Successful!\nFile URL: " + json.RS.FILE_URL);
                    load_data(); // Reload table data
                } else {
                    alert("Upload Failed: " + json.MESSAGE);
                }
            },
            error: function (xhr, status, error) {
                alert("Error: " + error);
            },
            complete: function () {
                $submitButton.text('Submit').prop('disabled', false);
                $progressBar.css("width", "100%").attr("aria-valuenow", 100).text("100%");
            }
        });
    }


const load_data = () => {
    $.ajax({
        url: "/api/documents/itemlist",
        type: "GET",
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: (resp) => {
            let json = JSON.parse(resp);
            let success = parseInt(json.SUCCESS);
            masterList = success > 0 ? json.RS : [];
            updateDataTable();
        }
    });
};
const updateDataTable = () => {
    let table = $(".datatable").DataTable();
    table.clear();

    for (let i = 0; i < masterList.length; i++) {
        let data = masterList[i];
        if (currentStatus == data.IS_ACTIVE) {

            let statusBadge = data.IS_ACTIVE > 0
                ? `<span class="badge badge-success d-inline-flex align-items-center badge-xs"><i class="ti ti-point-filled me-1"></i>Active</span>`
                : `<span class="badge badge-danger d-inline-flex align-items-center badge-xs"><i class="ti ti-point-filled me-1"></i>Inactive</span>`;

            // Color mapping for processing status
            let statusColor = {
                'PENDING': 'warning',
                'PROCESSING': 'info',
                'COMPLETED': 'success',
                'FAILED': 'danger'
            };
            let processingStatus = `<span class="badge bg-${statusColor[data.PROCESSING_STATUS] || 'secondary'}">${data.PROCESSING_STATUS}</span>`;

            // Format timestamps
            let lastUpdated = new Date(parseInt(data.LAST_UPDATED) * 1000);
            let aiTimestamp = parseInt(data.LAST_UPDATED);
            aiTimestamp = isNaN(aiTimestamp) || aiTimestamp === 0 ? Date.now() : aiTimestamp * 1000; // fallback if invalid

            let aiUpdatedText = `<span class="last-updated" data-id="${data.ID}" data-status="${data.PROCESSING_STATUS}" data-timestamp="${aiTimestamp}">
                ${Math.floor((Date.now() - aiTimestamp) / 1000)} seconds ago
            </span>`;

            // Static format for LAST_UPDATED
            let lastUpdatedText = lastUpdated.toLocaleString("en-IN");

            let newRow = [
                i + 1,
                `<div class="d-flex align-items-start flex-column">
                    <span><strong>${data.PROCESS_TYPE}</strong></span>
                    <span class="small text-muted">${data.PROCESS_NOTE}</span>
                </div>`,
                `${data.FILE_TYPE}<br>${data.FILE_NAME}`,
                `<a href="${data.FILE_PATH}" target="_blank" class="btn btn-sm btn-primary">Open File</a>`,
                processingStatus,
                `<div>${lastUpdatedText}<br>${aiUpdatedText}</div>`,
                `${data.ITEM} Item`,
                statusBadge,
                `<div class="text-center">
                    <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                        <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a href="${data.FILE_PATH}" target="_blank" class="dropdown-item"><i data-feather="eye" class="info-img"></i> View</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_category_btn_click(${data.ID})"><i data-feather="edit" class="info-img"></i> Edit</a></li>    
                        <li><a href="javascript:void(0);" class="dropdown-item mb-0" onclick="${data.IS_ACTIVE > 0 ? `deactivate_item(${data.ID})` : `activate_item(${data.ID})`}"><i data-feather="trash-2" class="info-img"></i> ${data.IS_ACTIVE > 0 ? 'Deactivate' : 'Activate'}</a></li>                                
                    </ul>
                </div>`
            ];

            let rowNode = table.row.add(newRow).draw().node();
            $(rowNode).find('td').eq(0).addClass('text-center');
            $(rowNode).find('td').eq(4).addClass('text-center');
            $(rowNode).find('td').eq(6).addClass('text-center');
            $(rowNode).find('td').eq(7).addClass('text-center');
            $(rowNode).find('td').eq(8).addClass('text-center');
        }
    }

    table.draw();
    feather.replace();
};

setInterval(() => {
    $('.last-updated').each(function () {
        const status = $(this).attr('data-status');
        if (status === 'COMPLETED' || status === 'FAILED') return;

        const timestamp = parseInt($(this).attr('data-timestamp')); // already in ms
        if (!timestamp || isNaN(timestamp)) return;

        const now = Date.now();
        let secondsAgo = Math.floor((now - timestamp) / 1000);

        const display = secondsAgo < 60
            ? `${secondsAgo} seconds ago`
            : `${Math.floor(secondsAgo / 60)} minutes ago`;

        $(this).text(display);
    });
}, 1000);



function stopTimerById(id) {
    $(`.last-updated[data-id="${id}"]`).attr('data-status', 'COMPLETED');
}


</script>



