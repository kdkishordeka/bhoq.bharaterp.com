<?php
$pageTitle = 'Operations Dashboard';
$pageStylesheet = '/assets/css/operations-dashboard.css?v=2';
$isOperationsDashboard = true;
$companyName = Session::getCompanyName();
$today = date('Y-m-d');
$canLoadMetrics = $data['canReadRms'] || $data['canReadHotel'];

$panels = [
    'rms' => [
        'title' => 'Restaurant',
        'icon' => 'ti-tools-kitchen-2',
        'links' => $data['rmsLinks'],
        'metrics' => $data['canReadRms'] ? [
    'open-tables' => ['Open tables', 'ti-table'],
    'open-kots' => ['Open kitchen tickets', 'ti-ticket'],
        ] : [],
    ],
    'hotel' => [
        'title' => 'Hotel',
        'icon' => 'ti-bed',
        'links' => $data['hotelLinks'],
        'metrics' => $data['canReadHotel'] ? [
    'available' => ['Available rooms', 'ti-door'],
    'occupied' => ['Occupied rooms', 'ti-bed'],
    'reserved' => ['Reserved rooms', 'ti-calendar-check'],
    'housekeeping' => ['Rooms to clean', 'ti-sparkles'],
        ] : [],
    ],
];
if (isset($panels['hotel']['links']['/hmbooking/dashboard'])) {
    $panels['hotel']['links']['/hmbooking/dashboard'] = 'Hotel Dashboard';
}
$shortcuts = [
    '/order/live_queue' => ['Live Order Queue', 'ti-list-details'],
    '/order/kitchen_display' => ['Kitchen Display', 'ti-tools-kitchen-2'],
    '/hmbooking' => ['Reservations', 'ti-calendar-event'],
    '/hmbooking/room_booking' => ['Room Stays', 'ti-bed'],
    '/hmbooking/housekeeping' => ['Housekeeping', 'ti-sparkles'],
    '/order/hotel_food' => ['Room Service / KOT', 'ti-soup'],
];
$visiblePanels = array_filter($panels, function ($panel) {
    return $panel['links'] || $panel['metrics'];
});

require view_path . '/global/head.php';
?>

<main class="page-wrapper">
    <div class="content operations-dashboard" data-operations-dashboard>
        <header class="operations-heading">
            <div class="operations-heading-copy">
                <?php if ($companyName !== '') { ?>
                    <p class="operations-company">
                        <i class="ti ti-building-community" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8') ?></span>
                    </p>
                <?php } ?>
                <h1>Operations Dashboard</h1>
            </div>
            <div class="operations-controls">
                <time datetime="<?= $today ?>"><i class="ti ti-calendar" aria-hidden="true"></i><?= date('D, j M Y') ?></time>
                <?php if ($canLoadMetrics) { ?>
                    <button type="button" class="operations-refresh" data-operations-refresh hidden>
                        <i class="ti ti-refresh" aria-hidden="true"></i><span data-refresh-label>Refresh</span>
                    </button>
                <?php } ?>
            </div>
        </header>

        <?php if ($visiblePanels) { ?>
            <div class="operations-grid<?= count($visiblePanels) === 1 ? ' operations-grid-single' : '' ?>">
                <?php foreach ($visiblePanels as $key => $panel) { ?>
                    <?php
                    $links = $panel['links'];
                    $primaryUrl = key($links);
                    if ($primaryUrl !== null) {
                        $primaryLabel = isset($shortcuts[$primaryUrl]) ? $shortcuts[$primaryUrl][0] : $links[$primaryUrl];
                        unset($links[$primaryUrl]);
                    }
                    ?>
                    <section class="operations-panel operations-panel-<?= $key ?>" aria-labelledby="operations-<?= $key ?>" data-operations-panel="<?= $key ?>">
                        <header class="operations-panel-header">
                            <div class="operations-panel-title">
                                <span class="operations-icon" aria-hidden="true"><i class="ti <?= $panel['icon'] ?>"></i></span>
                                <div class="operations-panel-name">
                                    <h2 id="operations-<?= $key ?>"><?= $panel['title'] ?></h2>
                                    <?php if ($panel['metrics']) { ?>
                                        <p class="operations-status" role="status"></p>
                                        <noscript><p class="operations-status">Enable JavaScript to load figures.</p></noscript>
                                    <?php } ?>
                                </div>
                            </div>
                            <?php if ($primaryUrl !== null) { ?>
                                <a class="operations-primary" href="<?= htmlspecialchars($primaryUrl, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($primaryLabel, ENT_QUOTES, 'UTF-8') ?><i class="ti ti-arrow-right" aria-hidden="true"></i>
                                </a>
                            <?php } ?>
                        </header>

                        <?php if ($panel['metrics']) { ?>
                            <dl class="operations-metrics">
                                <?php foreach ($panel['metrics'] as $metric => $detail) { ?>
                                    <div class="operations-metric operations-metric-<?= $metric ?>">
                                        <dt><i class="ti <?= $detail[1] ?>" aria-hidden="true"></i><span><?= $detail[0] ?></span></dt>
                                        <dd data-metric="<?= $metric ?>">&mdash;</dd>
                                    </div>
                                <?php } ?>
                            </dl>
                            <?php if ($key === 'hotel') { ?>
                                <div class="operations-room-mix" data-room-mix aria-hidden="true" hidden>
                                    <?php foreach (array_keys($panel['metrics']) as $state) { ?>
                                        <span class="operations-metric-<?= $state ?>" data-room-state="<?= $state ?>"></span>
                                    <?php } ?>
                                </div>
                            <?php } ?>
                        <?php } ?>

                        <?php if ($links) { ?>
                            <nav class="operations-actions" aria-label="<?= $panel['title'] ?> shortcuts">
                                <?php foreach ($links as $url => $label) { ?>
                                    <?php $shortcut = isset($shortcuts[$url]) ? $shortcuts[$url] : [$label, 'ti-link']; ?>
                                    <a class="operations-shortcut" href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="ti <?= $shortcut[1] ?> operations-shortcut-icon" aria-hidden="true"></i>
                                        <span><?= htmlspecialchars($shortcut[0], ENT_QUOTES, 'UTF-8') ?></span>
                                        <i class="ti ti-arrow-up-right operations-shortcut-arrow" aria-hidden="true"></i>
                                    </a>
                                <?php } ?>
                            </nav>
                        <?php } ?>
                    </section>
                <?php } ?>
            </div>
        <?php } else { ?>
            <div class="operations-empty">
                <h2>No operations available</h2>
                <p>Ask your company administrator for access to RMS or Room Booking.</p>
            </div>
        <?php } ?>
    </div>
</main>

<?php if ($canLoadMetrics) { ?>
    <script type="application/json" id="operations-dashboard-config"><?=
        json_encode([
            'date' => $today,
            'headers' => [
                'Authorization' => 'Bearer ' . Session::getAppKey(),
                'mid' => (string) Session::getCompanyId(),
                'uid' => (string) Session::getAppUserId(),
                'channel' => 'WEB',
            ],
                ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
        ?></script>
    <script defer src="/assets/js/operations-dashboard.js?v=2"></script>
<?php } ?>

<?php require view_path . '/global/footer.php'; ?>
