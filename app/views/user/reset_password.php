<?php
$phone_no = isset($data["PHONE_NO"]) ? $data["PHONE_NO"] : "";
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <!-- Meta Tags -->
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="Reset Password">
        <meta name="author" content="OPENLOGIC">
        <meta name="robots" content="index, follow">

        <meta name="theme-color" content="#2D0160">

        <title>Reset Password | <?= app_name ?></title>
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
                        <form id="reset_password_form">
                            <input type="hidden" id="PHONE_NO" name="PHONE_NO" value="<?= $phone_no ?>">
                            <div class="login-userset">
                                <div class="login-logo logo-normal">
                                    <img src="/assets/img/logo.png" alt="img">
                                </div>
                                <a href="#" class="login-logo logo-white">
                                    <img src="/assets/img/logo-white.svg"  alt="Img">
                                </a>
                                <div class="login-userheading text-center">
                                    <h3>Reset Password</h3>
                                    <h4>Enter your new password below.</h4>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">New Password <span class="text-danger"> *</span></label>
                                    <div class="pass-group">
                                        <input type="password" id="NEW_PASSWORD" class="pass-input form-control">
                                        <span class="ti toggle-password ti-eye-off text-gray-9"></span>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Confirm Password <span class="text-danger"> *</span></label>
                                    <div class="pass-group">
                                        <input type="password" id="CONFIRM_PASSWORD" class="pass-input form-control">
                                        <span class="ti toggle-password ti-eye-off text-gray-9"></span>
                                    </div>
                                </div>
                                
                                <div class="form-login mb-0">
                                    <button type="submit" class="btn btn-primary w-100" id="reset_btn">Reset Password</button>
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
            $(document).ready(() => {
                $("#reset_password_form").on("submit", function (e) {
                    e.preventDefault();
                    
                    const newPassword = $("#NEW_PASSWORD").val();
                    const confirmPassword = $("#CONFIRM_PASSWORD").val();
                    const phone = $("#PHONE_NO").val();

                    if (!newPassword || newPassword.length < 6) {
                        toastr.error("Password must be at least 6 characters long.", "Validation Error");
                        return;
                    }

                    if (newPassword !== confirmPassword) {
                        toastr.error("Passwords do not match.", "Validation Error");
                        return;
                    }

                    const $btn = $("#reset_btn");
                    $btn.prop("disabled", true).text("Saving...");

                    $.ajax({
                        url: "/api/user/update_password",
                        type: "POST",
                        data: {
                            PHONE_NO: phone,
                            PASSWORD: newPassword
                        },
                        success: (resp) => {
                            try {
                                let json = JSON.parse(resp);
                                if (parseInt(json.SUCCESS) > 0) {
                                    toastr.success("Password reset successfully! Please sign in.", "Success", {
                                        closeButton: true,
                                        tapToDismiss: false
                                    });
                                    setTimeout(() => {
                                        window.location = "/user/signin";
                                    }, 1500);
                                } else {
                                    $btn.prop("disabled", false).text("Reset Password");
                                    toastr.error(json.MASSAGE || "Failed to reset password.", "Error");
                                }
                            } catch (e) {
                                $btn.prop("disabled", false).text("Reset Password");
                                toastr.error("Invalid response from server", "Error");
                            }
                        },
                        error: () => {
                            $btn.prop("disabled", false).text("Reset Password");
                            toastr.error("Server error", "Error");
                        }
                    });
                });
            });
        </script>

    </body>
</html>
