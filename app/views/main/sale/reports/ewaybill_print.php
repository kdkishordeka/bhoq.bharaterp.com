<?php
$escape = function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$heading = $partA ? 'Part A slip summary' : 'E-Way Bill registration summary';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($heading) ?> · <?= $escape($saleNumber) ?></title>
    <style>
        body { margin: 0; color: #1e293b; font: 16px/1.5 system-ui, sans-serif; }
        main { max-width: 44rem; margin: 3rem auto; padding: 0 1.5rem; }
        h1 { font-size: 1.6rem; line-height: 1.2; margin-bottom: .5rem; }
        .notice { padding: .7rem 1rem; border: 1px solid #94a3b8; border-radius: .3rem; }
        dl > div { display: grid; grid-template-columns: minmax(8rem, .7fr) 1fr; gap: .6rem; border-bottom: 1px solid #cbd5e1; padding: .5rem 0; }
        dt { font-weight: 650; }
        dd { margin: 0; overflow-wrap: anywhere; }
        nav { display: flex; flex-wrap: wrap; align-items: center; gap: .7rem; margin-top: 1.5rem; }
        a, button { border: 1px solid #334155; border-radius: .3rem; padding: .45rem .8rem; color: #1e293b; background: #fff; font: inherit; }
        button { cursor: pointer; }
        @media print { main { margin: 0; max-width: none; } nav { display: none; } }
    </style>
</head>
<body>
<main>
    <header>
        <h1><?= $escape($heading) ?></h1>
        <?php if ($companyName !== '') { ?><p><?= $escape($companyName) ?></p><?php } ?>
    </header>
    <p class="notice">
        <strong><?= !$bill ? 'Legacy record' : ($sandbox ? 'Sandbox' : 'Production') ?> · ERP summary</strong><br>
        <?php if ($sandbox) { ?>For testing only.<?php } ?>
        <?php if ($partA) { ?>Complete Part B and check validity before dispatch.<?php } ?>
        <?php if (!$sandbox && !$partA) { ?>Use the GST portal or provider for the official E-Way Bill.<?php } ?>
    </p>
    <dl>
        <?php foreach ($details as $label => $value) {
            if ($value === '' || $value === null) { continue; } ?>
            <div><dt><?= $escape($label) ?></dt><dd><?= $escape($value) ?></dd></div>
        <?php } ?>
    </dl>
    <nav aria-label="E-Way Bill actions">
        <button type="button" onclick="window.print()">Print summary</button>
        <?php if ($officialPdf) { ?><a href="<?= $escape($officialPdf) ?>">Download official PDF</a><?php } ?>
        <?php if ($registerUrl) { ?><a href="<?= $escape($registerUrl) ?>">Open GST Document Register</a><?php } ?>
        <?php if ($saleUrl) { ?><a href="<?= $escape($saleUrl) ?>">Open sale</a><?php } ?>
    </nav>
</main>
</body>
</html>
