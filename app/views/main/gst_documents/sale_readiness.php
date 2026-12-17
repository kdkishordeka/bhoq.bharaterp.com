<?php
$escape = function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
if (!$fragment) {
    require view_path . '/global/head.php';
    ?>
    <div class="page-wrapper"><main class="content">
        <h1 class="h4">GST document eligibility</h1>
<?php } ?>
<p class="small text-muted mb-2"><?= $escape(ucfirst($environment)) ?> · Based on the saved Sales voucher</p>
<?php if ($notice !== '') { ?>
    <p class="alert alert-warning mb-0" role="status"><?= $escape($notice) ?></p>
<?php } ?>
<div class="row g-3">
    <?php foreach ($cards as $card) { ?>
        <div class="<?= count($cards) > 1 ? 'col-12 col-lg-6' : 'col-12' ?>">
            <div class="border rounded p-3 h-100">
                <h3 class="h6 mb-1"><?= $escape($card['label']) ?></h3>
                <p class="fw-semibold mb-1"><?= $escape($card['state']) ?></p>
                <?php if ($card['gstin'] !== '') { ?>
                    <p class="small text-muted mb-1">Seller GSTIN <?= $escape($card['gstin']) ?></p>
                <?php } ?>
                <?php if ($card['reference'] !== '') { ?>
                    <p class="small text-break mb-2">Reference <span class="font-monospace"><?= $escape($card['reference']) ?></span></p>
                <?php } ?>
                <?php if ($card['issues']) { ?>
                    <ul class="small ps-3 mb-2">
                        <?php foreach ($card['issues'] as $issue) { ?><li><?= $escape($issue) ?></li><?php } ?>
                    </ul>
                <?php } ?>
                <a href="<?= $escape($card['url']) ?>"><?= $escape($card['link']) ?></a>
            </div>
        </div>
    <?php } ?>
</div>
<?php if (!$fragment) { ?>
        <a class="btn btn-outline-secondary mt-3" href="/voucher/sale/<?= $escape($id) ?><?= $environment === 'sandbox' ? '?environment=sandbox' : '' ?>">Back to saved voucher</a>
    </main></div>
    <?php require view_path . '/global/footer.php'; ?>
<?php } ?>
