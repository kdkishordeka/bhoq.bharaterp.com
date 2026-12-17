<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Google Sheets Field Maps</h4>
                    <h6>Reusable export/import column mapping for Google Sheets</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2"><a href="/tally/google_sheets_health" data-bs-toggle="tooltip" title="Health"><i class="ti ti-heartbeat"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_retry_center" data-bs-toggle="tooltip" title="Retry Center"><i class="ti ti-rotate-clockwise"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_schedule_settings" data-bs-toggle="tooltip" title="Schedule"><i class="ti ti-calendar-time"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_conflict_queue" data-bs-toggle="tooltip" title="Conflicts"><i class="ti ti-alert-triangle"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_readiness" data-bs-toggle="tooltip" title="Readiness"><i class="ti ti-list-check"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_logs" data-bs-toggle="tooltip" title="Logs"><i class="ti ti-list"></i></a></li>
                <li class="me-2"><a data-bs-toggle="tooltip" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>

        <div class="card no-search" style="border-radius: 0px;">
            <div class="card-header">
                <form id="field_map_form" class="row g-2 align-items-end">
                    <input type="hidden" name="ID" id="MAP_ID" value="0">
                    <div class="col-md-2">
                        <label class="form-label">Export Type</label>
                        <input class="form-control" name="EXPORT_TYPE" id="EXPORT_TYPE" value="PAYMENT_LINKS">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">ERP Field</label>
                        <input class="form-control" name="ERP_FIELD" id="ERP_FIELD" placeholder="CUSTOMER_NAME">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Sheet Column</label>
                        <input class="form-control" name="SHEET_COLUMN" id="SHEET_COLUMN" placeholder="Customer">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Default</label>
                        <input class="form-control" name="DEFAULT_VALUE" id="DEFAULT_VALUE">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">Order</label>
                        <input class="form-control" name="SORT_ORDER" id="SORT_ORDER" type="number" value="0">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">Required</label>
                        <select class="form-select" name="IS_REQUIRED" id="IS_REQUIRED">
                            <option value="0">No</option>
                            <option value="1">Yes</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100" id="save_btn">Save</button>
                        <button type="button" class="btn btn-outline-secondary" id="reset_btn">Reset</button>
                    </div>
                </form>
                <div class="row g-2 align-items-end mt-2">
                    <div class="col-md-3">
                        <label class="form-label">Customer Sheet</label>
                        <input class="form-control" id="CUSTOMER_SHEET_NAME" value="Customers">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Item Sheet</label>
                        <input class="form-control" id="ITEM_SHEET_NAME" value="Items">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Stock Sheet</label>
                        <input class="form-control" id="STOCK_SHEET_NAME" value="Stock">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Import Range</label>
                        <input class="form-control" id="IMPORT_RANGE" value="A1:ZZ1000">
                    </div>
                </div>
                <div class="mt-2">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="save_sheet_preferences_btn">Save Sheet Preferences</button>
                </div>
                <div class="mt-2">
                    <button type="button" class="btn btn-sm btn-outline-success" id="seed_payment_links_btn">Seed Payment Link Defaults</button>
                    <button type="button" class="btn btn-sm btn-outline-success" id="seed_customers_btn">Seed Customer Defaults</button>
                    <button type="button" class="btn btn-sm btn-outline-success" id="seed_items_btn">Seed Item Defaults</button>
                    <button type="button" class="btn btn-sm btn-outline-success" id="seed_stock_btn">Seed Stock Defaults</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="export_customers_btn">Export Customers</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="export_items_btn">Export Items</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="export_stock_btn">Export Stock</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="template_customers_btn">Customer Template</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="template_items_btn">Item Template</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="template_stock_btn">Stock Template</button>
                    <button type="button" class="btn btn-sm btn-outline-info" id="preview_customers_btn">Preview Customer Import</button>
                    <button type="button" class="btn btn-sm btn-outline-info" id="preview_items_btn">Preview Item Import</button>
                    <button type="button" class="btn btn-sm btn-outline-info" id="preview_stock_btn">Preview Stock Import</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" id="commit_customers_btn">Commit Customer Import</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" id="commit_items_btn">Commit Item Import</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" id="commit_stock_btn">Commit Stock Import</button>
                </div>
                <div class="mt-2" id="import_preview_box" style="display:none;"></div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table">
                        <thead class="thead-light">
                            <tr><th>Type</th><th>ERP Field</th><th>Sheet Column</th><th>Default</th><th>Order</th><th>Required</th><th>Action</th></tr>
                        </thead>
                        <tbody id="map_rows"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let fieldMaps = [];
    const apiHeaders = () => ({'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()});
    const esc = (value) => $('<div>').text(value == null ? '' : value).html();

    $(document).ready(() => {
        loadMaps();
        loadSheetPreferences();
        $(document).on('click', '#refresh_report', loadMaps);
        $(document).on('click', '#reset_btn', resetForm);
        $(document).on('click', '#save_sheet_preferences_btn', saveSheetPreferences);
        $(document).on('click', '#seed_payment_links_btn', seedPaymentLinkMaps);
        $(document).on('click', '#seed_customers_btn', seedCustomerMaps);
        $(document).on('click', '#seed_items_btn', seedItemMaps);
        $(document).on('click', '#seed_stock_btn', seedStockMaps);
        $(document).on('click', '#export_customers_btn', exportCustomers);
        $(document).on('click', '#export_items_btn', exportItems);
        $(document).on('click', '#export_stock_btn', exportStock);
        $(document).on('click', '#template_customers_btn', () => createTemplate('customer', templateSheetName('customer'), '#template_customers_btn', 'Customer Template'));
        $(document).on('click', '#template_items_btn', () => createTemplate('item', templateSheetName('item'), '#template_items_btn', 'Item Template'));
        $(document).on('click', '#template_stock_btn', () => createTemplate('stock', templateSheetName('stock'), '#template_stock_btn', 'Stock Template'));
        $(document).on('click', '#preview_customers_btn', () => previewImport('customers', actionSheetName('customer'), '#preview_customers_btn', 'Preview Customer Import'));
        $(document).on('click', '#preview_items_btn', () => previewImport('items', actionSheetName('item'), '#preview_items_btn', 'Preview Item Import'));
        $(document).on('click', '#preview_stock_btn', () => previewImport('stock', actionSheetName('stock'), '#preview_stock_btn', 'Preview Stock Import'));
        $(document).on('click', '#commit_customers_btn', commitCustomerImport);
        $(document).on('click', '#commit_items_btn', commitItemImport);
        $(document).on('click', '#commit_stock_btn', commitStockImport);
        $(document).on('click', '.rollback-import-batch', function() { rollbackImportBatch(parseInt($(this).data('batch') || 0), ($(this).data('scope') || 'CREATED').toString().toUpperCase()); });
        $(document).on('submit', '#field_map_form', saveMap);
        $(document).on('click', '.edit-map', function() { editMap(parseInt($(this).data('id') || 0)); });
        $(document).on('click', '.delete-map', function() { deleteMap(parseInt($(this).data('id') || 0)); });
    });

    const loadMaps = () => $.ajax({
        url: '/api/google_sheets/field_maps',
        type: 'GET',
        headers: apiHeaders(),
        success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) < 0) { toastr.error('Unauthorized'); return; }
            if (json.MASSAGE === 'MIGRATION_REQUIRED') { toastr.warning('Run database migration first'); return; }
            fieldMaps = json.RS || [];
            renderRows();
        },
        error: () => toastr.error('Unable to load field maps')
    });

    const loadSheetPreferences = () => $.ajax({
        url: '/api/google_sheets/config',
        type: 'GET',
        headers: apiHeaders(),
        success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) < 0) { toastr.error('Unauthorized'); return; }
            if (json.MASSAGE === 'MIGRATION_REQUIRED') { return; }
            const config = json.RS || {};
            $('#CUSTOMER_SHEET_NAME').val(config.CUSTOMERS_SHEET_NAME || 'Customers');
            $('#ITEM_SHEET_NAME').val(config.ITEMS_SHEET_NAME || 'Items');
            $('#STOCK_SHEET_NAME').val(config.STOCK_SHEET_NAME || 'Stock');
            $('#IMPORT_RANGE').val(config.IMPORT_RANGE || 'A1:ZZ1000');
        },
        error: () => toastr.error('Unable to load sheet preferences')
    });

    const actionSheetName = (type) => {
        if (type === 'customer') return ($('#CUSTOMER_SHEET_NAME').val() || 'Customers').trim();
        if (type === 'item') return ($('#ITEM_SHEET_NAME').val() || 'Items').trim();
        if (type === 'stock') return ($('#STOCK_SHEET_NAME').val() || 'Stock').trim();
        return '';
    };

    const templateSheetName = (type) => {
        const sheetName = actionSheetName(type);
        return sheetName.toLowerCase().indexOf('template') >= 0 ? sheetName : sheetName + ' Template';
    };

    const importRange = () => ($('#IMPORT_RANGE').val() || 'A1:ZZ1000').trim();

    const sheetPreferenceData = () => ({
        CUSTOMERS_SHEET_NAME: actionSheetName('customer'),
        ITEMS_SHEET_NAME: actionSheetName('item'),
        STOCK_SHEET_NAME: actionSheetName('stock'),
        IMPORT_RANGE: importRange()
    });

    const saveSheetPreferences = () => {
        $('#save_sheet_preferences_btn').prop('disabled', true).text('Saving...');
        $.ajax({
            url: '/api/google_sheets/save_sheet_preferences',
            type: 'POST',
            headers: apiHeaders(),
            data: sheetPreferenceData(),
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success('Sheet preferences saved');
                } else {
                    toastr.error(json.MASSAGE || 'Unable to save sheet preferences');
                }
            },
            error: () => toastr.error('Unable to save sheet preferences'),
            complete: () => $('#save_sheet_preferences_btn').prop('disabled', false).text('Save Sheet Preferences')
        });
    };

    const renderRows = () => {
        let html = '';
        fieldMaps.forEach(row => {
            html += `<tr>
                <td>${esc(row.EXPORT_TYPE)}</td>
                <td>${esc(row.ERP_FIELD)}</td>
                <td>${esc(row.SHEET_COLUMN)}</td>
                <td>${esc(row.DEFAULT_VALUE)}</td>
                <td>${esc(row.SORT_ORDER)}</td>
                <td>${parseInt(row.IS_REQUIRED || 0) > 0 ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>'}</td>
                <td><button class="btn btn-sm btn-outline-primary edit-map" data-id="${esc(row.ID)}">Edit</button> <button class="btn btn-sm btn-outline-danger delete-map" data-id="${esc(row.ID)}">Delete</button></td>
            </tr>`;
        });
        $('#map_rows').html(html || '<tr><td colspan="7" class="text-center text-muted">No Google Sheets field maps found.</td></tr>');
    };

    const resetForm = () => {
        $('#MAP_ID').val('0');
        $('#EXPORT_TYPE').val('PAYMENT_LINKS');
        $('#ERP_FIELD,#SHEET_COLUMN,#DEFAULT_VALUE').val('');
        $('#SORT_ORDER').val('0');
        $('#IS_REQUIRED').val('0');
    };

    const editMap = (id) => {
        const row = fieldMaps.find(item => parseInt(item.ID || 0) === id);
        if (!row) return;
        $('#MAP_ID').val(row.ID || 0);
        $('#EXPORT_TYPE').val(row.EXPORT_TYPE || '');
        $('#ERP_FIELD').val(row.ERP_FIELD || '');
        $('#SHEET_COLUMN').val(row.SHEET_COLUMN || '');
        $('#DEFAULT_VALUE').val(row.DEFAULT_VALUE || '');
        $('#SORT_ORDER').val(row.SORT_ORDER || 0);
        $('#IS_REQUIRED').val(parseInt(row.IS_REQUIRED || 0) > 0 ? '1' : '0');
    };

    const saveMap = (e) => {
        e.preventDefault();
        $.ajax({
            url: '/api/google_sheets/save_field_map',
            type: 'POST',
            headers: apiHeaders(),
            data: $('#field_map_form').serialize(),
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success('Field map saved');
                    resetForm();
                    loadMaps();
                } else {
                    toastr.error(json.MASSAGE || 'Unable to save field map');
                }
            },
            error: () => toastr.error('Unable to save field map')
        });
    };

    const deleteMap = (id) => {
        if (!id || !confirm('Delete this field map?')) return;
        $.ajax({
            url: '/api/google_sheets/delete_field_map',
            type: 'POST',
            headers: apiHeaders(),
            data: {ID: id},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success('Field map deleted');
                    loadMaps();
                } else {
                    toastr.error(json.MASSAGE || 'Unable to delete field map');
                }
            },
            error: () => toastr.error('Unable to delete field map')
        });
    };

    const seedPaymentLinkMaps = () => {
        if (!confirm('Create default Payment Links field maps? Existing active fields will be skipped.')) return;
        $('#seed_payment_links_btn').prop('disabled', true).text('Seeding...');
        $.ajax({
            url: '/api/google_sheets/seed_payment_link_maps',
            type: 'POST',
            headers: apiHeaders(),
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const rs = json.RS || {};
                    toastr.success('Inserted: ' + parseInt(rs.INSERTED || 0) + ', Skipped: ' + parseInt(rs.SKIPPED || 0));
                    loadMaps();
                } else {
                    toastr.error(json.MASSAGE || 'Unable to seed field maps');
                }
            },
            error: () => toastr.error('Unable to seed field maps'),
            complete: () => $('#seed_payment_links_btn').prop('disabled', false).text('Seed Payment Link Defaults')
        });
    };

    const seedCustomerMaps = () => {
        if (!confirm('Create default Customer field maps? Existing active fields will be skipped.')) return;
        $('#seed_customers_btn').prop('disabled', true).text('Seeding...');
        $.ajax({
            url: '/api/google_sheets/seed_customer_maps',
            type: 'POST',
            headers: apiHeaders(),
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const rs = json.RS || {};
                    toastr.success('Inserted: ' + parseInt(rs.INSERTED || 0) + ', Skipped: ' + parseInt(rs.SKIPPED || 0));
                    loadMaps();
                } else {
                    toastr.error(json.MASSAGE || 'Unable to seed customer maps');
                }
            },
            error: () => toastr.error('Unable to seed customer maps'),
            complete: () => $('#seed_customers_btn').prop('disabled', false).text('Seed Customer Defaults')
        });
    };

    const exportCustomers = () => {
        if (!confirm('Export customers to Google Sheets?')) return;
        $('#export_customers_btn').prop('disabled', true).text('Exporting...');
        $.ajax({
            url: '/api/google_sheets/export_customers',
            type: 'POST',
            headers: apiHeaders(),
            data: {SHEET_NAME: actionSheetName('customer')},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const rs = json.RS || {};
                    toastr.success('Exported ' + parseInt(rs.ROWS || 0) + ' customers');
                } else {
                    toastr.error(json.MASSAGE || 'Unable to export customers');
                }
            },
            error: () => toastr.error('Unable to export customers'),
            complete: () => $('#export_customers_btn').prop('disabled', false).text('Export Customers')
        });
    };

    const seedItemMaps = () => {
        if (!confirm('Create default Item field maps? Existing active fields will be skipped.')) return;
        $('#seed_items_btn').prop('disabled', true).text('Seeding...');
        $.ajax({
            url: '/api/google_sheets/seed_item_maps',
            type: 'POST',
            headers: apiHeaders(),
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const rs = json.RS || {};
                    toastr.success('Inserted: ' + parseInt(rs.INSERTED || 0) + ', Skipped: ' + parseInt(rs.SKIPPED || 0));
                    loadMaps();
                } else {
                    toastr.error(json.MASSAGE || 'Unable to seed item maps');
                }
            },
            error: () => toastr.error('Unable to seed item maps'),
            complete: () => $('#seed_items_btn').prop('disabled', false).text('Seed Item Defaults')
        });
    };

    const exportItems = () => {
        if (!confirm('Export items to Google Sheets?')) return;
        $('#export_items_btn').prop('disabled', true).text('Exporting...');
        $.ajax({
            url: '/api/google_sheets/export_items',
            type: 'POST',
            headers: apiHeaders(),
            data: {SHEET_NAME: actionSheetName('item')},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const rs = json.RS || {};
                    toastr.success('Exported ' + parseInt(rs.ROWS || 0) + ' items');
                } else {
                    toastr.error(json.MASSAGE || 'Unable to export items');
                }
            },
            error: () => toastr.error('Unable to export items'),
            complete: () => $('#export_items_btn').prop('disabled', false).text('Export Items')
        });
    };

    const seedStockMaps = () => {
        if (!confirm('Create default Stock field maps? Existing active fields will be skipped.')) return;
        $('#seed_stock_btn').prop('disabled', true).text('Seeding...');
        $.ajax({
            url: '/api/google_sheets/seed_stock_maps',
            type: 'POST',
            headers: apiHeaders(),
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const rs = json.RS || {};
                    toastr.success('Inserted: ' + parseInt(rs.INSERTED || 0) + ', Skipped: ' + parseInt(rs.SKIPPED || 0));
                    loadMaps();
                } else {
                    toastr.error(json.MASSAGE || 'Unable to seed stock maps');
                }
            },
            error: () => toastr.error('Unable to seed stock maps'),
            complete: () => $('#seed_stock_btn').prop('disabled', false).text('Seed Stock Defaults')
        });
    };

    const exportStock = () => {
        if (!confirm('Export stock to Google Sheets?')) return;
        $('#export_stock_btn').prop('disabled', true).text('Exporting...');
        $.ajax({
            url: '/api/google_sheets/export_stock',
            type: 'POST',
            headers: apiHeaders(),
            data: {SHEET_NAME: actionSheetName('stock')},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const rs = json.RS || {};
                    toastr.success('Exported ' + parseInt(rs.ROWS || 0) + ' stock rows');
                } else {
                    toastr.error(json.MASSAGE || 'Unable to export stock');
                }
            },
            error: () => toastr.error('Unable to export stock'),
            complete: () => $('#export_stock_btn').prop('disabled', false).text('Export Stock')
        });
    };

    const previewImport = (type, sheetName, btn, label) => {
        $(btn).prop('disabled', true).text('Reading...');
        $.ajax({
            url: '/api/google_sheets/preview_' + type + '_import',
            type: 'POST',
            headers: apiHeaders(),
            data: {SHEET_NAME: sheetName, RANGE: importRange()},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    renderImportPreview(json.RS || {});
                    toastr.success('Preview loaded');
                } else {
                    toastr.error(json.MASSAGE || 'Unable to preview import');
                }
            },
            error: () => toastr.error('Unable to preview import'),
            complete: () => $(btn).prop('disabled', false).text(label)
        });
    };

    const createTemplate = (type, sheetName, btn, label) => {
        if (!confirm('Create header-only Google Sheets template: ' + sheetName + '?')) return;
        $(btn).prop('disabled', true).text('Creating...');
        $.ajax({
            url: '/api/google_sheets/create_' + type + '_template',
            type: 'POST',
            headers: apiHeaders(),
            data: {SHEET_NAME: sheetName},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const rs = json.RS || {};
                    toastr.success('Created template with ' + parseInt(rs.COLUMNS || 0) + ' columns');
                } else {
                    toastr.error(json.MASSAGE || 'Unable to create template');
                }
            },
            error: () => toastr.error('Unable to create template'),
            complete: () => $(btn).prop('disabled', false).text(label)
        });
    };

    const renderImportPreview = (data) => {
        const rows = data.ROWS || [];
        let html = `<div class="alert alert-light border mb-0">
            <div class="d-flex flex-wrap gap-3 align-items-center">
                <strong>${esc(data.EXPORT_TYPE || '')} Import Preview</strong>
                <span>Total: ${parseInt(data.TOTAL_ROWS || 0)}</span>
                <span class="text-success">New: ${parseInt(data.NEW_ROWS || 0)}</span>
                <span class="text-primary">Update: ${parseInt(data.UPDATE_ROWS || 0)}</span>
                <span class="text-danger">Errors: ${parseInt(data.ERROR_ROWS || 0)}</span>
                <span class="text-muted">Skipped: ${parseInt(data.SKIPPED_ROWS || 0)}</span>
                <small class="text-muted">Sheet: ${esc(data.SHEET_NAME || '')}</small>
            </div>`;
        if (rows.length > 0) {
            html += `<div class="table-responsive mt-2"><table class="table table-sm mb-0">
                <thead><tr><th>Row</th><th>Status</th><th>Match</th><th>Errors</th><th>Warnings</th></tr></thead><tbody>`;
            rows.forEach(row => {
                const status = row.STATUS || '';
                const badge = status === 'ERROR' ? 'bg-danger' : (status === 'UPDATE' ? 'bg-primary' : 'bg-success');
                html += `<tr>
                    <td>${parseInt(row.SHEET_ROW || 0)}</td>
                    <td><span class="badge ${badge}">${esc(status)}</span></td>
                    <td>${esc(row.MATCH_ID || '')}</td>
                    <td class="text-danger">${esc((row.ERRORS || []).join(', '))}</td>
                    <td class="text-muted">${esc((row.WARNINGS || []).join(', '))}</td>
                </tr>`;
            });
            html += '</tbody></table></div>';
        }
        html += '</div>';
        $('#import_preview_box').html(html).show();
    };

    const commitCustomerImport = () => {
        if (!confirm('Commit customer import from Google Sheets? Please preview and fix errors first.')) return;
        $('#commit_customers_btn').prop('disabled', true).text('Committing...');
        $.ajax({
            url: '/api/google_sheets/commit_customers_import',
            type: 'POST',
            headers: apiHeaders(),
            data: {SHEET_NAME: actionSheetName('customer'), RANGE: importRange()},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const rs = json.RS || {};
                    toastr.success('Created: ' + parseInt(rs.CREATED || 0) + ', Updated: ' + parseInt(rs.UPDATED || 0) + ', Failed: ' + parseInt(rs.FAILED || 0));
                    renderCommitResult(rs);
                    loadMaps();
                } else {
                    toastr.error(json.MASSAGE || 'Unable to commit customer import');
                    if (json.RS) renderCommitResult(json.RS);
                }
            },
            error: () => toastr.error('Unable to commit customer import'),
            complete: () => $('#commit_customers_btn').prop('disabled', false).text('Commit Customer Import')
        });
    };

    const commitItemImport = () => {
        if (!confirm('Commit item import from Google Sheets? Please preview and fix errors first.')) return;
        $('#commit_items_btn').prop('disabled', true).text('Committing...');
        $.ajax({
            url: '/api/google_sheets/commit_items_import',
            type: 'POST',
            headers: apiHeaders(),
            data: {SHEET_NAME: actionSheetName('item'), RANGE: importRange()},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const rs = json.RS || {};
                    toastr.success('Created: ' + parseInt(rs.CREATED || 0) + ', Updated: ' + parseInt(rs.UPDATED || 0) + ', Failed: ' + parseInt(rs.FAILED || 0));
                    renderCommitResult(rs, 'Item Import Commit');
                    loadMaps();
                } else {
                    toastr.error(json.MASSAGE || 'Unable to commit item import');
                    if (json.RS) renderCommitResult(json.RS, 'Item Import Commit');
                }
            },
            error: () => toastr.error('Unable to commit item import'),
            complete: () => $('#commit_items_btn').prop('disabled', false).text('Commit Item Import')
        });
    };

    const commitStockImport = () => {
        if (!confirm('Commit stock import from Google Sheets? Please preview and fix errors first.')) return;
        $('#commit_stock_btn').prop('disabled', true).text('Committing...');
        $.ajax({
            url: '/api/google_sheets/commit_stock_import',
            type: 'POST',
            headers: apiHeaders(),
            data: {SHEET_NAME: actionSheetName('stock'), RANGE: importRange()},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const rs = json.RS || {};
                    toastr.success('Created: ' + parseInt(rs.CREATED || 0) + ', Updated: ' + parseInt(rs.UPDATED || 0) + ', Failed: ' + parseInt(rs.FAILED || 0));
                    renderCommitResult(rs, 'Stock Import Commit');
                    loadMaps();
                } else {
                    toastr.error(json.MASSAGE || 'Unable to commit stock import');
                    if (json.RS) renderCommitResult(json.RS, 'Stock Import Commit');
                }
            },
            error: () => toastr.error('Unable to commit stock import'),
            complete: () => $('#commit_stock_btn').prop('disabled', false).text('Commit Stock Import')
        });
    };

    const renderCommitResult = (data, title) => {
        const rows = data.ROWS || [];
        let html = `<div class="alert alert-light border mb-0">
            <div class="d-flex flex-wrap gap-3 align-items-center">
                <strong>${esc(title || 'Customer Import Commit')}</strong>
                <span>Batch: ${parseInt(data.BATCH_ID || 0)}</span>
                <span>Total: ${parseInt(data.TOTAL_ROWS || 0)}</span>
                <span class="text-success">Created: ${parseInt(data.CREATED || 0)}</span>
                <span class="text-primary">Updated: ${parseInt(data.UPDATED || 0)}</span>
                <span class="text-danger">Failed: ${parseInt(data.FAILED || data.ERROR_ROWS || 0)}</span>
                ${parseInt(data.BATCH_ID || 0) > 0 && parseInt(data.CREATED || 0) > 0 ? `<button type="button" class="btn btn-sm btn-outline-danger rollback-import-batch" data-scope="CREATED" data-batch="${parseInt(data.BATCH_ID || 0)}">Rollback Created</button>` : ''}
                ${parseInt(data.BATCH_ID || 0) > 0 && parseInt(data.UPDATED || 0) > 0 ? `<button type="button" class="btn btn-sm btn-outline-warning rollback-import-batch" data-scope="UPDATED" data-batch="${parseInt(data.BATCH_ID || 0)}">Rollback Updates</button>` : ''}
            </div>`;
        if (rows.length > 0) {
            html += `<div class="table-responsive mt-2"><table class="table table-sm mb-0">
                <thead><tr><th>Row</th><th>Result</th><th>ID</th><th>Message</th></tr></thead><tbody>`;
            rows.forEach(row => {
                const ok = parseInt(row.SUCCESS || 0) > 0;
                html += `<tr>
                    <td>${parseInt(row.SHEET_ROW || 0)}</td>
                    <td><span class="badge ${ok ? 'bg-success' : 'bg-danger'}">${esc(row.ACTION || (ok ? 'OK' : 'FAILED'))}</span></td>
                    <td>${esc(row.ID || row.MATCH_ID || '')}</td>
                    <td>${esc(row.MESSAGE || ((row.ERRORS || []).join(', ')))}</td>
                </tr>`;
            });
            html += '</tbody></table></div>';
        }
        html += '</div>';
        $('#import_preview_box').html(html).show();
    };

    const rollbackImportBatch = (batchId, scope) => {
        scope = (scope || 'CREATED').toString().toUpperCase();
        const message = scope === 'UPDATED'
            ? 'Restore updated records from before-import audit JSON? Created rows will not be deactivated.'
            : 'Rollback records created by this import batch? Updated rows will not be reversed.';
        if (!batchId || !confirm(message)) return;
        $.ajax({
            url: '/api/google_sheets/rollback_import_batch',
            type: 'POST',
            headers: apiHeaders(),
            data: {BATCH_ID: batchId, SCOPE: scope},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const rs = json.RS || {};
                    toastr.success('Rolled back: ' + parseInt(rs.ROLLED_BACK || 0) + ', Failed: ' + parseInt(rs.FAILED || 0) + ', Conflicts: ' + parseInt(rs.CONFLICTS || 0));
                } else {
                    toastr.error(json.MASSAGE || 'Unable to rollback import batch');
                }
            },
            error: () => toastr.error('Unable to rollback import batch')
        });
    };
</script>
