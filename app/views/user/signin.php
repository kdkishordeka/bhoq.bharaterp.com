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
        <meta name="description" content="Free GST Billing & Accounting Software for small businesses. Billing Software. Accounting Software. GST & more. Download Now. Learn More">
        <meta name="keywords" content="free billing software, best gst accounting software, billing software, gST billing software, billing software for gst, billing software with gst, gst bill software, software for gst billing, gst billing software free download, gst billing software free, free gst billing software, billing software free, gst billing">
        <meta name="author" content="OPENLOGIC">
        <meta name="robots" content="index, follow">

        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="theme-color" content="#2D0160">

        <title>Best Accounting Software for Small Businesses | <?= app_name ?></title>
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
            .login-divider {
                display: flex;
                align-items: center;
                text-align: center;
                color: #6c757d;
                margin: 20px 0;
            }
            .login-divider::before, .login-divider::after {
                content: "";
                flex: 1;
                border-bottom: 1px solid #dee2e6;
            }
            .login-divider::before {
                margin-right: .5em;
            }
            .login-divider::after {
                margin-left: .5em;
            }
            .btn-google {
                background-color: #fff;
                color: #333;
                border: 1px solid #ddd;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
                font-weight: 500;
                transition: all 0.3s ease;
                padding: 10px 15px;
                border-radius: 8px;
            }
            .btn-google:hover {
                background-color: #f8f9fa;
                border-color: #ccc;
            }
            .btn-google img {
                width: 20px;
            }
            .login-wrapper {
                min-height: 100vh;
            }
            /*            .authent-content {
                            max-width: 450px !important;
                        }*/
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
                                <h3><?= Language::getName("welcome_back") ?: "Welcome Back" ?></h3>
                                <h4><?= Language::getName("sign_in_to_your_account") ?: "Sign in to your account" ?></h4>
                            </div>

                            <!-- Tabs -->
                            <ul class="nav nav-pills nav-justified mb-4" id="login-tabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="otp-tab" data-bs-toggle="pill" data-bs-target="#otp-login" type="button" role="tab">Phone (OTP)</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="password-tab" data-bs-toggle="pill" data-bs-target="#password-login" type="button" role="tab">Password</button>
                                </li>
                            </ul>

                            <div class="tab-content" id="login-tabs-content">
                                <!-- Password Login Tab -->
                                <div class="tab-pane fade" id="password-login" role="tabpanel">
                                    <div class="mb-3">
                                        <label class="form-label">Email Or Phone <span class="text-danger"> *</span></label>
                                        <input type="text" id="EMAIL" name="EMAIL" class="form-control border-end-0">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Password <span class="text-danger"> *</span></label>
                                        <div class="pass-group">
                                            <input type="password" id="PASSWORD" name="PASSWORD" class="pass-input form-control">
                                            <span class="ti toggle-password ti-eye-off text-gray-9"></span>
                                        </div>
                                    </div>
                                    <div class="form-login authentication-check mb-3">
                                        <div class="row">
                                            <div class="col-12 d-flex align-items-center justify-content-between">
                                                <div class="custom-control custom-checkbox">
                                                    <label class="checkboxs ps-4 mb-0 pb-0 line-height-1 fs-16 text-gray-6">
                                                        <input type="checkbox" class="form-control">
                                                        <span class="checkmarks"></span>Remember me
                                                    </label>
                                                </div>
                                                <div class="text-end">
                                                    <a class="text-orange fs-16 fw-medium" href="/user/forgot_password">Forgot Password?</a>
                                                </div>
                                            </div>                                    
                                        </div>
                                    </div>
                                    <div class="form-login mb-0">
                                        <button type="button" class="btn btn-primary w-100" id="submit_password_btn">Sign In</button>
                                    </div>
                                </div>

                                <!-- OTP Login Tab -->
                                <div class="tab-pane fade show active" id="otp-login" role="tabpanel">
                                    <div id="phone-section" class="mb-3">
                                        <label class="form-label"><?= Language::getName(Language::phone_no) ?: "Phone No" ?> <span class="text-danger"> *</span>:</label>
                                        <div class="input-group">
                                            <select id="COUNTRY_CODE">
                                                <?php foreach ($data as $d) { ?>
                                                    <option <?= $d['country_code'] == 91 ? 'selected' : '' ?> value="+<?= $d['country_code'] ?>"><?= $d['iso2'] ?> +<?= $d['country_code'] ?></option>
                                                <?php } ?>
                                            </select>
                                            <input type="tel" value="" class="form-control border-end-0" id="PHONE_NO" inputmode="numeric" maxlength="10" autocomplete="tel" oninput="validate_phone_input(event)">
                                        </div>
                                    </div>
                                    <!-- reCAPTCHA Container (Required by Firebase) -->
                                    <div id="recaptcha-container"></div>
                                    <div id="firebase-otp-section" class="mb-3 d-none">
                                        <label class="form-label">SMS OTP <span class="text-danger"> *</span>:</label>
                                        <input type="tel" class="form-control text-center fs-26 fw-bold" id="FIREBASE_OTP" inputmode="numeric" maxlength="6" autocomplete="one-time-code" oninput="validate_phone_input(event)">
                                    </div>
                                    <div class="form-login mb-0 d-flex gap-2">
                                        <button class="btn btn-primary w-50" id="whatsapp_otp_btn">WhatsApp OTP</button>
                                        <button class="btn btn-primary w-50" id="firebase_otp_btn">SMS OTP</button>
                                    </div>
                                </div>
                            </div>

                            <div class="login-divider">Or continue with</div>
                            <div class="form-login">
                                <button type="button" class="btn btn-google w-100" id="google_login_btn">
                                    <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="Google">
                                    Sign In With Google
                                </button>
                            </div>

                            <div class="signinform text-center mt-4">
                                <h4><?= Language::getName(Language::new_on_platform) ?: "New on our platform ?" ?> <a href="/user/signup" class="hover-a"> <?= Language::getName(Language::create_an_account) ?: "Create an account" ?></a></h4>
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
            import {getAuth, signInWithPhoneNumber, RecaptchaVerifier, GoogleAuthProvider, signInWithPopup} from "https://www.gstatic.com/firebasejs/12.13.0/firebase-auth.js";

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
            window.GoogleAuthProvider = GoogleAuthProvider;
            window.signInWithPopup = signInWithPopup;
        </script>

        <script>
            let firebaseConfirmationResult = null;
            let firebaseRecaptchaVerifier = null;

            const getParsedResponse = (resp) => {
                if (typeof resp === "string") {
                    return JSON.parse(resp);
                }
                return resp;
            };

            $(document).ready(() => {
                bind_password_login();
                bind_otp_login();
                bind_google_login();

                // Focus based on active tab
                $('button[data-bs-toggle="pill"]').on('shown.bs.tab', function (e) {
                    if (e.target.id === 'password-tab') {
                        $("#EMAIL").focus();
                    } else if (e.target.id === 'otp-tab') {
                        $("#PHONE_NO").focus();
                    }
                });

                setTimeout(() => {
                    $("#PHONE_NO").focus();
                }, 100);
            });

            // Password Login Logic
            const bind_password_login = () => {
                $(document).on("click", "#submit_password_btn", (e) => {
                    e.preventDefault();
                    toastr.clear();

                    if (checkIsEmpty("#EMAIL")) {
                        toastr.error("Email or phone number is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                        return;
                    }
                    if (checkIsEmpty("#PASSWORD")) {
                        toastr.error("Password is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                        return;
                    }

                    const $btn = $("#submit_password_btn");
                    $btn.prop("disabled", true).text("Please wait...");

                    $.ajax({
                        url: "/api/user/signin",
                        type: "POST",
                        data: {
                            EMAIL: $("#EMAIL").val(),
                            PASSWORD: $("#PASSWORD").val()
                        },
                        success: (resp) => {
                            try {
                                let json = getParsedResponse(resp);
                                if (parseInt(json.SUCCESS) > 0) {
                                    toastr.success("Signed in successfully! Redirecting...", "Success", {closeButton: true, tapToDismiss: false});
                                    window.location = "/company";
                                } else {
                                    toastr.error(json.MESSAGE || "Invalid Credentials!", "Error", {closeButton: true, tapToDismiss: false});
                                }
                            } catch (e) {
                                toastr.error("Failed to process server response", "Error", {closeButton: true, tapToDismiss: false});
                            }
                        },
                        error: (xhr) => {
                            let errorMsg = "An error occurred during sign in";
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMsg = xhr.responseJSON.message;
                            } else if (xhr.statusText) {
                                errorMsg += `: ${xhr.statusText}`;
                            }
                            toastr.error(errorMsg, "Server Error", {closeButton: true, tapToDismiss: false});
                        },
                        complete: () => {
                            $btn.prop('disabled', false).text("Sign In");
                        }
                    });
                });
            };

            // OTP Login Logic
            const validatePhone = () => {
                if (checkIsEmpty("#PHONE_NO")) {
                    toastr.error("Phone number is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                    return false;
                }
                if ($("#PHONE_NO").val().length !== 10) {
                    $("#PHONE_NO").focus();
                    toastr.error("Please enter a valid 10-digit phone number!", "Form Validation", {closeButton: true, tapToDismiss: false});
                    return false;
                }
                return true;
            };

            const resetOtpButtons = () => {
                $("#whatsapp_otp_btn").prop("disabled", false).text("WhatsApp OTP");
                $("#firebase_otp_btn").prop("disabled", false).text(firebaseConfirmationResult ? "Verify SMS OTP" : "SMS OTP");
            };

            const bind_otp_login = () => {
                $(document).on("click", "#whatsapp_otp_btn", (e) => {
                    e.preventDefault();
                    if (!validatePhone())
                        return;

                    $("#whatsapp_otp_btn, #firebase_otp_btn").prop("disabled", true);
                    $("#whatsapp_otp_btn").text("Please wait...");

                    $.ajax({
                        url: "/api/user/signin_send_otp",
                        type: "POST",
                        data: {PHONE_NO: $("#PHONE_NO").val(), COUNTRY_CODE: $("#COUNTRY_CODE").val()},
                        success: (resp) => {
                            try {
                                let json = getParsedResponse(resp);
                                if (parseInt(json.SUCCESS) > 0) {
                                    toastr.success("OTP has been sent successfully! Please check your phone.", "OTP Sent", {closeButton: true, tapToDismiss: false});
                                    window.location = "/user/otp_verification";
                                } else {
                                    toastr.error("This phone number is not registered. Please try another number.", "Error", {closeButton: true, tapToDismiss: false});
                                }
                            } catch (e) {
                                toastr.error("Invalid server response. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                            }
                        },
                        error: () => {
                            toastr.error("Unable to send OTP. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                        },
                        complete: resetOtpButtons
                    });
                });

                $(document).on("click", "#firebase_otp_btn", (e) => {
                    e.preventDefault();
                    if (!firebaseConfirmationResult) {
                        sendFirebaseOtp();
                    } else {
                        verifyFirebaseOtp();
                    }
                });
            };

            const sendFirebaseOtp = () => {
                if (!validatePhone())
                    return;

                if (!window.firebaseAuth || !window.RecaptchaVerifier || !window.signInWithPhoneNumber) {
                    toastr.error("Firebase is still loading. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                    return;
                }

                $("#whatsapp_otp_btn, #firebase_otp_btn").prop("disabled", true);
                $("#firebase_otp_btn").text("Sending SMS OTP...");

                if (firebaseRecaptchaVerifier)
                    firebaseRecaptchaVerifier.clear();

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
                            toastr.success("Firebase OTP sent successfully!", "OTP Sent", {closeButton: true, tapToDismiss: false});
                        })
                        .catch((error) => {
                            toastr.error(error.message || "Unable to send Firebase OTP. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                            firebaseConfirmationResult = null;
                            if (firebaseRecaptchaVerifier) {
                                firebaseRecaptchaVerifier.clear();
                                firebaseRecaptchaVerifier = null;
                            }
                        })
                        .finally(resetOtpButtons);
            };

            const verifyFirebaseOtp = () => {
                if (checkIsEmpty("#FIREBASE_OTP")) {
                    toastr.error("Firebase OTP is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                    return;
                }
                if ($("#FIREBASE_OTP").val().length !== 6) {
                    $("#FIREBASE_OTP").focus();
                    toastr.error("Please enter a valid 6-digit Firebase OTP!", "Form Validation", {closeButton: true, tapToDismiss: false});
                    return;
                }

                $("#whatsapp_otp_btn, #firebase_otp_btn").prop("disabled", true);
                $("#firebase_otp_btn").text("Verifying...");

                firebaseConfirmationResult.confirm($("#FIREBASE_OTP").val())
                        .then((result) => result.user.getIdToken())
                        .then((idToken) => {
                            $.ajax({
                                url: "/api/user/signin_firebase_otp",
                                type: "POST",
                                data: {
                                    ID_TOKEN: idToken,
                                    PHONE_NO: $("#PHONE_NO").val(),
                                    COUNTRY_CODE: $("#COUNTRY_CODE").val()
                                },
                                success: (resp) => {
                                    try {
                                        let json = getParsedResponse(resp);
                                        if (parseInt(json.SUCCESS) > 0) {
                                            toastr.success("Signed in successfully!", "Success", {closeButton: true, tapToDismiss: false});
                                            window.location = "/company";
                                        } else {
                                            toastr.error(json.MASSAGE || "Firebase login failed.", "Error", {closeButton: true, tapToDismiss: false});
                                        }
                                    } catch (e) {
                                        toastr.error("Invalid server response. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                                    }
                                },
                                error: () => {
                                    toastr.error("Unable to complete Firebase login. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                                },
                                complete: resetOtpButtons
                            });
                        })
                        .catch((error) => {
                            toastr.error(error.message || "Firebase OTP is not valid.", "Error", {closeButton: true, tapToDismiss: false});
                            resetOtpButtons();
                        });
            };

            // Google Login Logic
            const bind_google_login = () => {
                $(document).on("click", "#google_login_btn", (e) => {
                    e.preventDefault();
                    if (!window.firebaseAuth || !window.GoogleAuthProvider || !window.signInWithPopup) {
                        toastr.error("Firebase is still loading. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                        return;
                    }

                    const provider = new window.GoogleAuthProvider();
                    const $btn = $("#google_login_btn");
                    const originalHtml = $btn.html();

                    $btn.prop("disabled", true).text("Connecting to Google...");

                    window.signInWithPopup(window.firebaseAuth, provider)
                            .then((result) => {
                                return result.user.getIdToken();
                            })
                            .then((idToken) => {
                                $btn.text("Verifying...");
                                $.ajax({
                                    url: "/api/user/signin_google",
                                    type: "POST",
                                    data: {ID_TOKEN: idToken},
                                    success: (resp) => {
                                        try {
                                            let json = getParsedResponse(resp);
                                            if (parseInt(json.SUCCESS) > 0) {
                                                toastr.success("Signed in successfully with Google!", "Success", {closeButton: true, tapToDismiss: false});
                                                window.location = "/company";
                                            } else {
                                                toastr.error(json.MESSAGE || "Google login failed.", "Error", {closeButton: true, tapToDismiss: false});
                                            }
                                        } catch (e) {
                                            toastr.error("Invalid server response. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                                        }
                                    },
                                    error: () => {
                                        toastr.error("Unable to complete Google login. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                                    },
                                    complete: () => {
                                        $btn.prop("disabled", false).html(originalHtml);
                                    }
                                });
                            })
                            .catch((error) => {
                                if (error.code !== "auth/popup-closed-by-user") {
                                    toastr.error(error.message || "Google sign in failed.", "Error", {closeButton: true, tapToDismiss: false});
                                }
                                $btn.prop("disabled", false).html(originalHtml);
                            });
                });
            };
        </script>
    </body>
</html>