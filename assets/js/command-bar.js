(function () {
    "use strict";

    var $bar = $("#commandBar");
    if (!$bar.length) {
        return;
    }

    var $input = $("#commandBarInput");
    var $results = $("#commandBarResults");
    var requestTimer = null;
    var activeIndex = -1;
    var lastQuery = "";
    var recentLimit = 8;
    var currentRows = [];
    var currentFilter = "all";

    var quickActions = [
        { type: "action", title: "New Sale", subtitle: "Create a new sale invoice", url: "/sale", icon: "ti ti-shopping-cart", keywords: ["new sale", "sale", "invoice", "bill"] },
        { type: "action", title: "New POS Sale", subtitle: "Open POS billing screen", url: "/sale/pos", icon: "ti ti-device-laptop", keywords: ["pos", "counter sale", "billing"] },
        { type: "action", title: "New Purchase", subtitle: "Create a new purchase invoice", url: "/purchase", icon: "ti ti-shopping-bag", keywords: ["new purchase", "purchase", "vendor bill"] },
        { type: "action", title: "New Purchase Order", subtitle: "Create a purchase order", url: "/purchase_order", icon: "ti ti-file-plus", keywords: ["purchase order", "po", "new po"] },
        { type: "action", title: "New Quotation", subtitle: "Create a sales quotation", url: "/quotation", icon: "ti ti-file-description", keywords: ["new quotation", "quotation", "quote"] },
        { type: "action", title: "New Proforma", subtitle: "Create a proforma invoice", url: "/proforma", icon: "ti ti-file-invoice", keywords: ["new proforma", "proforma", "pi"] },
        { type: "action", title: "Add Item", subtitle: "Open product master", url: "/inventory/product_list", icon: "ti ti-package", keywords: ["add item", "new item", "add product", "new product", "product"] },
        { type: "action", title: "Add Ledger", subtitle: "Open ledger master", url: "/ledger", icon: "ti ti-user-plus", keywords: ["add ledger", "new ledger", "customer", "supplier", "party"] },
        { type: "action", title: "Current Stock", subtitle: "View current stock report", url: "/inventory/current_stock", icon: "ti ti-box", keywords: ["current stock", "stock", "inventory"] },
        { type: "action", title: "Low Stock", subtitle: "View minimum level stock report", url: "/inventory/min_level_stock", icon: "ti ti-alert-triangle", keywords: ["low stock", "min stock", "minimum stock", "reorder"] },
        { type: "action", title: "Today Sales", subtitle: "Open sale register", url: "/sale/datewise", icon: "ti ti-report-money", keywords: ["today sales", "sales report", "sale list"] },
        { type: "action", title: "GST Report", subtitle: "Open GST reports", url: "/gst_report/generate", icon: "ti ti-file-text", keywords: ["gst", "gst report", "gstr"] },
        { type: "action", title: "Profit & Loss", subtitle: "Open profit and loss report", url: "/financial/profit_loss", icon: "ti ti-chart-line", keywords: ["profit", "profit loss", "p&l", "pl"] },
        { type: "action", title: "Balance Sheet", subtitle: "Open balance sheet", url: "/financial/balance_sheet", icon: "ti ti-scale", keywords: ["balance sheet", "bs"] },
        { type: "action", title: "New Lead", subtitle: "Open leads module", url: "/leads", icon: "ti ti-target", keywords: ["new lead", "lead", "crm"] },
        { type: "action", title: "To Do", subtitle: "Open task list", url: "/todo", icon: "ti ti-check-square", keywords: ["todo", "task", "reminder"] }
    ];

    function headers() {
        return {
            "Authorization": "Bearer " + ($bar.data("auth-key") || ""),
            "mid": $bar.data("company-id") || "",
            "uid": $bar.data("user-id") || "",
            "channel": "WEB"
        };
    }

    function recentStorageKey() {
        return [
            "erp_command_recent",
            $bar.data("company-id") || "company",
            $bar.data("user-id") || "user"
        ].join("_");
    }

    function getRecentItems() {
        try {
            var rows = JSON.parse(localStorage.getItem(recentStorageKey()) || "[]");
            return Array.isArray(rows) ? rows : [];
        } catch (error) {
            return [];
        }
    }

    function setRecentItems(rows) {
        try {
            localStorage.setItem(recentStorageKey(), JSON.stringify(rows.slice(0, recentLimit)));
        } catch (error) {
            return false;
        }
        return true;
    }

    function saveRecentItem(row) {
        if (!row || !row.url) {
            return;
        }

        var recent = getRecentItems().filter(function (item) {
            return item.url !== row.url;
        });

        recent.unshift({
            type: row.type || "recent",
            title: row.title || row.url,
            subtitle: row.subtitle || row.url,
            url: row.url,
            icon: row.icon || "ti ti-clock"
        });

        setRecentItems(recent);
    }

    function openCommandBar() {
        $bar.removeClass("d-none");
        $("body").addClass("command-bar-open");
        activeIndex = -1;
        currentFilter = "all";
        renderRecent();
        setTimeout(function () {
            $input.trigger("focus").trigger("select");
        }, 10);
    }

    function closeCommandBar() {
        $bar.addClass("d-none");
        $("body").removeClass("command-bar-open");
        $input.val("");
        currentRows = [];
        currentFilter = "all";
        renderRecent();
    }

    function renderHint() {
        activeIndex = -1;
        $results.html('<div class="command-bar__hint">Type at least 2 characters to search across the ERP.</div>');
    }

    function renderRecent() {
        var recent = getRecentItems();
        if (!recent.length) {
            renderHint();
            return;
        }

        currentRows = recent;
        renderRows(recent, {
            singleGroupLabel: "Recent"
        });
    }

    function renderLoading() {
        $results.html('<div class="command-bar__loading">Searching...</div>');
    }

    function renderEmpty() {
        activeIndex = -1;
        $results.html('<div class="command-bar__empty">No results found</div>');
    }

    function escapeHtml(value) {
        return String(value || "").replace(/[&<>"']/g, function (match) {
            return {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            }[match];
        });
    }

    function groupLabel(type) {
        var labels = {
            "recent": "Recent",
            "action": "Quick Actions",
            "voucher": "Invoices & Vouchers",
            "item": "Items",
            "ledger": "Ledgers",
            "customer": "Customers",
            "booking": "Bookings",
            "employee": "Employees",
            "lead": "Leads",
            "page": "Reports & Pages"
        };

        return labels[type] || "Other Results";
    }

    function groupOrder(type) {
        var order = {
            "recent": 0,
            "action": 1,
            "voucher": 2,
            "item": 3,
            "ledger": 4,
            "customer": 5,
            "booking": 6,
            "employee": 7,
            "lead": 8,
            "page": 9
        };

        return order[type] || 99;
    }

    function filterLabel(filter) {
        var labels = {
            all: "All",
            voucher: "Invoices",
            item: "Items",
            people: "People",
            page: "Reports"
        };
        return labels[filter] || labels.all;
    }

    function matchesFilter(row, filter) {
        var type = row.type || "other";
        if (filter === "all") {
            return true;
        }
        if (filter === "people") {
            return ["ledger", "customer", "booking", "employee", "lead"].indexOf(type) !== -1;
        }
        if (filter === "page") {
            return type === "page" || type === "action";
        }
        return type === filter;
    }

    function filterRows(rows) {
        return rows.filter(function (row) {
            return matchesFilter(row, currentFilter);
        });
    }

    function buildFilterBar(rows) {
        var filters = ["all", "voucher", "item", "people", "page"];
        var html = filters.map(function (filter) {
            var count = rows.filter(function (row) {
                return matchesFilter(row, filter);
            }).length;
            var activeClass = currentFilter === filter ? " is-active" : "";
            return [
                '<button type="button" class="command-bar__filter', activeClass, '" data-command-filter="', filter, '">',
                '<span>', escapeHtml(filterLabel(filter)), '</span>',
                '<small>', count, '</small>',
                '</button>'
            ].join("");
        }).join("");

        return '<div class="command-bar__filters">' + html + '</div>';
    }

    function rowFromElement($item) {
        return {
            type: $item.data("command-type") || "result",
            title: $item.data("command-title") || $.trim($item.find(".command-bar__title").text()),
            subtitle: $item.data("command-subtitle") || $.trim($item.find(".command-bar__subtitle").text()),
            url: $item.attr("href"),
            icon: $item.data("command-icon") || "ti ti-search"
        };
    }

    function renderRows(rows, options) {
        options = options || {};
        currentRows = rows;
        var visibleRows = options.singleGroupLabel ? rows : filterRows(rows);
        if (!rows.length) {
            renderEmpty();
            return;
        }
        if (!visibleRows.length) {
            activeIndex = -1;
            $results.html(buildFilterBar(rows) + '<div class="command-bar__empty">No ' + escapeHtml(filterLabel(currentFilter).toLowerCase()) + ' found</div>');
            return;
        }

        var groups = {};
        visibleRows.forEach(function (row) {
            var type = options.singleGroupLabel ? "recent" : (row.type || "other");
            if (!groups[type]) {
                groups[type] = [];
            }
            groups[type].push(row);
        });

        var globalIndex = 0;
        var html = options.singleGroupLabel ? "" : buildFilterBar(rows);
        html += Object.keys(groups).sort(function (a, b) {
            return groupOrder(a) - groupOrder(b);
        }).map(function (type) {
            var sectionRows = groups[type];
            var label = options.singleGroupLabel || groupLabel(type);
            var sectionHtml = [
                '<div class="command-bar__section">',
                '<span>', escapeHtml(label), '</span>',
                '<small>', sectionRows.length, '</small>',
                '</div>'
            ].join("");

            sectionHtml += sectionRows.map(function (row) {
                var itemIndex = globalIndex++;
                return [
                    '<a class="command-bar__item" data-command-index="', itemIndex, '"',
                    ' data-command-type="', escapeHtml(row.type || "result"), '"',
                    ' data-command-title="', escapeHtml(row.title), '"',
                    ' data-command-subtitle="', escapeHtml(row.subtitle || row.url || ""), '"',
                    ' data-command-icon="', escapeHtml(row.icon || "ti ti-search"), '"',
                    ' href="', escapeHtml(row.url), '">',
                    '<span class="command-bar__icon"><i class="', escapeHtml(row.icon || "ti ti-search"), '"></i></span>',
                    '<span>',
                    '<span class="command-bar__title">', escapeHtml(row.title), '</span>',
                    '<span class="command-bar__subtitle">', escapeHtml(row.subtitle || row.url || ""), '</span>',
                    '</span>',
                    '<span class="command-bar__type">', escapeHtml(row.type || "result"), '</span>',
                    '</a>'
                ].join("");
            }).join("");

            return sectionHtml;
        }).join("");

        activeIndex = 0;
        $results.html(html);
        updateActiveItem();
    }

    function actionScore(query, action) {
        var needle = String(query || "").toLowerCase();
        var best = 0;
        [action.title].concat(action.keywords || []).forEach(function (word) {
            var text = String(word || "").toLowerCase();
            if (text === needle) {
                best = Math.max(best, 1000);
            } else if (text.indexOf(needle) === 0) {
                best = Math.max(best, 750);
            } else if (text.indexOf(needle) !== -1) {
                best = Math.max(best, 450);
            } else if (needle.indexOf(text) !== -1) {
                best = Math.max(best, 350);
            }
        });
        return best;
    }

    function getQuickActions(query) {
        return quickActions.map(function (action) {
            var score = actionScore(query, action);
            return $.extend({}, action, { _score: score });
        }).filter(function (action) {
            return action._score > 0;
        }).sort(function (a, b) {
            return b._score - a._score;
        }).slice(0, 5);
    }

    function updateActiveItem() {
        var $items = $results.find(".command-bar__item");
        $items.removeClass("is-active");
        if (activeIndex >= 0 && activeIndex < $items.length) {
            var item = $items.eq(activeIndex).addClass("is-active")[0];
            if (item && item.scrollIntoView) {
                item.scrollIntoView({ block: "nearest" });
            }
        }
    }

    function search(query) {
        if (query.length < 2) {
            lastQuery = "";
            renderRecent();
            return;
        }

        if (query === lastQuery) {
            return;
        }

        lastQuery = query;
        currentFilter = "all";
        renderLoading();

        $.ajax({
            url: "/?q=global_search/search",
            method: "POST",
            dataType: "json",
            headers: headers(),
            data: { q: query },
            success: function (json) {
                var actions = getQuickActions(query);
                var rows = actions.concat(json && json.RS ? json.RS : []);
                renderRows(rows);
            },
            error: function () {
                var actions = getQuickActions(query);
                if (actions.length) {
                    renderRows(actions);
                    return;
                }
                $results.html('<div class="command-bar__empty">Search is not available right now</div>');
            }
        });
    }

    $(document).on("keydown", function (event) {
        var key = event.key || "";
        var isShortcut = (event.ctrlKey || event.metaKey) && key.toLowerCase() === "k";

        if (isShortcut) {
            event.preventDefault();
            openCommandBar();
            return;
        }

        if ($bar.hasClass("d-none")) {
            return;
        }

        if (key === "Escape") {
            event.preventDefault();
            closeCommandBar();
            return;
        }

        var $items = $results.find(".command-bar__item");
        if (key === "ArrowDown" && $items.length) {
            event.preventDefault();
            activeIndex = activeIndex >= $items.length - 1 ? 0 : activeIndex + 1;
            updateActiveItem();
        }

        if (key === "ArrowUp" && $items.length) {
            event.preventDefault();
            activeIndex = activeIndex <= 0 ? $items.length - 1 : activeIndex - 1;
            updateActiveItem();
        }

        if (key === "Enter" && $items.length && activeIndex >= 0) {
            event.preventDefault();
            var $selected = $items.eq(activeIndex);
            saveRecentItem(rowFromElement($selected));
            window.location.href = $selected.attr("href");
        }
    });

    $input.on("input", function () {
        var query = $.trim($input.val());
        clearTimeout(requestTimer);
        requestTimer = setTimeout(function () {
            search(query);
        }, 250);
    });

    $results.on("mouseenter", ".command-bar__item", function () {
        activeIndex = Number($(this).data("command-index"));
        updateActiveItem();
    });

    $results.on("click", ".command-bar__item", function () {
        saveRecentItem(rowFromElement($(this)));
    });

    $results.on("click", ".command-bar__filter", function () {
        currentFilter = $(this).data("command-filter") || "all";
        renderRows(currentRows);
    });

    $bar.on("click", "[data-command-close]", closeCommandBar);

    $(".nav-searchinputs").html(
        '<button type="button" class="btn btn-light btn-sm command-bar-trigger">' +
        '<i class="ti ti-search me-1"></i><span>Search</span><kbd>Ctrl K</kbd>' +
        '</button>'
    );

    $(document).on("click", ".command-bar-trigger", function (event) {
        event.preventDefault();
        openCommandBar();
    });
})();
