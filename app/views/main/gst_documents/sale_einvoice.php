<?php
$escape = function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
require view_path . '/global/head.php';
?>
<div class="page-wrapper">
    <main class="content">
        <div class="page-header"><h1 class="h4">Sales e-invoice</h1></div>
        <?php if ($message !== '') { ?><div class="alert alert-warning" role="status"><?= $escape($message) ?></div><?php } ?>
        <?php if ($payload) { ?>
            <div class="card"><div class="card-body">
                <dl class="row">
                    <dt class="col-sm-3">Environment</dt><dd class="col-sm-9"><?= $escape(ucfirst($environment)) ?></dd>
                    <dt class="col-sm-3">Invoice</dt><dd class="col-sm-9"><?= $escape($payload['DocDtls']['No']) ?> · <?= $escape($payload['DocDtls']['Dt']) ?></dd>
                    <dt class="col-sm-3">Seller GSTIN</dt><dd class="col-sm-9"><?= $escape($payload['SellerDtls']['Gstin']) ?></dd>
                    <dt class="col-sm-3">Buyer</dt><dd class="col-sm-9"><?= $escape($payload['BuyerDtls']['LglNm']) ?> · <?= $escape($payload['BuyerDtls']['Gstin']) ?></dd>
                    <dt class="col-sm-3">Invoice total</dt><dd class="col-sm-9"><?= $escape(number_format($payload['ValDtls']['TotInvVal'], 2)) ?></dd>
                </dl>
                <div class="table-responsive"><table class="table table-sm">
                    <thead><tr><th>Item</th><th>HSN or SAC</th><th class="text-end">Quantity</th><th class="text-end">Taxable amount</th></tr></thead>
                    <tbody><?php foreach ($payload['ItemList'] as $line) { ?>
                        <tr><td><?= $escape($line['PrdDesc']) ?></td><td><?= $escape($line['HsnCd']) ?></td><td class="text-end"><?= $escape($line['Qty']) ?></td><td class="text-end"><?= $escape(number_format($line['AssAmt'], 2)) ?></td></tr>
                    <?php } ?></tbody>
                </table></div>
                <form action="<?= $escape($route) ?>" method="post">
                    <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
                    <input type="hidden" name="revision" value="<?= $escape($revision) ?>">
                    <?php if ($environment === 'production') { ?>
                        <div class="form-check mb-3"><input class="form-check-input" id="gst-confirm-production" name="confirm_production" type="checkbox" value="1" required><label class="form-check-label" for="gst-confirm-production">Submit this invoice to the production portal</label></div>
                    <?php } ?>
                    <button class="btn btn-primary" type="submit">Generate IRN</button>
                    <a class="btn btn-outline-secondary" href="<?= $escape($register) ?>">Open GST Document Register</a>
                </form>
            </div></div>
        <?php } else { ?>
            <a class="btn btn-outline-secondary" href="<?= $escape($register) ?>">Open GST Document Register</a>
        <?php } ?>
    </main>
</div>
<?php require view_path . '/global/footer.php'; ?>
