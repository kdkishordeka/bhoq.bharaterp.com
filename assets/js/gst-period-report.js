$(function () {
    const config = JSON.parse(document.getElementById('gst-period-config').textContent);
    const periodForm = $('#gst-period-form');
    const reportType = $('#gst-report-type');
    const frequency = $('#gst-period-type');
    const financialYear = $('#gst-financial-year');
    const period = $('#gst-period');
    const status = $('#gst-report-state');
    const reconcileButton = $('#gst-reconcile-data');
    const reconcileStatus = $('#gst-reconcile-state');
    const review = $('#gst-tax-review');
    const zipButton = $('#gst-download-zip');
    const previewTitle = $('#gst-preview-title');
    const exportButtons = $('#gst-download-pdf, #gst-download-excel, #gst-download-zip');
    const moneyFields = ['TAXABLE_VALUE', 'IGST', 'CGST', 'SGST', 'CESS', 'STATE_CESS', 'RECORDED_TAX', 'TOTAL_AMOUNT'];
    const reportColumns = Array.from(document.querySelectorAll('#gst-preview-table thead th'), column => column.textContent);
    const moneyFormat = new Intl.NumberFormat('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const dateFormat = new Intl.DateTimeFormat('en-IN', { timeZone: 'Asia/Kolkata', dateStyle: 'medium' });
    const months = ['April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December', 'January', 'February', 'March'];
    const quarters = ['Q1 (Apr–Jun)', 'Q2 (Jul–Sep)', 'Q3 (Oct–Dec)', 'Q4 (Jan–Mar)'];
    const escapeText = $.fn.dataTable.render.text();
    const table = $('#gst-preview-table').DataTable({
        pageLength: 25,
        order: [[0, 'asc']],
        columns: [
            { data: 'date', render: (value, type, row) => type === 'sort' ? row.LONGDATE : value },
            { data: 'VCH_NO', render: escapeText },
            { data: 'LEDGER_NAME', render: escapeText },
            ...moneyFields.map(field => ({
                data: field,
                className: 'text-end text-nowrap',
                render: (paise, type) => type === 'display' ? moneyFormat.format(paise / 100) : paise
            })),
            { data: 'taxCheck' }
        ],
        language: { search: 'Search preview', emptyTable: 'No invoices to display.' }
    });

    let loadedReport = null;
    let previewRequest = null;
    let zipRequest = null;
    const [todayYear, todayMonth] = config.today.split('-').map(Number);
    const currentYear = todayMonth >= 4 ? todayYear : todayYear - 1;
    const currentOffset = (todayMonth + 8) % 12;

    for (let year = currentYear + 2; year >= currentYear - 5; year--) {
        financialYear.append(new Option(`${year}–${String(year + 1).slice(-2)}`, year));
    }
    financialYear.val(currentYear);

    function populatePeriods() {
        const quarterly = frequency.val() === 'quarterly';
        $('label[for="gst-period"]').text(quarterly ? 'Quarter' : 'Month');
        period.empty();
        (quarterly ? quarters : months).forEach((label, index) => period.append(new Option(label, index)));
        period.val(quarterly ? Math.floor(currentOffset / 3) : currentOffset);
    }

    function getSelection() {
        const type = reportType.val();
        const year = Number(financialYear.val());
        const offset = Number(period.val());
        const length = frequency.val() === 'quarterly' ? 3 : 1;
        const start = new Date(Date.UTC(year, 3 + offset * length, 1));
        const end = new Date(Date.UTC(year, 3 + (offset + 1) * length, 0));
        return {
            type,
            label: type === 'SALE' ? 'Sales' : 'Purchase',
            from: start.toISOString().slice(0, 10),
            to: end.toISOString().slice(0, 10),
            periodLabel: `${dateFormat.format(start)} – ${dateFormat.format(end)}`
        };
    }

    function setStatus(message, kind = 'light') {
        status.removeClass('alert-light alert-danger').addClass(`alert-${kind}`).text(message).prop('hidden', !message);
    }

    function setReconcileStatus(message, kind = 'light') {
        reconcileStatus.removeClass('alert-light alert-success alert-danger').addClass(`alert-${kind}`)
            .text(message).prop('hidden', !message);
    }

    function setTotals(totals) {
        $('[data-gst-total]').each(function () {
            const field = this.dataset.gstTotal;
            const value = totals ? (field === 'COUNT' ? totals[field] : moneyFormat.format(totals[field] / 100)) : '—';
            $(this).text(value);
        });
    }

    function clearPreview(selection, message) {
        previewRequest?.abort();
        zipRequest?.abort();
        previewRequest = null;
        zipRequest = null;
        loadedReport = null;
        table.clear().search('').draw();
        review.prop('hidden', true).text('');
        setTotals(null);
        setStatus(message);
        exportButtons.prop('disabled', true);
        zipButton.prop('hidden', selection.type !== 'SALE').text('Sales CSV ZIP');
        previewTitle.text(selection.type === 'SALE' ? 'Sales Invoice Preview' : 'Purchase Bill Preview');
        $('#gst-period-dates').text(selection.periodLabel);
        $('#gst-register-link').attr('href', selection.type === 'SALE' ? '/gst_report' : '/gst_report/purchase')
            .text(`${selection.label} GST Register`);
    }

    function request(selection, path, signal) {
        return fetch(path, {
            method: 'POST',
            headers: { ...config.headers, 'request-on': Date.now() },
            credentials: 'same-origin',
            body: new URLSearchParams({ VCH_TYPE: selection.type, START_DATE: selection.from, END_DATE: selection.to }),
            signal
        });
    }

    async function responseMessage(response, fallback) {
        try {
            const payload = await response.json();
            return payload.MASSAGE || fallback;
        } catch {
            return fallback;
        }
    }

    function renderPreview(selection, invoices) {
        const totals = { COUNT: invoices.length, TOTAL_CESS: 0, ...Object.fromEntries(moneyFields.map(field => [field, 0])) };
        let reviewCount = 0;
        const rows = invoices.map(invoice => {
            const row = {
                LONGDATE: Number(invoice.LONGDATE),
                date: dateFormat.format(new Date(Number(invoice.LONGDATE) * 1000)),
                VCH_NO: invoice.VCH_NO || '',
                LEDGER_NAME: invoice.LEDGER_NAME || ''
            };
            for (const field of moneyFields) {
                row[field] = Math.round((Number(invoice[field]) || 0) * 100);
                totals[field] += row[field];
            }
            const split = row.IGST + row.CGST + row.SGST + row.CESS + row.STATE_CESS;
            const needsReview = Math.abs(split - row.RECORDED_TAX) > 1;
            row.taxCheck = needsReview ? 'Review' : '';
            reviewCount += needsReview ? 1 : 0;
            return row;
        });
        totals.TOTAL_CESS = totals.CESS + totals.STATE_CESS;
        loadedReport = { selection, rows, totals };
        table.rows.add(rows).draw();
        setTotals(totals);
        review.text(`${reviewCount} voucher(s) have a GST and cess breakdown that differs from the recorded tax. Review those vouchers in the GST register.`)
            .prop('hidden', reviewCount === 0);
        setStatus(rows.length ? '' : 'No invoices found for this report and period.');
        exportButtons.prop('disabled', rows.length === 0);
    }

    async function generatePreview() {
        const selection = getSelection();
        clearPreview(selection, 'Loading GST invoices…');
        const requestController = new AbortController();
        previewRequest = requestController;
        try {
            const response = await request(selection, '/api/gst_report/period_preview', requestController.signal);
            if (!response.ok) {
                throw new Error(await responseMessage(response, 'The GST preview could not be loaded.'));
            }
            const data = await response.json();
            if (data.SUCCESS !== 1 || !Array.isArray(data.RS)) {
                throw new Error(data.MASSAGE || 'The GST preview could not be loaded.');
            }
            if (previewRequest === requestController) {
                renderPreview(selection, data.RS);
            }
        } catch (error) {
            if (previewRequest === requestController) {
                const message = error instanceof SyntaxError ? 'The server returned an unreadable GST preview.' : error.message;
                setStatus(message, 'danger');
            }
        } finally {
            if (previewRequest === requestController) {
                previewRequest = null;
            }
        }
    }

    async function reconcileData() {
        if (reconcileButton.prop('disabled')) {
            return;
        }
        const selection = getSelection();
        const controls = periodForm.find('select, button').prop('disabled', true);
        const failureMessage = 'Reconciliation could not be confirmed. Generate the report to check the current values before retrying.';
        try {
            const confirmation = await Swal.fire({
                titleText: `Reconcile ${selection.label.toLowerCase()} vouchers for ${selection.periodLabel}?`,
                text: 'This updates the GST split and place of supply on saved vouchers.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Reconcile Data',
                focusCancel: true
            });
            if (!confirmation.isConfirmed) {
                return;
            }

            clearPreview(selection, '');
            setReconcileStatus('Reconciling GST data…');
            const response = await request(selection, '/api/gst_report/reconcile_data');
            const data = await response.json();
            if (data.SUCCESS === -1) {
                throw new Error('Sign in again to reconcile GST data.');
            }
            if (data.SUCCESS === -2) {
                throw new Error('Set the company state before reconciling GST data.');
            }
            if (!response.ok || data.MASSAGE !== 'TXN_SUCCESS' || !Number.isInteger(data.SUCCESS) || data.SUCCESS < 0) {
                throw new Error(failureMessage);
            }
            if (data.SUCCESS > 0) {
                const vouchers = data.SUCCESS === 1 ? 'voucher' : 'vouchers';
                setReconcileStatus(`Reconciled ${data.SUCCESS} ${vouchers}.`, 'success');
            } else {
                setReconcileStatus('No vouchers found to reconcile for this report and period.');
            }
            generatePreview();
        } catch (error) {
            const message = error instanceof SyntaxError || error instanceof TypeError
                ? failureMessage
                : error.message;
            setReconcileStatus(message, 'danger');
        } finally {
            controls.prop('disabled', false);
        }
    }

    function exportRows(report, formatAmount) {
        const rows = report.rows.map(row => [
            row.date, row.VCH_NO, row.LEDGER_NAME, ...moneyFields.map(field => formatAmount(row[field])), row.taxCheck
        ]);
        const totals = ['Total', '', '', ...moneyFields.map(field => formatAmount(report.totals[field])), ''];
        return { rows, totals };
    }

    function filename(selection, extension) {
        return `GST_${selection.label}_${selection.from}_to_${selection.to}.${extension}`;
    }

    function downloadPdf(report) {
        const doc = new window.jspdf.jsPDF('landscape', 'mm', 'a4');
        const { rows, totals } = exportRows(report, paise => moneyFormat.format(paise / 100));
        doc.setFontSize(15);
        doc.text(`GST ${report.selection.label} Report`, 14, 15);
        doc.setFontSize(10);
        doc.text(config.companyName || '', 14, 22);
        doc.text(`${report.selection.from} to ${report.selection.to}`, 14, 28);
        doc.autoTable({
            head: [reportColumns],
            body: rows,
            foot: [totals],
            startY: 33,
            styles: { fontSize: 7 },
            columnStyles: Object.fromEntries(moneyFields.map((field, index) => [index + 3, { halign: 'right' }])),
            showFoot: 'lastPage'
        });
        doc.save(filename(report.selection, 'pdf'));
    }

    function downloadExcel(report) {
        const { rows, totals } = exportRows(report, paise => paise / 100);
        const sheet = XLSX.utils.aoa_to_sheet([
            [`GST ${report.selection.label} Report`],
            [config.companyName, report.selection.from, report.selection.to],
            reportColumns, ...rows, totals
        ]);
        for (let row = 3; row < rows.length + 4; row++) {
            for (let column = 3; column < 3 + moneyFields.length; column++) {
                sheet[XLSX.utils.encode_cell({ r: row, c: column })].z = '#,##0.00';
            }
        }
        sheet['!cols'] = [16, 19, 34, ...moneyFields.map(() => 16), 13].map(wch => ({ wch }));
        const book = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(book, sheet, `GST ${report.selection.label}`);
        XLSX.writeFile(book, filename(report.selection, 'xlsx'));
    }

    async function downloadZip() {
        if (!loadedReport || loadedReport.selection.type !== 'SALE' || zipRequest) {
            return;
        }
        const selection = loadedReport.selection;
        const requestController = new AbortController();
        zipRequest = requestController;
        zipButton.prop('disabled', true).text('Generating ZIP…');
        try {
            const response = await request(selection, '/api/gst_export', requestController.signal);
            if (!response.ok || !response.headers.get('Content-Type')?.startsWith('application/zip')) {
                throw new Error(await responseMessage(response, 'The sales CSV ZIP could not be downloaded.'));
            }
            const blob = await response.blob();
            if (zipRequest !== requestController) {
                return;
            }
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = filename(selection, 'zip');
            link.click();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        } catch (error) {
            if (zipRequest === requestController) {
                setStatus(error.message, 'danger');
            }
        } finally {
            if (zipRequest === requestController) {
                zipRequest = null;
                zipButton.prop('disabled', false).text('Sales CSV ZIP');
            }
        }
    }

    function exportFile(download, format) {
        if (!loadedReport?.rows.length) {
            return;
        }
        try {
            download(loadedReport);
        } catch {
            setStatus(`The ${format} download could not be generated. Reload the page and try again.`, 'danger');
        }
    }

    frequency.on('change', populatePeriods);
    periodForm.find('select').on('change', () => {
        setReconcileStatus('');
        clearPreview(getSelection(), 'Select Generate Report to view this period.');
    });
    periodForm.on('submit', event => {
        event.preventDefault();
        if (!reconcileButton.prop('disabled')) {
            generatePreview();
        }
    });
    reconcileButton.on('click', reconcileData);
    $('#gst-download-pdf').on('click', () => exportFile(downloadPdf, 'PDF'));
    $('#gst-download-excel').on('click', () => exportFile(downloadExcel, 'Excel'));
    zipButton.on('click', downloadZip);
    populatePeriods();
    generatePreview();
});
