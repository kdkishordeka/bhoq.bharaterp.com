<?php
$company = $data["company"];
$country_list = $data["country_list"];
$state_list = $data["state_list"];
$cronCsrf = Session::getString('CRON_SETTINGS_CSRF');
if ($cronCsrf === '') {
    $cronCsrf = bin2hex(openssl_random_pseudo_bytes(32));
    Session::setSession('CRON_SETTINGS_CSRF', $cronCsrf);
}
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Business Settings</h4>
                    <h6>Update Business Settings</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2">
                    <button type="button" class="btn btn-outline-secondary btn-icon"
                            data-bs-toggle="modal" data-bs-target="#company-cron-settings"
                            title="Recurring Billing" aria-label="Recurring Billing"
                            aria-haspopup="dialog" aria-controls="company-cron-settings">
                        <i class="ti ti-calendar-time" aria-hidden="true"></i>
                    </button>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
            <div class="page-btn">
                <a href="/" class="btn btn-secondary"><i data-feather="arrow-left" class="me-2"></i>Back to Home</a>
            </div>
        </div>
        <div class="row">
            <div class="col-12 col-sm-12 col-md-6">
                <div class="accordion-item border mb-4">
                    <h2 class="accordion-header" id="headingCompanyInformation">
                        <div class="accordion-button collapsed bg-white" data-bs-toggle="collapse" data-bs-target="#CompanyInformation" aria-expanded="true" aria-controls="CompanyInformation">
                            <div class="d-flex align-items-center justify-content-between flex-fill">
                                <h5 class="d-flex align-items-center"><i data-feather="image" class="text-primary me-2"></i><span>Company Information</span></h5>
                            </div>
                        </div>
                    </h2>
                    <div id="CompanyInformation" class="accordion-collapse collapse show" aria-labelledby="headingCompanyInformation">
                        <div class="accordion-body border-top">
                            <div class="text-editor add-list add">
                                <div class="row">
                                    <div class="col-6">
                                        <div class="add-choosen">
                                            <div class="mb-3">
                                                <div class="image-upload image-upload-two">
                                                    <input type="file" <?= Session::getTextFieldValue("COMPANY_LOGO", NULL) ?>>
                                                    <div class="image-uploads">
                                                        <i data-feather="plus-circle" class="plus-down-add me-0"></i>
                                                        <h4>Company Logo</h4>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="phone-img" id="view_company_logo">
                                                <img src="<?= system_settings::getSetting(system_settings::COMPANY_LOGO) ?>" alt="image">
                                                <a href="javascript:void(0);"><i data-feather="x" class="x-square-add remove-product"></i></a>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="add-choosen">
                                            <div class="mb-3">
                                                <div class="image-upload image-upload-two">
                                                    <input type="file" <?= Session::getTextFieldValue("COMPANY_WATERMARK", NULL) ?>>
                                                    <div class="image-uploads">
                                                        <i data-feather="plus-circle" class="plus-down-add me-0"></i>
                                                        <h4>Watermark</h4>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="phone-img" id="view_company_watermark">
                                                <img src="<?= system_settings::getSetting(system_settings::COMPANY_WATERMARK) ?>" alt="image">
                                                <a href="javascript:void(0);"><i data-feather="x" class="x-square-add remove-product"></i></a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-12">
                                    <div class="mb-3">
                                        <label class="form-label">Company Name<span class="text-danger ms-1">*</span></label>
                                        <input type="text" class="form-control" <?= Session::getTextFieldValue("COMPANY_NAME", $company) ?>>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="mb-3">
                                        <label class="form-label">Tagline Name<span class="text-danger ms-1">*</span></label>
                                        <input type="text" class="form-control" <?= Session::getTextFieldValue("TAG_LINE", $company) ?>>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-12 col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Company Phone<span class="text-danger ms-1">*</span></label>
                                        <input type="text" class="form-control" <?= Session::getTextFieldValue("PHONE_NO", $company) ?>>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-12 col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Company Email<span class="text-danger ms-1">*</span></label>
                                        <input type="text" class="form-control" <?= Session::getTextFieldValue("EMAIL", $company) ?>>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-12 col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Owner Name<span class="text-danger ms-1">*</span></label>
                                        <input type="text" class="form-control" <?= Session::getTextFieldValue("OWNER_NAME", $company) ?>>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-12 col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Owner Phone<span class="text-danger ms-1">*</span></label>
                                        <input type="text" class="form-control" <?= Session::getTextFieldValue("OWNER_PHONE", $company) ?>>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="accordion-item border mb-4"> 
                    <h2 class="accordion-header" id="headingTaxInformation">
                        <div class="accordion-button collapsed bg-white" data-bs-toggle="collapse" data-bs-target="#TaxInformation" aria-expanded="true" aria-controls="TaxInformation">
                            <div class="d-flex align-items-center justify-content-between flex-fill">
                                <h5 class="d-flex align-items-center"><i data-feather="life-buoy" class="text-primary me-2"></i><span>Tax Information</span></h5>
                            </div>
                        </div>
                    </h2>
                    <div id="TaxInformation" class="accordion-collapse collapse show" aria-labelledby="headingTaxInformation">
                        <div class="accordion-body border-top">
                            <div class="row">
                                <div class="col-sm-6 col-12">
                                    <div class="mb-3">
                                        <label class="form-label">GST Type<span class="text-danger ms-1">*</span></label>
                                        <select class="form-control"  <?= Session::getTextFieldValue("GSTN_REG_TYPE", $company) ?>>
                                            <option value="" <?= $company["GSTN_REG_TYPE"] == "" ? 'selected' : '' ?>>Select</option>
                                            <option value="Regular" <?= $company["GSTN_REG_TYPE"] == "Regular" ? 'selected' : '' ?>>Regular</option>
                                            <option value="Composition" <?= $company["GSTN_REG_TYPE"] == "Composition" ? 'selected' : '' ?>>Composition</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-12">
                                    <div class="mb-3">
                                        <label class="form-label">GST No<span class="text-danger ms-1">*</span></label>
                                        <input type="text" class="form-control" <?= Session::getTextFieldValue("GSTN", $company) ?>>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-12">
                                    <div class="mb-3">
                                        <label class="form-label">Pan No<span class="text-danger ms-1">*</span></label>
                                        <input type="text" class="form-control" <?= Session::getTextFieldValue("PAN_NO", $company) ?>>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-12">
                                    <div class="mb-3">
                                        <label class="form-label">Tin No<span class="text-danger ms-1">*</span></label>
                                        <input type="text" class="form-control" <?= Session::getTextFieldValue("TIN_NO", $company) ?>>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-12">
                                    <div class="mb-3">
                                        <label class="form-label">Cst No<span class="text-danger ms-1">*</span></label>
                                        <input type="text" class="form-control" <?= Session::getTextFieldValue("CST_NO", $company) ?>>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-12">
                                    <div class="mb-3">
                                        <label class="form-label">Fssai No<span class="text-danger ms-1">*</span></label>
                                        <input type="text" class="form-control" <?= Session::getTextFieldValue("FSSAI_NO", $company) ?>>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-12">
                                    <div class="mb-3">
                                        <label class="form-label">License No<span class="text-danger ms-1">*</span></label>
                                        <input type="text" class="form-control" <?= Session::getTextFieldValue("LICENSE_NO", $company) ?>>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-12">
                                    <div class="mb-3">
                                        <label class="form-label">Sale Tax No<span class="text-danger ms-1">*</span></label>
                                        <input type="text" class="form-control" <?= Session::getTextFieldValue("SERVICE_TAX_NO", $company) ?>>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-12 col-md-6">
                <div class="accordions-items-seperate" id="accordionSpacingExample">
                    <div class="accordion-item border mb-4">
                        <h2 class="accordion-header" id="headingCompanyAddress">
                            <div class="accordion-button collapsed bg-white" data-bs-toggle="collapse" data-bs-target="#CompanyAddress" aria-expanded="true" aria-controls="CompanyAddress">
                                <div class="d-flex align-items-center justify-content-between flex-fill">
                                    <h5 class="d-flex align-items-center"><i data-feather="info" class="text-primary me-2"></i><span>Company Address</span></h5>
                                </div>
                            </div>
                        </h2>
                        <div id="CompanyAddress" class="accordion-collapse collapse show" aria-labelledby="headingCompanyAddress">
                            <div class="accordion-body border-top">
                                <div class="row">
                                    <div class="col-12">
                                        <div class="mb-3">
                                            <label class="form-label">Address<span class="text-danger ms-1">*</span></label>
                                            <textarea class="form-control" rows="6" <?= Session::getTextFieldValue("ADDRESS", $company) ?>><?= $company["ADDRESS"] ?></textarea>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <div class="mb-3">
                                            <label class="form-label">Landmark<span class="text-danger ms-1">*</span></label>
                                            <input type="text" class="form-control" <?= Session::getTextFieldValue("LANDMARK", $company) ?>>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <div class="mb-3">
                                            <label class="form-label">City<span class="text-danger ms-1">*</span></label>
                                            <input type="text" class="form-control" <?= Session::getTextFieldValue("CITY", $company) ?>>
                                        </div>
                                    </div>
                                    <div class="col-sm-6 col-12">
                                        <div class="mb-3">
                                            <label class="form-label">Country<span class="text-danger ms-1">*</span></label>
                                            <?php if (count($country_list) > 0) { ?>
                                                <select class="form-control" name="COUNTRY" id="COUNTRY">
                                                    <?php foreach ($country_list as $country) { ?>
                                                        <option value="<?= $country["PLACE_NAME"] ?>" <?= $company["COUNTRY"] == $country["PLACE_NAME"] ? 'selected' : '' ?> ><?= $country["PLACE_NAME"] ?></option>
                                                    <?php } ?>
                                                </select>
                                            <?php } else { ?>
                                                <input type="text" class="form-control" <?= Session::getTextFieldValue("COUNTRY", $company) ?>>
                                            <?php } ?>
                                        </div>
                                    </div>
                                    <div class="col-sm-6 col-12">
                                        <div class="mb-3">
                                            <label class="form-label">State<span class="text-danger ms-1">*</span></label>
                                            <div id="state-field-container">
                                                <?php
                                                $selected_country = isset($company["COUNTRY"]) ? $company["COUNTRY"] : '';
                                                $filtered_states = array();
                                                foreach ($state_list as $state) {
                                                    // Find country ID for selected country
                                                    $country_id = '';
                                                    foreach ($country_list as $c) {
                                                        if ($c["PLACE_NAME"] === $selected_country) {
                                                            $country_id = $c["ID"];
                                                            break;
                                                        }
                                                    }
                                                    if ($state["PARENT_ID"] === $country_id) {
                                                        $filtered_states[] = $state;
                                                    }
                                                }
                                                if (count($filtered_states) > 0) {
                                                    ?>
                                                    <select class="form-control" id="STATE" name="STATE">
                                                        <?php foreach ($filtered_states as $state) { ?>
                                                            <option value="<?= $state["PLACE_NAME"] ?>" <?= (isset($company["STATE"]) && $company["STATE"] == $state["PLACE_NAME"]) ? 'selected' : '' ?> ><?= $state["PLACE_NAME"] ?></option>
                                                        <?php } ?>
                                                    </select>
                                                    <?php
                                                } else {
                                                    ?>
                                                    <input type="text" class="form-control" id="STATE" name="STATE" <?= Session::getTextFieldValue("STATE", $company) ?>>
                                                <?php } ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6 col-12">
                                        <div class="mb-3">
                                            <label class="form-label">Pin Code<span class="text-danger ms-1">*</span></label>
                                            <input type="text" class="form-control" <?= Session::getTextFieldValue("ZIP", $company) ?>>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item border mb-4">
                        <h2 class="accordion-header" id="headingOtherInformation">
                            <div class="accordion-button collapsed bg-white" data-bs-toggle="collapse" data-bs-target="#OtherInformation" aria-expanded="true" aria-controls="OtherInformation">
                                <div class="d-flex align-items-center justify-content-between flex-fill">
                                    <h5 class="d-flex align-items-center"><i data-feather="list" class="text-primary me-2"></i><span>Other Information</span></h5>
                                </div>
                            </div>
                        </h2>
                        <div id="OtherInformation" class="accordion-collapse collapse show" aria-labelledby="headingOtherInformation">
                            <div class="accordion-body border-top">
                                <div class="row">
                                    <div class="col-sm-6 col-12">
                                        <div class="mb-3">
                                            <label class="form-label">Register On<span class="text-danger ms-1">*</span></label>
                                            <input type="text" class="form-control" value="<?= date("d-m-Y", $company["REGISTER_ON"] / 1000) ?>" readonly>
                                        </div>
                                    </div>
                                    <div class="col-sm-6 col-12">
                                        <div class="mb-3 add-product">
                                            <label class="form-label">Valid Till<span class="text-danger ms-1">*</span></label>
                                            <input type="text" class="form-control" value="<?= date("d-m-Y", $company["VALID_TILL"] / 1000) ?>" readonly>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item border mb-4"> 
                        <h2 class="accordion-header" id="headingFinancialSettings">
                            <div class="accordion-button collapsed bg-white" data-bs-toggle="collapse" data-bs-target="#FinancialSettings" aria-expanded="true" aria-controls="FinancialSettings">
                                <div class="d-flex align-items-center justify-content-between flex-fill">
                                    <h5 class="d-flex align-items-center"><i data-feather="calendar" class="text-primary me-2"></i><span>Financial Settings</span></h5>
                                </div>
                            </div>
                        </h2>
                        <div id="FinancialSettings" class="accordion-collapse collapse show" aria-labelledby="headingFinancialSettings">
                            <div class="accordion-body border-top">
                                <div class="row">
                                    <div class="col-sm-6 col-12">
                                        <div class="mb-3">
                                            <label class="form-label">Online Access URL<span class="text-danger ms-1">*</span></label>
                                            <input type="text" class="form-control" <?= Session::getTextFieldValue("ONLINE_ACCESS_URL", $company) ?> <?= !empty($company["ONLINE_ACCESS_URL"]) ? "readonly" : "" ?>>
                                        </div>
                                    </div>
                                    <div class="col-sm-6 col-12">
                                        <div class="mb-3">
                                            <label class="form-label">Current Financial Year<span class="text-danger ms-1">*</span></label>
                                            <input type="text" class="form-control" <?= Session::getTextFieldValue("CURRENT_FYEAR", $company) ?>>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<div class="modal fade" id="company-cron-settings" tabindex="-1" aria-labelledby="company-cron-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="company-cron-title">Recurring Billing</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="company-cron-key-form" class="modal-body">
                <label for="company-cron-api-key" class="form-label">Cron-job.org API key</label>
                <p class="text-muted mb-2" id="company-cron-key-status" role="status">Checking API key status…</p>
                <input type="hidden" id="company-cron-csrf" value="<?= htmlspecialchars($cronCsrf, ENT_QUOTES, 'UTF-8') ?>">
                <fieldset disabled>
                    <input type="password" id="company-cron-api-key" class="form-control"
                           autocomplete="new-password" maxlength="512" required>
                    <div class="d-flex justify-content-end mt-3">
                        <button type="submit" class="btn btn-primary">Save API key</button>
                    </div>
                </fieldset>
            </form>
        </div>
    </div>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>

    let countryList = <?php echo json_encode($country_list); ?>;
    let stateList = <?php echo json_encode($state_list); ?>;

    $(document).ready(function () {
        const cronKeyFieldset = $('#company-cron-key-form fieldset');
        const cronKey = $('#company-cron-api-key');
        const cronStatus = $('#company-cron-key-status');
        const cronSettingsRequest = {
            url: '/api/company_settings/cron_job_org',
            dataType: 'json',
            success: function (response) {
                cronStatus.text(response.CONFIGURED ? 'API key saved. Enter a new key to replace it.' : 'No API key saved.');
                cronKeyFieldset.prop('disabled', false);
            },
            error: function (xhr) {
                cronStatus.text(xhr.status === 403
                    ? 'A company admin can manage the Cron-job.org API key.'
                    : 'Could not load the API key status. Refresh the page to try again.');
            }
        };
        $('#company-cron-settings')
            .on('show.bs.modal', function () {
                cronKeyFieldset.prop('disabled', true);
                cronStatus.text('Checking API key status…');
                $.ajax(cronSettingsRequest);
            })
            .on('hidden.bs.modal', function () {
                cronKey.val('');
            });
        $('#company-cron-key-form').on('submit', function (event) {
            event.preventDefault();
            const button = $(this).find('button[type="submit"]').prop('disabled', true);
            $.ajax($.extend({}, cronSettingsRequest, {
                type: 'POST',
                data: {API_KEY: cronKey.val(), CSRF_TOKEN: $('#company-cron-csrf').val()},
                success: function (response) {
                    cronKey.val('');
                    cronSettingsRequest.success(response);
                    toastr.success('Cron-job.org API key saved.');
                },
                error: function (xhr) {
                    toastr.error(xhr.status === 400 ? 'Enter a valid Cron-job.org API key.' : 'The API key could not be saved.');
                },
                complete: function () {
                    button.prop('disabled', false);
                }
            }));
        });

        $("#COMPANY_LOGO").change((e) => {
            if (e.target.files && e.target.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    $.ajax({
                        url: '/api/system_setting/company_logo',
                        type: "POST",
                        data: {
                            IMAGE: e.target.result
                        },
                        headers: {
                            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                            'mid': '<?= Session::getCompanyId() ?>',
                            'uid': <?= Session::getAppUserId() ?>,
                            'channel': 'WEB',
                            'request-on': Date.now()
                        },
                        beforeSend: () => {
                            toastr.info("Uploading image...", {closeButton: true, tapToDismiss: false});
                        },
                        success: (resp) => {
                            const json = JSON.parse(resp);
                            if (parseInt(json.SUCCESS) > 0) {
                                $('#view_company_logo img').attr('src', e.target.result);
                                $('#view_company_logo').show();
                                toastr.success("Logo updated successfully!", {closeButton: true, tapToDismiss: false});
                            } else {
                                toastr.error(json.MASSAGE || "Update failed.", {closeButton: true});
                            }
                        },
                        error: (xhr, status, error) => {
                            console.error("Error:", status, error);
                            toastr.error("Image upload failed. Please try again.", {closeButton: true});
                        }
                    });
                };
                reader.readAsDataURL(e.target.files[0]);
            }
        });

        $("#COMPANY_WATERMARK").change((e) => {
            if (e.target.files && e.target.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    $.ajax({
                        url: '/api/system_setting/company_watermark',
                        type: "POST",
                        data: {
                            IMAGE: e.target.result
                        },
                        headers: {
                            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                            'mid': '<?= Session::getCompanyId() ?>',
                            'uid': <?= Session::getAppUserId() ?>,
                            'channel': 'WEB',
                            'request-on': Date.now()
                        },
                        beforeSend: () => {
                            toastr.info("Uploading image...", {closeButton: true, tapToDismiss: false});
                        },
                        success: (resp) => {
                            const json = JSON.parse(resp);
                            if (parseInt(json.SUCCESS) > 0) {
                                $('#view_company_watermark img').attr('src', e.target.result);
                                $('#view_company_watermark').show();
                                toastr.success("Logo updated successfully!", {closeButton: true, tapToDismiss: false});
                            } else {
                                toastr.error(json.MASSAGE || "Update failed.", {closeButton: true});
                            }
                        },
                        error: (xhr, status, error) => {
                            console.error("Error:", status, error);
                            toastr.error("Image upload failed. Please try again.", {closeButton: true});
                        }
                    });
                };
                reader.readAsDataURL(e.target.files[0]);
            }
        });

        $("#COUNTRY").change(function () {
            const selectedCountryName = $(this).val();
            const selectedCountry = countryList.find(c => c.PLACE_NAME === selectedCountryName);
            if (selectedCountry) {
                const countryId = selectedCountry.ID;
                const filteredStates = stateList.filter(s => s.PARENT_ID === countryId);
                if (filteredStates.length > 0) {
                    let stateOptions = '';
                    filteredStates.forEach(state => {
                        stateOptions += `<option value="${state.PLACE_NAME}">${state.PLACE_NAME}</option>`;
                    });
                    $('#state-field-container').html(`<select class="form-control" id="STATE" name="STATE">${stateOptions}</select>`);
                    attachStateChangeHandler();
                } else {
                    $('#state-field-container').html(`<input type="text" class="form-control" id="STATE" name="STATE" value="" placeholder="Enter state name">`);
                    attachStateBlurHandler();
                }
                updateSetting("COUNTRY_CODE", countryId);
                updateSetting("COUNTRY_NAME", selectedCountryName);
            }
            updateCompanyInfo({
                key: "COUNTRY",
                value: selectedCountryName
            });
        });

        function attachStateChangeHandler() {
            $("#STATE").change(function () {
                const selectedState = $(this).val();
                const matchedStateCode = getStateCodeByName(selectedState);
                updateCompanyInfo({
                    key: "STATE",
                    value: selectedState
                });
                updateSetting("STATE_CODE", matchedStateCode);
                updateSetting("STATE_NAME", selectedState);
            });
        }

        function attachStateBlurHandler() {
            const $state = $("#STATE");
            $state.data('original-value', $state.val() || '');
            $state.on('blur', function () {
                const stateValue = $(this).val() || '';
                const originalValue = $(this).data('original-value') || '';
                if (stateValue !== originalValue) {
                    updateCompanyInfo({
                        key: "STATE",
                        value: stateValue
                    });
                    $(this).data('original-value', stateValue);
                }
            });
        }

        attachStateChangeHandler();

        $('input[type="text"], textarea, select').on('blur', function () {
            var $field = $(this);
            var currentValue = $field.val();
            var originalValue = $field.data('original-value') || '';
            if (currentValue !== originalValue) {
                var fieldName = $field.attr('name') || $field.attr('id') || '';
                var data = {
                    key: fieldName,
                    value: currentValue
                };
                updateCompanyInfo(data);
                $field.data('original-value', currentValue);
            }
        }).each(function () {
            $(this).data('original-value', $(this).val());
        });
    });

    const updateCompanyInfo = (data) => {
        $.ajax({
            url: "/api/company/quick_update",
            type: "POST",
            data: data,
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': <?= Session::getUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                const json = typeof resp === 'string' ? JSON.parse(resp) : resp;
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Company information updated successfully!", {closeButton: true, tapToDismiss: false});
                } else {
                    toastr.error(json.MASSAGE || "Update failed.", {closeButton: true});
                }
            },
            error: (xhr, status, error) => {
                console.error("Error:", status, error);
                toastr.error("Update failed. Please try again.", {closeButton: true});
            }
        });
    };



    function getStateCodeByName(stateName) {
        if (!stateName || stateName.trim().length < 2)
            return "";

        for (let i = 0; i < stateList.length; i++) {
            if (stateList[i].PLACE_NAME === stateName) {
                return stateList[i].PLACE_CODE;
            }
        }
        return "";
    }


    function updateSetting(id, value) {
        $.ajax({
            url: '/api/system_setting/update_config',
            method: 'POST',
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            data: {
                SETTING_KEY: id,
                SETTING_VALUE: value
            },
            success: function (response) {
                console.log(`Setting ${id} updated successfully.`, response);
            },
            error: function (xhr) {
                console.error(`Failed to update setting ${id}:`, xhr.responseText);
            }
        });
    }

</script>
