<?php $escape = function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }; ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>E-invoice registration summary</title>
    <style>
        body { font: 1rem system-ui, sans-serif; margin: 2rem auto; max-width: 44rem; padding: 0 1rem; }
        dt { font-weight: 600; } dd { margin: 0 0 0.8rem; overflow-wrap: anywhere; }
        img { display: block; width: 12rem; height: 12rem; object-fit: contain; }
        @media print { button { display: none; } }
    </style>
</head>
<body>
    <h1>E-invoice registration summary</h1>
    <?php if ($sandbox) { ?><p><strong>Sandbox record</strong></p><?php } ?>
    <dl>
        <dt>Invoice number</dt><dd><?= $escape($record['DOCUMENT_NUMBER']) ?></dd>
        <dt>Invoice date</dt><dd><?= $escape($record['DOCUMENT_DATE']) ?></dd>
        <dt>GSTIN</dt><dd><?= $escape($record['GSTIN']) ?></dd>
        <dt>Invoice reference number</dt><dd><?= $escape($record['REFERENCE']) ?></dd>
        <dt>Acknowledgement</dt><dd><?= $escape($record['ACK_NUMBER']) ?> · <?= $escape($record['ISSUED_AT']) ?></dd>
    </dl>
    <img src="<?= $escape($qrUrl) ?>" alt="Signed e-invoice QR code">
    <button type="button" id="print-invoice-registration">Print</button>
    <script>document.getElementById('print-invoice-registration').addEventListener('click', function () { window.print(); });</script>
</body>
</html>
