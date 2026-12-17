<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Google Sheets Readiness</h4>
                    <h6>Setup checklist before production use</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2"><a href="/tally/google_sheets_health" data-bs-toggle="tooltip" title="Health"><i class="ti ti-heartbeat"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_field_maps" data-bs-toggle="tooltip" title="Field Maps"><i class="ti ti-table"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_conflict_queue" data-bs-toggle="tooltip" title="Conflicts"><i class="ti ti-alert-triangle"></i></a></li>
                <li class="me-2"><a data-bs-toggle="tooltip" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>

        <div class="px-3 pt-3" id="readiness_alert"></div>
        <div class="row g-3 p-3" id="summary_cards"></div>

        <div class="card no-search mx-3 mb-3" style="border-radius: 0px;">
            <div class="card-header">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="mb-0">Checklist</h5>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="/tally/google_sheets_schedule_settings" class="btn btn-sm btn-outline-primary">Schedule</a>
                        <a href="/tally/google_sheets_conflict_queue" class="btn btn-sm btn-outline-primary">Conflicts</a>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="download_csv_btn">CSV</button>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="thead-light">
                            <tr><th>Check</th><th>Status</th><th>Message</th><th class="text-end">Count</th><th>Action</th></tr>
                        </thead>
                        <tbody id="check_rows"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let readiness = {};
    const apiHeaders = () => ({
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    });
    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    const badge = (status) => {
        status = (status || 'WARNING').toUpperCase();
        let cls = 'bg-warning';
        if (status === 'GOOD') cls = 'bg-success';
        if (status === 'ERROR') cls = 'bg-danger';
        return `<span class="badge ${cls}">${safeText(status)}</span>`;
    };

    $(document).ready(() => {
        loadReadiness();
        $(document).on('click', '#refresh_report', (e) => {
            e.preventDefault();
            loadReadiness();
        });
        $(document).on('click', '#download_csv_btn', downloadCsv);
    });

    const loadReadiness = () => $.ajax({
        url: '/api/google_sheets/readiness',
        type: 'GET',
        headers: apiHeaders(),
        success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) < 0) { toastr.error('Unauthorized'); return; }
            if (json.MASSAGE === 'MIGRATION_REQUIRED') { toastr.warning('Run database migration before opening readiness'); return; }
            readiness = json.RS || {};
            renderReadiness();
        },
        error: () => toastr.error('Unable to load readiness')
    });

    const renderReadiness = () => {
        renderAlert();
        renderSummary();
        renderRows();
    };

    const renderAlert = () => {
        const status = (readiness.OVERALL_STATUS || 'WARNING').toUpperCase();
        let cls = 'alert-warning';
        if (status === 'GOOD') cls = 'alert-success';
        if (status === 'ERROR') cls = 'alert-danger';
        $('#readiness_alert').html(`<div class="alert ${cls} mb-0"><strong>${safeText(status)}</strong> - ${status === 'GOOD' ? 'Google Sheets setup is ready for production use.' : 'Review the checklist items below.'}</div>`);
    };

    const renderSummary = () => {
        const rows = readiness.CHECKS || [];
        const good = rows.filter(row => row.STATUS === 'GOOD').length;
        const warning = rows.filter(row => row.STATUS === 'WARNING').length;
        const error = rows.filter(row => row.STATUS === 'ERROR').length;
        const cards = [
            ['Total Checks', rows.length, 'primary'],
            ['Good', good, 'success'],
            ['Warnings', warning, warning > 0 ? 'warning' : 'success'],
            ['Errors', error, error > 0 ? 'danger' : 'success']
        ];
        let html = '';
        cards.forEach(card => {
            html += `<div class="col-xl-3 col-md-6">
                <div class="card h-100" style="border-radius:0px;">
                    <div class="card-body">
                        <div class="text-muted small">${safeText(card[0])}</div>
                        <div class="fs-5 fw-bold text-${card[2]}">${safeText(card[1])}</div>
                    </div>
                </div>
            </div>`;
        });
        $('#summary_cards').html(html);
    };

    const renderRows = () => {
        const rows = readiness.CHECKS || [];
        let html = '';
        rows.forEach(row => {
            html += `<tr>
                <td><strong>${safeText(row.TITLE)}</strong><div class="text-muted small">${safeText(row.SUBTITLE)}</div></td>
                <td>${badge(row.STATUS)}</td>
                <td>${safeText(row.MESSAGE)}</td>
                <td class="text-end">${parseInt(row.COUNT || 0)}</td>
                <td>${row.URL ? `<a class="btn btn-sm btn-outline-primary" href="${safeText(row.URL)}">Open</a>` : ''}</td>
            </tr>`;
        });
        $('#check_rows').html(html || '<tr><td colspan="5" class="text-center text-muted">No readiness checks found.</td></tr>');
    };

    const downloadCsv = () => {
        const rows = readiness.CHECKS || [];
        if (rows.length <= 0) { toastr.warning('No readiness rows to export'); return; }
        const lines = [['Check', 'Subtitle', 'Status', 'Message', 'Count', 'URL'].map(csvCell).join(',')];
        rows.forEach(row => {
            lines.push([
                row.TITLE || '',
                row.SUBTITLE || '',
                row.STATUS || '',
                row.MESSAGE || '',
                parseInt(row.COUNT || 0),
                row.URL || ''
            ].map(csvCell).join(','));
        });
        const blob = new Blob([lines.join("\n")], {type: 'text/csv;charset=utf-8;'});
        const link = document.createElement('a');
        const stamp = new Date().toISOString().slice(0, 19).replace(/[:T]/g, '-');
        link.href = URL.createObjectURL(blob);
        link.download = 'google_sheets_readiness_' + stamp + '.csv';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    };

    const csvCell = (value) => {
        value = String(value == null ? '' : value);
        return '"' + value.replace(/"/g, '""') + '"';
    };
</script>
