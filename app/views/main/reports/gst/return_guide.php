<?php
require view_path . '/global/head.php';

$registration = $data['registration'];
$fields = [];
if ($registration === 'regular') {
    $fields = [
        'frequency' => ['Filing preference on the GST Portal', GstReturnGuide::FREQUENCIES],
        'turnover' => ['PAN-wide aggregate turnover for the financial year', GstReturnGuide::TURNOVER_BANDS]
    ];
} elseif ($registration === 'special') {
    $fields = ['activity' => ['Registration or event', $data['specialOptions']]];
}
?>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header d-flex flex-wrap gap-3">
            <div class="page-title">
                <h4>GST Return Guide</h4>
            </div>
            <a href="/gst_report/generate" class="btn btn-outline-secondary btn-sm">Generate GST Report</a>
        </div>

        <section class="card mb-3" aria-labelledby="gst-registration-title">
            <div class="card-body">
                <h5 id="gst-registration-title" class="mb-3">Registration category</h5>
                <nav class="d-flex flex-wrap gap-2" aria-label="GST registration category">
                    <?php foreach (GstReturnGuide::REGISTRATIONS as $key => $label) { ?>
                        <a href="/gst_report/returns?registration=<?= $key ?>"
                           class="btn btn-sm <?= $key === $registration ? 'btn-primary' : 'btn-outline-primary' ?>"
                           <?= $key === $registration ? 'aria-current="page"' : '' ?>><?= $label ?></a>
                    <?php } ?>
                </nav>

                <?php if ($fields) { ?>
                    <form action="/gst_report/returns" method="get" class="row g-3 align-items-end mt-1">
                        <input type="hidden" name="registration" value="<?= $registration ?>">
                        <?php foreach ($fields as $field => list($label, $options)) { ?>
                            <div class="col-md">
                                <label class="form-label" for="gst-guide-<?= $field ?>"><?= $label ?></label>
                                <select class="form-select" id="gst-guide-<?= $field ?>" name="<?= $field ?>">
                                    <?php foreach ($options as $value => $name) { ?>
                                        <option value="<?= $value ?>" <?= $value === $data[$field] ? 'selected' : '' ?>><?= $name ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        <?php } ?>
                        <div class="col-md-auto">
                            <button type="submit" class="btn btn-primary">Show returns</button>
                        </div>
                    </form>
                <?php } elseif ($registration === '') { ?>
                    <p class="text-muted mt-3 mb-0">Choose the category shown on your GST registration.</p>
                <?php } ?>
            </div>
        </section>

        <?php if ($data['forms']) { ?>
            <section class="card" aria-labelledby="gst-guide-forms">
                <div class="card-header">
                    <h5 class="mb-0" id="gst-guide-forms"><?= GstReturnGuide::REGISTRATIONS[$registration] ?> returns</h5>
                    <p class="small text-muted mt-2 mb-0">Standard timing is shown below. Confirm the actual due date and any extensions in the GST Portal Returns Dashboard.</p>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Form</th>
                                <th scope="col">Purpose or applicability</th>
                                <th scope="col">Standard timing</th>
                                <th scope="col">Official guidance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data['forms'] as $form => list($title, $description, $timing, $source)) { ?>
                                <tr>
                                    <th scope="row" class="text-nowrap"><?= $form ?></th>
                                    <td><div class="fw-semibold"><?= $title ?></div><div class="small text-muted"><?= $description ?></div></td>
                                    <td><?= $timing ?></td>
                                    <td><a href="<?= $source ?>" target="_blank" rel="noopener noreferrer"
                                           aria-label="Official guidance for <?= $form ?>">View source</a></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer">
                    <a class="btn btn-outline-secondary btn-sm" href="https://www.gst.gov.in/" target="_blank" rel="noopener noreferrer">Open GST Portal</a>
                </div>
            </section>
        <?php } ?>
    </div>
    <?php require view_path . '/global/company_footer.php'; ?>
</div>
<?php require view_path . '/global/footer.php'; ?>
