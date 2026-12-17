(function ($, bootstrap, toastr) {
    "use strict";

    const rmsSettingsSchema = [
        {section: "Menu", fields: [
                {key: "ENABLE_MULTIPLE_MENU_MANAGEMENT", label: "Enable multiple menus", type: "switch", default: 0,
                    description: "When disabled, new POS orders use the default menu."},
                {key: "MENU_ITEM_IMAGE", label: "Show menu item images", type: "switch", default: 1}
            ]},
        {section: "KOT Controls", fields: [
                {key: "DEFAULT_ORDER_MODE", label: "Default order mode", type: "select", default: "DINE_IN", options: {DINE_IN: "Dine-in", TAKEAWAY: "Takeaway", DELIVERY: "Delivery"}},
                {key: "REQUIRE_WAITER", label: "Require waiter before saving KOT", type: "switch", default: 1},
                {key: "REQUIRE_TABLE_FOR_DINE_IN", label: "Require table for dine-in KOT", type: "switch", default: 1},
                {key: "REQUIRE_DINE_IN_GUEST_COUNT", label: "Require covers for dine-in KOT", type: "switch", default: 1},
                {key: "REQUIRE_CUSTOMER_FOR_TAKEAWAY_DELIVERY", label: "Require customer for takeaway/delivery", type: "switch", default: 0},
                {key: "AUTO_SEND_KOT_TO_KITCHEN", label: "Auto send KOT to kitchen", type: "switch", default: 1},
                {key: "ALLOW_EDIT_AFTER_KOT_SENT", label: "Allow edit after KOT sent", type: "switch", default: 1},
                {key: "ALLOW_ITEM_DELETE_AFTER_KOT_SENT", label: "Allow item delete after KOT sent", type: "switch", default: 1},
                {key: "KOT_LATE_MINUTES", label: "KOT late after minutes", type: "number", default: 20, min: 1, max: 180, step: 1}
            ]},
        {section: "Approval / Audit", fields: [
                {key: "REQUIRE_REASON_FOR_VOID_CANCEL_DISCOUNT_PRICE_OVERRIDE", label: "Require reason for void/cancel/discount/price override", type: "switch", default: 1},
                {key: "MANAGER_PIN_ENABLED", label: "Enable manager PIN for sensitive actions", type: "switch", default: 0},
                {key: "MANAGER_PIN", label: "Manager PIN", type: "text", default: "", maxLength: 12},
                {key: "MAX_DISCOUNT_WITHOUT_MANAGER", label: "Max discount without manager approval (%)", type: "number", default: 0, min: 0, max: 100, step: 0.01},
                {key: "ALLOW_ITEM_PRICE_OVERRIDE", label: "Allow item price override", type: "switch", default: 1},
                {key: "PRICE_OVERRIDE_REASON_REQUIRED", label: "Price override reason required", type: "switch", default: 1}
            ]},
        {section: "Printing", fields: [
                {key: "DEFAULT_KOT_PRINT_MODE", label: "Default KOT print mode", type: "select", default: "NONE", options: {NONE: "No print", FULL: "Full KOT", STATION: "Station-wise", BOTH: "Full + station-wise"}},
                {key: "AUTO_PRINT_BY_STATION", label: "Auto print separate station copies", type: "switch", default: 0},
                {key: "TRACK_KOT_PRINT_AUDIT", label: "Track KOT print audit", type: "switch", default: 1}
            ]},
        {section: "Kitchen / KDS", fields: [
                {key: "KDS_AUTO_REFRESH_SECONDS", label: "KDS auto refresh seconds", type: "number", default: 20, min: 5, max: 300, step: 1},
                {key: "KDS_SOUND_ALERTS", label: "KDS sound alerts", type: "switch", default: 1},
                {key: "KDS_YELLOW_AFTER_MINUTES", label: "Yellow warning after minutes", type: "number", default: 10, min: 1, max: 240, step: 1},
                {key: "KDS_RED_AFTER_MINUTES", label: "Red warning after minutes", type: "number", default: 20, min: 1, max: 240, step: 1},
                {key: "KITCHEN_STATUS_FLOW", label: "Kitchen status flow", type: "select", default: "FULL", options: {FULL: "New -> Preparing -> Ready -> Served", SIMPLE: "New -> Ready -> Served"}},
                {key: "COURSE_FIRE_MODE", label: "Course fire mode", type: "select", default: "ALL", options: {ALL: "Send all courses", COURSE: "Fire course-wise"}},
                {key: "DEFAULT_KITCHEN_STATION_MODE", label: "Station mapping mode", type: "select", default: "PRODUCT", options: {PRODUCT: "Product mapping", KEYWORD: "Keyword detect", MANUAL: "Manual only"}},
                {key: "TRACK_KITCHEN_DELAY_BY_STATION", label: "Track kitchen delay by station", type: "switch", default: 1}
            ]},
        {section: "Table Flow", fields: [
                {key: "MARK_TABLE_CLEANING_AFTER_PAYMENT", label: "Mark table cleaning after payment", type: "switch", default: 1},
                {key: "TABLE_STATUS_AFTER_PAYMENT", label: "Table status after payment", type: "select", default: "CLEANING", options: {AVAILABLE: "Available", CLEANING: "Cleaning", OCCUPIED: "Keep occupied"}},
                {key: "CLEANING_TIMEOUT_MINUTES", label: "Cleaning timeout minutes", type: "number", default: 5, min: 0, max: 240, step: 1},
                {key: "ALLOW_DINE_IN_WITHOUT_TABLE", label: "Allow dine-in KOT without table", type: "switch", default: 0},
                {key: "MANAGER_ONLY_TABLE_MERGE_SPLIT", label: "Manager only table merge/split", type: "switch", default: 0},
                {key: "ALLOW_MULTIPLE_ACTIVE_KOT_SAME_TABLE", label: "Allow multiple active KOT on same table", type: "switch", default: 1},
                {key: "TABLE_AGEING_ALERT_MINUTES", label: "Table ageing alert minutes", type: "number", default: 90, min: 0, max: 720, step: 1}
            ]},
        {section: "QR / Public Ordering", fields: [
                {key: "ENABLE_QR_ORDERING", label: "Enable QR ordering", type: "switch", default: 1},
                {key: "QR_ORDER_APPROVAL_REQUIRED", label: "QR order approval required", type: "switch", default: 1},
                {key: "QR_SERVICE_APPROVAL_REQUIRED", label: "QR service request approval required", type: "switch", default: 1},
                {key: "QR_SESSION_EXPIRY_MINUTES", label: "QR session expiry minutes", type: "number", default: 240, min: 5, max: 1440, step: 1},
                {key: "QR_CUSTOMER_MOBILE_REQUIRED", label: "QR customer mobile required", type: "switch", default: 1},
                {key: "QR_MIN_ORDER_AMOUNT", label: "QR minimum order amount", type: "number", default: 0, min: 0, max: 999999, step: 0.01},
                {key: "QR_HIDE_UNAVAILABLE_ITEMS", label: "Hide unavailable items from QR menu", type: "switch", default: 1}
            ]},
        {section: "Billing / Payment", fields: [
                {key: "TAX_CALCULATION_MODE", label: "Tax calculation mode", type: "select", default: "INCLUSIVE", options: {INCLUSIVE: "Inclusive (Tax included in item price)", EXCLUSIVE: "Exclusive (Tax added on top of item price)", PRODUCT: "Product default (As configured in item master)"}},
                {key: "CASH_DISCOUNT_CALCULATION_MODE", label: "Cash discount calculation mode", type: "select", default: "AFTER_TAX", options: {BEFORE_TAX: "Before Tax", AFTER_TAX: "After Tax"}},
                {key: "ALLOW_BILL_WITHOUT_KOT_READY", label: "Allow bill without KOT ready", type: "switch", default: 1},
                {key: "REQUIRE_PAYMENT_BEFORE_DELIVERY_COMPLETE", label: "Require payment before delivery complete", type: "switch", default: 0},
                {key: "DEFAULT_PAYMENT_MODE", label: "Default payment mode", type: "select", default: "CASH", options: {CASH: "Cash", UPI: "UPI", CARD: "Card", BANK: "Bank", OTHER: "Other"}},
                {key: "ALLOW_PARTIAL_PAYMENT", label: "Allow partial payment", type: "switch", default: 1},
                {key: "SERVICE_CHARGE_PERCENT", label: "Service charge default (%)", type: "number", default: 0, min: 0, max: 100, step: 0.01},
                {key: "PACKING_CHARGE", label: "Packing charge default", type: "number", default: 0, min: 0, max: 999999, step: 0.01},
                {key: "DELIVERY_CHARGE", label: "Delivery charge default", type: "number", default: 0, min: 0, max: 999999, step: 0.01},
                {key: "ROUND_OFF_RULE", label: "Round-off rule", type: "select", default: "NONE", options: {NONE: "None", NEAREST: "Nearest", UP: "Up", DOWN: "Down"}}
            ]},
        {section: "Reports / Tracking", fields: [
                {key: "TRACK_WAITER_PERFORMANCE", label: "Track waiter performance", type: "switch", default: 1},
                {key: "TRACK_VOID_CANCEL_REASON", label: "Track void/cancel reasons", type: "switch", default: 1},
                {key: "HAPPY_HOUR_AUTO_APPLY", label: "Happy hour / price rule auto apply", type: "switch", default: 1}
            ]}
    ];

    const fields = rmsSettingsSchema.flatMap(section => section.fields);
    const defaults = Object.fromEntries(fields.map(field => [field.key, field.default]));
    const inputId = key => "RS_" + key;

    function renderField(field) {
        const id = inputId(field.key);
        if (field.type === "switch") {
            return `
                <div class="col-12">
                    <label class="form-check form-switch rms-settings-switch" for="${id}">
                        <span>
                            <span id="${id}_label">${field.label}</span>
                            ${field.description ? `<small class="d-block" id="${id}_description">${field.description}</small>` : ""}
                        </span>
                        <input class="form-check-input" type="checkbox" id="${id}" role="switch" aria-labelledby="${id}_label"${field.description ? ` aria-describedby="${id}_description"` : ""}>
                    </label>
                </div>
            `;
        }

        let control;
        if (field.type === "select") {
            const options = Object.entries(field.options).map(([value, label]) =>
                `<option value="${value}">${label}</option>`).join("");
            control = `<select class="form-select" id="${id}">${options}</select>`;
        } else if (field.type === "number") {
            control = `<input class="form-control" type="number" id="${id}" min="${field.min}" max="${field.max}" step="${field.step}">`;
        } else {
            control = `<input class="form-control" type="password" id="${id}" inputmode="numeric" autocomplete="new-password" maxlength="${field.maxLength}" placeholder="New PIN" aria-describedby="manager_pin_status_hint">
                <small class="d-block mt-1 rms-settings-hint" id="manager_pin_status_hint"></small>`;
        }

        return `
            <div class="${field.type === "select" ? "col-12" : "col-12 col-sm-6"}">
                <label class="form-label" for="${id}">${field.label}</label>
                ${control}
            </div>
        `;
    }

    function init({headers, onChange, onSave}) {
        const sidebar = document.getElementById("rms_settings_sidebar");
        const fieldset = $("#rms_settings_fields");
        const status = $("#rms_settings_status");
        const retryButton = $("#retry_rms_settings_btn");
        const saveButton = $("#submit_rms_settings_btn");
        const sectionNav = document.getElementById("rms_settings_sections");
        const sectionPicker = document.getElementById("rms_settings_section");
        const sectionPanels = document.getElementById("rms_settings_panels");
        const scrollBody = sidebar.querySelector(".offcanvas-body");
        const notifications = {closeButton: true, tapToDismiss: false};
        const pinRequiredMessage = "Enter a manager PIN before enabling manager approval.";
        let settings = {...defaults};
        let loaded = false;
        let loading = false;
        let saving = false;
        let openingControl;

        sectionNav.innerHTML = rmsSettingsSchema.map((section, index) => `
            <button type="button" data-rms-settings-section="${index}" aria-controls="rms_settings_panel_${index}" aria-pressed="false">${section.section}</button>
        `).join("");
        sectionPicker.innerHTML = rmsSettingsSchema.map((section, index) => `<option value="${index}">${section.section}</option>`).join("");
        sectionPanels.innerHTML = rmsSettingsSchema.map((section, index) => `
            <section class="rms-settings-section" id="rms_settings_panel_${index}" data-rms-settings-panel="${index}" aria-labelledby="rms_settings_heading_${index}" hidden>
                <h3 id="rms_settings_heading_${index}">${section.section}</h3>
                <div class="row g-3">${section.fields.map(renderField).join("")}</div>
            </section>
        `).join("");

        function selectSection(index) {
            const section = Number(index);
            Array.from(sectionNav.children).forEach((button, position) => {
                button.setAttribute("aria-pressed", String(position === section));
            });
            Array.from(sectionPanels.children).forEach((panel, position) => {
                panel.hidden = position !== section;
            });
            sectionPicker.value = String(section);
            scrollBody.scrollTop = 0;
        }

        sectionNav.addEventListener("click", event => {
            const button = event.target.closest("[data-rms-settings-section]");
            if (button) {
                selectSection(button.dataset.rmsSettingsSection);
            }
        });
        sectionPicker.addEventListener("change", () => selectSection(sectionPicker.value));
        selectSection(0);

        const pinInput = $("#" + inputId("MANAGER_PIN"));
        const pinEnabled = $("#" + inputId("MANAGER_PIN_ENABLED"));
        const pinStatus = $("#manager_pin_status_hint");

        function focusManagerPin() {
            selectSection(pinInput[0].closest("[data-rms-settings-panel]").dataset.rmsSettingsPanel);
            pinInput.trigger("focus");
        }

        function updatePinStatus() {
            const configured = Number(settings.MANAGER_PIN_CONFIGURED) > 0;
            const entered = pinInput.val().trim() !== "";
            const missing = pinEnabled.prop("checked") && !configured && !entered;
            pinStatus.toggleClass("text-danger", missing);
            if (entered) {
                pinStatus.text("The new PIN takes effect when you save.");
            } else if (configured) {
                pinStatus.text("Leave blank to keep the current PIN.");
            } else {
                pinStatus.text(missing ? pinRequiredMessage : "Set a PIN to use manager approval.");
            }
        }

        function populate() {
            fields.forEach(field => {
                const input = document.getElementById(inputId(field.key));
                if (field.type === "switch") {
                    input.checked = Number(settings[field.key]) > 0;
                } else {
                    input.value = settings[field.key];
                }
            });
            updatePinStatus();
        }

        function applySettings(received) {
            settings = {...defaults, ...received, MANAGER_PIN: ""};
            populate();
            onChange(settings);
        }

        function load() {
            if (loading) {
                return;
            }
            loading = true;
            status.text("Loading settings…").prop("hidden", false);
            retryButton.prop("hidden", true);
            $.ajax({
                url: "/api/rms_order/get_rms_settings",
                type: "GET",
                dataType: "json",
                headers: headers()
            }).done(response => {
                if (Number(response?.SUCCESS) > 0 && response.RS) {
                    applySettings(response.RS);
                    loaded = true;
                    fieldset.prop({hidden: false, disabled: false});
                    saveButton.prop("disabled", false);
                    status.prop("hidden", true);
                }
            }).always(() => {
                loading = false;
                if (!loaded) {
                    status.text("Unable to load restaurant settings.");
                    retryButton.prop("hidden", false);
                }
            });
        }

        function save(event) {
            event.preventDefault();
            if (!loaded || saving) {
                return;
            }

            const data = {...settings};
            delete data.MANAGER_PIN_CONFIGURED;
            fields.forEach(field => {
                const input = document.getElementById(inputId(field.key));
                data[field.key] = field.type === "switch" ? Number(input.checked) : input.value || field.default;
            });
            data.MANAGER_PIN = data.MANAGER_PIN.trim();
            if (data.MANAGER_PIN !== "") {
                data.MANAGER_PIN_ENABLED = 1;
            } else if (data.MANAGER_PIN_ENABLED && !Number(settings.MANAGER_PIN_CONFIGURED)) {
                toastr.error(pinRequiredMessage, "Settings", notifications);
                focusManagerPin();
                return;
            }

            let pinRequired = false;
            saving = true;
            fieldset.prop("disabled", true);
            saveButton.prop("disabled", true).text("Saving...");
            $.ajax({
                url: "/api/rms_order/save_rms_settings",
                type: "POST",
                dataType: "json",
                data,
                headers: headers()
            }).done(response => {
                if (Number(response?.SUCCESS) > 0) {
                    applySettings(response.RS || data);
                    toastr.success("Restaurant settings saved successfully!", "Settings", notifications);
                    onSave?.();
                } else {
                    const code = response?.MESSAGE || response?.MASSAGE;
                    pinRequired = code === "MANAGER_PIN_REQUIRED";
                    const messages = {
                        MANAGER_PIN_REQUIRED: pinRequiredMessage,
                        PERMISSION_DENIED: "You do not have permission to save restaurant settings."
                    };
                    toastr.error(messages[code] || code || "Settings save failed!", "Settings", notifications);
                }
            }).fail(() => {
                toastr.error("Settings save failed!", "Settings", notifications);
            }).always(() => {
                saving = false;
                fieldset.prop("disabled", false);
                saveButton.prop("disabled", false).text("Save Settings");
                if (pinRequired) {
                    settings.MANAGER_PIN_CONFIGURED = 0;
                    updatePinStatus();
                    if (sidebar.classList.contains("show")) {
                        focusManagerPin();
                    }
                }
            });
        }

        $("#manage_rms_settings_btn").on("click", function () {
            openingControl = this.closest(".dropdown")?.querySelector('[data-bs-toggle="dropdown"]') || this;
            if (!loaded) {
                load();
            } else if (!saving) {
                populate();
            }
            bootstrap.Offcanvas.getOrCreateInstance(sidebar).show(this);
        });
        sidebar.addEventListener("hidden.bs.offcanvas", () => openingControl?.focus());
        retryButton.on("click", load);
        pinInput.on("input", () => {
            if (pinInput.val().trim() !== "") {
                pinEnabled.prop("checked", true);
            }
            updatePinStatus();
        });
        pinEnabled.on("change", updatePinStatus);
        $("#rms_settings_form").on("submit", save);

        onChange(settings);
        load();
    }

    window.RmsSettings = {init};
})(window.jQuery, window.bootstrap, window.toastr);
