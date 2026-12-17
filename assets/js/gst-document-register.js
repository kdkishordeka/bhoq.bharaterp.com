(function () {
    const register = document.getElementById('gst-documents');
    if (!register || !window.fetch || !window.AbortController) {
        return;
    }

    const content = document.getElementById('gst-register-content');
    const error = document.getElementById('gst-register-error');
    const qr = document.getElementById('gst-register-qr');
    const qrImage = qr.querySelector('img');
    const listHeading = '#gst-document-list-title';
    const artifacts = {
        '/gst_documents/qr': {type: 'image/png', filename: 'signed-invoice-qr.png'},
        '/gst_documents/signed': {type: 'text/plain', filename: 'signed-invoice.jws'},
        '/gst_documents/ewb_pdf': {type: 'application/pdf', filename: 'eway-bill.pdf'}
    };
    let busy = false;
    let pendingNavigation = false;
    let qrUrl;

    function isRegisterUrl(url) {
        return url.origin === window.location.origin && /^\/gst_documents(?:\/index)?\/?$/.test(url.pathname);
    }

    async function request(url, options, useResponse, failure, form, button) {
        if (busy) {
            return;
        }

        busy = true;
        error.hidden = true;
        register.setAttribute('aria-busy', 'true');
        const controls = Array.from(register.querySelectorAll('button[type="submit"]:enabled, [data-gst-check-payload]:enabled'));
        if (form && options.method === 'POST') {
            controls.push(...form.querySelectorAll('input:enabled:not([type="hidden"]), select:enabled, textarea:enabled'));
        }
        controls.forEach(control => { control.disabled = true; });
        const buttonLabel = button && button.textContent;
        if (button) {
            button.textContent = 'Working…';
        }

        const controller = new AbortController();
        const timer = window.setTimeout(() => controller.abort(), 60000);
        try {
            const response = await fetch(url, {
                ...options,
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                credentials: 'same-origin',
                cache: 'no-store',
                signal: controller.signal
            });
            if (!response.ok) {
                const type = response.headers.get('Content-Type') || '';
                const message = type.startsWith('text/plain') ? (await response.text()).trim() : '';
                throw new Error(message || failure);
            }
            if (!response.redirected && !pendingNavigation) {
                await useResponse(response);
            } else if (response.redirected) {
                throw new Error('Your session has expired. Sign in again to use the GST register.');
            }
        } catch (problem) {
            if (!pendingNavigation) {
                error.textContent = problem.message && !['AbortError', 'TypeError'].includes(problem.name) ? problem.message : failure;
                error.hidden = false;
            }
        } finally {
            window.clearTimeout(timer);
            if (button) {
                button.textContent = buttonLabel;
            }
            controls.forEach(control => { control.disabled = false; });
            register.removeAttribute('aria-busy');
            busy = false;
            if (pendingNavigation) {
                pendingNavigation = false;
                restoreLocation();
            } else if (!error.hidden) {
                error.focus();
            }
        }
    }

    function loadView(url, options = {}, pushHistory = true, form, button) {
        const previousResult = content.querySelector('[data-gst-result]');
        if (!busy && previousResult) {
            previousResult.hidden = true;
        }
        const failure = options.method === 'POST'
            ? 'The operation could not be confirmed. Check the register and provider status before submitting again.'
            : 'The GST register could not be loaded. Try again.';
        const focusList = url.hash === listHeading;
        return request(url, options, async response => {
            const path = response.headers.get('X-GST-Register-Url');
            if (!path) {
                throw new Error(failure);
            }
            const canonical = new URL(path, window.location.origin);
            if (!isRegisterUrl(canonical)) {
                throw new Error(failure);
            }
            if (focusList) {
                canonical.hash = listHeading;
            }

            const html = await response.text();
            if (pendingNavigation) {
                return;
            }
            if (pushHistory && canonical.href !== window.location.href) {
                window.history.pushState(null, '', canonical);
            }
            content.innerHTML = html;
            enablePayloadCheck();
            const heading = content.querySelector('[data-gst-result], [data-gst-filter-error]')
                || content.querySelector(focusList ? listHeading : '#gst-selected-title') || content.querySelector('h1');
            if (heading) {
                heading.tabIndex = -1;
                heading.focus();
            }
        }, failure, form, button);
    }

    function restoreLocation() {
        const url = new URL(window.location.href);
        if (isRegisterUrl(url)) {
            loadView(url, {}, false);
        }
    }

    function enablePayloadCheck() {
        const button = content.querySelector('[data-gst-check-payload]');
        if (button) {
            button.hidden = false;
        }
    }

    function checkPayload(button) {
        if (busy) {
            return;
        }
        const form = button.form;
        const result = form.querySelector('[data-gst-payload-result]');
        result.hidden = true;
        const body = new FormData(form);
        body.set('action', 'validate');
        const failure = 'The payload could not be checked. Try again.';
        return request(form.action, {method: 'POST', body}, async response => {
            const type = (response.headers.get('Content-Type') || '').split(';')[0];
            if (type !== 'application/json') {
                throw new Error(failure);
            }
            const preview = await response.json();
            if (pendingNavigation) {
                return;
            }
            result.querySelector('[data-gst-payload-identity]').textContent = [preview.document_type, preview.document_number, preview.document_date].join(' · ');
            const warnings = result.querySelector('[data-gst-payload-warnings]');
            warnings.textContent = '';
            for (const warning of preview.warnings) {
                const item = document.createElement('li');
                item.textContent = warning;
                warnings.appendChild(item);
            }
            warnings.hidden = preview.warnings.length === 0;
            result.hidden = false;
            result.focus();
        }, failure, form, button);
    }

    function loadArtifact(url, artifact) {
        const failure = 'The GST document attachment could not be opened. Try again.';
        return request(url, {}, async response => {
            const type = (response.headers.get('Content-Type') || '').split(';')[0];
            if (type !== artifact.type) {
                throw new Error(failure);
            }
            const blob = await response.blob();
            if (pendingNavigation) {
                return;
            }
            const objectUrl = URL.createObjectURL(blob);
            if (artifact.type === 'image/png' && typeof qr.showModal === 'function') {
                qrUrl = objectUrl;
                qrImage.src = qrUrl;
                qr.showModal();
                return;
            }
            const filename = (response.headers.get('Content-Disposition') || '').match(/filename="([a-z0-9.-]+)"/i);
            const download = document.createElement('a');
            download.href = objectUrl;
            download.download = filename ? filename[1] : artifact.filename;
            document.body.appendChild(download);
            download.click();
            download.remove();
            window.setTimeout(() => URL.revokeObjectURL(objectUrl), 1000);
        }, failure);
    }

    register.addEventListener('submit', event => {
        const form = event.target;
        const url = new URL(form.getAttribute('action') || window.location.href, window.location.href);
        if (!isRegisterUrl(url)) {
            return;
        }
        event.preventDefault();
        const data = new FormData(form);
        if (form.method === 'get') {
            const fields = url.hash === listHeading ? Array.from(data).filter(([, value]) => value !== '') : data;
            url.search = new URLSearchParams(fields).toString();
            loadView(url, {}, true, form, event.submitter);
        } else {
            loadView(url, {method: 'POST', body: data}, true, form, event.submitter);
        }
    });

    register.addEventListener('click', event => {
        const check = event.target.closest('[data-gst-check-payload]');
        if (check) {
            checkPayload(check);
            return;
        }
        const link = event.target.closest('a[href]');
        if (!link || event.button !== 0 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
            return;
        }
        const url = new URL(link.href);
        if (isRegisterUrl(url)) {
            event.preventDefault();
            loadView(url);
        } else if (url.origin === window.location.origin && artifacts[url.pathname]) {
            event.preventDefault();
            loadArtifact(url, artifacts[url.pathname]);
        }
    });

    function clearPayloadCheck(event) {
        if (event.target.matches('#gst-kind, #gst-payload, #gst-payload-file')) {
            event.target.form.querySelector('[data-gst-payload-result]').hidden = true;
        }
    }

    register.addEventListener('input', clearPayloadCheck);
    register.addEventListener('change', clearPayloadCheck);

    window.addEventListener('popstate', () => {
        if (busy) {
            pendingNavigation = true;
        } else {
            restoreLocation();
        }
    });

    qr.addEventListener('close', () => {
        qrImage.removeAttribute('src');
        URL.revokeObjectURL(qrUrl);
    });

    enablePayloadCheck();
})();
