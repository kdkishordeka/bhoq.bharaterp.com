<?php require view_path . "/global/pos_header.php"; ?>
<style>
    .kds-wrapper {
        min-height: calc(100vh - 72px);
        background: #f4f6fb;
    }
    .kds-top-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 8px 14px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.02);
    }
    .kds-view-filters {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
        max-width: 540px;
    }
    .kds-view-filter {
        min-height: 44px;
        padding: 5px 8px;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #334155;
        font-size: 13px;
        font-weight: 600;
    }
    .kds-view-filter[aria-pressed="true"] {
        background: #e8efff;
        border-color: #315ca6;
        color: #19396d;
    }
    .kds-view-filter:focus-visible {
        outline: 2px solid #315ca6;
        outline-offset: 2px;
    }
    .kds-view-filter strong {
        margin-inline-start: 3px;
        font-variant-numeric: tabular-nums;
    }
    .kds-toolbar {
        min-width: 0;
    }
    .kds-lane {
        height: max(320px, calc(100vh - 194px));
        height: max(320px, calc(100dvh - 194px));
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(0,0,0,0.03);
    }
    .kds-lane-head {
        padding: 10px 14px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        flex-shrink: 0;
    }
    .kds-lane-body {
        flex: 1;
        overflow-y: auto;
        padding: 12px;
        min-height: 120px;
    }
    .kds-lane-body::-webkit-scrollbar {
        width: 6px;
    }
    .kds-lane-body::-webkit-scrollbar-track {
        background: #f1f5f9;
    }
    .kds-lane-body::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 4px;
    }
    .kds-lane-body::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }
    .kds-card {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #ffffff;
        margin-bottom: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        cursor: grab;
        user-select: none;
    }
    .kds-card:active {
        cursor: grabbing;
    }
    .kds-card-ghost {
        opacity: 0.45;
        background: #eff6ff !important;
        border: 2px dashed #3b82f6 !important;
    }
    .kds-card-chosen {
        box-shadow: 0 8px 24px rgba(0,0,0,0.15) !important;
    }
    .kds-card.is-late {
        border-color: #ef4444;
        background: #fff5f5;
        box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.15);
    }
    .kds-card.is-warning {
        border-color: #f59e0b;
        background: #fffdf5;
        box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.15);
    }
    .kds-lane-ready .kds-lane-head {
        background: #ecfdf5;
    }
    .kds-card.is-ready {
        border-color: #81cbb3;
        border-inline-start: 4px solid #168366;
        background: #f3fcf8;
    }
    .kds-ticket-age {
        display: inline-block;
        flex-shrink: 0;
        max-width: 100%;
        padding: 5px 7px;
        border-radius: 6px;
        background: #eff3f8;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }
    .is-warning .kds-ticket-age { background: #ffedc5; color: #714500; }
    .is-late .kds-ticket-age { background: #ffe0df; color: #961d21; }
    .is-ready .kds-ticket-age { background: #d6f4e7; color: #115c47; }
    #kds_lanes[data-kds-active-view="READY"] > [data-kds-column] { width: 100%; }
    #kds_lanes[data-kds-active-view="READY"] [data-kds-lane="READY"] {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(min(100%, 21rem), 1fr));
        gap: 12px;
        align-content: start;
    }
    #kds_lanes[data-kds-active-view="READY"] .kds-card { cursor: default; margin-bottom: 0; }
    #kds_lanes[data-kds-active-view="READY"] .kds-empty { grid-column: 1 / -1; }
    @media (min-width: 768px) {
        #kds_lanes[data-kds-active-view="WAITING"] > [data-kds-column],
        #kds_lanes[data-kds-active-view="LATE"] > [data-kds-column] { width: 50%; }
    }
    @media (max-width: 767.98px) {
        .kds-lane { height: auto; }
        .kds-toolbar { width: 100%; }
        .kds-search-input { flex: 1 0 100%; }
        .kds-lane-body { overflow-y: visible; }
    }
    .kds-cancel-alert {
        border: 1px solid #fca5a5;
        border-left: 5px solid #ef4444;
        border-radius: 10px;
        background: #fef2f2;
    }
    .kds-cancel-alert.is-hidden {
        display: none;
    }
    .kds-cancel-item {
        border-top: 1px dashed #fca5a5;
        padding: 8px 0;
    }
    .kds-cancel-item:first-child {
        border-top: 0;
        padding-top: 0;
    }
    .kds-filter {
        width: 110px;
        flex-shrink: 0;
    }
    .kds-search-input {
        width: 140px;
        flex-shrink: 1;
    }
    .kds-btn-compact {
        white-space: nowrap;
        flex-shrink: 0;
        padding: 0.25rem 0.5rem;
    }
    .kds-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin: 2px 4px 2px 0;
    }
    .kds-items {
        max-height: 240px;
        overflow-y: auto;
    }
    .kds-items::-webkit-scrollbar {
        width: 4px;
    }
    .kds-items::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 3px;
    }
    .kds-item-row {
        gap: 10px;
        padding: 6px 0;
        border-bottom: 1px dashed #e2e8f0;
    }
    .kds-item-actions {
        min-width: 142px;
    }
    .kds-item-row:last-child {
        border-bottom: 0;
    }
    .kds-empty {
        padding: 40px 16px;
        text-align: center;
        color: #94a3b8;
        font-size: 14px;
    }
    .kds-last-updated {
        min-width: 122px;
    }
</style>
<div class="page-wrapper pos-pg-wrapper ms-0">
    <div class="content kds-wrapper p-3">
        <!-- Top Action & Filter Header Bar - All on One Line on Desktop -->
        <div class="kds-top-bar mb-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap flex-lg-nowrap gap-2">
                <!-- Title & Last Updated -->
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <h5 class="mb-0 fw-bold text-dark text-nowrap"><i class="ti ti-chef-hat text-primary me-1"></i>Kitchen Display</h5>
                    <span class="text-muted small" id="kds_last_updated" role="status"></span>
                </div>

                <div class="d-flex align-items-center flex-wrap gap-1 kds-toolbar">
                    <div class="position-relative kds-search-input">
                        <input type="text" class="form-control form-control-sm ps-4" id="kds_search" placeholder="Search..." autocomplete="off">
                        <i class="ti ti-search position-absolute top-50 start-0 translate-middle-y ms-2 text-muted"></i>
                    </div>
                    <select class="form-select form-select-sm kds-filter" id="kds_mode_filter" title="Order Mode">
                        <option value="ALL">All Modes</option>
                        <option value="DINE_IN">Dine In</option>
                        <option value="TAKEAWAY">Takeaway</option>
                        <option value="DELIVERY">Delivery</option>
                    </select>
                    <select class="form-select form-select-sm kds-filter" id="kds_station_filter" title="Kitchen Station">
                        <option value="ALL">All Stations</option>
                        <option value="KITCHEN">Kitchen</option>
                        <option value="BAR">Bar / Drinks</option>
                        <option value="TANDOOR">Tandoor</option>
                        <option value="PACKING">Packing</option>
                        <option value="DESSERT">Dessert</option>
                    </select>
                    <button class="btn btn-sm btn-outline-warning kds-btn-compact" id="kds_sound_toggle" title="Toggle Sound"><i class="ti ti-volume me-1"></i>Sound</button>
                    <button class="btn btn-sm btn-outline-secondary kds-btn-compact" id="kds_refresh_btn" title="Refresh Board"><i class="ti ti-refresh me-1"></i>Refresh</button>
                    <button class="btn btn-sm btn-outline-dark kds-btn-compact" id="kds_fullscreen_btn" title="Fullscreen"><i class="ti ti-maximize"></i></button>
                    <a href="/order/dashboard" class="btn btn-sm btn-primary kds-btn-compact" title="Dashboard"><i class="ti ti-layout-dashboard me-1"></i>Dashboard</a>
                </div>
            </div>

            <div class="kds-view-filters mt-2 pt-2 border-top" role="group" aria-label="Filter kitchen tickets">
                <button type="button" class="kds-view-filter" data-kds-view="ALL" aria-pressed="true" aria-controls="kds_lanes">All <strong data-kds-summary="ALL">&mdash;</strong></button>
                <button type="button" class="kds-view-filter" data-kds-view="WAITING" aria-pressed="false" aria-controls="kds_lanes">Waiting <strong data-kds-summary="WAITING">&mdash;</strong></button>
                <button type="button" class="kds-view-filter" data-kds-view="LATE" aria-pressed="false" aria-controls="kds_lanes">Late <strong data-kds-summary="LATE">&mdash;</strong></button>
                <button type="button" class="kds-view-filter" data-kds-view="READY" aria-pressed="false" aria-controls="kds_lanes">Ready <strong data-kds-summary="READY">&mdash;</strong></button>
            </div>
        </div>

        <div class="kds-cancel-alert is-hidden mb-3 p-3" id="kds_cancel_alerts"></div>
        <div class="row g-3" id="kds_lanes">
            <div class="col-12 col-md-6 col-xl-3" data-kds-column="SENT_TO_KITCHEN">
                <div class="kds-lane">
                    <div class="kds-lane-head d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold text-secondary"><i class="ti ti-point-filled me-1"></i>New</h6>
                        <span class="badge bg-secondary rounded-pill" data-kds-count="SENT_TO_KITCHEN">0</span>
                    </div>
                    <div class="kds-lane-body" data-kds-lane="SENT_TO_KITCHEN"></div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3" data-kds-column="PREPARING">
                <div class="kds-lane">
                    <div class="kds-lane-head d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold text-warning"><i class="ti ti-point-filled me-1"></i>Preparing</h6>
                        <span class="badge bg-warning text-dark rounded-pill" data-kds-count="PREPARING">0</span>
                    </div>
                    <div class="kds-lane-body" data-kds-lane="PREPARING"></div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3" data-kds-column="READY">
                <div class="kds-lane kds-lane-ready">
                    <div class="kds-lane-head d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold text-success"><i class="ti ti-circle-check me-1" aria-hidden="true"></i>Ready to serve</h6>
                        <span class="badge bg-success rounded-pill" data-kds-count="READY">0</span>
                    </div>
                    <div class="kds-lane-body" data-kds-lane="READY"></div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3" data-kds-column="SERVED">
                <div class="kds-lane">
                    <div class="kds-lane-head d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold text-success"><i class="ti ti-point-filled me-1"></i>Served</h6>
                        <span class="badge bg-success rounded-pill" data-kds-count="SERVED">0</span>
                    </div>
                    <div class="kds-lane-body" data-kds-lane="SERVED"></div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
<script src="/assets/js/jquery-3.7.1.min.js"></script>
<script src="/assets/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/toastr.min.js"></script>
<script src="/assets/js/feather.min.js"></script>
<script src="/assets/plugins/sortablejs/Sortable.min.js"></script>
<script src="/assets/js/rms-order-time.js"></script>
<script src="/assets/js/script.js"></script>
<script>
    let kdsOrders = [];
    let kdsCancellations = [];
    let kdsSearch = "";
    let kdsModeFilter = "ALL";
    let kdsStationFilter = "ALL";
    let kdsActiveView = "ALL";
    const kdsWaitingStatuses = ["SENT_TO_KITCHEN", "PREPARING"];
    const kdsStatuses = [...kdsWaitingStatuses, "READY", "SERVED"];
    let rmsSettings = {KOT_LATE_MINUTES: 20, KDS_AUTO_REFRESH_SECONDS: 20, KDS_SOUND_ALERTS: 1, KDS_YELLOW_AFTER_MINUTES: 10, KDS_RED_AFTER_MINUTES: 20, KITCHEN_STATUS_FLOW: "FULL"};
    let kdsRefreshTimer = null;
    let kdsAudioContext = null;
    let kdsSoundEnabled = localStorage.getItem("rms:kds:sound") !== "0";
    let kdsFirstAlertScan = true;
    let kdsKnownOrders = {};
    let kdsKnownLateOrders = {};
    let kdsKnownCancellations = {};

    $(document).ready(() => {
        updateKdsSoundButton();
        loadRmsSettings();
        loadKitchenOrders();
        scheduleKdsRefresh();
        setInterval(refreshKdsTicketAges, 15000);
        $(document).on("click", "#kds_refresh_btn", loadKitchenOrders);
        $(document).on("click", "#kds_sound_toggle", toggleKdsSound);
        $(document).one("click keydown touchstart pointerdown", function () {
            ensureKdsAudio();
        });
        $(document).on("input", "#kds_search", function () {
            kdsSearch = normalizeKdsText($(this).val());
            renderKitchenOrders();
        });
        $(document).on("keydown", "#kds_search", function (e) {
            if (e.key === "Escape") {
                $(this).val("");
                kdsSearch = "";
                renderKitchenOrders();
            }
        });
        $(document).on("change", "#kds_mode_filter", function () {
            kdsModeFilter = ($(this).val() || "ALL").toString().toUpperCase();
            renderKitchenOrders();
        });
        $(document).on("change", "#kds_station_filter", function () {
            kdsStationFilter = ($(this).val() || "ALL").toString().toUpperCase();
            renderKitchenOrders();
        });
        $(document).on("click", "[data-kds-view]", function () {
            kdsActiveView = this.dataset.kdsView;
            renderKitchenOrders();
        });
        $(document).on("click", "#kds_fullscreen_btn", () => {
            if (document.fullscreenElement) {
                document.exitFullscreen();
                return;
            }
            document.documentElement.requestFullscreen();
        });
    });

    const rmsHeaders = () => ({
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        });

    const parseApiResponse = (resp) => {
        return typeof resp === "string" ? JSON.parse(resp) : resp;
    };

    const escapeHtml = (value) => {
        return $("<div>").text(value || "").html();
    };

    const escapeJs = (value) => {
        return (value || "").toString().replace(/\\/g, "\\\\").replace(/'/g, "\\'").replace(/\r/g, "\\r").replace(/\n/g, "\\n");
    };

    const normalizeKdsText = (value) => {
        return (value || "").toString().toLowerCase().replace(/\s+/g, " ").trim();
    };

    const courseLabel = (course) => {
        const labels = {
            STARTER: "Starter",
            MAIN: "Main",
            DESSERT: "Dessert",
            DRINKS: "Drinks",
            SIDE: "Side",
            PARCEL: "Parcel"
        };
        course = (course || "MAIN").toString().trim().toUpperCase();
        return labels[course] || "Main";
    };

    const updateKdsSoundButton = () => {
        const enabledBySettings = parseInt(rmsSettings.KDS_SOUND_ALERTS || 1) > 0;
        $("#kds_sound_toggle")
                .toggleClass("btn-warning", enabledBySettings && kdsSoundEnabled)
                .toggleClass("btn-outline-warning", !enabledBySettings || !kdsSoundEnabled)
                .toggleClass("disabled", !enabledBySettings)
                .attr("aria-disabled", enabledBySettings ? "false" : "true")
                .html(`<i class="ti ${enabledBySettings && kdsSoundEnabled ? "ti-volume" : "ti-volume-off"} me-1"></i>${enabledBySettings ? (kdsSoundEnabled ? "Sound On" : "Sound Off") : "Sound Disabled"}`);
    };

    const ensureKdsAudio = () => {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) {
            return null;
        }
        if (!kdsAudioContext) {
            kdsAudioContext = new AudioContextClass();
        }
        if (kdsAudioContext.state === "suspended") {
            kdsAudioContext.resume().catch(() => {
            });
        }
        return kdsAudioContext;
    };

    const playKdsBellStrike = (frequency, startOffset, duration = 0.6, volume = 0.25) => {
        const audio = ensureKdsAudio();
        if (!audio) {
            return;
        }
        const now = audio.currentTime + startOffset;

        // Fundamental tone
        const osc1 = audio.createOscillator();
        const gain1 = audio.createGain();
        osc1.type = "sine";
        osc1.frequency.setValueAtTime(frequency, now);

        gain1.gain.setValueAtTime(0.001, now);
        gain1.gain.linearRampToValueAtTime(volume, now + 0.008);
        gain1.gain.exponentialRampToValueAtTime(0.0001, now + duration);

        osc1.connect(gain1);
        gain1.connect(audio.destination);

        osc1.start(now);
        osc1.stop(now + duration + 0.05);

        // Overtone / metallic resonance
        const osc2 = audio.createOscillator();
        const gain2 = audio.createGain();
        osc2.type = "sine";
        osc2.frequency.setValueAtTime(frequency * 2.005, now);

        gain2.gain.setValueAtTime(0.001, now);
        gain2.gain.linearRampToValueAtTime(volume * 0.4, now + 0.005);
        gain2.gain.exponentialRampToValueAtTime(0.0001, now + (duration * 0.6));

        osc2.connect(gain2);
        gain2.connect(audio.destination);

        osc2.start(now);
        osc2.stop(now + (duration * 0.6) + 0.05);
    };

    const playKdsAlert = (type) => {
        if (!kdsSoundEnabled) {
            return;
        }
        if (parseInt(rmsSettings.KDS_SOUND_ALERTS || 1) <= 0) {
            return;
        }
        ensureKdsAudio();

        if (type === "late") {
            // Urgent Late KOT alert ring pattern
            playKdsBellStrike(880, 0, 0.25, 0.35);
            playKdsBellStrike(880, 0.2, 0.25, 0.35);
            playKdsBellStrike(1174.66, 0.4, 0.5, 0.4);

            playKdsBellStrike(880, 0.8, 0.25, 0.35);
            playKdsBellStrike(880, 1.0, 0.25, 0.35);
            playKdsBellStrike(1174.66, 1.2, 0.5, 0.4);
            return;
        }
        if (type === "ready") {
            // Order Ready chime ring
            playKdsBellStrike(783.99, 0, 0.3, 0.25);
            playKdsBellStrike(1046.50, 0.18, 0.6, 0.3);
            return;
        }
        if (type === "cancel") {
            // Item Cancellation warning bell ring
            playKdsBellStrike(523.25, 0, 0.4, 0.3);
            playKdsBellStrike(392.00, 0.25, 0.6, 0.35);
            return;
        }
        // New KOT Kitchen Order Bell Ring ("Ding-Ring! Ding-Ring!")
        playKdsBellStrike(987.77, 0, 0.5, 0.3);
        playKdsBellStrike(1318.51, 0.15, 0.7, 0.35);
        playKdsBellStrike(987.77, 0.65, 0.5, 0.3);
        playKdsBellStrike(1318.51, 0.80, 0.75, 0.35);
    };

    const toggleKdsSound = () => {
        if (parseInt(rmsSettings.KDS_SOUND_ALERTS || 1) <= 0) {
            toastr.info("Kitchen sound alerts are disabled in Restaurant Settings.", "Kitchen", {closeButton: true, tapToDismiss: false});
            return;
        }
        kdsSoundEnabled = !kdsSoundEnabled;
        localStorage.setItem("rms:kds:sound", kdsSoundEnabled ? "1" : "0");
        updateKdsSoundButton();
        if (kdsSoundEnabled) {
            ensureKdsAudio();
            playKdsAlert("new");
            toastr.success("Kitchen sound alerts enabled.", "Kitchen", {closeButton: true, tapToDismiss: false});
        }
    };

    const kdsOrderKey = (order) => (order.ID || order.UUID || order.VCH_NO || "").toString();
    const kdsCancellationKey = (item) => (item.ID || (item.MASTER_ID + ":" + item.ITEM_NAME + ":" + item.CANCELLED_ON)).toString();

    const rememberKdsAlertState = (orders, cancellations = kdsCancellations) => {
        const known = {};
        const late = {};
        (orders || []).forEach(order => {
            const key = kdsOrderKey(order);
            if (key === "") {
                return;
            }
            known[key] = order.KITCHEN_STATUS || "SENT_TO_KITCHEN";
            if (isLateOrder(order)) {
                late[key] = 1;
            }
        });
        const cancelled = {};
        (cancellations || []).forEach(item => {
            const key = kdsCancellationKey(item);
            if (key !== "") {
                cancelled[key] = 1;
            }
        });
        kdsKnownOrders = known;
        kdsKnownLateOrders = late;
        kdsKnownCancellations = cancelled;
    };

    const handleKdsAlerts = (orders, cancellations = []) => {
        if (kdsFirstAlertScan) {
            kdsFirstAlertScan = false;
            rememberKdsAlertState(orders, cancellations);
            return;
        }

        let cancelCount = 0;
        let newCount = 0;
        let readyCount = 0;
        let lateCount = 0;
        (cancellations || []).forEach(item => {
            const key = kdsCancellationKey(item);
            if (key !== "" && !kdsKnownCancellations[key]) {
                cancelCount++;
            }
        });
        (orders || []).forEach(order => {
            const key = kdsOrderKey(order);
            if (key === "") {
                return;
            }
            const status = order.KITCHEN_STATUS || "SENT_TO_KITCHEN";
            const previous = kdsKnownOrders[key];
            if (!previous && status !== "SERVED") {
                newCount++;
            }
            if (previous && previous !== "READY" && status === "READY") {
                readyCount++;
            }
            if (isLateOrder(order) && !kdsKnownLateOrders[key]) {
                lateCount++;
            }
        });

        rememberKdsAlertState(orders, cancellations);
        if (cancelCount > 0) {
            playKdsAlert("cancel");
            toastr.error(cancelCount + " item cancellation received.", "Kitchen Alert", {closeButton: true, tapToDismiss: false});
        } else if (lateCount > 0) {
            playKdsAlert("late");
            toastr.warning(lateCount + " KOT late.", "Kitchen Alert", {closeButton: true, tapToDismiss: false});
        } else if (readyCount > 0) {
            playKdsAlert("ready");
            toastr.info(readyCount + " KOT ready.", "Kitchen Alert", {closeButton: true, tapToDismiss: false});
        } else if (newCount > 0) {
            playKdsAlert("new");
            toastr.info(newCount + " new KOT received.", "Kitchen Alert", {closeButton: true, tapToDismiss: false});
    }
    };

    const normalizeRmsSettings = (settings) => {
        rmsSettings = Object.assign(rmsSettings, settings || {});
        rmsSettings.KOT_LATE_MINUTES = Math.min(180, Math.max(1, parseInt(rmsSettings.KOT_LATE_MINUTES || 20)));
        rmsSettings.KDS_AUTO_REFRESH_SECONDS = Math.min(300, Math.max(5, parseInt(rmsSettings.KDS_AUTO_REFRESH_SECONDS || 20)));
        rmsSettings.KDS_SOUND_ALERTS = parseInt(rmsSettings.KDS_SOUND_ALERTS || 0) > 0 ? 1 : 0;
        rmsSettings.KDS_YELLOW_AFTER_MINUTES = Math.min(240, Math.max(1, parseInt(rmsSettings.KDS_YELLOW_AFTER_MINUTES || 10)));
        rmsSettings.KDS_RED_AFTER_MINUTES = Math.min(240, Math.max(rmsSettings.KDS_YELLOW_AFTER_MINUTES, parseInt(rmsSettings.KDS_RED_AFTER_MINUTES || rmsSettings.KOT_LATE_MINUTES || 20)));
        rmsSettings.KITCHEN_STATUS_FLOW = (rmsSettings.KITCHEN_STATUS_FLOW || "FULL").toString().toUpperCase() === "SIMPLE" ? "SIMPLE" : "FULL";
        return rmsSettings;
    };

    const scheduleKdsRefresh = () => {
        if (kdsRefreshTimer) {
            clearInterval(kdsRefreshTimer);
        }
        kdsRefreshTimer = setInterval(loadKitchenOrders, Math.max(5, parseInt(rmsSettings.KDS_AUTO_REFRESH_SECONDS || 20)) * 1000);
    };

    const loadRmsSettings = () => {
        $.ajax({
            url: "/api/rms_order/get_rms_settings",
            type: "GET",
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    normalizeRmsSettings(json.RS || {});
                    updateKdsSoundButton();
                    scheduleKdsRefresh();
                    renderKitchenOrders();
                }
            }
        });
    };

    const statusLabel = (status) => {
        const labels = {
            "SENT_TO_KITCHEN": "New",
            "PREPARING": "Preparing",
            "READY": "Ready",
            "SERVED": "Served"
        };
        return labels[status] || "New";
    };

    const nextStatus = (status) => {
        const next = rmsSettings.KITCHEN_STATUS_FLOW === "SIMPLE" ? {
            "SENT_TO_KITCHEN": "READY",
            "READY": "SERVED"
        } : {
            "SENT_TO_KITCHEN": "PREPARING",
            "PREPARING": "READY",
            "READY": "SERVED"
        };
        return next[status] || "";
    };

    const modeLabel = (mode) => {
        const labels = {
            "DINE_IN": "Dine In",
            "TAKEAWAY": "Takeaway",
            "DELIVERY": "Delivery"
        };
        return labels[normalizeOrderMode(mode)] || "Dine In";
    };

    const normalizeOrderMode = (mode) => {
        const value = (mode || "DINE_IN").toString().toUpperCase();
        return ["DINE_IN", "TAKEAWAY", "DELIVERY"].indexOf(value) >= 0 ? value : "DINE_IN";
    };

    const stationLabel = (station) => {
        const labels = {
            "KITCHEN": "Kitchen",
            "BAR": "Bar",
            "TANDOOR": "Tandoor",
            "PACKING": "Packing",
            "DESSERT": "Dessert"
        };
        return labels[station] || "Kitchen";
    };

    const itemStation = (item) => {
        const mappedStation = (item.KITCHEN_STATION || "").toString().toUpperCase();
        if (["KITCHEN", "BAR", "TANDOOR", "PACKING", "DESSERT"].indexOf(mappedStation) >= 0) {
            return mappedStation;
        }
        const text = normalizeKdsText([
            item.ITEM_NAME,
            item.ITEM_CODE,
            item.DESCRIPTION,
            item.COURSE_NAME,
            item.CATEGORY_NAME,
            item.GROUP_NAME,
            item.ITEM_GROUP,
            item.PRODUCT_GROUP
        ].join(" "));
        if (/(bar|drink|beverage|juice|tea|coffee|mocktail|shake|lassi|water|soda|cold drink)/.test(text)) {
            return "BAR";
        }
        if (/(tandoor|tikka|naan|roti|kebab|kabob)/.test(text)) {
            return "TANDOOR";
        }
        if (/(dessert|sweet|ice cream|cake|pastry|gulab|rasmalai)/.test(text)) {
            return "DESSERT";
        }
        if (/(parcel|packing|package|takeaway|take away)/.test(text)) {
            return "PACKING";
        }
        return "KITCHEN";
    };

    const kdsOrderStatus = (order) => order.KITCHEN_STATUS || "SENT_TO_KITCHEN";
    const isWaitingOrder = (order) => kdsWaitingStatuses.includes(kdsOrderStatus(order));
    const minutesSince = (seconds) => Math.max(0, Math.floor((Date.now() / 1000 - seconds) / 60));
    const elapsedKdsTime = (seconds) => {
        const minutes = minutesSince(seconds);
        if (minutes < 60) return minutes + "m";
        return Math.floor(minutes / 60) + "h " + String(minutes % 60).padStart(2, "0") + "m";
    };

    const refreshKdsTicketAges = () => {
        document.querySelectorAll("#kds_lanes [data-kds-age-start]").forEach(timer => {
            timer.textContent = elapsedKdsTime(Number(timer.dataset.kdsAgeStart));
        });
    };

    const formatTime = (timestamp) => {
        const time = RmsOrderTime.timestamp(timestamp);
        if (time <= 0) {
            return "";
        }
        return new Date(time * 1000).toLocaleTimeString([], {hour: "2-digit", minute: "2-digit"});
    };

    const isLateOrder = (order) => {
        if (!isWaitingOrder(order)) {
            return false;
        }
        const expectedReady = RmsOrderTime.timestamp(order.EXPECTED_READY_ON);
        if (expectedReady > 0 && expectedReady <= Math.floor(Date.now() / 1000)) {
            return true;
        }
        const openedOn = RmsOrderTime.createdOn(order);
        return openedOn > 0 && minutesSince(openedOn) >= parseInt(rmsSettings.KDS_RED_AFTER_MINUTES || rmsSettings.KOT_LATE_MINUTES || 20);
    };

    const isWarningOrder = (order) => {
        const openedOn = RmsOrderTime.createdOn(order);
        return isWaitingOrder(order) && openedOn > 0 && minutesSince(openedOn) >= parseInt(rmsSettings.KDS_YELLOW_AFTER_MINUTES || 10);
    };

    const visibleKdsItems = (order) => {
        const items = order.ITEMS || [];
        if (kdsStationFilter === "ALL") {
            return items;
        }
        return items.filter(item => itemStation(item) === kdsStationFilter);
    };

    const orderHasStation = (order) => {
        return kdsStationFilter === "ALL" || visibleKdsItems(order).length > 0;
    };

    const orderSearchText = (order) => {
        const table = order.TABLE || {};
        const items = (order.ITEMS || []).map(item => item.ITEM_NAME + " " + item.DESCRIPTION + " " + item.COURSE_NAME + " " + item.KITCHEN_STATUS + " " + stationLabel(itemStation(item))).join(" ");
        return normalizeKdsText([
            order.VCH_NO,
            table.TABLE_NAME,
            table.SECTION,
            order.KITCHEN_STATUS,
            order.DELIVERY_MODE,
            order.ORDER_SOURCE,
            order.ORDER_REFF,
            order.BUYER_NAME,
            order.BUYER_PHONE_NO,
            order.DELIVERY_NOTE,
            order.FULFILLMENT_NOTE,
            items
        ].join(" "));
    };

    const showKdsRefreshError = () => {
        $("#kds_last_updated").text("Refresh failed");
        toastr.error("Unable to load kitchen orders.", "Kitchen", {closeButton: true, tapToDismiss: false});
    };

    const loadKitchenOrders = () => {
        const refreshButton = $("#kds_refresh_btn");
        if (refreshButton.prop("disabled")) return;
        refreshButton.prop("disabled", true);
        $.ajax({
            url: "/api/rms_order/kitchen_orders",
            type: "GET",
            headers: rmsHeaders(),
            success: (resp) => {
                let json;
                try {
                    json = parseApiResponse(resp);
                } catch {
                    showKdsRefreshError();
                    return;
                }
                if (!json || !Number.isInteger(Number(json.SUCCESS)) || Number(json.SUCCESS) < 0 || !Array.isArray(json.RS)) {
                    showKdsRefreshError();
                    return;
                }
                const nextOrders = json.RS;
                const nextCancellations = Array.isArray(json.CANCELLATIONS) ? json.CANCELLATIONS : [];
                handleKdsAlerts(nextOrders, nextCancellations);
                kdsOrders = nextOrders;
                kdsCancellations = nextCancellations;
                renderKitchenOrders();
                $("#kds_last_updated").text("Updated " + new Date().toLocaleTimeString([], {hour: "2-digit", minute: "2-digit"}));
            },
            error: showKdsRefreshError,
            complete: () => {
                refreshButton.prop("disabled", false);
            }
        });
    };

    const filteredKitchenOrders = () => {
        const terms = kdsSearch.split(" ");
        return kdsOrders.filter(order => {
            if (kdsModeFilter !== "ALL" && normalizeOrderMode(order.DELIVERY_MODE) !== kdsModeFilter) {
                return false;
            }
            if (!orderHasStation(order)) {
                return false;
            }
            if (kdsSearch !== "" && !terms.every(term => orderSearchText(order).indexOf(term) >= 0)) {
                return false;
            }
            return kdsStatuses.includes(kdsOrderStatus(order));
        });
    };

    const renderKitchenOrders = () => {
        const rows = filteredKitchenOrders();
        const views = {
            ALL: rows,
            WAITING: rows.filter(isWaitingOrder),
            LATE: rows.filter(isLateOrder),
            READY: rows.filter(order => kdsOrderStatus(order) === "READY")
        };
        const visibleStatuses = kdsActiveView === "ALL" ? kdsStatuses
            : (kdsActiveView === "READY" ? ["READY"] : kdsWaitingStatuses);
        $("#kds_lanes").attr("data-kds-active-view", kdsActiveView);
        $("[data-kds-view]").each(function () {
            const view = this.dataset.kdsView;
            $(this).attr("aria-pressed", view === kdsActiveView ? "true" : "false");
            $(this).find("[data-kds-summary]").text(views[view].length);
        });
        kdsStatuses.forEach(status => {
            const lane = $('[data-kds-lane="' + status + '"]');
            const isVisible = visibleStatuses.includes(status);
            lane.closest("[data-kds-column]").prop("hidden", !isVisible);
            lane.empty();
            if (!isVisible) return;
            const laneRows = views[kdsActiveView].filter(order => kdsOrderStatus(order) === status);
            if (status !== "SERVED") {
                laneRows.sort((first, second) => {
                    const firstTime = RmsOrderTime.createdOn(first) || Number.MAX_SAFE_INTEGER;
                    const secondTime = RmsOrderTime.createdOn(second) || Number.MAX_SAFE_INTEGER;
                    return Number(isLateOrder(second)) - Number(isLateOrder(first)) || firstTime - secondTime;
                });
            }
            $('[data-kds-count="' + status + '"]').text(laneRows.length);
            if (laneRows.length === 0) {
                const message = kdsActiveView === "LATE" ? "No late KOTs" : "No " + statusLabel(status).toLowerCase() + " KOTs";
                lane.append('<div class="kds-empty">' + message + '</div>');
                return;
            }
            laneRows.forEach(order => lane.append(kdsOrderCard(order)));
        });
        renderCancellationAlerts();
        initKdsSortable();
    };

    const initKdsSortable = () => {
        if (typeof Sortable === "undefined") {
            return;
        }
        $(".kds-lane-body").each(function () {
            if (this._kdsSortable) {
                this._kdsSortable.destroy();
                this._kdsSortable = null;
            }
            if (kdsActiveView === "READY" || this.closest("[data-kds-column]").hidden) return;
            this._kdsSortable = new Sortable(this, {
                group: "kds_kanban",
                animation: 150,
                ghostClass: "kds-card-ghost",
                chosenClass: "kds-card-chosen",
                filter: "button, input, a, select, textarea, .kds-empty",
                preventOnFilter: false,
                onEnd: (evt) => {
                    const itemEl = evt.item;
                    const fromStatus = $(evt.from).attr("data-kds-lane");
                    const toStatus = $(evt.to).attr("data-kds-lane");
                    const uuid = $(itemEl).attr("data-order-uuid");
                    if (fromStatus && toStatus && fromStatus !== toStatus && uuid) {
                        updateKdsStatus(uuid, toStatus, null);
                    } else {
                        renderKitchenOrders();
                    }
                }
            });
        });
    };

    const renderCancellationAlerts = () => {
        const wrapper = $("#kds_cancel_alerts");
        const hiddenMap = JSON.parse(localStorage.getItem("rms:kds:hidden_cancellations") || "{}");
        const rows = (kdsCancellations || [])
                .filter(item => !hiddenMap[kdsCancellationKey(item)])
                .filter(item => kdsStationFilter === "ALL" || itemStation(item) === kdsStationFilter)
                .slice(0, 8);
        if (rows.length === 0) {
            wrapper.addClass("is-hidden").empty();
            return;
        }
        const body = rows.map(item => {
            const master = item.MASTER || {};
            const table = item.TABLE || {};
            const reason = (item.CANCEL_REASON || "").toString().trim();
            const when = formatTime(item.CANCELLED_ON);
            return `
                <div class="kds-cancel-item d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-bold text-danger">CANCEL ${escapeHtml(item.QNTY_BILLED || item.QNTY || "")} ${escapeHtml(item.UNIT || "")} - ${escapeHtml(item.ITEM_NAME || "Item")}</div>
                        <div class="small text-muted">
                            ${escapeHtml(master.VCH_NO || "KOT")}
                            ${table.TABLE_NAME ? " | " + escapeHtml(table.TABLE_NAME) : ""}
                            ${when ? " | " + escapeHtml(when) : ""}
                            | ${escapeHtml(stationLabel(itemStation(item)))}
                        </div>
                        ${reason ? `<div class="small mt-1"><strong>Reason:</strong> ${escapeHtml(reason)}</div>` : ``}
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="dismissKdsCancellation('${escapeJs(kdsCancellationKey(item))}')">Dismiss</button>
                </div>
            `;
        }).join("");
        wrapper.removeClass("is-hidden").html(`
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="fw-bold text-danger"><i class="ti ti-alert-triangle me-1"></i>Cancelled Items</div>
                <span class="badge bg-danger">${rows.length}</span>
            </div>
            ${body}
        `);
    };

    const dismissKdsCancellation = (key) => {
        const hiddenMap = JSON.parse(localStorage.getItem("rms:kds:hidden_cancellations") || "{}");
        hiddenMap[key] = Date.now();
        localStorage.setItem("rms:kds:hidden_cancellations", JSON.stringify(hiddenMap));
        renderCancellationAlerts();
    };

    const kdsOrderCard = (order) => {
        const status = kdsOrderStatus(order);
        const table = order.TABLE || {};
        const mode = normalizeOrderMode(order.DELIVERY_MODE);
        const isReady = status === "READY";
        const late = isLateOrder(order);
        const warning = !late && isWarningOrder(order);
        const cardClass = isReady ? "is-ready" : (late ? "is-late" : (warning ? "is-warning" : ""));
        const ageStart = RmsOrderTime.createdOn(order);
        let ageLabel = "Open for";
        if (warning) ageLabel = "Waiting ·";
        if (late) ageLabel = "Late ·";
        const ageText = ageStart > 0
            ? `${ageLabel} <span data-kds-age-start="${ageStart}">${elapsedKdsTime(ageStart)}</span>`
            : (late ? "Late" : "Time unavailable");
        const timer = status === "SERVED" ? "" : `<span class="kds-ticket-age">${ageText}</span>`;
        const expectedReady = isWaitingOrder(order) ? formatTime(order.EXPECTED_READY_ON) : "";
        const source = (order.ORDER_SOURCE || "").toString().trim();
        const orderRef = (order.ORDER_REFF || "").toString().trim();
        const customer = (order.BUYER_NAME || "").toString().trim();
        const phone = (order.BUYER_PHONE_NO || "").toString().trim();
        const note = (order.DELIVERY_NOTE || order.FULFILLMENT_NOTE || "").toString().trim();
        const next = nextStatus(status);
        const actionLabel = next === "SERVED" ? "Mark served" : statusLabel(next);
        const action = next ? `<button class="btn btn-sm ${isReady ? "btn-success" : "btn-primary"}" onclick="updateKdsStatus('${escapeJs(order.UUID)}', '${next}', this)">${escapeHtml(actionLabel)}</button>` : "";
        const items = visibleKdsItems(order).map(item => {
            const itemStatus = item.KITCHEN_STATUS || status;
            const itemNext = nextStatus(itemStatus);
            const station = itemStation(item);
            return `
            <div class="kds-item-row d-flex justify-content-between align-items-start">
                <div>
                    <div class="fw-semibold">${escapeHtml(item.ITEM_NAME)}</div>
                    ${item.DESCRIPTION ? `<div class="small text-muted">${escapeHtml(item.DESCRIPTION).replace(/\n/g, "<br>")}</div>` : ``}
                    <span class="badge bg-light text-dark mt-1">${escapeHtml(statusLabel(itemStatus))}</span>
                    <span class="badge bg-light text-dark mt-1">${escapeHtml(courseLabel(item.COURSE_NAME))}</span>
                    <span class="badge bg-light text-dark mt-1">${escapeHtml(stationLabel(station))}</span>
                </div>
                <div class="text-end kds-item-actions">
                    <div class="fw-bold">${escapeHtml(item.QNTY_BILLED)} ${escapeHtml(item.UNIT)}</div>
                    <div class="d-flex justify-content-end gap-1 mt-1">
                        ${itemStatus !== "SENT_TO_KITCHEN" ? `<button class="btn btn-xs btn-outline-secondary py-0 px-1" onclick="updateKdsItemStatus(${parseInt(item.ID)}, 'SENT_TO_KITCHEN', this)">Reset</button>` : ``}
                        ${itemNext ? `<button class="btn btn-xs btn-outline-primary py-0 px-1" onclick="updateKdsItemStatus(${parseInt(item.ID)}, '${itemNext}', this)">${escapeHtml(statusLabel(itemNext))}</button>` : ``}
                    </div>
                </div>
            </div>
        `;
        }).join("");
        const meta = [
            `<span class="badge bg-dark kds-chip">${escapeHtml(modeLabel(mode))}</span>`,
            source ? `<span class="badge bg-light text-dark kds-chip">${escapeHtml(source)}</span>` : "",
            orderRef ? `<span class="badge bg-light text-dark kds-chip">Ref: ${escapeHtml(orderRef)}</span>` : "",
            expectedReady ? `<span class="badge ${late ? "bg-danger" : "bg-light text-dark"} kds-chip">Due ${escapeHtml(expectedReady)}</span>` : ""
        ].join("");
        const customerLine = customer || phone ? `
            <div class="small text-muted mt-1">
                ${customer ? escapeHtml(customer) : ""}
                ${phone ? `${customer ? " | " : ""}${escapeHtml(phone)}` : ""}
            </div>
        ` : "";
        const noteLine = note ? `<div class="small text-muted mt-2">${escapeHtml(note).replace(/\n/g, "<br>")}</div>` : "";
        return `
            <div class="kds-card ${cardClass}" data-order-uuid="${escapeHtml(order.UUID)}" data-order-status="${escapeHtml(status)}">
                <div class="p-3 border-bottom">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-bold">${escapeHtml(order.VCH_NO || "KOT")}</div>
                            <div class="small text-muted">${escapeHtml(table.SECTION || "")} ${escapeHtml(table.TABLE_NAME || "Table")}</div>
                            <div class="mt-1">${meta}</div>
                            ${customerLine}
                        </div>
                        ${timer}
                    </div>
                    ${noteLine}
                </div>
                <div class="p-3 kds-items">${items || '<div class="text-muted">No items</div>'}</div>
                <div class="p-3 border-top d-flex justify-content-between align-items-center gap-2">
                    <span class="badge bg-secondary">${escapeHtml(statusLabel(status))}</span>
                    <div class="d-flex gap-2">
                        ${status !== "SENT_TO_KITCHEN" ? `<button class="btn btn-sm btn-outline-secondary" onclick="updateKdsStatus('${escapeJs(order.UUID)}', 'SENT_TO_KITCHEN', this)">Reset</button>` : ``}
                        ${action}
                    </div>
                </div>
            </div>
        `;
    };

    const updateKdsStatus = (uuid, status, button = null) => {
        const btn = button ? $(button) : null;
        if (btn && btn.length) {
            btn.prop("disabled", true).addClass("disabled");
        }
        $.ajax({
            url: "/api/rms_order/order_kitchen_status_update",
            type: "POST",
            data: {UUID: uuid, KITCHEN_STATUS: status},
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const index = kdsOrders.findIndex(order => order.UUID === uuid);
                    if (index >= 0) {
                        const items = kdsOrders[index].ITEMS || [];
                        const table = kdsOrders[index].TABLE || {};
                        kdsOrders[index] = Object.assign({}, kdsOrders[index], json.RS || {});
                        kdsOrders[index].ITEMS = items;
                        kdsOrders[index].TABLE = table;
                    }
                    renderKitchenOrders();
                    rememberKdsAlertState(kdsOrders);
                    toastr.success("KOT moved to " + statusLabel(status) + ".", "Kitchen", {closeButton: true, tapToDismiss: false});
                } else {
                    toastr.error(json.MESSAGE || json.MASSAGE || "Kitchen status update failed.", "Kitchen", {closeButton: true, tapToDismiss: false});
                }
            },
            error: () => {
                toastr.error("Kitchen status update failed.", "Kitchen", {closeButton: true, tapToDismiss: false});
            },
            complete: () => {
                if (btn && btn.length) {
                    btn.prop("disabled", false).removeClass("disabled");
                }
            }
        });
    };

    const updateKdsItemStatus = (itemId, status, button) => {
        const btn = $(button);
        btn.prop("disabled", true).addClass("disabled");
        $.ajax({
            url: "/api/rms_order/order_item_kitchen_status_update",
            type: "POST",
            data: {ITEM_ID: itemId, KITCHEN_STATUS: status},
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const payload = json.RS || {};
                    const updatedItem = payload.ITEM || {};
                    const updatedMaster = payload.MASTER || {};
                    const orderIndex = kdsOrders.findIndex(order => parseInt(order.ID) === parseInt(updatedItem.MASTER_ID));
                    if (orderIndex >= 0) {
                        const itemIndex = (kdsOrders[orderIndex].ITEMS || []).findIndex(item => parseInt(item.ID) === parseInt(updatedItem.ID));
                        if (itemIndex >= 0) {
                            kdsOrders[orderIndex].ITEMS[itemIndex] = Object.assign({}, kdsOrders[orderIndex].ITEMS[itemIndex], updatedItem);
                        }
                        kdsOrders[orderIndex] = Object.assign({}, kdsOrders[orderIndex], updatedMaster);
                    }
                    renderKitchenOrders();
                    rememberKdsAlertState(kdsOrders);
                    toastr.success("Item moved to " + statusLabel(status) + ".", "Kitchen", {closeButton: true, tapToDismiss: false});
                } else {
                    toastr.error(json.MESSAGE || json.MASSAGE || "Item status update failed.", "Kitchen", {closeButton: true, tapToDismiss: false});
                }
            },
            error: () => {
                toastr.error("Item status update failed.", "Kitchen", {closeButton: true, tapToDismiss: false});
            },
            complete: () => {
                btn.prop("disabled", false).removeClass("disabled");
            }
        });
    };
</script>
</body>
</html>
