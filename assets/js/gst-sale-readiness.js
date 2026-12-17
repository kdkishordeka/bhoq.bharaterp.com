(function () {
    'use strict';

    document.querySelectorAll('[data-gst-sale-readiness]').forEach(panel => {
        const url = new URL(panel.dataset.gstSaleReadiness, window.location.origin);
        if (url.origin !== window.location.origin || url.pathname !== '/gst_documents/sale_readiness') {
            return;
        }
        const result = panel.querySelector('[data-gst-sale-result]');
        const refresh = panel.querySelector('[data-gst-sale-refresh]');
        const fallback = panel.querySelector('[data-gst-sale-fallback]');

        async function loadReadiness() {
            refresh.disabled = true;
            panel.setAttribute('aria-busy', 'true');
            result.textContent = 'Checking the saved voucher…';
            try {
                const response = await fetch(url, {
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    credentials: 'same-origin',
                    cache: 'no-store'
                });
                if (!response.ok || response.redirected || response.headers.get('X-GST-Sale-Readiness') !== '1') {
                    throw new Error('GST eligibility is unavailable.');
                }
                result.innerHTML = await response.text();
                fallback.hidden = true;
            } catch (error) {
                result.textContent = 'GST eligibility could not be checked.';
                fallback.hidden = false;
            } finally {
                panel.removeAttribute('aria-busy');
                refresh.disabled = false;
            }
        }

        refresh.hidden = false;
        refresh.addEventListener('click', loadReadiness);
        loadReadiness();
    });
})();
