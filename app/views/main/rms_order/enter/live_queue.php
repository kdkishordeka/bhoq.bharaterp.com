<?php require view_path . "/global/pos_header.php"; ?>
<style>
    .queue-wrapper {
        min-height: calc(100vh - 72px);
        background: #f4f6f8;
    }
    .queue-header {
        gap: 12px;
    }
    .queue-stat {
        min-height: 76px;
        border: 1px solid #d9dee7;
        border-radius: 8px;
        background: #ffffff;
        padding: 12px 14px;
    }
    .queue-lane {
        min-height: 68vh;
        background: #ffffff;
        border: 1px solid #d9dee7;
        border-radius: 8px;
        overflow: hidden;
    }
    .queue-lane-head {
        padding: 14px 16px;
        border-bottom: 1px solid #d9dee7;
    }
    .queue-card {
        border: 1px solid #d9dee7;
        border-radius: 8px;
        background: #ffffff;
        margin-bottom: 12px;
    }
    .queue-card.is-ready {
        border-color: #0dcaf0;
        box-shadow: 0 0 0 1px rgba(13, 202, 240, 0.15);
    }
    .queue-card.is-late {
        border-color: #dc3545;
        box-shadow: 0 0 0 1px rgba(220, 53, 69, 0.12);
    }
    .queue-token {
        font-size: 38px;
        line-height: 1;
        font-weight: 800;
        letter-spacing: 0;
    }
    .queue-token-sm {
        font-size: 24px;
        line-height: 1;
        font-weight: 800;
        letter-spacing: 0;
    }
    .queue-card-items {
        max-height: 116px;
        overflow-y: auto;
    }
    .queue-empty {
        padding: 42px 16px;
        text-align: center;
        color: #6c757d;
    }
    .queue-filter {
        min-width: 150px;
    }
    .queue-public-mode .queue-staff-only {
        display: none !important;
    }
    .queue-public-mode .queue-card-items {
        display: none;
    }
    .queue-public-mode .queue-token {
        font-size: 52px;
    }
    .queue-display-mode {
        min-height: 100vh;
        background: #eef2f6;
    }
    .queue-display-mode .queue-display-hidden {
        display: none !important;
    }
    .queue-display-mode .queue-header {
        padding: 8px 4px 12px;
        border-bottom: 1px solid #d9dee7;
    }
    .queue-display-mode .queue-lane {
        min-height: calc(100vh - 150px);
    }
    .queue-display-mode .queue-lane-head {
        padding: 18px 20px;
    }
    .queue-display-mode .queue-lane-head h5 {
        font-size: 28px;
    }
    .queue-display-mode .queue-card {
        margin-bottom: 16px;
    }
    .queue-display-mode .queue-token {
        font-size: clamp(52px, 7vw, 92px);
    }
    .queue-display-mode .queue-card .badge {
        font-size: 14px;
    }
    .queue-display-kicker {
        display: none;
    }
    .queue-display-mode .queue-display-kicker {
        display: block;
        font-size: 18px;
    }
</style>
<div class="page-wrapper pos-pg-wrapper ms-0">
    <div class="content queue-wrapper p-3">
        <div class="d-flex align-items-center justify-content-between flex-wrap queue-header mb-3">
            <div>
                <h4 class="mb-1" id="queue_screen_title">Live Order Queue</h4>
                <p class="mb-0 text-muted" id="queue_screen_subtitle">Takeaway and delivery token screen <span id="queue_last_updated"></span></p>
                <div class="queue-display-kicker text-muted">Please watch your token number. Ready tokens can be collected from the counter.</div>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <div class="input-icon-start position-relative queue-staff-only queue-display-hidden">
                    <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                    <input type="text" class="form-control" id="queue_search" placeholder="Search token, customer, phone" autocomplete="off">
                </div>
                <select class="form-select queue-filter queue-display-hidden" id="queue_mode_filter">
                    <option value="ALL">All Modes</option>
                    <option value="TAKEAWAY">Takeaway</option>
                    <option value="DELIVERY">Delivery</option>
                </select>
                <select class="form-select queue-filter queue-staff-only queue-display-hidden" id="queue_date_filter">
                    <option value="TODAY">Today</option>
                    <option value="YESTERDAY">Yesterday</option>
                </select>
                <div class="form-check form-switch mb-0 queue-display-hidden">
                    <input class="form-check-input" type="checkbox" role="switch" id="queue_public_mode">
                    <label class="form-check-label" for="queue_public_mode">Customer view</label>
                </div>
                <button class="btn btn-outline-warning queue-staff-only queue-display-hidden" id="queue_sound_toggle"><i class="ti ti-volume me-1"></i>Sound Off</button>
                <button class="btn btn-outline-secondary queue-staff-only queue-display-hidden" id="queue_refresh_btn"><i class="ti ti-refresh me-1"></i>Refresh</button>
                <a href="/order/live_queue?display=1" target="_blank" class="btn btn-outline-info queue-staff-only queue-display-hidden"><i class="ti ti-device-tv me-1"></i>Display Screen</a>
                <button class="btn btn-outline-dark" id="queue_fullscreen_btn"><i class="ti ti-maximize me-1"></i>Fullscreen</button>
                <a href="/order/dashboard" class="btn btn-primary queue-staff-only queue-display-hidden"><i class="ti ti-layout-dashboard me-1"></i>Dashboard</a>
            </div>
        </div>
        <div class="row g-3 mb-3 queue-staff-only">
            <div class="col-6 col-md-3">
                <div class="queue-stat">
                    <div class="small text-muted">Live Tokens</div>
                    <h4 class="mb-0" id="queue_total_orders">0</h4>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="queue-stat">
                    <div class="small text-muted">Preparing</div>
                    <h4 class="mb-0 text-warning" id="queue_preparing_orders">0</h4>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="queue-stat">
                    <div class="small text-muted">Ready</div>
                    <h4 class="mb-0 text-info" id="queue_ready_orders">0</h4>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="queue-stat">
                    <div class="small text-muted">Delivered</div>
                    <h4 class="mb-0 text-success" id="queue_delivered_orders">0</h4>
                </div>
            </div>
        </div>
        <div class="row g-3" id="queue_lanes">
            <div class="col-12 col-lg-4">
                <div class="queue-lane">
                    <div class="queue-lane-head d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">Preparing</h5>
                            <div class="small text-muted">Accepted and cooking</div>
                        </div>
                        <span class="badge bg-warning text-dark" data-queue-count="PREPARING">0</span>
                    </div>
                    <div class="p-2" data-queue-lane="PREPARING"></div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="queue-lane">
                    <div class="queue-lane-head d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">Ready</h5>
                            <div class="small text-muted">Ready for pickup or dispatch</div>
                        </div>
                        <span class="badge bg-info text-dark" data-queue-count="READY">0</span>
                    </div>
                    <div class="p-2" data-queue-lane="READY"></div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="queue-lane">
                    <div class="queue-lane-head d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">Delivered</h5>
                            <div class="small text-muted">Completed tokens</div>
                        </div>
                        <span class="badge bg-success" data-queue-count="DELIVERED">0</span>
                    </div>
                    <div class="p-2" data-queue-lane="DELIVERED"></div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
<script src="/assets/js/jquery-3.7.1.min.js"></script>
<script src="/assets/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/toastr.min.js"></script>
<script src="/assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
<script src="/assets/js/feather.min.js"></script>
<script src="/assets/js/script.js"></script>
<!-- Native Thermal Printer Engine (Zero 3rd-Party Apps: WebUSB, WebBluetooth, WebSerial Direct) -->
<script src="/assets/js/printer/EscPosBuilder.js?v=3.6"></script>
<script src="/assets/js/printer/drivers/WebUsbDriver.js?v=3.2"></script>
<script src="/assets/js/printer/drivers/WebBluetoothDriver.js?v=3.2"></script>
<script src="/assets/js/printer/drivers/WebSerialDriver.js?v=3.4"></script>
<script src="/assets/js/printer/drivers/NetworkSocketDriver.js?v=3.2"></script>
<script src="/assets/js/printer/drivers/LocalAgentDriver.js?v=3.5"></script>
<script src="/assets/js/printer/NativePrinter.js?v=3.9"></script>
<script>
    let queueOrders = [];
    let queueSearch = "";
    let queueModeFilter = "ALL";
    let queueDateFilter = "TODAY";
    let queueTimer = null;
    let queueBusy = false;
    let queueAudioContext = null;
    let queueSoundEnabled = localStorage.getItem("rms:queue:sound") === "1";
    let queueFirstAlertScan = true;
    let queueKnownOrders = {};
    const queueDisplayMode = new URLSearchParams(window.location.search).get("display") === "1";

    $(document).ready(() => {
        setupQueueDisplayMode();
        updateQueueSoundButton();
        loadQueueOrders();
        queueTimer = setInterval(loadQueueOrders, 10000);
        $(document).on("click", "#queue_refresh_btn", loadQueueOrders);
        $(document).on("click", "#queue_sound_toggle", toggleQueueSound);
        $(document).on("input", "#queue_search", function () {
            queueSearch = normalizeQueueText($(this).val());
            renderQueueOrders();
        });
        $(document).on("keydown", "#queue_search", function (e) {
            if (e.key === "Escape") {
                $(this).val("");
                queueSearch = "";
                renderQueueOrders();
            }
        });
        $(document).on("change", "#queue_mode_filter", function () {
            queueModeFilter = ($(this).val() || "ALL").toString().toUpperCase();
            renderQueueOrders();
        });
        $(document).on("change", "#queue_date_filter", function () {
            queueDateFilter = ($(this).val() || "TODAY").toString().toUpperCase();
            loadQueueOrders();
        });
        $(document).on("change", "#queue_public_mode", function () {
            $(".queue-wrapper").toggleClass("queue-public-mode", $(this).is(":checked"));
            renderQueueOrders();
        });
        $(document).on("click", "#queue_fullscreen_btn", () => {
            if (document.fullscreenElement) {
                document.exitFullscreen();
                return;
            }
            document.documentElement.requestFullscreen();
        });
    });

    const setupQueueDisplayMode = () => {
        if (!queueDisplayMode) {
            return;
        }
        $(".queue-wrapper").addClass("queue-public-mode queue-display-mode");
        $("#queue_public_mode").prop("checked", true);
        $("#queue_screen_title").text("Order Token Status");
        $("#queue_screen_subtitle").html('Takeaway and delivery orders <span id="queue_last_updated"></span>');
        queueSearch = "";
        queueModeFilter = "ALL";
        queueDateFilter = "TODAY";
    };

    const queueHeaders = () => ({
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        });

    const parseQueueResponse = (resp) => typeof resp === "string" ? JSON.parse(resp) : resp;

    const escapeHtml = (value) => $("<div>").text(value || "").html();

    const escapeAttr = (value) => escapeHtml(value).replace(/'/g, "&#039;");

    const normalizeQueueText = (value) => (value || "").toString().toLowerCase().replace(/\s+/g, " ").trim();

    const updateQueueSoundButton = () => {
        $("#queue_sound_toggle")
                .toggleClass("btn-warning", queueSoundEnabled)
                .toggleClass("btn-outline-warning", !queueSoundEnabled)
                .html(`<i class="ti ${queueSoundEnabled ? "ti-volume" : "ti-volume-off"} me-1"></i>${queueSoundEnabled ? "Sound On" : "Sound Off"}`);
    };

    const ensureQueueAudio = () => {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) {
            return null;
        }
        if (!queueAudioContext) {
            queueAudioContext = new AudioContextClass();
        }
        if (queueAudioContext.state === "suspended") {
            queueAudioContext.resume();
        }
        return queueAudioContext;
    };

    const playQueueTone = (frequency, startOffset, duration, volume = 0.08) => {
        const audio = ensureQueueAudio();
        if (!audio) {
            return;
        }
        const oscillator = audio.createOscillator();
        const gain = audio.createGain();
        oscillator.type = "sine";
        oscillator.frequency.value = frequency;
        oscillator.connect(gain);
        gain.connect(audio.destination);
        const start = audio.currentTime + startOffset;
        gain.gain.setValueAtTime(0.001, start);
        gain.gain.exponentialRampToValueAtTime(volume, start + 0.015);
        gain.gain.exponentialRampToValueAtTime(0.001, start + duration);
        oscillator.start(start);
        oscillator.stop(start + duration + 0.02);
    };

    const playQueueAlert = (type) => {
        if (!queueSoundEnabled) {
            return;
        }
        if (type === "ready") {
            playQueueTone(523, 0, 0.12);
            playQueueTone(784, 0.16, 0.18);
            return;
        }
        playQueueTone(740, 0, 0.12);
    };

    const toggleQueueSound = () => {
        queueSoundEnabled = !queueSoundEnabled;
        localStorage.setItem("rms:queue:sound", queueSoundEnabled ? "1" : "0");
        updateQueueSoundButton();
        if (queueSoundEnabled) {
            ensureQueueAudio();
            playQueueAlert("new");
            toastr.success("Queue sound alerts enabled.", "Live Queue", {closeButton: true, tapToDismiss: false});
        }
    };

    const queueOrderKey = (order) => (order.ID || order.UUID || order.VCH_NO || "").toString();

    const rememberQueueAlertState = (orders) => {
        const known = {};
        (orders || []).forEach(order => {
            const key = queueOrderKey(order);
            if (key !== "") {
                known[key] = laneForStatus(order.FULFILLMENT_STATUS);
            }
        });
        queueKnownOrders = known;
    };

    const handleQueueAlerts = (orders) => {
        if (queueFirstAlertScan) {
            queueFirstAlertScan = false;
            rememberQueueAlertState(orders);
            return;
        }

        let newCount = 0;
        let readyCount = 0;
        (orders || []).forEach(order => {
            const key = queueOrderKey(order);
            if (key === "") {
                return;
            }
            const lane = laneForStatus(order.FULFILLMENT_STATUS);
            const previousLane = queueKnownOrders[key];
            if (!previousLane && lane !== "DELIVERED") {
                newCount++;
            }
            if (previousLane && previousLane !== "READY" && lane === "READY") {
                readyCount++;
            }
        });
        rememberQueueAlertState(orders);

        if (readyCount > 0) {
            playQueueAlert("ready");
            toastr.info(readyCount + " token ready.", "Queue Alert", {closeButton: true, tapToDismiss: false});
        } else if (newCount > 0) {
            playQueueAlert("new");
            toastr.info(newCount + " new token received.", "Queue Alert", {closeButton: true, tapToDismiss: false});
        }
    };

    const queueDateValue = () => {
        const date = new Date();
        if (queueDateFilter === "YESTERDAY") {
            date.setDate(date.getDate() - 1);
        }
        date.setMinutes(date.getMinutes() - date.getTimezoneOffset());
        return date.toISOString().slice(0, 10);
    };

    const normalizeMode = (mode) => {
        const value = (mode || "").toString().toUpperCase().replace("_", "");
        if (value === "TAKEAWAY") {
            return "TAKEAWAY";
        }
        return value === "DELIVERY" ? "DELIVERY" : "";
    };

    const modeLabel = (mode) => normalizeMode(mode) === "TAKEAWAY" ? "Takeaway" : "Delivery";

    const normalizeStatus = (status) => {
        const value = (status || "ACCEPTED").toString().toUpperCase();
        return ["ACCEPTED", "PREPARING", "READY", "DISPATCHED", "DELIVERED"].indexOf(value) >= 0 ? value : "ACCEPTED";
    };

    const laneForStatus = (status) => {
        const normalized = normalizeStatus(status);
        if (normalized === "READY" || normalized === "DISPATCHED") {
            return "READY";
        }
        if (normalized === "DELIVERED") {
            return "DELIVERED";
        }
        return "PREPARING";
    };

    const statusLabel = (status) => {
        const labels = {
            ACCEPTED: "Accepted",
            PREPARING: "Preparing",
            READY: "Ready",
            DISPATCHED: "Dispatched",
            DELIVERED: "Delivered"
        };
        return labels[normalizeStatus(status)] || "Accepted";
    };

    const nextStatus = (order) => {
        const status = normalizeStatus(order.FULFILLMENT_STATUS);
        if (status === "ACCEPTED") {
            return "PREPARING";
        }
        if (status === "PREPARING") {
            return "READY";
        }
        if (status === "READY" || status === "DISPATCHED") {
            return "DELIVERED";
        }
        return "";
    };

    const nextStatusLabel = (order) => {
        const next = nextStatus(order);
        return next ? statusLabel(next) : "Done";
    };

    const tokenPrintUrl = (order) => {
        return "/print_action/order_token/<?= Session::getCompanyUUID() ?>/" + encodeURIComponent(order.UUID || "");
    };

    const printOrderToken = (uuid) => {
        const order = queueOrders.find(row => row.UUID === uuid);
        if (!order) {
            return;
        }
        const openFallback = () => {
            window.open(tokenPrintUrl(order), "tokenWindow" + order.ID, "width=420,height=620,scrollbars=yes");
        };
        if (window.NativePrinter && NativePrinter.isConfiguredForHardware()) {
            NativePrinter.fetchAndPrintRms('TOKEN', uuid, {}).then(res => {
                if (res && res.success) {
                    toastr.success("Token printed successfully via " + (res.method || "Thermal Printer") + "!", "Printer");
                } else if (res && res.fallback) {
                    openFallback();
                }
            }).catch((err) => {
                NativePrinter.showPrinterNotConnectedAlert(err);
                openFallback();
            });
        } else {
            openFallback();
        }
    };

    const formatTime = (timestamp) => {
        timestamp = parseInt(timestamp || 0);
        if (timestamp <= 0) {
            return "-";
        }
        return new Date(timestamp * 1000).toLocaleTimeString([], {hour: "2-digit", minute: "2-digit"});
    };

    const orderToken = (order) => {
        const token = (order.TOKEN_NO || "").toString().trim();
        if (token !== "") {
            return token;
        }
        const ref = (order.ORDER_REFF || "").toString().trim();
        if (ref !== "") {
            return ref.slice(-8).toUpperCase();
        }
        return (order.VCH_NO || order.ID || "----").toString().slice(-6).toUpperCase();
    };

    const queueOrderHaystack = (order) => {
        const items = (order.ITEMS || []).map(item => item.ITEM_NAME || "").join(" ");
        return normalizeQueueText([
            orderToken(order),
            order.VCH_NO || "",
            order.ORDER_REFF || "",
            order.ORDER_SOURCE || "",
            order.BUYER_NAME || "",
            order.BUYER_PHONE_NO || "",
            order.DELIVERY_ADDRESS || "",
            statusLabel(order.FULFILLMENT_STATUS),
            items
        ].join(" "));
    };

    const queueOrderMatches = (order) => {
        const mode = normalizeMode(order.DELIVERY_MODE);
        if (queueModeFilter !== "ALL" && mode !== queueModeFilter) {
            return false;
        }
        if (queueSearch !== "") {
            const terms = queueSearch.split(" ");
            return terms.every(term => queueOrderHaystack(order).indexOf(term) >= 0);
        }
        return true;
    };

    const loadQueueOrders = () => {
        if (queueBusy) {
            return;
        }
        queueBusy = true;
        $("#queue_refresh_btn").addClass("disabled").attr("aria-disabled", "true");
        $.ajax({
            url: "/api/rms_order/online_orders",
            type: "GET",
            data: {from: queueDateValue(), to: queueDateValue()},
            headers: queueHeaders(),
            success: (resp) => {
                const json = parseQueueResponse(resp);
                const nextOrders = parseInt(json.SUCCESS) > 0 ? (json.RS || []) : [];
                handleQueueAlerts(nextOrders);
                queueOrders = nextOrders;
                renderQueueOrders();
            },
            error: () => {
                toastr.error("Unable to load live queue.", "Live Queue", {closeButton: true, tapToDismiss: false});
            },
            complete: () => {
                queueBusy = false;
                $("#queue_refresh_btn").removeClass("disabled").attr("aria-disabled", "false");
                $("#queue_last_updated").text("Updated " + new Date().toLocaleTimeString([], {hour: "2-digit", minute: "2-digit"}));
            }
        });
    };

    const filteredQueueOrders = () => {
        return queueOrders
                .filter(queueOrderMatches)
                .sort((a, b) => {
                    const laneA = laneForStatus(a.FULFILLMENT_STATUS);
                    const laneB = laneForStatus(b.FULFILLMENT_STATUS);
                    if (laneA !== laneB) {
                        return laneA.localeCompare(laneB);
                    }
                    return parseInt(a.LONGDATE || a.CREATE_ON || 0) - parseInt(b.LONGDATE || b.CREATE_ON || 0);
                });
    };

    const renderQueueOrders = () => {
        const rows = filteredQueueOrders();
        const lanes = {PREPARING: [], READY: [], DELIVERED: []};
        rows.forEach(order => lanes[laneForStatus(order.FULFILLMENT_STATUS)].push(order));
        $("#queue_total_orders").text(rows.length);
        $("#queue_preparing_orders").text(lanes.PREPARING.length);
        $("#queue_ready_orders").text(lanes.READY.length);
        $("#queue_delivered_orders").text(lanes.DELIVERED.length);

        ["PREPARING", "READY", "DELIVERED"].forEach(lane => {
            $(`[data-queue-count="${lane}"]`).text(lanes[lane].length);
            const target = $(`[data-queue-lane="${lane}"]`);
            target.empty();
            if (lanes[lane].length === 0) {
                target.html(`<div class="queue-empty">No ${lane.toLowerCase()} tokens</div>`);
                return;
            }
            lanes[lane].forEach(order => target.append(queueCard(order)));
        });
    };

    const queueCard = (order) => {
        const status = normalizeStatus(order.FULFILLMENT_STATUS);
        const lane = laneForStatus(status);
        const token = escapeHtml(orderToken(order));
        const mode = modeLabel(order.DELIVERY_MODE);
        const customer = order.BUYER_NAME || "Walk-in";
        const phone = order.BUYER_PHONE_NO || "";
        const source = order.ORDER_SOURCE || "";
        const ref = order.ORDER_REFF || "";
        const items = (order.ITEMS || []).slice(0, 4).map(item => `<div class="d-flex justify-content-between small"><span>${escapeHtml(item.ITEM_NAME)}</span><span>x${parseFloat(item.QNTY_BILLED || item.QNTY || 0)}</span></div>`).join("");
        const extraItems = (order.ITEMS || []).length > 4 ? `<div class="small text-muted">+${(order.ITEMS || []).length - 4} more</div>` : "";
        const action = nextStatus(order);
        const actionButton = action ? `<button type="button" class="btn btn-sm btn-primary queue-staff-only" onclick="moveQueueOrder('${escapeAttr(order.UUID)}', '${action}', this)">${nextStatusLabel(order)}</button>` : `<span class="badge bg-success queue-staff-only">Completed</span>`;
        const cardClass = lane === "READY" ? "is-ready" : "";
        return `
            <div class="queue-card ${cardClass}">
                <div class="p-3">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div>
                            <div class="small text-muted">Token</div>
                            <div class="queue-token">${token}</div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-light text-dark">${mode}</span>
                            <div class="small text-muted mt-1">${formatTime(order.LONGDATE || order.CREATE_ON)}</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between mt-2">
                        <span class="badge ${lane === "PREPARING" ? "bg-warning text-dark" : lane === "READY" ? "bg-info text-dark" : "bg-success"}">${statusLabel(status)}</span>
                        <span class="small text-muted queue-display-hidden">${escapeHtml(order.VCH_NO || "")}</span>
                    </div>
                    <div class="queue-staff-only mt-2">
                        <div class="fw-semibold">${escapeHtml(customer)}</div>
                        ${phone ? `<div class="small text-muted">${escapeHtml(phone)}</div>` : ``}
                        ${source || ref ? `<div class="small text-muted">${escapeHtml(source)}${ref ? " / " + escapeHtml(ref) : ""}</div>` : ``}
                    </div>
                    <div class="queue-card-items mt-2">
                        ${items || `<div class="small text-muted">No items</div>`}
                        ${extraItems}
                    </div>
                    <div class="d-flex align-items-center justify-content-between mt-3 queue-staff-only">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="showQueueOrderDetails('${escapeAttr(order.UUID)}')">Details</button>
                        <button type="button" class="btn btn-sm btn-outline-dark" onclick="printOrderToken('${escapeAttr(order.UUID)}')"><i class="ti ti-printer me-1"></i>Token</button>
                        ${actionButton}
                    </div>
                </div>
            </div>
        `;
    };

    const showQueueOrderDetails = (uuid) => {
        const order = queueOrders.find(row => row.UUID === uuid);
        if (!order) {
            return;
        }
        const items = (order.ITEMS || []).map(item => `<div class="d-flex justify-content-between border-bottom py-1"><span>${escapeHtml(item.ITEM_NAME)}</span><strong>x${parseFloat(item.QNTY_BILLED || item.QNTY || 0)}</strong></div>`).join("");
        Swal.fire({
            title: "Token " + orderToken(order),
            html: `
                <div class="text-start">
                    <div class="mb-2"><strong>Status:</strong> ${statusLabel(order.FULFILLMENT_STATUS)}</div>
                    <div class="mb-2"><strong>Mode:</strong> ${modeLabel(order.DELIVERY_MODE)}</div>
                    <div class="mb-2"><strong>Customer:</strong> ${escapeHtml(order.BUYER_NAME || "Walk-in")} ${order.BUYER_PHONE_NO ? " / " + escapeHtml(order.BUYER_PHONE_NO) : ""}</div>
                    ${order.DELIVERY_ADDRESS ? `<div class="mb-2"><strong>Address:</strong> ${escapeHtml(order.DELIVERY_ADDRESS)}</div>` : ``}
                    <div class="border rounded p-2">${items || "No items"}</div>
                </div>
            `,
            confirmButtonText: "Close"
        });
    };

    const moveQueueOrder = (uuid, status, button) => {
        const order = queueOrders.find(row => row.UUID === uuid) || {};
        const payload = {UUID: uuid, FULFILLMENT_STATUS: status};
        if (status === "PREPARING" && !order.EXPECTED_READY_ON) {
            payload.EXPECTED_READY_ON = "";
        }
        $(button).prop("disabled", true).html('<span class="spinner-border spinner-border-sm me-1"></span>Updating');
        $.ajax({
            url: "/api/rms_order/online_order_status_update",
            type: "POST",
            data: payload,
            headers: queueHeaders(),
            success: (resp) => {
                const json = parseQueueResponse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const updated = json.RS || {};
                    const index = queueOrders.findIndex(row => row.UUID === uuid);
                    if (index >= 0) {
                        const items = queueOrders[index].ITEMS || [];
                        queueOrders[index] = Object.assign({}, queueOrders[index], updated);
                        queueOrders[index].ITEMS = items;
                    }
                    renderQueueOrders();
                    rememberQueueAlertState(queueOrders);
                    toastr.success("Token moved to " + statusLabel(status) + ".", "Live Queue", {closeButton: true, tapToDismiss: false});
                } else {
                    toastr.error(json.MESSAGE || json.MASSAGE || "Queue update failed.", "Live Queue", {closeButton: true, tapToDismiss: false});
                    renderQueueOrders();
                }
            },
            error: () => {
                toastr.error("Queue update failed.", "Live Queue", {closeButton: true, tapToDismiss: false});
                renderQueueOrders();
            }
        });
    };
</script>
</body>
</html>
