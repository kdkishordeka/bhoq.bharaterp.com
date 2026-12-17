<?php
$phone_no = $data["PHONE_NO"];
?>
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

        <title>Best Accounting Software for Small Businesses | <?= app_name ?></title>
        <link rel="icon" type="image/png" href="/favicon-96x96.png" sizes="96x96" />
        <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
        <link rel="shortcut icon" href="/favicon.ico" />
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png" />
        <link rel="manifest" href="/site.webmanifest" />
        <!-- Bootstrap CSS -->
        <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
        <!-- toastr CSS -->
        <link rel="stylesheet" href="/assets/css/toastr.min.css">
        <!-- Fontawesome CSS -->
        <link rel="stylesheet" href="/assets/plugins/fontawesome/css/fontawesome.min.css">
        <link rel="stylesheet" href="/assets/plugins/fontawesome/css/all.min.css">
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
                <div class="login-wrapper bg-img">
                    <div class="login-content authent-content">
                        <form class="digit-group" id="otp_form">
                            <input type="hidden" id="PHONE_NO" name="PHONE_NO" value="<?= $phone_no ?>">
                            <div class="login-userset">
                                <div class="login-logo logo-normal">
                                    <img src="/assets/img/logo.png" alt="img">
                                </div>
                                <a href="index.html" class="login-logo logo-white">
                                    <img src="/assets/img/logo-white.svg"  alt="Img">
                                </a>
                                <div>
                                    <div class="login-userheading">
                                        <h3>Login With Your Phone Number</h3>
                                        <h4>We sent a verification code to your WhatsApp. Enter the code in the field below</h4>
                                    </div>
                                    <div class="text-center otp-input">
                                        <div class="d-flex align-items-center mb-3">
                                            <input type="text" class=" rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-3" id="digit-1" name="OTP[]" data-next="digit-2" maxlength="1">
                                            <input type="text" class=" rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-3" id="digit-2" name="OTP[]" data-next="digit-3" data-previous="digit-1" maxlength="1" oninput="validate_phone_input(event)">
                                            <input type="text" class=" rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-3" id="digit-3" name="OTP[]" data-next="digit-4" data-previous="digit-2" maxlength="1" oninput="validate_phone_input(event)">
                                            <input type="text" class=" rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-3" id="digit-4" name="OTP[]" data-next="digit-5" data-previous="digit-3" maxlength="1" oninput="validate_phone_input(event)">
                                            <input type="text" class=" rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-3" id="digit-5" name="OTP[]" data-next="digit-6" data-previous="digit-4" maxlength="1" oninput="validate_phone_input(event)">
                                            <input type="text" class=" rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold" id="digit-6" name="OTP[]" data-next="digit-7" data-previous="digit-5" maxlength="1" oninput="validate_phone_input(event)">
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
                                    <div class="mb-3">
                                        <button type="submit" class="btn btn-primary w-100" id="submit_btn">Verify My Account</button>
                                    </div>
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
            $(document).ready(() => {
                bindOTPInputs();
                $("#digit-1").focus();
            });

            function bindOTPInputs() {
                $(".digit-group input").each(function () {
                    $(this).on("keyup", function (e) {
                        const input = $(this);
                        const val = input.val();
                        const next = input.attr("data-next");
                        const prev = input.attr("data-previous");

                        // Auto move to next input
                        if (val.length === 1 && next) {
                            $(`#${next}`).focus();
                        }

                        // Move to previous input on backspace
                        if (e.key === "Backspace" && !val && prev) {
                            $(`#${prev}`).focus();
                        }

                        // Auto-submit if last digit is filled
                        if (input.attr("id") === "digit-6" && val.length === 1) {
                            $("#submit_btn").trigger("click");
                        }
                    });
                });

                $("#submit_btn").on("click", function (e) {
                    e.preventDefault();
                    $(this).prop("disabled", true);

                    let otp = "";
                    let isEmpty = false;

                    for (let i = 1; i <= 6; i++) {
                        const digit = $(`#digit-${i}`).val();
                        if (!digit || digit.trim() === "") {
                            isEmpty = true;
                            break;
                        }
                        otp += digit;
                    }

                    if (isEmpty) {
                        toastr.error("All OTP fields must be filled!", "Form Validation", {
                            closeButton: true,
                            tapToDismiss: false
                        });
                        $(this).prop("disabled", false);
                        return;
                    }

                    $.ajax({
                        url: "/api/user/signin_verify_otp",
                        type: "POST",
                        data: {
                            phone: $("#PHONE_NO").val(),
                            otp: otp
                        },
                        success: (resp) => {
                            let json = JSON.parse(resp);
                            if (parseInt(json.SUCCESS) > 0) {
                                toastr.success("Signed in successfully!", "Success", {
                                    closeButton: true,
                                    tapToDismiss: false
                                });
                                window.location = "/company";
                            } else {
                                $("#submit_btn").prop("disabled", false);
                                toastr.error("OTP Not Valid!", "Error", {
                                    closeButton: true,
                                    tapToDismiss: false
                                });
                            }
                        }
                    });
                });
            }
        </script>

    </body>
</html>