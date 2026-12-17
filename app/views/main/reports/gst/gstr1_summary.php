<?php
require view_path . '/global/head.php';

$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$money = static function ($value) {
    return $value === null ? '—' : number_format($value / 100, 2);
};
$report = $data['report'];
?>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header d-flex flex-wrap gap-3">
            <div class="page-title">
                <h4>GSTR-1 Summary</h4>
                <p class="text-muted mb-0">Outward supplies and credit or debit notes for one GSTIN and reporting period.</p>
            </div>
            <a href="/gst_report/generate" class="btn btn-sm btn-outline-secondary">GST Reports</a>
        </div>
        <?php if ($data['error'] !== '') { ?>
            <div class="alert alert-danger" role="alert"><?= $escape($data['error']) ?></div>
        <?php } ?>
        <form method="post" action="/gst_report/gstr1_summary">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-sm-6 col-lg-3">
                            <label class="form-label" for="gstr1-gstin">GST registration</label>
                            <select class="form-select" name="gstin" id="gstr1-gstin">
                                <?php foreach ($data['options'] as $gstin => $label) { ?>
                                    <option value="<?= $escape($gstin) ?>" <?= $gstin === $data['gstin'] ? 'selected' : '' ?>><?= $escape($label) ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <label class="form-label" for="gstr1-from">From</label>
                            <input type="date" class="form-control" name="from" id="gstr1-from" value="<?= $escape($data['from']) ?>" required>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <label class="form-label" for="gstr1-to">To</label>
                            <input type="date" class="form-control" name="to" id="gstr1-to" value="<?= $escape($data['to']) ?>" required>
                        </div>
                        <div class="col-sm-6 col-lg-auto d-flex flex-wrap gap-2">
                            <button type="submit" name="action" value="preview" class="btn btn-primary">Generate Summary</button>
                            <button type="submit" name="action" value="download" class="btn btn-outline-secondary" <?= $report === null ? 'disabled' : '' ?>>Download CSV</button>
                        </div>
                    </div>
                    <p class="small text-muted mt-3 mb-0">Locations without a separate GSTIN use the company GSTIN.</p>
                </div>
            </div>

            <?php if ($report !== null) { ?>
                <section class="card mb-3" aria-labelledby="gstr1-sections-title">
                    <div class="card-header">
                        <h5 class="mb-1" id="gstr1-sections-title">Section Totals</h5>
                        <p class="small text-muted mb-0">Amounts in ₹. Credit notes reduce totals. HSN summarizes the same supplies by item code.</p>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Section</th><th scope="col">GST table</th><th scope="col" class="text-end">Records</th>
                                    <?php foreach (Gstr1Summary::AMOUNTS as $label) { ?>
                                        <th scope="col" class="text-end"><?= $label ?></th>
                                    <?php } ?>
                                    <th scope="col" class="text-end">GST total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (Gstr1Summary::SECTIONS as $section => list($title, $table)) {
                                    $row = $report['rows'][$section];
                                    $taxes = array_diff_key($row === null ? [] : $row, ['COUNT' => 0, 'TAXABLE' => 0]);
                                    $total = isset($row['GST_TOTAL']) ? $row['GST_TOTAL'] : array_sum($taxes);
                                    ?>
                                    <tr>
                                        <th scope="row"><?= $section ?><span class="fw-normal d-block small"><?= $title ?></span>
                                            <?php if ($row === null) { ?>
                                                <span class="small fw-normal text-muted">Enter verified totals below</span>
                                            <?php } ?>
                                        </th>
                                        <td><?= $table ?></td>
                                        <td class="text-end"><?= isset($row['COUNT']) ? $row['COUNT'] : '—' ?></td>
                                        <?php foreach (Gstr1Summary::AMOUNTS as $key => $label) { ?>
                                            <td class="text-end"><?= $money(isset($row[$key]) ? $row[$key] : null) ?></td>
                                        <?php } ?>
                                        <td class="text-end"><?= $money($row === null ? null : $total) ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php } ?>

            <section class="card mb-3" aria-labelledby="gstr1-advance-title">
                <div class="card-body">
                    <h5 id="gstr1-advance-title">Advance Totals</h5>
                    <p class="small text-muted">Use verified GST advance records for Tables 11A and 11B. If a section is left blank, it stays pending review. Enter zero for a confirmed nil amount.</p>
                    <?php foreach (['AT', 'ATADJ'] as $section) { ?>
                        <fieldset class="mb-3">
                            <legend class="fs-6 fw-semibold"><?= Gstr1Summary::SECTIONS[$section][0] ?></legend>
                            <div class="row g-2">
                                <?php foreach (Gstr1Summary::AMOUNTS as $key => $label) { ?>
                                    <div class="col-6 col-lg">
                                        <label for="gstr1-<?= $section ?>-<?= $key ?>" class="form-label small"><?= $label ?></label>
                                        <input type="number" min="0" step="0.01" inputmode="decimal" class="form-control"
                                               id="gstr1-<?= $section ?>-<?= $key ?>" name="advance[<?= $section ?>][<?= $key ?>]"
                                               value="<?= $escape($data['advanceInput'][$section][$key]) ?>">
                                    </div>
                                <?php } ?>
                            </div>
                        </fieldset>
                    <?php } ?>
                    <button type="submit" name="action" value="preview" class="btn btn-outline-primary">Update Summary</button>
                </div>
            </section>
        </form>

        <?php if ($report !== null && $report['issues']) { ?>
            <section class="card mb-3" aria-labelledby="gstr1-review-title">
                <div class="card-header">
                    <h5 class="mb-1" id="gstr1-review-title">Vouchers Awaiting Review</h5>
                    <p class="small text-muted mb-0">Check these <?= count($report['issues']) ?> entries before using the summary.</p>
                </div>
                <div class="table-responsive px-3 py-2">
                    <table id="gstr1-vouchers" class="table table-sm mb-0" data-gst-table aria-labelledby="gstr1-review-title">
                        <thead><tr><th scope="col">Date</th><th scope="col">Type</th><th scope="col">Voucher</th><th scope="col">Reason</th></tr></thead>
                        <tbody>
                            <?php foreach ($report['issues'] as $issue) { ?>
                                <tr>
                                    <td><?= $escape($issue['date']) ?></td>
                                    <td><?= $escape($issue['type']) ?></td>
                                    <td><?= $escape($issue['number']) ?></td>
                                    <td><?= $escape($issue['reason']) ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php } ?>

        <?php if ($report !== null && $report['hsn']) { ?>
            <details class="card mb-3">
                <summary id="gstr1-hsn-title" class="card-header fw-semibold">HSN/SAC by B2B, B2C, unit and rate (<?= count($report['hsn']) ?> rows)</summary>
                <div class="table-responsive px-3 py-2">
                    <table id="gstr1-hsn" class="table table-sm mb-0" data-gst-table aria-labelledby="gstr1-hsn-title">
                        <thead><tr>
                            <th scope="col">Category</th><th scope="col">HSN/SAC</th><th scope="col">Unit</th>
                            <th scope="col" class="text-end">Rate</th><th scope="col" class="text-end">Net quantity</th>
                            <th scope="col" class="text-end">Supply value</th><th scope="col" class="text-end">GST total</th>
                            <th scope="col" class="text-end">Cess</th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($report['hsn'] as $row) { ?>
                                <tr>
                                    <td><?= $escape($row['CATEGORY']) ?></td>
                                    <td><?= $escape($row['HSN']) ?></td>
                                    <td><?= $escape($row['UQC']) ?></td>
                                    <td class="text-end" data-order="<?= $escape($row['RATE']) ?>"><?= $escape($row['RATE']) ?>%</td>
                                    <td class="text-end" data-order="<?= $escape($row['QUANTITY']) ?>"><?= $escape($row['QUANTITY']) ?></td>
                                    <td class="text-end" data-order="<?= $escape($row['TAXABLE']) ?>"><?= $money($row['TAXABLE']) ?></td>
                                    <td class="text-end" data-order="<?= $escape($row['GST_TOTAL']) ?>"><?= $money($row['GST_TOTAL']) ?></td>
                                    <td class="text-end" data-order="<?= $escape($row['CESS']) ?>"><?= $money($row['CESS']) ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </details>
        <?php } ?>
        <p class="small text-muted">Review the summary against <a href="https://tutorial.gst.gov.in/userguide/returns/Creation_of_Outward_Supplies_Return_in_GSTR-1.htm"
               target="_blank" rel="noopener noreferrer">GST Portal GSTR-1 guidance</a> before filing.</p>
    </div>
    <?php require view_path . '/global/company_footer.php'; ?>
</div>
<?php require view_path . '/global/footer.php'; ?>
<script src="/assets/js/gst-return-tables.js"></script>
