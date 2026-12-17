<?php

require_once __DIR__ . '/../../../../core/SaleInvoiceQuantity.php';

$return = $data['MASTER'];
$escape = static function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
$quantity = static function ($value) { return rtrim(rtrim(number_format((float) $value, 12, '.', ''), '0'), '.'); };
$saleUrl = '/voucher/sale/' . (int) $return['PARENT_ID'];
$printUrl = '/print_action/sale/' . rawurlencode(Session::getCompanyUUID()) . '/' . rawurlencode($return['UUID']);

require view_path . '/global/head.php';
?>

<div class="page-wrapper">
    <div class="content">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h4>Sale Return <?= $escape($return['VCH_NO']) ?></h4>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary" href="<?= $escape($saleUrl) ?>">Original Sale <?= $escape($return['PARENT_VCH_NO']) ?></a>
                <a class="btn btn-primary" href="<?= $escape($printUrl) ?>" target="_blank" rel="noopener">Print</a>
                <?php if (UserSettings::canDelete(UserSettings::SALE_RETURN)) { ?>
                    <button type="button" class="btn btn-outline-danger" id="cancel-linked-return">Cancel Return</button>
                <?php } ?>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <p><?= $escape($return['LEDGER_NAME']) ?> · <?= $escape(date('d-m-Y', (int) $return['LONGDATE'])) ?></p>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th class="text-end">Bill Qty Returned</th>
                                <th class="text-end">Free Qty Returned</th>
                                <th class="text-end">Total Qty Returned</th>
                                <th class="text-end">Credit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data['LINES'] as $line) {
                                $unit = $escape($line['QNTY_UNIT']);
                                $freeQty = SaleInvoiceQuantity::freeInEnteredUnit($line);
                                ?>
                                <tr>
                                    <td><?= $escape($line['ITEM_NAME']) ?></td>
                                    <td class="text-end"><?= $quantity($line['QNTY']) ?> <?= $unit ?></td>
                                    <td class="text-end"><?= $quantity($freeQty) ?> <?= $unit ?></td>
                                    <td class="text-end"><?= $quantity((float) $line['QNTY'] + $freeQty) ?> <?= $unit ?></td>
                                    <td class="text-end"><?= number_format((float) $line['TOTAL_AMOUNT_INCL_TAX'], 2) ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                <p class="text-end mb-0">Total Credit <strong><?= number_format((float) $return['GRAND_TOTAL'], 2) ?></strong></p>
                <p class="text-danger mb-0" id="cancel-linked-return-error" role="alert" hidden></p>
            </div>
        </div>
    </div>
</div>

<?php require view_path . '/global/footer.php'; ?>
<?php if (UserSettings::canDelete(UserSettings::SALE_RETURN)) { ?>
    <script>
        document.getElementById('cancel-linked-return').addEventListener('click', async function () {
            if (!window.confirm('Cancel this return and reverse its stock and credit?')) {
                return;
            }
            const error = document.getElementById('cancel-linked-return-error');
            this.disabled = true;
            error.hidden = true;
            try {
                const response = await fetch('/api/sale_return_save/remove_invoice/<?= (int) $return['ID'] ?>', {
                    method: 'POST',
                    headers: {
                        Authorization: 'Bearer ' + <?= json_encode(Session::getAppKey(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
                        mid: <?= (int) Session::getCompanyId() ?>,
                        uid: <?= (int) Session::getAppUserId() ?>,
                        channel: 'WEB',
                        'request-on': Date.now()
                    }
                });
                const result = await response.json();
                if (!response.ok || !(Number(result.SUCCESS) > 0)) {
                    throw new Error('Return cancellation failed');
                }
                window.location.assign(<?= json_encode($saleUrl) ?>);
            } catch (failure) {
                error.textContent = 'Could not cancel the return. Reload the page and try again.';
                error.hidden = false;
                this.disabled = false;
            }
        });
    </script>
<?php } ?>
