<?php
$jsonFile = 'assets/country_codes.json';
$jsonData = file_get_contents($jsonFile);

$data = json_decode($jsonData, true);

require view_path . "/global/registration_header.php";
?>
<div class="page-wrapper pos-pg-wrapper ms-0">
    <div class="content pos-design p-0">
        <div class="row pos-wrapper">
            <div class="col-12 d-flex">
                <div class="pos-categories tabs_wrapper p-0 flex-fill">
                    <div class="content-wrap">
                        <div class="tab-content-wrap">
                            <div class="d-flex align-items-center justify-content-between flex-wrap mb-2">
                                <div class="mb-3">
                                    <h5 class="mb-1">Register Account</h5>
                                    <p>Create New <?= app_name ?> Account</p>
                                </div>
                            </div>
                            <div class="pos-products">
                                <div class="row">
                                    <div class="col-12 col-sm-10 col-md-8 col-lg-6 m-auto">
                                        <form id="user_register_form">
                                            <div class="row">
                                                <div class="col-12 form-group mb-2">
                                                    <label class="form-label">User Name <span class="text-danger"> *</span>:</label>
                                                    <div class="input-group">
                                                        <input type="text" class="form-control" id="NAME" name="NAME" oninput="this.value = this.value.toUpperCase();"/>
                                                        <span class="input-group-text border-start-0">
                                                            <i class="ti ti-user"></i>
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="col-12 col-md-6 form-group mb-2">
                                                    <label class="form-label">Email ID <span class="text-danger"> *</span>:</label>
                                                    <div class="input-group">
                                                        <input type="text" class="form-control" id="EMAIL" name="EMAIL" oninput="this.value = this.value.toLowerCase();"/>
                                                        <span class="input-group-text border-start-0">
                                                            <i class="ti ti-mail"></i>
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="col-12 col-md-6 form-group mb-2">
                                                    <label class="form-label">Phone No <span class="text-danger"> *</span>:</label>
                                                    <div class="input-group">
                                                        <select id="COUNTRY_CODE">
                                                            <?php foreach ($data as $d) { ?>
                                                                <option <?= $d['country_code'] == 91 ? 'selected' : '' ?> value="+<?= $d['country_code'] ?>"><?= $d['iso2'] ?> +<?= $d['country_code'] ?></option>
                                                            <?php } ?>
                                                        </select>
                                                        <input type="text" class="form-control" id="PHONE_NO" name="PHONE_NO" oninput="validate_phone_input(event)"/>
                                                        <span class="input-group-text border-start-0">
                                                            <i class="ti ti-phone"></i>
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="col-12 col-md-6 form-group mb-2">
                                                    <label class="form-label">Password <span class="text-danger"> *</span>:</label>
                                                    <div class="input-group">
                                                        <input type="password" class="form-control" id="PASSWORD" name="PASSWORD"/>
                                                        <span class="input-group-text border-start-0" id="pass_icon" style="cursor:pointer;">
                                                            <i class="ti ti-eye-off"></i>
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="col-12 col-md-6 form-group mb-2">
                                                    <label class="form-label">Confirm Password <span class="text-danger"> *</span>:</label>
                                                    <div class="input-group">
                                                        <input type="password" class="form-control" id="COM_PASSWORD"/>
                                                        <span class="input-group-text border-start-0" id="con_pass_icon" style="cursor:pointer;">
                                                            <i class="ti ti-eye-off"></i>
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="col-12 mb-2 text-center otp-input">                                  
                                                    <div class="d-flex align-items-center mb-3">
                                                        <input type="text" class="rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-3" id="digit-1" name="OTP[]" data-next="digit-2" maxlength="1">
                                                        <input type="text" class="rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-3" id="digit-2" name="OTP[]" data-next="digit-3" data-previous="digit-1" maxlength="1">
                                                        <input type="text" class="rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-3" id="digit-3" name="OTP[]" data-next="digit-4" data-previous="digit-2" maxlength="1">
                                                        <input type="text" class="rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-3" id="digit-4" name="OTP[]" data-next="digit-5" data-previous="digit-3" maxlength="1">
                                                        <input type="text" class="rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold me-3" id="digit-5" name="OTP[]" data-next="digit-6" data-previous="digit-4" maxlength="1">
                                                        <input type="text" class="rounded w-100 py-sm-3 py-2 text-center fs-26 fw-bold" id="digit-6" name="OTP[]" data-next="digit-7" data-previous="digit-5" maxlength="1">
                                                    </div>
                                                    <div>
                                                        <div class="badge bg-danger-transparent mb-3">
                                                            <p class="d-flex align-items-center "><i class="ti ti-clock me-1"></i>09:59</p>
                                                        </div>
                                                        <div class="mb-3 d-flex justify-content-center">
                                                            <p class="text-gray-9">Didn't get the OTP ? <a href="javascript:void(0);" class="text-primary">Resend OTP</a></p>
                                                        </div>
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
            </div>
        </div>
        <div class="pos-footer bg-white p-2 border-top">
            <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between">
                <a href="javascript:history.back();" class="btn btn-light btn-lg rounded-pill d-flex align-items-center" id="back_button" title="Back">
                    <i class="ti ti-arrow-back me-2 fs-4"></i> Back
                </a>
                <a href="javascript:void(0);" class="btn btn-primary btn-lg rounded-pill d-flex align-items-center" id="save_details" title="Save">
                    <i class="ti ti-device-floppy me-2 fs-4"></i> Save
                </a>
            </div>
        </div>
    </div>
</div>
<?php require view_path . "/global/registration_footer.php"; ?>
<script>
    $(document).ready(() => {
        $("#NAME").focus();
        setupFormKeyEvents("#user_register_form", "#save_details");
        bindPasswordToggle("#pass_icon", "#PASSWORD");
        bindPasswordToggle("#con_pass_icon", "#COM_PASSWORD");

        submit_user_register_form();

        const otpSelector = ".otp-input input[type='text']";

        $(document).on("input", otpSelector, function (e) {
            let val = $(this).val().replace(/\D/g, '').slice(0, 1);
            $(this).val(val);

            if (val.length === 1) {
                const nextId = $(this).data("next");
                if (nextId) {
                    $("#" + nextId).focus().select();
                }
            }
        });

        $(document).on("keydown", otpSelector, function (e) {
            const key = e.key;
            if (key === "Backspace") {
                if (!$(this).val()) {
                    const prevId = $(this).data("previous");
                    if (prevId) {
                        e.preventDefault();
                        $("#" + prevId).focus().val('').select();
                    }
                }
            } else if (key === "ArrowLeft") {
                const prevId = $(this).data("previous");
                if (prevId) {
                    e.preventDefault();
                    $("#" + prevId).focus().select();
                }
            } else if (key === "ArrowRight") {
                const nextId = $(this).data("next");
                if (nextId) {
                    e.preventDefault();
                    $("#" + nextId).focus().select();
                }
            } else {
                const isDigit = /^[0-9]$/.test(key);
                const allowedControl = key.length > 1;
                if (!isDigit && !allowedControl) {
                    e.preventDefault();
                }
            }
        });

        const $phone = $("#PHONE_NO");
        const $email = $("#EMAIL");
        const $otpBadge = $(".otp-input .badge").first();
        const $resendLink = $(".otp-input a.text-primary").first().addClass("resend-otp");
        const sendOtpUrl = "/api/company/register_account_otp_send";

        let otpTimerId = null;
        let otpRemaining = 0;
        const OTP_TIMER_DEFAULT = 600;


        function ensureTimerBadge() {
            if ($otpBadge.length === 0)
                return;
            $otpBadge.html('<p class="d-flex align-items-center"><i class="ti ti-clock me-1"></i> <span id="otp_timer">09:59</span></p>');
        }
        ensureTimerBadge();

        function formatTime(s) {
            const mm = Math.floor(s / 60).toString().padStart(2, '0');
            const ss = (s % 60).toString().padStart(2, '0');
            return `${mm}:${ss}`;
        }

        function disableResend() {
            $resendLink.addClass("disabled").css({pointerEvents: "none", opacity: 0.6});
            $resendLink.attr("aria-disabled", "true");
        }
        function enableResend() {
            $resendLink.removeClass("disabled").css({pointerEvents: "", opacity: ""});
            $resendLink.removeAttr("aria-disabled");
        }

        function startOtpTimer(seconds = OTP_TIMER_DEFAULT) {
            clearOtpTimer();

            otpRemaining = seconds;
            $("#otp_timer").text(formatTime(otpRemaining));
            disableResend();

            otpTimerId = setInterval(() => {
                otpRemaining--;
                if (otpRemaining < 0) {
                    clearOtpTimer();
                    $("#otp_timer").text("00:00");
                    enableResend();
                    toastr.info("You can resend the OTP now.");
                    return;
                }
                $("#otp_timer").text(formatTime(otpRemaining));
            }, 1000);
        }

        function clearOtpTimer() {
            if (otpTimerId) {
                clearInterval(otpTimerId);
                otpTimerId = null;
            }
            otpRemaining = 0;
        }

        $resendLink.on("click", function (e) {
            e.preventDefault();
            if ($(this).hasClass("disabled") || $(this).attr("aria-disabled") === "true")
                return;
            $phone.trigger("blur");
        });

        const $phoneIcon = $phone.closest(".input-group").find(".input-group-text");

        function setPhoneIcon(state) {
            $phoneIcon.removeClass("text-success text-danger").css("cursor", "default");
            switch (state) {
                case "loading":
                    $phoneIcon.html('<i class="ti ti-loader ti-spin"></i>');
                    break;
                case "success":
                    $phoneIcon.html('<i class="ti ti-circle-check text-success" title="Verified (click to change)"></i>');
                    $phoneIcon.css("cursor", "pointer");
                    break;
                case "edit":
                    $phoneIcon.html('<i class="ti ti-pencil" title="Change phone number"></i>');
                    $phoneIcon.css("cursor", "pointer");
                    break;
                case "error":
                    $phoneIcon.html('<i class="ti ti-alert-circle text-danger" title="Invalid / send failed (click to retry)"></i>');
                    $phoneIcon.css("cursor", "pointer");
                    break;
                default:
                    $phoneIcon.html('<i class="ti ti-phone"></i>');
            }
        }

        function isValidPhone(v) {
            const cleaned = v.replace(/\s|\-|\(|\)|\+/g, "");
            return /^[0-9]{10}$/.test(cleaned);
        }

        let sending = false;
        let lastSentValue = null;
        let sendTimer = null;
        function debounceSend(cb, wait = 600) {
            if (sendTimer)
                clearTimeout(sendTimer);
            sendTimer = setTimeout(cb, wait);
        }

        $phone.on("blur", function () {
            const val = $(this).val().trim();
            if (!val)
                return;
            if (sending)
                return;
            if ($phone.prop("readonly") && val === lastSentValue)
                return;

            debounceSend(() => {
                const isDummyData = (v) => {
                    if (!v)
                        return false;
                    const l = v.toLowerCase().trim();
                    const block = ["test", "testing", "demo", "dummy", "abc", "abcd", "nil", "na", "n/a", "none", "null", "qwerty", "asdf"];
                    if (block.includes(l))
                        return true;
                    if (/^(.)\1{2,}$/.test(l))
                        return true;
                    if (/(1234|abcd|qwer|asdf|zxcv)/i.test(l))
                        return true;
                    if (/^\d{3,}$/.test(l))
                        return true;
                    return false;
                };

                if (!$("#NAME").val() || $("#NAME").val().trim() === "") {
                    toastr.error("Please enter a valid User name.");
                    $("#NAME").focus();
                    return;
                }

                if (isDummyData($("#NAME").val())) {
                    toastr.error("Please enter a real User name (invalid data detected).");
                    $("#NAME").focus();
                    return;
                }

//                if (!isValidPhone(val)) {
//                    setPhoneIcon("error");
//                    toastr.error("Please enter a valid 10-digit phone number.");
//                    return;
//                }

                const isValidEmail = (email) => {
                    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
                };

                const emailVal = $("#EMAIL").val().trim();
                if (!emailVal || !isValidEmail(emailVal)) {
                    toastr.error("Please enter a valid email id.");
                    $("#EMAIL").focus();
                    return;
                }

                sending = true;
                setPhoneIcon("loading");

                $.ajax({
                    url: sendOtpUrl,
                    method: "POST",
                    dataType: "json",
                    data: {EMAIL: $("#EMAIL").val(), PHONE_NO: $("#PHONE_NO").val(), COUNTRY_CODE: $("#COUNTRY_CODE").val()},
                    timeout: 20000
                }).done(function (jsonResp) {
                    let resp = jsonResp;
                    if (typeof jsonResp === "string") {
                        try {
                            resp = JSON.parse(jsonResp);
                        } catch (e) {
                            resp = jsonResp;
                        }
                    }
                    const success = resp && (resp.SUCCESS !== undefined ? parseInt(resp.SUCCESS) : (resp.status !== undefined ? parseInt(resp.status) : null));

                    if (success === -2) {
                        sending = false;
                        $("#EMAIL").focus();
                        toastr.error("Email already exists.");
                        setPhoneIcon("default");
                        return;
                    }
                    if (success === -1) {
                        sending = false;
                        $("#PHONE_NO").focus();
                        toastr.error("Phone already exists.");
                        setPhoneIcon("default");
                        return;
                    }
                    if (success > 0) {
                        lastSentValue = val;
                        $("#EMAIL").prop("readonly", true);
                        $("#PHONE_NO").prop("readonly", true);
                        setPhoneIcon("success");
                        toastr.success("OTP sent successfully!");

                        startOtpTimer(OTP_TIMER_DEFAULT);
                    } else {
                        setPhoneIcon("error");
                        toastr.error("Failed to send OTP. Try again.");
                    }
                }).fail(function (xhr) {
                    setPhoneIcon("error");
                    const msg = (xhr && xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : "Network or server error while sending OTP.";
                    toastr.error(msg);
                }).always(function () {
                    sending = false;
                });
            }, 300);
        });

        $phoneIcon.on("click", function () {
            const isReadonly = $phone.prop("readonly");
            if (isReadonly) {
                $phone.prop("readonly", false).focus().select();
                setPhoneIcon("edit");
                lastSentValue = null;
                $(".otp-input input[type='text']").val("");
                clearOtpTimer();
                $("#otp_timer").text("00:00");
                enableResend();
                toastr.info("You can now change your phone number.");
            } else {
                $phone.trigger("blur");
            }
        });

        $phone.on("input", function () {
            if (!$phone.prop("readonly")) {
                setPhoneIcon("default");
                clearOtpTimer();
                $("#otp_timer").text("00:00");
                enableResend();
            }
        });

        if ($("#otp_timer").length === 0) {
            ensureTimerBadge();
        }

        $("#otp_timer").text("00:00");
        enableResend();
    });

    function bindPasswordToggle(iconSelector, inputSelector) {
        $(document).on("click", iconSelector, function () {
            let input = $(inputSelector);
            let icon = $(this).find("i");
            if (input.attr("type") === "password") {
                input.attr("type", "text");
                icon.removeClass("ti-eye-off").addClass("ti-eye");
            } else {
                input.attr("type", "password");
                icon.removeClass("ti-eye").addClass("ti-eye-off");
            }
        });
    }

    const submit_user_register_form = () => {
        $(document).on("click", "#save_details", (e) => {
            e.preventDefault();

            // Helper to prevent dummy test data
            const isDummyData = (val) => {
                if (!val)
                    return false;
                const lower = val.toLowerCase().trim();

                const blockList = ["test", "testing", "demo", "dummy", "abc", "abcd", "nil", "na", "n/a", "none", "null", "qwerty", "asdf"];
                if (blockList.includes(lower))
                    return true;
                if (/^(.)\1{2,}$/.test(lower))
                    return true;
                if (/(1234|abcd|qwer|asdf|zxcv)/i.test(lower))
                    return true;
                if (/^\d{3,}$/.test(lower))
                    return true;

                return false;
            };

            // Username check
            if (checkIsEmpty("#NAME")) {
                toastr.error("Please enter user name.");
                return;
            }
            if (isDummyData($("#NAME").val())) {
                toastr.error("Please enter a real User name (invalid data detected).");
                return;
            }

            // Email check
            const emailVal = $("#EMAIL").val().trim();
            const isValidEmail = (email) => {
                return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
            };
            if (checkIsEmpty("#EMAIL") || !isValidEmail(emailVal)) {
                toastr.error("Please enter a valid email id.");
                return;
            }

            // Phone check
            if (checkIsEmpty("#PHONE_NO")) {
                toastr.error("Please enter a valid 10-digit phone number.");
                return;
            }

            // Password check
            if (checkIsEmpty("#PASSWORD")) {
                toastr.error("Please enter a strong password.");
                return;
            }

            // Confirm Password check
            if (checkIsEmpty("#COM_PASSWORD")) {
                toastr.error("Please enter a confirm password.");
                return;
            }

            // Password match check
            if ($("#PASSWORD").val() !== $("#COM_PASSWORD").val()) {
                toastr.error("Password and Confirm Password do not match.");
                return;
            }

            // OTP check (6 digits)
            let otp = "";
            $("input[name='OTP[]']").each(function () {
                otp += $(this).val().trim();
            });

            if (otp.length !== 6 || !/^\d{6}$/.test(otp)) {
                toastr.error("Please enter a valid 6-digit OTP.");
                return;
            }

            $.ajax({
                url: "/api/company/submit_user_register_form",
                type: "POST",
                data: $("#user_register_form").serialize(),
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success === -1) {
                        toastr.error("Invalid OTP. Please enter the correct OTP and try again.");
                        $("input[name='OTP[]']").val("");
                        $("#digit-1").focus();
                        return;
                    }
                    if (success > 0) {
                        toastr.success("Registration successful! Redirecting to company page...");
                        window.location.href = "/company";
                    } else {
                        toastr.error("Registration failed. Please try again later.");
                    }
                }
            });

        });
    };
</script>