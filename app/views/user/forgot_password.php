<?php
$jsonFile = 'assets/country_codes.json';
$jsonData = file_get_contents($jsonFile);
$data = json_decode($jsonData, true);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <!-- Meta Tags -->
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="Forgot Password">
        <meta name="author" content="OPENLOGIC">
        <meta name="robots" content="index, follow">

        <meta name="theme-color" content="#2D0160">

        <title>Forgot Password | <?= app_name ?></title>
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

        <style>
            .nav-pills .nav-link.active {
                background-color: #2D0160;
                color: #fff;
            }
            .nav-pills .nav-link {
                color: var(--bs-heading-color);
                font-weight: 500;
                border-radius: 8px;
                border: 1px solid #2D0160;
            }
            .login-wrapper {
                min-height: 100vh;
            }
        </style>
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
                        <div class="login-userset">
                            <div class="login-logo logo-normal">
                                <img src="/assets/img/logo.png" alt="img">
                            </div>
                            <a href="#" class="login-logo logo-white">
                                <img src="/assets/img/logo-white.svg"  alt="Img">
                            </a>
                            <div class="login-userheading text-center">
                                <h3>Forgot Password</h3>
                                <h4>Enter your registered phone number or email to receive an OTP.</h4>
                            </div>

                            <!-- Tabs -->
                            <ul class="nav nav-pills nav-justified mb-4" id="forgot-tabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="otp-tab" data-bs-toggle="pill" data-bs-target="#otp-forgot" type="button" role="tab">Phone (OTP)</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="email-tab" data-bs-toggle="pill" data-bs-target="#email-forgot" type="button" role="tab">Email</button>
                                </li>
                            </ul>

                            <div class="tab-content" id="forgot-tabs-content">
                                <!-- OTP Tab -->
                                <div class="tab-pane fade show active" id="otp-forgot" role="tabpanel">
                                    <div class="mb-3">
                                        <label class="form-label">Phone No <span class="text-danger"> *</span>:</label>
                                        <div class="input-group">
                                            <select id="COUNTRY_CODE">
                                                <?php foreach ($data as $d) { ?>
                                                    <option <?= $d['country_code'] == 91 ? 'selected' : '' ?> value="+<?= $d['country_code'] ?>"><?= $d['iso2'] ?> +<?= $d['country_code'] ?></option>
                                                <?php } ?>
                                            </select>
                                            <input type="tel" value="" class="form-control border-end-0" id="PHONE_NO" inputmode="numeric" maxlength="10" autocomplete="tel" oninput="this.value = this.value.replace(/[^0-9]/g, '');">
                                        </div>
                                    </div>
                                    <!-- reCAPTCHA Container (Required by Firebase) -->
                                    <div id="recaptcha-container"></div>
                                    <div id="firebase-otp-section" class="mb-3 d-none">
                                        <label class="form-label">SMS OTP <span class="text-danger"> *</span>:</label>
                                        <input type="tel" class="form-control text-center fs-26 fw-bold" id="FIREBASE_OTP" inputmode="numeric" maxlength="6" autocomplete="one-time-code" oninput="this.value = this.value.replace(/[^0-9]/g, '');">
                                    </div>
                                    <div class="form-login mb-0 d-flex gap-2">
                                        <button class="btn btn-primary w-50" id="whatsapp_otp_btn">WhatsApp OTP</button>
                                        <button class="btn btn-primary w-50" id="firebase_otp_btn">SMS OTP</button>
                                    </div>
                                </div>
                                
                                <!-- Email Tab -->
                                <div class="tab-pane fade" id="email-forgot" role="tabpanel">
                                    <div class="mb-3">
                                        <label class="form-label">Email <span class="text-danger"> *</span></label>
                                        <input type="email" id="EMAIL" name="EMAIL" class="form-control border-end-0">
                                    </div>
                                    <div class="form-login mb-0">
                                        <button type="button" class="btn btn-primary w-100" id="send_email_btn">Send OTP</button>
                                    </div>
                                </div>
                            </div>

                            <div class="signinform text-center mt-4">
                                <h4>Remember your password? <a href="/user/signin" class="hover-a"> Sign In</a></h4>
                            </div>
                            <div class="my-4 d-flex justify-content-center align-items-center copyright-text">
                                <p><?= Language::getName(Language::copyright) ?: "Copyright © 2025 " . app_name . ". All rights reserved" ?></p>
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

        <script type="module">
            import {initializeApp} from "https://www.gstatic.com/firebasejs/12.13.0/firebase-app.js";
            import {getAuth, signInWithPhoneNumber, RecaptchaVerifier} from "https://www.gstatic.com/firebasejs/12.13.0/firebase-auth.js";

            const firebaseConfig = {
            apiKey: "AIzaSyBJ3VakvV3VrCJ_EP9cSMh2p_TI9xziRvM",
            authDomain: "openlogic-bac23.firebaseapp.com",
            projectId: "openlogic-bac23",
            storageBucket: "openlogic-bac23.firebasestorage.app",
            messagingSenderId: "708580619031",
            appId: "1:708580619031:web:0371625e5b790c2e86bd52",
            measurementId: "G-E3S7Z20ZHX"
            };

            const firebaseApp = initializeApp(firebaseConfig);
            window.firebaseAuth = getAuth(firebaseApp);
            window.signInWithPhoneNumber = signInWithPhoneNumber;
            window.RecaptchaVerifier = RecaptchaVerifier;
        </script>

        <script>
            let firebaseConfirmationResult = null;
            let firebaseRecaptchaVerifier = null;

            $(document).ready(() => {
                // Focus based on active tab
                $('button[data-bs-toggle="pill"]').on('shown.bs.tab', function (e) {
                    if (e.target.id === 'otp-tab') {
                        $("#PHONE_NO").focus();
                    } else if (e.target.id === 'email-tab') {
                        $("#EMAIL").focus();
                    }
                });

                setTimeout(() => {
                    $("#PHONE_NO").focus();
                }, 100);

                // Phone Validation
                const validatePhone = () => {
                    const phone = $("#PHONE_NO").val();
                    if (!phone || phone.length !== 10) {
                        toastr.error("Please enter a valid 10-digit phone number.", "Form Validation", {closeButton: true, tapToDismiss: false});
                        return false;
                    }
                    return true;
                };

                const resetOtpButtons = () => {
                    $("#whatsapp_otp_btn").prop("disabled", false).text("WhatsApp OTP");
                    $("#firebase_otp_btn").prop("disabled", false).text("SMS OTP");
                };

                // WhatsApp OTP Handler
                $("#whatsapp_otp_btn").on("click", function(e) {
                    e.preventDefault();
                    if (!validatePhone()) return;
                    
                    const phone = $("#PHONE_NO").val();
                    const country_code = $("#COUNTRY_CODE").val();
                    
                    const $btn = $(this);
                    $("#whatsapp_otp_btn, #firebase_otp_btn").prop("disabled", true);
                    $btn.text("Sending...");

                    $.ajax({
                        url: "/api/user/forgot_password_send_otp",
                        type: "POST",
                        data: {PHONE_NO: phone, COUNTRY_CODE: country_code},
                        success: (resp) => {
                            try {
                                let json = typeof resp === 'string' ? JSON.parse(resp) : resp;
                                if (parseInt(json.SUCCESS) > 0) {
                                    toastr.success("WhatsApp OTP has been sent successfully!", "OTP Sent", {closeButton: true, tapToDismiss: false});
                                    window.location = "/user/forgot_password_verify";
                                } else {
                                    toastr.error(json.MASSAGE || json.MESSAGE || "Failed to send OTP. Is this number registered?", "Error", {closeButton: true, tapToDismiss: false});
                                    resetOtpButtons();
                                }
                            } catch (e) {
                                toastr.error("Invalid server response.", "Error", {closeButton: true, tapToDismiss: false});
                                resetOtpButtons();
                            }
                        },
                        error: () => {
                            toastr.error("Unable to send OTP. Please try again later.", "Error", {closeButton: true, tapToDismiss: false});
                            resetOtpButtons();
                        }
                    });
                });

                // Firebase SMS OTP Handlers
                const sendFirebaseOtp = () => {
                    if (!validatePhone()) return;

                    if (!window.firebaseAuth || !window.RecaptchaVerifier || !window.signInWithPhoneNumber) {
                        toastr.error("Firebase is still loading. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                        return;
                    }

                    $("#whatsapp_otp_btn, #firebase_otp_btn").prop("disabled", true);
                    $("#firebase_otp_btn").text("Sending SMS OTP...");

                    if (firebaseRecaptchaVerifier) firebaseRecaptchaVerifier.clear();

                    firebaseRecaptchaVerifier = new window.RecaptchaVerifier(window.firebaseAuth, "recaptcha-container", {
                        size: "invisible",
                        "expired-callback": () => {
                            toastr.error("reCAPTCHA expired. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                            firebaseConfirmationResult = null;
                            resetOtpButtons();
                        }
                    });

                    const fullPhone = `${$("#COUNTRY_CODE").val()}${$("#PHONE_NO").val()}`;
                    window.signInWithPhoneNumber(window.firebaseAuth, fullPhone, firebaseRecaptchaVerifier)
                            .then((result) => {
                                firebaseConfirmationResult = result;
                                $("#firebase-otp-section").removeClass("d-none");
                                $("#FIREBASE_OTP").val("").focus();
                                toastr.success("SMS OTP sent successfully!", "OTP Sent", {closeButton: true, tapToDismiss: false});
                            })
                            .catch((error) => {
                                toastr.error(error.message || "Unable to send SMS OTP. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                                firebaseConfirmationResult = null;
                                if (firebaseRecaptchaVerifier) {
                                    firebaseRecaptchaVerifier.clear();
                                    firebaseRecaptchaVerifier = null;
                                }
                            })
                            .finally(resetOtpButtons);
                };

                const verifyFirebaseOtp = () => {
                    const otp = $("#FIREBASE_OTP").val();
                    if (!otp || otp.length !== 6) {
                        $("#FIREBASE_OTP").focus();
                        toastr.error("Please enter a valid 6-digit SMS OTP!", "Form Validation", {closeButton: true, tapToDismiss: false});
                        return;
                    }

                    $("#whatsapp_otp_btn, #firebase_otp_btn").prop("disabled", true);
                    $("#firebase_otp_btn").text("Verifying...");

                    firebaseConfirmationResult.confirm(otp)
                            .then((result) => result.user.getIdToken())
                            .then((idToken) => {
                                $.ajax({
                                    url: "/api/user/forgot_password_firebase_otp",
                                    type: "POST",
                                    data: {
                                        ID_TOKEN: idToken,
                                        PHONE_NO: $("#PHONE_NO").val(),
                                        COUNTRY_CODE: $("#COUNTRY_CODE").val()
                                    },
                                    success: (resp) => {
                                        try {
                                            let json = typeof resp === 'string' ? JSON.parse(resp) : resp;
                                            if (parseInt(json.SUCCESS) > 0) {
                                                toastr.success("OTP Verified! Redirecting...", "Success", {closeButton: true, tapToDismiss: false});
                                                window.location = "/user/reset_password";
                                            } else {
                                                toastr.error(json.MASSAGE || "Phone verification failed.", "Error", {closeButton: true, tapToDismiss: false});
                                            }
                                        } catch (e) {
                                            toastr.error("Invalid server response. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                                        }
                                    },
                                    error: () => {
                                        toastr.error("Unable to complete verification. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                                    },
                                    complete: resetOtpButtons
                                });
                            })
                            .catch((error) => {
                                toastr.error(error.message || "SMS OTP is not valid.", "Error", {closeButton: true, tapToDismiss: false});
                                resetOtpButtons();
                            });
                };

                $("#firebase_otp_btn").on("click", (e) => {
                    e.preventDefault();
                    if (firebaseConfirmationResult && !$("#firebase-otp-section").hasClass("d-none")) {
                        verifyFirebaseOtp();
                    } else {
                        sendFirebaseOtp();
                    }
                });

                $("#send_email_btn").on("click", function(e) {
                    e.preventDefault();
                    
                    const email = $("#EMAIL").val();
                    
                    if (!email) {
                        toastr.error("Please enter your email.", "Form Validation", {closeButton: true, tapToDismiss: false});
                        return;
                    }
                    
                    const $btn = $(this);
                    $btn.prop("disabled", true).text("Sending...");

                    $.ajax({
                        url: "/api/user/forgot_password_send_email",
                        type: "POST",
                        data: {EMAIL: email},
                        success: (resp) => {
                            try {
                                let json = typeof resp === 'string' ? JSON.parse(resp) : resp;
                                if (parseInt(json.SUCCESS) > 0) {
                                    toastr.success("OTP has been sent successfully to your email!", "Success", {closeButton: true, tapToDismiss: false});
                                    window.location = "/user/forgot_password_verify";
                                } else {
                                    toastr.error(json.MASSAGE || json.MESSAGE || "Failed to send OTP.", "Error", {closeButton: true, tapToDismiss: false});
                                    $btn.prop("disabled", false).text("Send OTP");
                                }
                            } catch (e) {
                                toastr.error("Invalid server response.", "Error", {closeButton: true, tapToDismiss: false});
                                $btn.prop("disabled", false).text("Send OTP");
                            }
                        },
                        error: () => {
                            toastr.error("Unable to send OTP. Please try again later.", "Error", {closeButton: true, tapToDismiss: false});
                            $btn.prop("disabled", false).text("Send OTP");
                        }
                    });
                });
            });
        </script>
    </body>
</html>
