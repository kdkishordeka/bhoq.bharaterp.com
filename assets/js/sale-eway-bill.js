(function ($) {
    'use strict';

    window.setupSaleEwayBill = function (getSaleId, hasExistingBill) {
        const modal = $('#Sale_Eway_Bill_Modal');
        const trigger = $('#generate_ewaybill_btn');
        const panel = modal.find('[data-sale-ewb-panel]');
        const notice = modal.find('[data-sale-ewb-notice]');
        const error = modal.find('[data-sale-ewb-error]');
        const recovery = modal.find('[data-sale-ewb-recovery]');
        const companyRefresh = recovery.find('[data-sale-ewb-company-refresh]');
        let busy = false;
        let saleId = '';
        let environment = 'sandbox';
        let panelUrl = '';
        const pinLookups = new WeakMap();

        function updateTransport() {
            const mode = panel.find('[name="TransMode"]').val();
            if (mode === undefined) return;

            const docs = panel.find('[name="TransDocNo"], [name="TransDocDt"]');
            const docsStarted = docs.toArray().some(field => field.value.trim() !== '');
            panel.find('[name="VehNo"], [name="VehType"]').prop('disabled', mode !== '1');
            panel.find('[name="VehNo"]').prop('required', mode === '1');
            panel.find('[name="TransId"]').prop('required', mode === '');
            docs.prop('disabled', mode === '').prop('required', mode !== '' && (mode !== '1' || docsStarted));
        }

        function updateDispatchWarning() {
            const warning = panel.find('[data-sale-ewb-rejected-dispatch]').get(0);
            if (!warning) return;

            const pin = panel.find('[name="fromPin"]').get(0);
            const state = panel.find('[name="fromState"]').get(0);
            const pinCode = pin.value.trim();
            const stateCode = state.value.trim();
            const validInput = /^[1-9][0-9]{5}$/.test(pinCode) && /^[0-9]{1,2}$/.test(stateCode) &&
                Number(stateCode) >= 1 && Number(stateCode) <= 38;
            const changed = validInput && (pinCode !== warning.dataset.rejectedPin || Number(stateCode) !== Number(warning.dataset.rejectedState));

            warning.hidden = changed;
            [pin, state].forEach(field => {
                if (changed) {
                    field.removeAttribute('aria-describedby');
                } else {
                    field.setAttribute('aria-describedby', warning.id);
                }
            });
        }

        function showError(message, canReload, refreshCompany = false) {
            recovery.prop('hidden', !canReload);
            companyRefresh.prop('hidden', !refreshCompany);
            error.text(message).prop('hidden', false).trigger('focus');
        }

        function clearPreview() {
            const preview = panel.find('[data-sale-ewb-preview-result]');
            preview.prop('hidden', true);
            preview.find('[data-sale-ewb-preview-json], [data-sale-ewb-preview-warning]').empty();
        }

        function lookupPin(section) {
            const form = section.closest('form');
            const side = section.dataset.saleEwbPinLookup;
            const pinField = form.elements.namedItem(side + 'Pin');
            const pin = pinField.value.trim();
            const previous = pinLookups.get(section);
            if (previous && previous.pin === pin) return;

            const lookup = {pin, stateCode: ''};
            pinLookups.set(section, lookup);
            const result = section.querySelector('[data-sale-ewb-pin-result]');
            const apply = section.querySelector('[data-sale-ewb-use-pin-state]');
            apply.hidden = true;
            section.hidden = !/^[1-9][0-9]{5}$/.test(pin);
            if (section.hidden) {
                result.textContent = '';
                return;
            }
            result.textContent = 'Looking up PIN…';
            const isCurrent = () => section.isConnected && pinLookups.get(section) === lookup && pinField.value.trim() === pin;
            const showUnavailable = () => {
                if (!isCurrent()) return;
                pinLookups.delete(section);
                result.textContent = 'PIN lookup is unavailable. Enter the actual state code.';
            };
            $.ajax({url: form.dataset.saleEwbPinUrl, data: {pin}, dataType: 'json', timeout: 10000})
                .done(function (data) {
                    if (!isCurrent()) return;
                    if (!data || !Array.isArray(data.matches)) {
                        showUnavailable();
                        return;
                    }
                    if (!data.matches.length) {
                        result.textContent = 'This PIN is outside the local postal list. Enter the actual state code.';
                        return;
                    }
                    const places = [...new Set(data.matches.map(match => match.division + ', ' + match.circle))];
                    const found = 'Postal divisions for this PIN include ' + places.slice(0, 3).join(' · ') + '.';
                    lookup.stateCode = data.stateCode;
                    result.textContent = lookup.stateCode ? found : found + ' Enter the actual state code.';
                    if (lookup.stateCode) {
                        apply.textContent = 'Use ' + data.stateName + ' (' + lookup.stateCode + ')';
                        apply.hidden = false;
                    }
                })
                .fail(showUnavailable);
        }

        function usePinState(section) {
            const lookup = pinLookups.get(section);
            const form = section.closest('form');
            const side = section.dataset.saleEwbPinLookup;
            if (!lookup || !lookup.stateCode || form.elements.namedItem(side + 'Pin').value.trim() !== lookup.pin) return;

            const state = form.elements.namedItem(side + 'State');
            state.value = lookup.stateCode;
            const isDispatch = side === 'from';
            const buyerState = form.elements.namedItem('buyerState');
            const billingState = isDispatch ? form.dataset.saleEwbSellerState :
                (buyerState ? buyerState.value : form.dataset.saleEwbBuyerState);
            const transaction = form.elements.namedItem('transactionType');
            const offset = isDispatch ? 2 : 1;
            const typesWithoutOverride = isDispatch ? ['1', '2'] : ['1', '3'];
            if (Number(billingState) > 0 && Number(billingState) !== Number(lookup.stateCode) &&
                typesWithoutOverride.includes(transaction.value)) {
                transaction.value = String(Number(transaction.value) + offset);
            }
            $(state).trigger('change').trigger('focus');
        }

        function request(url, form, focusSelector, preview = false) {
            if (busy) return;

            const sending = Boolean(form);
            let data;
            if (preview) {
                const fields = $(form).serializeArray().filter(field => !['action', 'confirm_production'].includes(field.name));
                fields.push({ name: 'action', value: 'preview' });
                data = $.param(fields);
            } else if (sending) {
                data = $(form).serialize();
            }
            const installing = sending && $(form).find('[name="action"]').val() === 'install';
            let allowSubmit = true;
            panelUrl = url;
            busy = true;
            clearPreview();
            error.prop('hidden', true).empty();
            recovery.prop('hidden', true);
            const previewFailure = 'The MyGSTCafe JSON preview could not be loaded.';
            const progress = preview ? 'Preparing MyGSTCafe JSON…' : (installing ? 'Setting up the GST Document Register…' :
                (sending ? 'Submitting E-Way Bill…' : 'Loading E-Way Bill details…'));
            notice.text(progress).prop('hidden', false);
            panel.attr('aria-busy', 'true');
            modal.find('[data-bs-dismiss="modal"]').prop('disabled', true);
            if (!sending) panel.empty();
            const controls = panel.find(':input:enabled').prop('disabled', true);

            $.ajax({
                url: url,
                method: sending ? 'POST' : 'GET',
                data: data,
                dataType: preview ? 'json' : 'html',
                timeout: sending && !preview ? 70000 : 20000,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).done(function (result, status, response) {
                if (preview) {
                    if (response.getResponseHeader('X-GST-Sale-Eway-Bill-Preview') !== '1' || !result || !result.payload ||
                        typeof result.payload !== 'object' || Array.isArray(result.payload)) {
                        showError(previewFailure, false);
                        return;
                    }
                    const target = panel.find('[data-sale-ewb-preview-result]');
                    const warning = typeof result.warning === 'string' ? result.warning : '';
                    target.find('[data-sale-ewb-preview-warning]').text(warning).prop('hidden', !warning);
                    target.find('[data-sale-ewb-preview-json]').text(JSON.stringify(result.payload, null, 2));
                    target.prop('hidden', false).trigger('focus');
                    return;
                }
                if (response.getResponseHeader('X-GST-Sale-Eway-Bill') === '1') {
                    panel.html(result);
                    updateTransport();
                    updateDispatchWarning();
                    panel.find('[data-sale-ewb-pin-lookup]').toArray().forEach(lookupPin);
                    const selector = sending ? '[data-sale-ewb-result]' : focusSelector;
                    if (selector) panel.find(selector).first().trigger('focus');
                } else {
                    allowSubmit = false;
                    showError('Sign in again or reload the panel to check the E-Way Bill status.', true);
                }
            }).fail(function (response) {
                const plain = (response.getResponseHeader('Content-Type') || '').indexOf('text/plain') === 0;
                allowSubmit = preview || !sending || response.status === 422;
                const fallback = preview ? previewFailure : (installing ? 'The setup result could not be loaded. Reload the panel to check the register.' :
                    (sending ? 'The submission result could not be loaded. Reload the panel to check its status before retrying.' :
                        'E-Way Bill details could not be loaded.'));
                const message = plain && response.responseText ? response.responseText : fallback;
                const refreshCompany = response.status === 403 &&
                    /Enable (?:E-Invoice or E-Way Bill|the E-Way Bill module) for this company/.test(message);
                showError(message, !sending || !allowSubmit, refreshCompany);
            }).always(function () {
                busy = false;
                notice.prop('hidden', true);
                panel.attr('aria-busy', 'false');
                modal.find('[data-bs-dismiss="modal"]').prop('disabled', false);
                if (allowSubmit) controls.prop('disabled', false);
            });
        }

        function openPanel(requestedEnvironment) {
            const id = String(getSaleId() || '');
            modal.modal('show');
            if (!/^[1-9][0-9]{0,17}$/.test(id)) {
                panel.empty();
                showError('Save the sale before opening E-Way Bill.', false);
                return;
            }
            if (saleId !== id) {
                environment = hasExistingBill() ? 'production' : 'sandbox';
                saleId = id;
            }
            if (requestedEnvironment === 'production' || requestedEnvironment === 'sandbox') {
                environment = requestedEnvironment;
            }
            request('/gst_documents/sale_eway_bill?environment=' + environment + '&sale=' + encodeURIComponent(id));
        }

        trigger.on('click', function () {
            openPanel();
        });

        modal.on('shown.bs.modal', function () {
            trigger.attr('aria-expanded', 'true');
        }).on('hidden.bs.modal', function () {
            trigger.attr('aria-expanded', 'false').trigger('focus');
        }).on('hide.bs.modal', function (event) {
            if (busy) event.preventDefault();
        }).on('change', '[data-sale-ewb-environment]', function () {
            environment = this.value;
            request(this.dataset.saleEwbEnvironment + '&environment=' + encodeURIComponent(environment), null, '[data-sale-ewb-environment]');
        }).on('change', '[data-sale-ewb-gstin]', function () {
            request(this.dataset.saleEwbGstin + '&gstin=' + encodeURIComponent(this.value), null, '[data-sale-ewb-gstin]');
        }).on('input change', '[name="TransMode"], [name="TransDocNo"], [name="TransDocDt"]', updateTransport)
        .on('input change', '[name="fromPin"], [name="fromState"]', updateDispatchWarning)
        .on('input change', '[data-sale-ewb-form] :input', clearPreview)
        .on('input change', '[data-sale-ewb-pin-input]', function () {
            const side = this.dataset.saleEwbPinInput;
            lookupPin(this.form.querySelector('[data-sale-ewb-pin-lookup="' + side + '"]'));
        })
        .on('click', '[data-sale-ewb-use-pin-state]', function () {
            if (!busy) usePinState(this.closest('[data-sale-ewb-pin-lookup]'));
        })
        .on('click', '[data-sale-ewb-preview]', function () {
            request(this.form.getAttribute('action'), this.form, null, true);
        })
        .on('click', '[data-sale-ewb-refresh]', function () {
            request(this.dataset.saleEwbRefresh, null, '[data-sale-ewb-result]');
        }).on('click', '[data-sale-ewb-reload]', function () {
            request(panelUrl, null, '[data-sale-ewb-result]');
        }).on('submit', '[data-sale-ewb-form]', function (event) {
            event.preventDefault();
            request(this.getAttribute('action'), this);
        });

        const query = new URLSearchParams(window.location.search);
        if (query.get('eway_bill') === '1') {
            openPanel(query.get('environment'));
        }
    };
})(jQuery);
