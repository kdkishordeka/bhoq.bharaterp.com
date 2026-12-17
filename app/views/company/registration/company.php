<?php
$jsonFile = 'assets/country_codes.json';
$jsonData = file_get_contents($jsonFile);
$places = json_decode($jsonData, true);
$user = $data["user"];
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
                                    <h5 class="mb-1">Company Registration</h5>
                                    <p>create new company</p>
                                </div>
                            </div>
                            <div class="pos-products">
                                <div class="row">
                                    <div class="col-12 col-sm-10 col-md-8 col-lg-6 m-auto">
                                        <form id="company_register_form">
                                            <div class="row">
                                                <div class="col-12 form-group mb-2">
                                                    <label class="form-label">Company Name <span class="text-danger"> *</span>:</label>
                                                    <input type="text" class="form-control" id="COMPANY_NAME" name="COMPANY_NAME" oninput="this.value = this.value.toUpperCase();"/>
                                                </div>
                                                <div class="col-12 form-group mb-2">
                                                    <label class="form-label">Tag line :</label>
                                                    <input type="text" class="form-control" id="TAG_LINE" name="TAG_LINE" oninput="this.value = this.value.toUpperCase();"/>
                                                </div>
                                                <div class="col-12 col-md-6 form-group mb-2">
                                                    <label class="form-label">Phone No<span class="text-danger"> *</span> :</label>
                                                    <input type="text" class="form-control" id="PHONE_NO" name="PHONE_NO" oninput="validate_phone_input(event)"/>
                                                </div>
                                                <div class="col-12 col-md-6 form-group mb-2">
                                                    <label class="form-label">Email Id<span class="text-danger"> *</span> :</label>
                                                    <input type="text" class="form-control" id="EMAIL" name="EMAIL" oninput="this.value = this.value.toLowerCase();"/>
                                                </div>
                                                <div class="col-12 col-md-6 form-group mb-2">
                                                    <label class="form-label">Owner Name :</label>
                                                    <input type="text" class="form-control" id="OWNER_NAME" name="OWNER_NAME" oninput="this.value = this.value.toUpperCase();"/>
                                                </div>
                                                <div class="col-12 col-md-6 form-group mb-2">
                                                    <label class="form-label">Owner Phone No :</label>
                                                    <input type="text" class="form-control" id="OWNER_PHONE" name="OWNER_PHONE" oninput="validate_phone_input(event)"/>
                                                </div>
                                                <div class="col-12 form-group mb-2">
                                                    <label class="form-label">Address<span class="text-danger"> *</span> :</label>
                                                    <textarea class="form-control" id="ADDRESS" name="ADDRESS" oninput="this.value = this.value.toUpperCase();"></textarea>
                                                </div>
                                                <div class="col-12 form-group mb-2">
                                                    <label class="form-label">Landmark :</label>
                                                    <input type="text" class="form-control" id="LANDMARK" name="LANDMARK" oninput="this.value = this.value.toUpperCase();"/>
                                                </div>
                                                <div class="col-12 col-md-6 form-group mb-2">
                                                    <label class="form-label">City<span class="text-danger"> *</span> :</label>
                                                    <input type="text" class="form-control" id="CITY" name="CITY" oninput="this.value = this.value.toUpperCase();"/>
                                                </div>
                                                <div class="col-12 col-md-6 form-group mb-2">
                                                    <label class="form-label">State<span class="text-danger"> *</span> :</label>
                                                    <input type="text" class="form-control" id="STATE" name="STATE" oninput="this.value = this.value.toUpperCase();"/>
                                                </div>
                                                <div class="col-12 col-md-6 form-group mb-2">
                                                    <label class="form-label">Country<span class="text-danger"> *</span> :</label>
                                                    <select class="form-control" id="COUNTRY" name="COUNTRY" oninput="this.value = this.value.toUpperCase();">
                                                        <?php foreach ($places as $place) { ?>
                                                            <option value="<?= $place["country"] ?>" <?= $place["country"] === "India" ? 'selected' : '' ?> ><?= $place["country"] ?></option>  
                                                        <?php } ?>
                                                    </select>
                                                </div>
                                                <div class="col-12 col-md-6 form-group mb-2">
                                                    <label class="form-label">Zip<span class="text-danger"> *</span> :</label>
                                                    <input type="text" class="form-control" id="ZIP" name="ZIP" oninput="validate_phone_input(event)"/>
                                                </div>
                                            </div>
                                            <input type="hidden" id="USER_ID" name="USER_ID" value="<?= $user["ID"] ?>"/>
                                            <input type="hidden" id="APP_NAME" name="APP_NAME" value="<?= Config::APP_NAME ?>"/>
                                            <input type="hidden" id="CURRENT_FYEAR" name="CURRENT_FYEAR" value="2026-27"/>
                                            <input type="hidden" id="ONLINE_ACCESS_URL" name="ONLINE_ACCESS_URL" value="<?= site_link ?>">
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
        $("#COMPANY_NAME").focus();
        setupFormKeyEvents("#company_register_form", "#save_details");
        submit_register_form();
    });

    const submit_register_form = () => {
        $(document).on("click", "#save_details", (e) => {
            e.preventDefault();

            // Helper to prevent dummy test data
            const isDummyData = (val) => {
                if (!val)
                    return false;
                const lower = val.toLowerCase().trim();

                // 1. Check exact matches against expanded blocklist
                const blockList = ["test", "testing", "demo", "dummy", "abc", "abcd", "nil", "na", "n/a", "none", "null", "qwerty", "asdf"];
                if (blockList.includes(lower))
                    return true;

                // 2. Check for purely repetitive characters (e.g., "aaaaa", "11111")
                if (/^(.)\1{2,}$/.test(lower))
                    return true;

                // 3. Check for obvious keyboard mashing or sequential patterns
                if (/(1234|abcd|qwer|asdf|zxcv)/i.test(lower))
                    return true;

                // 4. (Optional) Check if a typically string-based field consists entirely of numbers
                // NOTE: this applies to fields like Name, City, etc. which shouldn't be just "4321"
                if (/^\d{3,}$/.test(lower))
                    return true;

                return false;
            };

            const validateField = (selector, name) => {
                if (checkIsEmpty(selector)) {
                    toastr.error(`⚠️ ${name} is required.`);
                    return false;
                }
                if (isDummyData($(selector).val())) {
                    toastr.error(`⚠️ Please enter a real ${name} (invalid data detected).`);
                    return false;
                }
                return true;
            };

            if (!validateField("#COMPANY_NAME", "Company Name"))
                return;
            if (checkIsEmpty("#PHONE_NO")) {
                toastr.error("⚠️ Phone Number is required.");
                return;
            }
            const emailVal = $("#EMAIL").val().trim();
            const isValidEmail = (email) => {
                return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
            };
            if (checkIsEmpty("#EMAIL") || !isValidEmail(emailVal)) {
                toastr.error("⚠️ Valid Email Id is required.");
                return;
            }
            if (!validateField("#ADDRESS", "Company address"))
                return;
            if (!validateField("#CITY", "City"))
                return;
            if (!validateField("#STATE", "State"))
                return;
            if (checkIsEmpty("#COUNTRY")) {
                toastr.error("⚠️ Country is required.");
                return;
            }
            if (checkIsEmpty("#ZIP")) {
                toastr.error("⚠️ Zip Code is required.");
                return;
            }

            // disable button + show processing message
            $("#save_details").prop("disabled", true).text("⏳ Saving...");
            toastr.info("Please wait while we save your details...");

            $.ajax({
                url: "/api/company/registration",
                type: "POST",
                data: $("#company_register_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getUserAppKey() ?>',
                    'mid': '<?= Session::getUserId() ?>',
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now(),
                    'contentType': 'application/json'
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    let com = json.CONTENTS;

                    if (success > 0) {
                        toastr.success("✅ Company registered successfully!");
                        $("#company_register_form")[0].reset();
                        window.location = "/company/processing/" + com.UUID;
                    } else {
                        toastr.error("❌ Registration failed. Please try again.");
                    }

                    // enable button back
                    $("#save_details").prop("disabled", false).text("Save");
                },
                error: () => {
                    toastr.error("🚨 Something went wrong. Please try again later.");
                    $("#save_details").prop("disabled", false).text("Save");
                }
            });

        });
    };

</script>