<!DOCTYPE html>
<html lang="en">
    <head>
        <!-- Meta Tags -->
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="Free GST Billing & Accounting Software for small businesses. Billing Software. Accounting Software. GST & more. Download Now. Learn More">
        <meta name="keywords" content="free billing software, best gst accounting software, billing software, gST billing software, billing software for gst, billing software with gst, gst bill software, software for gst billing, gst billing software free download, gst billing software free, free gst billing software, billing software free, gst billing">
        <meta name="author" content="OPENLOGIC">
        <meta name="robots" content="index, follow">
        <title>Best Accounting Software for Small Businesses | <?=app_name?></title>
        <!-- Favicon -->
        <link rel="shortcut icon" type="image/x-icon" href="/assets/img/favicon.png">
        <!-- Apple Touch Icon -->
        <link rel="apple-touch-icon" sizes="180x180" href="/assets/img/apple-touch-icon.png">
        <!-- Bootstrap CSS -->
        <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
        <!-- Fontawesome CSS -->
        <link rel="stylesheet" href="/assets/plugins/fontawesome/css/fontawesome.min.css">
        <link rel="stylesheet" href="/assets/plugins/fontawesome/css/all.min.css">
        <!-- toastr CSS -->
        <link rel="stylesheet" href="/assets/css/toastr.min.css">
        <!-- Tabler Icon CSS -->
        <link rel="stylesheet" href="/assets/plugins/tabler-icons/tabler-icons.css">
        <!-- Main CSS -->
        <link rel="stylesheet" href="/assets/css/style.css">
    </head>
    <body class="account-page">
        <div id="global-loader" >
            <div class="whirly-loader"> </div>
        </div>
        <!-- Main Wrapper -->
        <div class="main-wrapper">
            <div class="account-content">
                <div class="login-wrapper forgot-pass-wrap bg-img">
                    <div class="login-content authent-content">
                        <div class="card flex-fill">
                            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
                                <div class="d-inline-flex align-items-center">
                                    <span class="title-icon bg-soft-danger fs-16 me-2"><i class="ti ti-building"></i></span>
                                    <h5 class="card-title mb-0">Select Company</h5>
                                </div>
                            </div>
                            <div class="card-body" id="company_card_body">

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- /Main Wrapper -->
        <!-- jQuery -->
        <script src="/assets/js/jquery-3.7.1.min.js"></script>
        <!-- Feather Icon JS -->
        <script src="/assets/js/feather.min.js"></script>
        <!-- Bootstrap Core JS -->
        <script src="/assets/js/bootstrap.bundle.min.js"></script>
        <!-- toastr JS -->
        <script src="/assets/js/toastr.min.js"></script>
        <!-- Custom JS -->
        <script src="/assets/js/script.js"></script>
        <script>
            let masterList = [];
            let local_data = localStorage.getItem("SELECTED_ID_<?= Session::getUserId() ?>");

            $(document).ready(() => {
                load_company_list();
            });

            const load_company_list = () => {
                $.ajax({
                    url: '/api/company/get_company_list',
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getUserAppKey() ?>',
                        'mid': '<?= Session::getUserId() ?>',
                        'uid': <?= Session::getUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now(),
                        'contentType': 'application/json'
                    },
                    success: (resp) => {
                        let json = JSON.parse(resp);
                        let success = parseInt(json.SUCCESS);
                        masterList = success > 0 ? json.CONTENTS : [];
                        view_company_list();
                    }
                });
            };

            const view_company_list = () => {
                let html = ``;
                for (let i = 0; i < masterList.length; i++) {
                    let data = masterList[i];

                    let validTillTimestamp = parseInt(data.VALID_TILL);
                    let formattedDate = formatTimestampToDate(validTillTimestamp);
                    let currentTimestamp = Date.now();
                    let textColor = validTillTimestamp < currentTimestamp ? 'text-red' : 'text-green';

                    html += `
                        <a href="javascript:void(0);" onclick="select_company('${data.UUID}')" class="clickable-card text-decoration-none text-dark">
                            <div class="d-flex align-items-center justify-content-between mb-4 p-3 border rounded">
                                <div class="d-flex align-items-center">
                                    <div class="avatar avatar-lg">
                                        <img src="/assets/img/products/product-06.jpg" alt="img">
                                    </div>
                                    <div class="ms-2">
                                        <h6 class="fw-bold mb-1">${data.COMPANY_NAME} - ${data.APP_NAME}</h6>
                                        <p class="fs-13 mb-0">
                                            <i class="ti ti-map-pin me-1"></i> ${data.ADDRESS}, ${data.CITY}, ${data.STATE}, ${data.ZIP}
                                        </p>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <p class="fs-13 mb-1">Valid Till</p>
                                    <h6 class="${textColor} fw-medium">${formattedDate}</h6>
                                </div>
                            </div>
                        </a>`;
                }
                $("#company_card_body").html(html);
            };

            const select_company = (company_uuid) => {
                localStorage.setItem("SELECTED_ID_<?= Session::getUserId() ?>", company_uuid);
                window.location = "/company/processing/" + company_uuid;
            };
        </script>
    </body>
</html>