<?php
$phone_no = $data["PHONE_NO"];
$country_code = isset($data["COUNTRY_CODE"]) ? $data["COUNTRY_CODE"] : '';
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <!-- Meta Tags -->
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="Verify OTP">
        <meta name="author" content="OPENLOGIC">
        <meta name="robots" content="index, follow">

        <meta name="theme-color" content="#2D0160">

        <title>Verify OTP | <?= app_name ?></title>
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
                            <input type="hidden" id="COUNTRY_CODE" name="COUNTRY_CODE" value="<?= $country_code ?>">
                            <div class="login-userset">
                                <div class="login-logo logo-normal">
                                    <img src="/assets/img/logo.png" alt="img">
                                </div>
                                <a href="index.html" class="login-logo logo-white">
                                    <img src="/assets/img/logo-white.svg"  alt="Img">
                                </a>
                                <div>
                                    <div class="login-userheading">
                                        <h3>Verify Your Phone Number</h3>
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
                                                <p class="d-flex align-items-center mb-0"><i class="ti ti-clock me-1"></i><span id="countdown-timer">02:00</span></p>
                                            </div>
                                            <div class="mb-3 d-flex justify-content-center">
                                                <p class="text-gray-9">Didn't get the OTP? <a href="#" id="resend_otp_btn" class="text-primary disabled" style="pointer-events: none; color: gray;">Resend OTP</a></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <button type="submit" class="btn btn-primary w-100" id="submit_btn">Verify OTP</button>
                                    </div>
                                </div>
                                <div class="my-4 d-flex justify-content-center align-items-center copyright-text">
                                    <p>Copyright &copy; 2025 <?= app_name ?>. All rights reserved</p>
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
            let timerInterval;

            function startTimer(duration) {
                let timer = duration, minutes, seconds;
                $('#resend_otp_btn').css({'pointer-events': 'none', 'color': 'gray'}).addClass('disabled');
                
                clearInterval(timerInterval);
                timerInterval = setInterval(function () {
                    minutes = parseInt(timer / 60, 10);
                    seconds = parseInt(timer % 60, 10);

                    minutes = minutes < 10 ? "0" + minutes : minutes;
                    seconds = seconds < 10 ? "0" + seconds : seconds;

                    $('#countdown-timer').text(minutes + ":" + seconds);

                    if (--timer < 0) {
                        clearInterval(timerInterval);
                        $('#resend_otp_btn').css({'pointer-events': 'auto', 'color': ''}).removeClass('disabled');
                        $('#countdown-timer').text("00:00");
                    }
                }, 1000);
            }

            $(document).ready(() => {
                bindOTPInputs();
                $("#digit-1").focus();
                startTimer(120);

                $("#resend_otp_btn").on("click", function(e) {
                    e.preventDefault();
                    if($(this).hasClass('disabled')) return;

                    const phone = $("#PHONE_NO").val();
                    const country_code = $("#COUNTRY_CODE").val();

                    $(this).css({'pointer-events': 'none', 'color': 'gray'}).addClass('disabled').text("Sending...");

                    $.ajax({
                        url: "/api/user/forgot_password_send_otp",
                        type: "POST",
                        data: {PHONE_NO: phone, COUNTRY_CODE: country_code},
                        success: (resp) => {
                            try {
                                let json = JSON.parse(resp);
                                if (parseInt(json.SUCCESS) > 0) {
                                    toastr.success("OTP has been resent successfully!", "OTP Sent", {closeButton: true, tapToDismiss: false});
                                    $("#resend_otp_btn").text("Resend OTP");
                                    startTimer(120);
                                    $(".digit-group input[type='text']").val('');
                                    $("#digit-1").focus();
                                } else {
                                    toastr.error("Failed to resend OTP. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                                    $("#resend_otp_btn").css({'pointer-events': 'auto', 'color': ''}).removeClass('disabled').text("Resend OTP");
                                }
                            } catch (e) {
                                toastr.error("Invalid server response. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                                $("#resend_otp_btn").css({'pointer-events': 'auto', 'color': ''}).removeClass('disabled').text("Resend OTP");
                            }
                        },
                        error: () => {
                            toastr.error("Unable to resend OTP. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                            $("#resend_otp_btn").css({'pointer-events': 'auto', 'color': ''}).removeClass('disabled').text("Resend OTP");
                        }
                    });
                });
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
                        url: "/api/user/forgot_password_verify_otp",
                        type: "POST",
                        data: {
                            phone: $("#PHONE_NO").val(),
                            otp: otp
                        },
                        success: (resp) => {
                            try {
                                let json = JSON.parse(resp);
                                if (parseInt(json.SUCCESS) > 0) {
                                    toastr.success("OTP verified successfully!", "Success", {
                                        closeButton: true,
                                        tapToDismiss: false
                                    });
                                    window.location = "/user/reset_password";
                                } else {
                                    $("#submit_btn").prop("disabled", false);
                                    toastr.error(json.MASSAGE || "OTP Not Valid!", "Error", {
                                        closeButton: true,
                                        tapToDismiss: false
                                    });
                                }
                            } catch (e) {
                                $("#submit_btn").prop("disabled", false);
                                toastr.error("Invalid response from server", "Error");
                            }
                        },
                        error: () => {
                            $("#submit_btn").prop("disabled", false);
                            toastr.error("Server error", "Error");
                        }
                    });
                });
            }
        </script>

    </body>
</html>
