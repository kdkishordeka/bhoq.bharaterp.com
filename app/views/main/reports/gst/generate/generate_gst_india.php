<?php
require view_path . '/global/head.php';

$jsonFlags = defined('JSON_INVALID_UTF8_SUBSTITUTE') ? constant('JSON_INVALID_UTF8_SUBSTITUTE') : JSON_PARTIAL_OUTPUT_ON_ERROR;
$reportOptions = array(
    'companyName' => (string) Session::getCompanyName(),
    'today' => date('Y-m-d'),
    'headers' => array(
        'Authorization' => 'Bearer ' . Session::getAppKey(),
        'mid' => Session::getCompanyId(),
        'uid' => Session::getUserId(),
        'channel' => 'WEB'
    )
);
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header d-flex flex-wrap gap-3">
            <div class="page-title">
                <h4>Generate GST Report</h4>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a id="gst-register-link" href="/gst_report" class="btn btn-outline-secondary btn-sm">Sales GST Register</a>
                <a href="/gst_report/returns" class="btn btn-outline-primary btn-sm">GST Return Guide</a>
                <a href="/gst_report/gstr1_summary" class="btn btn-outline-primary btn-sm">GSTR-1 Summary</a>
                <a href="/gst_report/gstr3b_estimate" class="btn btn-outline-primary btn-sm">GSTR-3B Estimate</a>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <form id="gst-period-form" class="row g-3 align-items-end">
                    <div class="col-sm-6 col-xl">
                        <label class="form-label" for="gst-report-type">Report</label>
                        <select class="form-select" id="gst-report-type">
                            <option value="SALE">Sales invoices</option>
                            <option value="PURCHASE">Purchase bills</option>
                        </select>
                    </div>
                    <div class="col-sm-6 col-xl">
                        <label class="form-label" for="gst-period-type">Frequency</label>
                        <select class="form-select" id="gst-period-type">
                            <option value="monthly">Monthly</option>
                            <option value="quarterly">Quarterly</option>
                        </select>
                    </div>
                    <div class="col-sm-6 col-xl">
                        <label class="form-label" for="gst-financial-year">Financial year</label>
                        <select class="form-select" id="gst-financial-year"></select>
                    </div>
                    <div class="col-sm-6 col-xl">
                        <label class="form-label" for="gst-period">Month</label>
                        <select class="form-select" id="gst-period"></select>
                    </div>
                    <div class="col-12 col-xl-auto d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary"><i class="ti ti-file-search me-1" aria-hidden="true"></i>Generate Report</button>
                        <button type="button" id="gst-reconcile-data" class="btn btn-outline-primary"><i class="ti ti-refresh me-1" aria-hidden="true"></i>Reconcile Data</button>
                    </div>
                </form>
            </div>
        </div>

        <div id="gst-reconcile-state" class="alert mb-3" role="status" aria-live="polite" hidden></div>
        <div id="gst-report-state" class="alert alert-light mb-3" role="status" aria-live="polite" hidden></div>
        <div id="gst-tax-review" class="alert alert-warning mb-3" role="status" hidden></div>

        <div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-2 mb-3">
            <?php
            foreach (array('COUNT' => 'Vouchers', 'TAXABLE_VALUE' => 'Taxable value', 'IGST' => 'IGST',
        'CGST' => 'CGST', 'SGST' => 'SGST/UTGST', 'TOTAL_CESS' => 'Cess incl. state cess') as $key => $title) {
                ?>
                <div class="col">
                    <div class="card h-100 mb-0">
                        <div class="card-body py-3">
                            <div class="small text-muted"><?= $title ?></div>
                            <div class="fs-4 fw-bold" data-gst-total="<?= $key ?>">&mdash;</div>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>

        <section class="card mb-3" aria-labelledby="gst-preview-title">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="mb-0" id="gst-preview-title">Invoice Preview</h5>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-sm btn-outline-secondary" id="gst-download-pdf" type="button" disabled>PDF</button>
                    <button class="btn btn-sm btn-outline-secondary" id="gst-download-excel" type="button" disabled>Excel</button>
                    <button class="btn btn-sm btn-outline-primary" id="gst-download-zip" type="button" title="Download B2B, B2CS and HSN extracts for review" disabled>Sales CSV ZIP</button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="gst-preview-table" class="table table-sm w-100">
                        <thead class="thead-light">
                            <tr>
                                <th scope="col">Date</th>
                                <th scope="col">Voucher no.</th>
                                <th scope="col">Party</th>
                                <th scope="col">Taxable value</th>
                                <th scope="col">IGST</th>
                                <th scope="col">CGST</th>
                                <th scope="col">SGST/UTGST</th>
                                <th scope="col">Cess</th>
                                <th scope="col">State cess</th>
                                <th scope="col">Recorded tax</th>
                                <th scope="col">Invoice total</th>
                                <th scope="col">Tax check</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </section>
    </div>
    <?php require view_path . '/global/company_footer.php'; ?>
</div>
<?php require view_path . '/global/footer.php'; ?>
<script id="gst-period-config" type="application/json"><?=
    json_encode($reportOptions, JSON_HEX_TAG | $jsonFlags)
    ?></script>
<script src="/assets/js/gst-period-report.js"></script>
