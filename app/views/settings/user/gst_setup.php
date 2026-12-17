<?php
$profile = $data['profile'];
$service = $data['service'];
$labels = ['EINVOICE' => 'E-Invoice', 'EWAYBILL' => 'E-Way Bill'];
$profileId = $profile ? (int) $profile['ID'] : 0;
$live = $profile && (int) $profile['IS_LIVE_ENVIRONMENT'] === 1;
$savedPassword = $profile && (int) $profile['HAS_PASSWORD'] === 1;
$escape = function ($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$fields = function () use ($escape, $data, $service, $profileId) { ?>
    <input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>">
    <input type="hidden" name="service" value="<?= $escape($service) ?>">
    <input type="hidden" name="profile" value="<?= $profileId ?>">
<?php };
require view_path . '/global/head.php';
?>

<div class="page-wrapper">
    <div class="content settings-content">
        <div class="page-header settings-pg-header">
            <div class="page-title">
                <h4>GST Setup</h4>
                <h6>Manage MyGSTCafe logins for E-Invoice and E-Way Bill.</h6>
            </div>
        </div>

        <div class="settings-wrapper d-flex">
            <div class="settings-sidebar" id="sidebar2">
                <div class="sidebar-inner slimscroll">
                    <div id="sidebar-menu5" class="sidebar-menu">
                        <h4 class="fw-bold fs-18 mb-2 pb-2">Settings</h4>
                        <ul>
                            <?php foreach (Menu::getSettingsMenu() as $menu) { ?>
                                <li class="submenu">
                                    <a href="javascript:void(0);"><i data-feather="<?= $escape($menu['icon']) ?>"></i><span><?= $escape($menu['label']) ?></span><span class="menu-arrow"></span></a>
                                    <?php if (!empty($menu['sub_menu'])) { ?>
                                        <ul>
                                            <?php foreach ($menu['sub_menu'] as $sub) { ?>
                                                <li><a href="<?= $escape($sub['url']) ?>" <?= $sub['url'] === '/setting/gst_setup' ? 'class="active" aria-current="page"' : '' ?>><?= $escape($sub['label']) ?></a></li>
                                            <?php } ?>
                                        </ul>
                                    <?php } ?>
                                </li>
                            <?php } ?>
                        </ul>
                    </div>
                </div>
            </div>

            <main class="flex-fill min-w-0" aria-label="GST setup">
                <?php if ($data['error'] !== '') { ?>
                    <div class="alert alert-danger" role="alert"><?= $escape($data['error']) ?></div>
                <?php } else { ?>
                    <?php if ($data['notice']) { ?>
                        <div class="alert <?= $data['notice'][0] ? 'alert-success' : 'alert-warning' ?> text-break" role="status"><?= $escape($data['notice'][1]) ?></div>
                    <?php } ?>
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <nav class="btn-group" aria-label="GST service">
                                <?php foreach ($labels as $code => $label) { ?>
                                    <a href="/setting/gst_setup?service=<?= $escape($code) ?>" class="btn <?= $code === $service ? 'btn-primary' : 'btn-outline-secondary' ?>" <?= $code === $service ? 'aria-current="page"' : '' ?>><?= $escape($label) ?></a>
                                <?php } ?>
                            </nav>
                            <a class="btn btn-outline-secondary" href="/setting/gst_setup?service=<?= $escape($service) ?>&amp;profile=0">Add profile</a>
                        </div>
                        <div class="card-body">
                            <?php $serviceProfiles = array_filter($data['profiles'], function ($item) use ($service) { return $item['API_ID'] === $service; }); ?>
                            <form action="/setting/gst_setup" method="get" class="row g-2 align-items-end mb-4 <?= !$serviceProfiles ? 'd-none' : '' ?>" id="gst-profile-picker">
                                <input type="hidden" name="service" value="<?= $escape($service) ?>">
                                <div class="col-md-7">
                                    <label for="gst-profile-select" class="form-label">Saved profile</label>
                                    <select class="form-select" id="gst-profile-select" name="profile">
                                        <?php if (!$profile) { ?><option value="0" selected>Choose a saved profile</option><?php } ?>
                                        <?php foreach ($serviceProfiles as $item) { ?>
                                            <option value="<?= (int) $item['ID'] ?>" <?= (int) $item['ID'] === $profileId ? 'selected' : '' ?>><?= $escape($item['COMPANY_GSTIN']) ?> · <?= (int) $item['IS_LIVE_ENVIRONMENT'] === 1 ? 'Production' : 'Sandbox' ?> · <?= $escape($item['USERNAME']) ?></option>
                                        <?php } ?>
                                    </select>
                                </div>
                                <div class="col-auto"><button class="btn btn-outline-secondary" type="submit">Open profile</button></div>
                            </form>

                            <h5 class="mb-3"><span id="gst-profile-mode"><?= $profile ? 'Edit' : 'New' ?></span> <?= $escape($labels[$service]) ?> profile</h5>
                            <form action="/setting/gst_setup" method="post" class="row g-3 js-gst-ajax-form"
                                  data-pending="Saving…" data-failure="The GST profile save could not be confirmed. Check the saved profile before retrying.">
                                <?php $fields(); ?>
                                <input type="hidden" name="action" value="save">
                                <div class="col-md-6">
                                    <label class="form-label" for="gst-setup-gstin">GSTIN</label>
                                    <input type="text" class="form-control text-uppercase" id="gst-setup-gstin" name="gstin" maxlength="15" pattern="[0-9]{2}[A-Za-z0-9]{13}" value="<?= $escape($profile ? $profile['COMPANY_GSTIN'] : $data['company_gstin']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="gst-setup-environment">Environment</label>
                                    <select class="form-select" id="gst-setup-environment" name="environment">
                                        <option value="0" <?= !$live ? 'selected' : '' ?>>Sandbox</option>
                                        <option value="1" <?= $live ? 'selected' : '' ?>>Production</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="gst-setup-username">API username</label>
                                    <input type="text" class="form-control" id="gst-setup-username" name="username" maxlength="100" autocomplete="off" value="<?= $escape($profile ? $profile['USERNAME'] : '') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="gst-setup-password">API password</label>
                                    <input type="password" class="form-control" id="gst-setup-password" name="password" maxlength="255" autocomplete="new-password" <?= $savedPassword ? 'aria-describedby="gst-password-help"' : 'required' ?>>
                                    <div class="form-text <?= !$savedPassword ? 'd-none' : '' ?>" id="gst-password-help">Leave blank to keep the saved password for this login.</div>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="gst-setup-both" name="both" value="1" aria-describedby="gst-both-help">
                                        <label class="form-check-label" for="gst-setup-both">Use this login for both services</label>
                                    </div>
                                    <div class="form-text" id="gst-both-help">Enter the password to apply it to both services for this GSTIN and environment.</div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">Save GST profile</button>
                                    <div role="status" aria-live="polite">
                                        <div class="alert d-none mb-0 mt-3 js-gst-form-status"></div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <section class="card <?= !$savedPassword ? 'd-none' : '' ?>" aria-labelledby="gst-test-heading" id="gst-profile-tests">
                        <div class="card-body">
                            <h5 class="mb-3" id="gst-test-heading">Test saved profile</h5>
                            <?php if ($data['connection_checks_available']) {
                                $check = $data['connection_check'];
                                ?>
                                <dl class="row mb-3">
                                    <dt class="col-md-4">Last connection check</dt>
                                    <dd class="col-md-8 mb-0">
                                        <span id="gst-connection-result"><?= $check['passed'] === null ? 'Never checked' : ($check['passed'] ? 'Passed' : 'Failed') ?></span>
                                        <span id="gst-connection-time" <?= $check['passed'] === null ? 'hidden' : '' ?>>
                                            · <time<?= $check['datetime'] === '' ? '' : ' datetime="' . $escape($check['datetime']) . '"' ?>><?= $escape($check['time_label']) ?></time>
                                        </span>
                                    </dd>
                                </dl>
                            <?php } else { ?>
                                <p class="text-muted">The E-Invoice Credentials migration enables saved connection checks.</p>
                            <?php } ?>
                            <form action="/setting/gst_setup" method="post" class="mb-3 js-gst-ajax-form"
                                  data-pending="Testing connection…" data-failure="The connection test could not be completed. Try again.">
                                <?php $fields(); ?>
                                <input type="hidden" name="action" value="test_connection">
                                <button type="submit" class="btn btn-outline-primary">Test connection</button>
                                <div role="status" aria-live="polite">
                                    <div class="alert d-none mb-0 mt-3 js-gst-form-status"></div>
                                </div>
                            </form>
                            <details class="<?= $live ? 'd-none' : '' ?>" <?= $data['notice'] ? 'open' : '' ?>>
                                <summary>Generate a sandbox document</summary>
                                <form action="/setting/gst_setup" method="post" class="mt-3 js-gst-ajax-form"
                                      data-pending="Generating…" data-failure="Sandbox generation could not be confirmed. Check the document status before retrying.">
                                    <?php $fields(); ?>
                                    <input type="hidden" name="action" value="test_generate">
                                    <label class="form-label" for="gst-setup-payload">Sandbox JSON payload</label>
                                    <textarea id="gst-setup-payload" name="payload" class="form-control font-monospace" rows="8" spellcheck="false" required></textarea>
                                    <div class="form-text">Use sandbox parties and a unique document number.</div>
                                    <button type="submit" class="btn btn-outline-primary mt-3">Generate test <?= $escape($labels[$service]) ?></button>
                                    <div role="status" aria-live="polite">
                                        <div class="alert d-none mb-0 mt-3 js-gst-form-status"></div>
                                    </div>
                                </form>
                            </details>
                        </div>
                    </section>
                <?php } ?>
            </main>
        </div>
    </div>
    <?php require view_path . '/global/company_footer.php'; ?>
</div>
<?php require view_path . '/global/footer.php'; ?>
<script>
    (function ($) {
        const $forms = $('.js-gst-ajax-form');
        let submitting = false;

        function updateConnectionCheck(check) {
            if (!check) {
                return;
            }
            const checked = check.passed !== null;
            const $time = $('#gst-connection-time');
            $('#gst-connection-result').text(checked ? (check.passed ? 'Passed' : 'Failed') : 'Never checked');
            $time.prop('hidden', !checked);
            if (checked) {
                $time.find('time').attr('datetime', check.datetime).text(check.time_label);
            } else {
                $time.find('time').removeAttr('datetime').empty();
            }
        }

        function updateSavedProfile($form, profile, url) {
            const live = profile.environment === '1';
            const $tests = $('#gst-profile-tests');
            const $picker = $('#gst-profile-select');
            let $option = $picker.find('option[value="' + profile.id + '"]');
            if (!$option.length) {
                $option = $('<option>').val(profile.id).appendTo($picker);
            }
            $option.text(profile.gstin + ' · ' + (live ? 'Production' : 'Sandbox') + ' · ' + profile.username);
            $picker.find('option[value="0"]').remove();
            $picker.val(profile.id);
            $('#gst-profile-picker').removeClass('d-none');

            $form.find('[name=profile]').val(profile.id);
            $('#gst-profile-mode').text('Edit');
            $('#gst-setup-gstin').val(profile.gstin);
            $('#gst-setup-environment').val(profile.environment);
            $('#gst-setup-username').val(profile.username);
            $('#gst-setup-password').val('').prop('required', false).attr('aria-describedby', 'gst-password-help');
            $('#gst-password-help').removeClass('d-none');
            $('#gst-setup-both').prop('checked', false);

            $tests.removeClass('d-none').find('[name=profile]').val(profile.id);
            $tests.find('.js-gst-form-status').addClass('d-none').empty();
            $tests.find('details').toggleClass('d-none', live);
            window.history.replaceState(window.history.state, '', url + '?' + $.param({
                service: $form.find('[name=service]').val(), profile: profile.id
            }));
        }

        $forms.on('submit', function (event) {
            event.preventDefault();
            if (submitting) {
                return;
            }

            const $form = $(this);
            const isSave = $form.find('[name=action]').val() === 'save';
            const url = $form.attr('action');
            const data = $form.serialize();
            const $controls = $form.find(':input:enabled').not('[type=hidden]').add($forms.find(':submit:enabled'));
            const $button = $form.find(':submit');
            const buttonText = $button.text();
            const $status = $form.find('.js-gst-form-status');
            const showStatus = function (message, success) {
                $status.removeClass('d-none alert-success alert-danger')
                    .addClass(success ? 'alert-success' : 'alert-danger').text(message);
            };

            submitting = true;
            $form.attr('aria-busy', 'true');
            $controls.prop('disabled', true);
            $button.text($form.attr('data-pending'));
            $status.addClass('d-none').empty();

            $.ajax({url: url, type: 'POST', data: data, dataType: 'json', timeout: isSave ? 30000 : 45000})
                .done(function (response) {
                    if (isSave) {
                        updateSavedProfile($form, response.profile, url);
                    }
                    updateConnectionCheck(response.connection_check);
                    showStatus(response.message, true);
                })
                .fail(function (request) {
                    const response = request.responseJSON;
                    if (response) {
                        updateConnectionCheck(response.connection_check);
                    }
                    showStatus((response && response.message) || $form.attr('data-failure'), false);
                })
                .always(function () {
                    $controls.prop('disabled', false);
                    $button.text(buttonText);
                    $form.removeAttr('aria-busy');
                    submitting = false;
                });
        });
    })(jQuery);
</script>
