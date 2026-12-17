<?php
$places = $data["places"];
$row = $data["row"];
$fullName = $row["NAME"];
$nameParts = explode(" ", $fullName);
$firstName = $nameParts[0];
$lastName = end($nameParts);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0">
        <meta name="description" content="Free GST Billing & Accounting Software for small businesses. Billing Software. Accounting Software. GST & more. Download Now. Learn More">
        <meta name="keywords" content="free billing software, best gst accounting software, billing software, gST billing software, billing software for gst, billing software with gst, gst bill software, software for gst billing, gst billing software free download, gst billing software free, free gst billing software, billing software free, gst billing">
        <meta name="author" content="OPENLOGIC">
        <meta name="robots" content="index, follow">
        <title>Best Accounting Software for Small Businesses | <?=app_name?></title>
        <link rel="shortcut icon" type="image/x-icon" href="/assets/img/favicon.png">
        <!-- Bootstrap CSS -->
        <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
        <!-- toastr CSS -->
        <link rel="stylesheet" href="/assets/css/toastr.min.css">
        <!-- Wizard CSS -->
        <link rel="stylesheet" href="/assets/plugins/twitter-bootstrap-wizard/form-wizard.css">
        <!-- Fontawesome CSS -->
        <link rel="stylesheet" href="/assets/plugins/fontawesome/css/fontawesome.min.css">
        <link rel="stylesheet" href="/assets/plugins/fontawesome/css/all.min.css">
        <!-- Main CSS -->
        <link rel="stylesheet" href="/assets/css/style.css">
    </head>
    <body  style="background-image: url(/assets/img/authentication/register-img.jpg);">
        <div id="global-loader" >
            <div class="whirly-loader"> </div>
        </div>
        <div class="content container" style="background-image: url(/assets/img/authentication/register-img.jpg);">
            <div class="row justify-content-center align-items-center vh-100">
                <div class="col-lg-12">
                    <div class="card" style="margin-top: 25px; border: 5px solid #2D0160 !important">
                        <div class="card-header">
                            <h4 class="card-title mb-0" style="color: #2D0160 !important">Company Registration</h4>
                        </div>
                        <div class="card-body">
                            <div id="progrss-wizard" class="twitter-bs-wizard">
                                <ul class="twitter-bs-wizard-nav nav nav-pills nav-justified">
                                    <li class="nav-item">
                                        <a href="#progress-user-details" class="nav-link" data-toggle="tab">
                                            <div class="step-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="User Details">
                                                <i class="far fa-user" style="color: #2D0160 !important"></i>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="#progress-company-details" class="nav-link" data-toggle="tab">
                                            <div class="step-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Company Details">
                                                <i class="fa fa-home" style="color: #2D0160 !important"></i>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="#progress-company-address" class="nav-link" data-toggle="tab">
                                            <div class="step-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Address Details">
                                                <i class="fas fa-location-arrow" style="color: #2D0160 !important"></i>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="#progress-industry-details" class="nav-link" data-toggle="tab">
                                            <div class="step-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Industry Details">
                                                <i class="fas fa-building" style="color: #2D0160 !important"></i>
                                            </div>
                                        </a>
                                    </li>
                                </ul>
                                <div id="bar" class="progress mt-4">
                                    <div class="progress-bar bg-success progress-bar-striped progress-bar-animated"></div>
                                </div>
                                <form id="registration_form">
                                    <div class="tab-content twitter-bs-wizard-tab-content">
                                        <div class="tab-pane" id="progress-user-details">
                                            <div class="mb-4">
                                                <h5>User Details</h5>
                                            </div>
                                            <div class="row">
                                                <div class="col-lg-6">
                                                    <div class="mb-3">
                                                        <label for="FIRST_NAME" class="form-label">First name <span class="text-danger">*</span> :</label>
                                                        <input type="text" class="form-control" id="FIRST_NAME" value="<?= $firstName ?>" <?= $row ? 'readonly' : '' ?>>
                                                    </div>
                                                </div>
                                                <div class="col-lg-6">
                                                    <div class="mb-3">
                                                        <label for="LAST_NAME" class="form-label">Last name :</label>
                                                        <input type="text" class="form-control" id="LAST_NAME" value="<?= $lastName ?>" <?= $row ? 'readonly' : '' ?>>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-lg-6">
                                                    <div class="mb-3">
                                                        <label for="USER_PHONE" class="form-label">Phone <span class="text-danger">*</span> :</label>
                                                        <input type="text" class="form-control" id="USER_PHONE" value="<?= $row["PHONE_NO"] ?>" <?= $row ? 'readonly' : '' ?>>
                                                    </div>
                                                </div>
                                                <div class="col-lg-6">
                                                    <div class="mb-3">
                                                        <label for="USER_EMAIL" class="form-label">Email <span class="text-danger">*</span> :</label>
                                                        <input type="email" class="form-control" id="USER_EMAIL"  value="<?= $row["EMAIL"] ?>" <?= $row ? 'readonly' : '' ?>>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-lg-6">
                                                    <div class="mb-3">
                                                        <label for="USER_PASSWORD" class="form-label">Password <span class="text-danger">*</span> :</label>
                                                        <input type="password" class="form-control" id="USER_PASSWORD" value="<?= $row["PASSWORD"] ?>" <?= $row ? 'readonly' : '' ?>>
                                                    </div>
                                                </div>
                                                <div class="col-lg-6">
                                                    <div class="mb-3">
                                                        <label for="USER_CONFIRM_PASSWORD" class="form-label">Confirm Password <span class="text-danger">*</span> :</label>
                                                        <input type="password" class="form-control" id="USER_CONFIRM_PASSWORD" value="<?= $row["PASSWORD"] ?>" <?= $row ? 'readonly' : '' ?>>
                                                    </div>
                                                </div>
                                            </div>
                                            <ul class="pager wizard twitter-bs-wizard-pager-link">
                                                <li class="next">
                                                    <a href="javascript: void(0);" class="btn btn-primary">Next 
                                                        <i class="bx bx-chevron-right ms-1"></i>
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                        <div class="tab-pane" id="progress-company-details">
                                            <div>
                                                <div class="mb-4">
                                                    <h5>Company Details</h5>
                                                </div>
                                                <div class="row">
                                                    <div class="col-lg-6">
                                                        <div class="mb-3">
                                                            <label for="COMPANY_NAME" class="form-label">Company Name <span class="text-danger">*</span> :</label>
                                                            <input type="text" class="form-control" id="COMPANY_NAME" name="COMPANY_NAME">
                                                        </div>
                                                    </div>

                                                    <div class="col-lg-6">
                                                        <div class="mb-3">
                                                            <label for="COMPANY_TAGLINE" class="form-label">Tagline :</label>
                                                            <input type="text" class="form-control" id="COMPANY_TAGLINE" name="TAG_LINE">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-lg-6">
                                                        <div class="mb-3">
                                                            <label for="COMPANY_PHONE" class="form-label">Phone No :</label>
                                                            <input type="text" class="form-control" id="COMPANY_PHONE" name="PHONE_NO">
                                                        </div>
                                                    </div>

                                                    <div class="col-lg-6">
                                                        <div class="mb-3">
                                                            <label for="COMPANY_EMAIL" class="form-label">Email Id :</label>
                                                            <input type="text" class="form-control" id="COMPANY_EMAIL" name="EMAIL">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-lg-6">
                                                        <div class="mb-3">
                                                            <label for="OWNER_NAME" class="form-label">Owner Name :</label>
                                                            <input type="text" class="form-control" id="OWNER_NAME" name="OWNER_NAME">
                                                        </div>
                                                    </div>

                                                    <div class="col-lg-6">
                                                        <div class="mb-3">
                                                            <label for="OWNER_PHONE" class="form-label">Owner Phone No :</label>
                                                            <input type="text" class="form-control" id="OWNER_PHONE" name="OWNER_PHONE">
                                                        </div>
                                                    </div>
                                                </div>
                                                <ul class="pager wizard twitter-bs-wizard-pager-link">
                                                    <li class="previous"><a href="javascript: void(0);" class="btn btn-primary"><i
                                                                class="bx bx-chevron-left me-1"></i> Previous</a></li>
                                                    <li class="next"><a href="javascript: void(0);" class="btn btn-primary">Next <i
                                                                class="bx bx-chevron-right ms-1"></i></a></li>
                                                </ul>
                                            </div>
                                        </div>
                                        <div class="tab-pane" id="progress-company-address">
                                            <div>
                                                <div class="mb-4">
                                                    <h5>Address Details</h5>
                                                </div>
                                                <div class="row">
                                                    <div class="col-lg-6">
                                                        <div class="mb-3">
                                                            <label for="COMPANY_ADDRESS" class="form-label">Address <span class="text-danger">*</span> :</label>
                                                            <input type="text" class="form-control" id="COMPANY_ADDRESS" name="ADDRESS">
                                                        </div>
                                                    </div>

                                                    <div class="col-lg-6">
                                                        <div class="mb-3">
                                                            <label for="COMPANY_LANDMARK" class="form-label">Landmark :</label>
                                                            <input type="text" class="form-control" id="COMPANY_LANDMARK" name="LANDMARK">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-lg-6">
                                                        <div class="mb-3">
                                                            <label for="COMPANY_CITY" class="form-label">City :</label>
                                                            <input type="text" class="form-control" id="COMPANY_CITY" name="CITY">
                                                        </div>
                                                    </div>
                                                    <div class="col-lg-6">
                                                        <div class="mb-3">
                                                            <label for="COMPANY_STATE" class="form-label">State :</label>
                                                            <input type="text" class="form-control" id="COMPANY_STATE" name="STATE">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-lg-6">
                                                        <div class="mb-3">
                                                            <label for="COMPANY_COUNTRY" class="form-label">Country :</label>
                                                            <select class="form-control" id="COMPANY_COUNTRY" name="COUNTRY">
                                                                <?php foreach ($places as $place) { ?>
                                                                    <option value="<?= $place["PLACE_NAME"] ?>" <?= $place["PLACE_NAME"] === "India" ? 'selected' : '' ?> ><?= $place["PLACE_NAME"] ?></option>  
                                                                <?php } ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-lg-6">
                                                        <div class="mb-3">
                                                            <label for="COMPANY_ZIP" class="form-label">Zip :</label>
                                                            <input type="text" class="form-control" id="COMPANY_ZIP" name="ZIP">
                                                        </div>
                                                    </div>
                                                </div>
                                                <input type="hidden" id="USER_ID" name="USER_ID" value="<?= $row["ID"] ?>">
                                                <input type="hidden" id="APP_NAME" name="APP_NAME" value="<?= Config::APP_NAME ?>">
                                                <input type="hidden" id="PLAN_ID" name="PLAN_ID" value="0">
                                                <input type="hidden" id="PIN_NO" name="PIN_NO" value="0">
                                                <input type="hidden" id="GSTN" name="GSTN" value="">
                                                <input type="hidden" id="PAN_NO" name="PAN_NO" value="">
                                                <input type="hidden" id="TIN_NO" name="TIN_NO" value="">
                                                <input type="hidden" id="CST_NO" name="CST_NO" value="">
                                                <input type="hidden" id="CURRENT_FYEAR" name="CURRENT_FYEAR" value="2026-27">
                                                <input type="hidden" id="SYNC_URL" name="SYNC_URL" value="">
                                                <input type="hidden" id="BACKUP_URL" name="BACKUP_URL" value="">
                                                <input type="hidden" id="ONLINE_ACCESS_URL" name="ONLINE_ACCESS_URL" value="<?= site_link ?>">
                                                <input type="hidden" id="TOTAL_USERS" name="TOTAL_USERS" value="1">
                                                <input type="hidden" id="SERVER_NAME" name="SERVER_NAME" value="">
                                                <input type="hidden" id="OS" name="OS" value="">
                                                <input type="hidden" id="PARTNER_ID" name="PARTNER_ID" value="1">
                                                <input type="hidden" id="SOLD_BY" name="SOLD_BY" value="1">
                                                <input type="hidden" id="CONSULTANT_ID" name="CONSULTANT_ID" value="1">
                                                <input type="hidden" id="IS_LICENCED" name="IS_LICENCED" value="N">
                                                <input type="hidden" id="LICENCED_DATE" name="LICENCED_DATE" value="0">
                                                <input type="hidden" id="LAST_BACKUP" name="LAST_BACKUP" value="0">
                                                <input type="hidden" id="INDUSTRY_TYPE" name="INDUSTRY_TYPE" value="">
                                                <input type="hidden" id="IS_ACTIVE" name="IS_ACTIVE" value="Y">
                                                <ul class="pager wizard twitter-bs-wizard-pager-link">
                                                    <li class="previous"><a href="javascript: void(0);" class="btn btn-primary"><i
                                                                class="bx bx-chevron-left me-1"></i> Previous</a></li>
                                                    <li class="next"><a href="javascript: void(0);" class="btn btn-primary">Next <i
                                                                class="bx bx-chevron-right ms-1"></i></a></li>
                                                </ul>
                                            </div>
                                        </div>
                                        <div class="tab-pane" id="progress-industry-details">
                                            <div>
                                                <div class="mb-4">
                                                    <h5>Industry Details</h5>
                                                </div>
                                                <div class="row">
                                                    <div class="col-xxl-4 col-xl-6 col-lg-12 col-sm-6">
                                                        <div class="card bank-box industry-card" data-industry="retails" role="button" tabindex="0">
                                                            <div class="card-body">
                                                                <div class="mb-4">
                                                                    <h5 class="mb-1">Retail</h5>
                                                                    <p>A Retail Management System is a unified software platform that integrates the core functions of a retail business into a single system.</p>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-xxl-4 col-xl-6 col-lg-12 col-sm-6">
                                                        <div class="card bank-box industry-card" data-industry="pharmacy" role="button" tabindex="0">
                                                            <div class="card-body">
                                                                <div class="mb-4">
                                                                    <h5 class="mb-1">Pharmacy</h5>
                                                                    <p>A pharmacy is a specialized retail establishment that is legally licensed to dispense prescription drugs and medications.</p>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-xxl-4 col-xl-6 col-lg-12 col-sm-6">
                                                        <div class="card bank-box industry-card" data-industry="all" role="button" tabindex="0">
                                                            <div class="card-body">
                                                                <div class="mb-4">
                                                                    <h5 class="mb-1">Other</h5>
                                                                    <p>Applications that support general business functions—like finance, collaboration, and HR—across various industries.</p>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <ul class="pager wizard twitter-bs-wizard-pager-link">
                                                    <li class="previous"><a href="javascript: void(0);" class="btn btn-primary"><i
                                                                class="bx bx-chevron-left me-1"></i> Previous</a></li>
                                                    <li class="float-end"><input type="submit" class="btn btn-primary" id="<?= $row ? "updateBtn" : "submitBtn" ?>" value="Submit"></li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- jQuery -->
        <script src="/assets/js/jquery-3.7.1.min.js"></script>
        <!-- Feather Icon JS -->
        <script src="/assets/js/feather.min.js"></script>
        <!-- Slimscroll JS -->
        <script src="/assets/js/jquery.slimscroll.min.js"></script>
        <!-- Bootstrap Core JS -->
        <script src="/assets/js/bootstrap.bundle.min.js"></script>
        <!-- toastr JS -->
        <script src="/assets/js/toastr.min.js"></script>
       	<!-- Wizard JS -->
        <script src="/assets/plugins/twitter-bootstrap-wizard/jquery.bootstrap.wizard.min.js"></script>
        <script src="/assets/plugins/twitter-bootstrap-wizard/prettify.js"></script>
        <script src="/assets/plugins/twitter-bootstrap-wizard/form-wizard.js"></script>
        <!-- Custom JS -->
        <script src="/assets/js/script.js"></script>
        <script>
            $(document).ready(() => {
                setupFormKeyEvents("#registration_form");
                updateData();

                // click and keyboard handlers
                $(document).on('click', '.industry-card', function () {
                    const industry = $(this).data('industry') || '';
                    $("#INDUSTRY_TYPE").val(industry);
                });
            });

            const updateData = async () => {
                $(document).on("click", "#updateBtn", async(e) => {
                    e.preventDefault();
                    const $updateBtn = $(e.target); // Get the button element

                    // Disable the button immediately
                    $updateBtn.prop('disabled', true);

                    if ($("#COMPANY_NAME").val() === "") {
                        toastr.error("Company name are required!", "Form validation", {closeButton: !0, tapToDismiss: !1});
                        $('a[href="#progress-company-details"]').tab('show');
                        $("#COMPANY_NAME").focus();
                        $updateBtn.prop('disabled', false); // Re-enable if validation fails
                        return;
                    }

                    if ($("#COMPANY_ADDRESS").val() === "") {
                        toastr.error("Company address is required!", "Form validation", {closeButton: true, tapToDismiss: false});
                        $('a[href="#progress-company-address"]').tab('show');
                        $("#COMPANY_ADDRESS").focus();
                        $updateBtn.prop('disabled', false); // Re-enable if validation fails
                        return;
                    }

                    try {
                        const resp = await $.ajax({
                            url: "/api/company/registration",
                            type: "POST",
                            data: $("#registration_form").serialize(),
                            headers: {
                                'Authorization': 'Bearer <?= Session::getUserAppKey() ?>',
                                'mid': '<?= Session::getUserId() ?>',
                                'uid': <?= Session::getAppUserId() ?>,
                                'channel': 'WEB',
                                'request-on': Date.now(),
                                'contentType': 'application/json'
                            }
                        });
                        let data = JSON.parse(resp);
                        let success = parseInt(data.SUCCESS);
                        if (success > 0) {
                            toastr.warning("Registration successful!", "Form validation", {closeButton: true, tapToDismiss: false});
                            let com = data.CONTENTS;
                            $("#registration_form")[0].reset();
                            window.location = "/company/processing/" + com.UUID;
                            return;
                        }
                    } catch (error) {
                        console.error("Error checking phone existence:", error);
                        $updateBtn.prop('disabled', false); // Re-enable if there's an error
                    } finally {
                        // In case the request completes but we don't redirect
                        $updateBtn.prop('disabled', false);
                    }
                });
            };
        </script>
    </body>
</html>