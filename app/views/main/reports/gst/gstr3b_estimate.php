<?php
require view_path . '/global/head.php';

$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$money = static function ($paise) {
    return number_format($paise / 100, 2);
};
$report = $data['report'];
$cash = $data['cash'];
?>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header d-flex flex-wrap gap-3">
            <div class="page-title">
                <h4>Consolidated GSTR-3B Estimate</h4>
                <p class="text-muted mb-0">Review posted sales, purchases and returns for one GSTIN and reporting period.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="/gst_report/generate" class="btn btn-sm btn-outline-secondary">GST Reports</a>
                <a href="https://tutorial.gst.gov.in/userguide/returns/Create_and_Submit_GSTR3B.htm"
                   target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary">GST Portal guide</a>
            </div>
        </div>

        <?php if ($data['error'] !== '') { ?>
            <div class="alert alert-danger" role="alert"><?= $escape($data['error']) ?></div>
        <?php } ?>

        <form method="post" action="/gst_report/gstr3b_estimate" id="gstr3b-form">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-sm-6 col-lg-3">
                            <label class="form-label" for="gstr3b-gstin">GST registration</label>
                            <select class="form-select" name="gstin" id="gstr3b-gstin">
                                <?php foreach ($data['options'] as $gstin => $label) { ?>
                                    <option value="<?= $escape($gstin) ?>" <?= $gstin === $data['gstin'] ? 'selected' : '' ?>>
                                        <?= $escape($label) ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <label class="form-label" for="gstr3b-from">From</label>
                            <input type="date" class="form-control" id="gstr3b-from" name="from" value="<?= $escape($data['from']) ?>" required>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <label class="form-label" for="gstr3b-to">To</label>
                            <input type="date" class="form-control" id="gstr3b-to" name="to" value="<?= $escape($data['to']) ?>" required>
                        </div>
                        <div class="col-sm-6 col-lg-auto d-flex flex-wrap gap-2">
                            <button type="submit" name="action" value="preview" class="btn btn-primary">Generate Estimate</button>
                            <button type="submit" name="action" value="download" class="btn btn-outline-secondary" <?= $report === null ? 'disabled' : '' ?>>Download CSV</button>
                        </div>
                    </div>
                    <p class="small text-muted mt-3 mb-0">Locations without a separate GSTIN use the company GSTIN.</p>
                </div>
            </div>

            <?php if ($report !== null) { ?>
                <section class="card mb-3" aria-labelledby="gstr3b-summary-title">
                    <div class="card-header">
                        <h5 id="gstr3b-summary-title" class="mb-1">GST Summary from Books</h5>
                        <p class="small text-muted mb-0">Amounts in ₹. Review zero-GST supplies, reverse charge and special transactions against the GST Portal before filing.</p>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Voucher group</th>
                                    <th scope="col" class="text-end">Vouchers</th>
                                    <th scope="col" class="text-end">Book taxable value</th>
                                    <?php foreach (Gst3bEstimate::HEADS as $label) { ?>
                                        <th scope="col" class="text-end"><?= $label ?></th>
                                    <?php } ?>
                                    <th scope="col" class="text-end">State cess</th>
                                    <th scope="col" class="text-end">Recorded tax</th>
                                    <th scope="col" class="text-end">GST total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (Gst3bEstimate::ROWS as $key => $label) {
                                    $row = $report['rows'][$key];
                                    $taxes = array_intersect_key($row, Gst3bEstimate::HEADS);
                                    ?>
                                    <tr class="<?= in_array($key, ['net_outward', 'net_purchase'], true) ? 'table-light fw-bold' : '' ?>">
                                        <th scope="row"><?= $label ?></th>
                                        <td class="text-end"><?= $row['COUNT'] ?></td>
                                        <td class="text-end"><?= $money($row['TAXABLE']) ?></td>
                                        <?php foreach ($taxes as $amount) { ?>
                                            <td class="text-end"><?= $key === 'review' ? '—' : $money($amount) ?></td>
                                        <?php } ?>
                                        <td class="text-end"><?= $key === 'review' ? '—' : $money($row['STATE_CESS']) ?></td>
                                        <td class="text-end"><?= $money($row['RECORDED_TAX']) ?></td>
                                        <td class="text-end"><?= $key === 'review' ? '—' : $money(array_sum($taxes)) ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <?php if ($report['issues']) { ?>
                    <section class="card mb-3" aria-labelledby="gstr3b-review-title">
                        <div class="card-header">
                            <h5 id="gstr3b-review-title" class="mb-1">Vouchers Awaiting Review</h5>
                            <p class="small text-muted mb-0">Review these <?= count($report['issues']) ?> vouchers before using the estimated liability.</p>
                        </div>
                        <div class="table-responsive px-3 py-2">
                            <table id="gstr3b-vouchers" class="table table-sm mb-0" data-gst-table aria-labelledby="gstr3b-review-title">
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
            <?php } ?>

            <section class="card" aria-labelledby="gstr3b-cash-title">
                <div class="card-body">
                    <h5 id="gstr3b-cash-title">Cash Liability Estimate</h5>
                    <p class="small text-muted">Enter the ITC available for use after checking GSTR-2B, reversals and the credit ledger. Enter confirmed reverse charge separately. Blank amounts count as zero.</p>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" value="1" id="gstr3b-estimate-cash"
                               name="estimate_cash" <?= $data['estimateCash'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="gstr3b-estimate-cash">Calculate cash liability using these inputs</label>
                    </div>
                    <?php foreach (['credit' => 'Available eligible ITC', 'reverse_charge' => 'Confirmed reverse charge payable'] as $field => $title) { ?>
                        <fieldset class="mb-3">
                            <legend class="fs-6 fw-semibold"><?= $title ?></legend>
                            <div class="row g-2">
                                <?php foreach (Gst3bEstimate::HEADS as $head => $label) { ?>
                                    <div class="col-6 col-lg-3">
                                        <label class="form-label small" for="gstr3b-<?= $field ?>-<?= $head ?>"><?= $label ?></label>
                                        <input class="form-control" type="number" min="0" step="0.01" inputmode="decimal" placeholder="0.00"
                                               name="<?= $field ?>[<?= $head ?>]" id="gstr3b-<?= $field ?>-<?= $head ?>"
                                               value="<?= $escape($data['amounts'][$field][$head]) ?>">
                                    </div>
                                <?php } ?>
                            </div>
                        </fieldset>
                    <?php } ?>
                    <button type="submit" name="action" value="preview" class="btn btn-outline-primary">Update Estimate</button>
                    <?php if ($cash !== null) { ?>
                        <div class="border-top mt-3 pt-3" aria-live="polite">
                            <h6><?= $report['omittedOutward'] > 0 ? 'Partial estimated cash liability' : 'Estimated cash liability' ?></h6>
                            <?php if ($report['omittedOutward'] > 0) { ?>
                                <p class="text-warning mb-2"><?= $report['omittedOutward'] ?> outward voucher(s) await review and are excluded.</p>
                            <?php } ?>
                            <dl class="row mb-2">
                                <?php foreach (Gst3bEstimate::HEADS as $head => $label) { ?>
                                    <div class="col-6 col-lg"><dt><?= $label ?></dt><dd>₹<?= $money($cash[$head]) ?></dd></div>
                                <?php } ?>
                                <div class="col-6 col-lg"><dt>Total</dt><dd class="fw-bold">₹<?= $money(array_sum($cash)) ?></dd></div>
                            </dl>
                            <p class="small text-muted mb-0">Before cash ledger balances, interest, late fees and any minimum cash payment requirement.</p>
                        </div>
                    <?php } ?>
                </div>
            </section>
        </form>
    </div>
    <?php require view_path . '/global/company_footer.php'; ?>
</div>
<?php require view_path . '/global/footer.php'; ?>
<script src="/assets/js/gst-return-tables.js"></script>
