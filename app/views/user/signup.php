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

        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="theme-color" content="#007bff">

        <title>Best Accounting Software for Small Businesses | <?=app_name?></title>
        <link rel="icon" type="image/png" href="/favicon-96x96.png" sizes="96x96" />
        <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
        <link rel="shortcut icon" href="/favicon.ico" />
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png" />
        <link rel="manifest" href="/site.webmanifest" />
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
                <div class="login-wrapper register-wrap bg-img">
                    <div class="login-content authent-content">
                        <form id="user_form">
                            <div class="login-userset">
                                <div class="login-logo logo-normal">
                                    <img src="/assets/img/logo.png" alt="img">
                                </div>
                                <a href="#" class="login-logo logo-white">
                                    <img src="/assets/img/logo.png" alt="img">
                                </a>
                                <div class="login-userheading">
                                    <h3>Register</h3>
                                    <h4>Create New <?=app_name?> Account</h4>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Name <span class="text-danger"> *</span></label>
                                    <div class="input-group">
                                        <input type="text" <?= Session::getTextFieldValue("NAME", NULL) ?> class="form-control border-end-0" oninput="this.value = this.value.toUpperCase();">
                                        <span class="input-group-text border-start-0">
                                            <i class="ti ti-user"></i>
                                        </span>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Phone <span class="text-danger"> *</span></label>
                                    <div class="input-group">
                                        <input type="text" <?= Session::getTextFieldValue("PHONE_NO", NULL) ?> class="form-control border-end-0" oninput="validate_phone_input(event)" maxlength="10">
                                        <span class="input-group-text border-start-0">
                                            <i class="ti ti-phone"></i>
                                        </span>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Email <span class="text-danger"> *</span></label>
                                    <div class="input-group">
                                        <input type="text" <?= Session::getTextFieldValue("EMAIL", NULL) ?> class="form-control border-end-0" oninput="this.value = this.value.toLowerCase();">
                                        <span class="input-group-text border-start-0">
                                            <i class="ti ti-mail"></i>
                                        </span>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Password <span class="text-danger"> *</span></label>
                                    <div class="pass-group">
                                        <input type="password" class="pass-input form-control" <?= Session::getTextFieldValue("PASSWORD", NULL) ?>>
                                        <span class="ti toggle-password ti-eye-off text-gray-9"></span>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Confirm Password <span class="text-danger"> *</span></label>
                                    <div class="pass-group">
                                        <input type="password" class="pass-inputs form-control" id="CONFIRM_PASSWORD">
                                        <span class="ti toggle-passwords ti-eye-off text-gray-9"></span>
                                    </div>
                                </div>
                                <!--                                <div class="form-login authentication-check">
                                                                    <div class="row">
                                                                        <div class="col-sm-8">
                                                                            <div class="custom-control custom-checkbox justify-content-start">
                                                                                <div class="custom-control custom-checkbox">
                                                                                    <label class="checkboxs ps-4 mb-0 pb-0 line-height-1">
                                                                                        <input type="checkbox">
                                                                                        <span class="checkmarks"></span>I agree to the <a href="#" class="text-primary">Terms & Privacy</a>
                                                                                    </label>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>-->
                                <div class="text-center otp-input d-none">
                                    <div class="d-flex align-items-center mb-3">
                                        <input type="text" class="rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-3" id="digit-1" name="OTP[]" data-next="digit-2" maxlength="1">
                                        <input type="text" class="rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-3" id="digit-2" name="OTP[]" data-next="digit-3" data-previous="digit-1" maxlength="1" oninput="validate_phone_input(event)">
                                        <input type="text" class="rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-3" id="digit-3" name="OTP[]" data-next="digit-4" data-previous="digit-2" maxlength="1" oninput="validate_phone_input(event)">
                                        <input type="text" class="rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-3" id="digit-4" name="OTP[]" data-next="digit-5" data-previous="digit-3" maxlength="1" oninput="validate_phone_input(event)">
                                        <input type="text" class="rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-3" id="digit-5" name="OTP[]" data-next="digit-6" data-previous="digit-4" maxlength="1" oninput="validate_phone_input(event)">
                                        <input type="text" class="rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold" id="digit-6" name="OTP[]" data-next="digit-7" data-previous="digit-5" maxlength="1" oninput="validate_phone_input(event)">
                                    </div>
                                    <div>
                                        <div class="badge bg-danger-transparent mb-3">
                                            <p class="d-flex align-items-center "><i class="ti ti-clock me-1"></i>09:59</p>
                                        </div>
                                        <div class="mb-3 d-flex justify-content-center">
                                            <p class="text-gray-9">Didn't get the OTP? <a href="javascript:void(0);" class="text-primary">Resend OTP</a></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-login">
                                    <button type="submit" id="submit_btn" class="btn btn-login d-none">Sign Up</button>
                                    <button type="submit" id="send_otp_btn" class="btn btn-login">Send OTP</button>
                                </div>
                                <div class="signinform">
                                    <h4>Already have an account ? <a href="/user/signin" class="hover-a">Sign In Instead</a></h4>
                                </div>
                                <div class="my-4 d-flex justify-content-center align-items-center copyright-text">
                                    <p>Copyright &copy; 2023 <?= app_name ?>. All rights reserved</p>
                                </div>
                            </div>
                        </form>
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
            $(document).ready(async () => {
                
            setTimeout(() => {
                    $("#NAME").focus();
            }, 100); // small delay
            setupFormKeyEvents("#user_form", "#send_otp_btn");

                $(document).on("click", "#send_otp_btn", async (e) => {
                    e.preventDefault();

                    // Helper to prevent dummy test data
                    const isDummyData = (val) => {
                        if (!val) return false;
                        const lower = val.toLowerCase().trim();
                        
                        // 1. Check exact matches against expanded blocklist
                        const blockList = ["test", "testing", "demo", "dummy", "abc", "abcd", "nil", "na", "n/a", "none", "null", "qwerty", "asdf"];
                        if (blockList.includes(lower)) return true;
                        
                        // 2. Check for purely repetitive characters (e.g., "aaaaa", "11111")
                        if (/^(.)\1{2,}$/.test(lower)) return true;
                        
                        // 3. Check for obvious keyboard mashing or sequential patterns
                        if (/(1234|abcd|qwer|asdf|zxcv)/i.test(lower)) return true;
                        
                        // 4. Check if typically string-based field consists entirely of numbers
                        if (/^\d{3,}$/.test(lower)) return true;

                        return false;
                    };

                    try {
                        if (checkIsEmpty("#NAME")) {
                            toastr.error("User name is required!", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        if (isDummyData($("#NAME").val())) {
                            toastr.error("Please enter a real User name (invalid data detected).", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        if (checkIsEmpty("#PHONE_NO")) {
                            toastr.error("Phone no is required!", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        if (checkIsEmpty("#EMAIL")) {
                            toastr.error("Email id is required!", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        if (checkIsEmpty("#PASSWORD")) {
                            toastr.error("Password is required!", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        if (checkIsEmpty("#CONFIRM_PASSWORD")) {
                            toastr.error("Confirm password is required!", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        if ($("#PASSWORD").val() !== $("#CONFIRM_PASSWORD").val()) {
                            toastr.error("Password and confirm password is not match!", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        const phone_exists = await $.ajax({
                            url: "/api/user/check_phone_exists",
                            type: "POST",
                            data: {PHONE_NO: $("#PHONE_NO").val()}
                        });
                        const json_phone_exists = JSON.parse(phone_exists);
                        if (parseInt(json_phone_exists.SUCCESS) > 0) {
                            $("#PHONE_NO").focus();
                            toastr.error("Phone no is exists!", {closeButton: true, tapToDismiss: false});
                            return;
                        }

                        const email_exists = await $.ajax({
                            url: "/api/user/check_email_exists",
                            type: "POST",
                            data: {EMAIL: $("#EMAIL").val()}
                        });
                        const json_email_exists = JSON.parse(email_exists);
                        if (parseInt(json_email_exists.SUCCESS) > 0) {
                            $("#EMAIL").focus();
                            toastr.error("Email id is exists!", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        const resp = await $.ajax({
                            url: "/api/user/signup_send_otp",
                            type: "POST",
                            data: {PHONE_NO: $("#PHONE_NO").val()}
                        });
                        const json = JSON.parse(resp);
                        if (parseInt(json.SUCCESS) > 0) {
                            toastr.success("OTP has been sent successfully", {closeButton: true, tapToDismiss: false});

                            $(".login-content input").not('[name="OTP[]"]').prop("readonly", true);
                            $(".otp-input").removeClass("d-none");
                            $("#send_otp_btn").addClass("d-none");
                            $("#submit_btn").removeClass("d-none");

                            // Focus on first OTP input
                            $("#digit-1").focus();
                        } else {
                            toastr.error("OTP sending error please try again", {closeButton: true, tapToDismiss: false});
                        }
                    } catch (error) {
                        console.error("Error during validation:", error);
                        toastr.error("An error occurred during validation", {closeButton: true, tapToDismiss: false});
                    }
                });
            });

            $(document).on("click", "#submit_btn", async (e) => {
                e.preventDefault();
                let isEmpty = false;
                for (let i = 1; i <= 6; i++) {
                    const digit = $(`#digit-${i}`).val();
                    if (!digit || digit.trim() === "") {
                        isEmpty = true;
                        break;
                    }
                }
                if (isEmpty) {
                    toastr.error("All OTP fields must be filled!", "Form Validation", {closeButton: true, tapToDismiss: false});
                    $('#submit_btn').prop('disabled', false);
                    // Focus on first OTP input
                    $("#digit-1").focus();
                    return;
                }
                try {
                    const resp = await $.ajax({
                        url: "/api/user/signup_form_submit",
                        type: "POST",
                        data: $("#user_form").serialize()
                    });
                    const json = JSON.parse(resp);
                    const success = parseInt(json.SUCCESS);

                    if (success === -1) {
                        toastr.error("OTP has expired. Please refresh the page and try again.", "OTP Expired", {
                            closeButton: true,
                            tapToDismiss: false,
                            timeOut: 5000
                        });
                        $('#submit_btn').prop('disabled', false);
                        // Optional: Refresh OTP section
                        $(".otp-input").addClass("d-none");
                        $("#send_otp_btn").removeClass("d-none");
                        $("#submit_btn").addClass("d-none");
                        $(".login-content input").not('[name="OTP[]"]').prop("readonly", false);
                    } else if (success === -2) {
                        toastr.error("Invalid OTP. Please enter the correct OTP and try again.", "Invalid OTP", {
                            closeButton: true,
                            tapToDismiss: false,
                            timeOut: 5000
                        });
                        $('#submit_btn').prop('disabled', false);
                        // Clear OTP fields and focus on first digit
                        $('[name="OTP[]"]').val('');
                        $("#digit-1").focus();
                    } else if (success > 0) {
                        toastr.success("Registration successful! Redirecting to company page...", "Success", {
                            closeButton: true,
                            tapToDismiss: false,
                            timeOut: 3000,
                            onHidden: function () {
                                window.location.href = "/company";
                            }
                        });
                    } else {
                        toastr.error("Registration failed. Please try again later.", "Error", {
                            closeButton: true,
                            tapToDismiss: false
                        });
                        $('#submit_btn').prop('disabled', false);
                    }
                } catch (error) {
                    console.error("Error during form submission:", error);
                    toastr.error("An unexpected error occurred. Please try again.", "Server Error", {
                        closeButton: true,
                        tapToDismiss: false,
                        timeOut: 5000
                    });
                    $('#submit_btn').prop('disabled', false);
                }
            });

        </script>
    </body>
</html>