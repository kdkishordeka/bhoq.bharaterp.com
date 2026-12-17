(function ($, bootstrap, toastr) {
    "use strict";

    let openTool;

    const init = ({headers, onTablesSaved}) => {
        const stationForm = document.getElementById("rms_edit_kitchen_stations");
        const productByPrice = new Map();
        const productByItem = new Map();
        Array.from(stationForm.elements.PRICING_ID.options).slice(1).forEach(option => {
            productByPrice.set(Number(option.value), option);
            if (!productByItem.has(Number(option.dataset.itemId))) {
                productByItem.set(Number(option.dataset.itemId), option);
            }
        });
        const stationNames = new Map(Array.from(stationForm.elements.STATION_CODE.options, option => [option.value, option.textContent]));
        const productForStation = row => productByPrice.get(Number(row.PRICING_ID)) || productByItem.get(Number(row.ITEM_ID));
        const request = (url, method, data) => $.ajax({url, method, data, headers: headers(), dataType: "json"});
        const renderText = $.fn.dataTable.render.text();
        const emptyState = (icon, title, message) => `<div class="rms-directory-empty">
            <span class="rms-directory-panel-icon" aria-hidden="true"><i class="ti ${icon}"></i></span>
            <h3>${title}</h3><p>${message}</p></div>`;
        const tools = {
            tables: {
                list: "/api/tables",
                save: "/api/tables/table_form_submit",
                empty: "No tables found",
                fields: row => [row.TABLE_NAME || "Table", row.SECTION || "Main", Number(row.SEATING_CAPACITY) || 0],
                filter: row => Number(row.ID) > 0 && !row.IS_COUNTER_ORDER,
                onSave: onTablesSaved
            },
            users: {
                list: "/api/rms_order/get_rms_users",
                save: "/api/rms_order/submit_rms_user_form",
                empty: emptyState("ti-users", "No waiters or cleaners yet", "Select Add user to create a staff account."),
                noMatches: emptyState("ti-user-search", "No matching staff", "Try another name, phone number, email, or role."),
                recordLabel: "staff",
                badgeLabel: "Role",
                addTitle: "Add user",
                editTitle: "Edit user",
                fields: row => [row.NAME, row.PHONE, row.EMAIL, row.ACCESS === "CLEANER" ? "Cleaner" : "Waiter"]
            },
            kitchen_stations: {
                list: "/api/rms_order/get_kitchen_stations",
                save: "/api/rms_order/save_kitchen_station",
                remove: "/api/rms_order/delete_kitchen_station",
                empty: emptyState("ti-chef-hat", "No kitchen station mappings yet", "Select Add mapping to assign a product to a station."),
                noMatches: emptyState("ti-search", "No matching mappings", "Try another product, station, or sort order."),
                recordLabel: "mappings",
                badgeLabel: "Station",
                addTitle: "Add mapping",
                editTitle: "Edit mapping",
                fields: row => [
                    productForStation(row)?.textContent || "Product #" + (Number(row.PRICING_ID) || row.ITEM_ID),
                    stationNames.get(row.STATION_CODE) || row.STATION_NAME || row.STATION_CODE,
                    Number(row.SORT_ORDER) || 0
                ]
            }
        };

        const panels = new Map(Object.entries(tools).map(([key, tool]) => {
            const panel = document.getElementById("rms_manage_" + key);
            const form = document.getElementById("rms_edit_" + key);
            const list = bootstrap.Offcanvas.getOrCreateInstance(panel);
            const directoryList = panel.querySelector("[data-rms-directory-list]");
            const editor = directoryList ? null : bootstrap.Offcanvas.getOrCreateInstance(form);
            const title = panel.querySelector(".offcanvas-title");
            const listTitle = title.textContent;
            const cancel = form.querySelector("[data-rms-cancel]");
            const status = $(panel).find("[data-rms-list-status]");
            const tableElement = $(panel).find("table");
            const search = panel.querySelector("[data-rms-directory-search]");
            const labels = tableElement.find("th").map((_, heading) => heading.textContent.trim()).get();
            const save = $(form).find("[type=submit]");
            const rowsById = new Map();
            let table;
            let pendingList;
            let returnToEdit = null;
            let openingControl;

            const directoryTableOptions = directoryList ? {
                dom: `t<'rms-directory-pagination'ip>`,
                pagingType: "simple_numbers",
                language: {
                    emptyTable: tool.empty,
                    zeroRecords: tool.noMatches,
                    info: `_START_–_END_ of _TOTAL_ ${tool.recordLabel}`,
                    infoFiltered: "",
                    infoEmpty: `No ${tool.recordLabel} to display`
                },
                drawCallback: function () {
                    const api = this.api();
                    const info = api.page.info();
                    tableElement.toggleClass("rms-directory-table-empty", info.recordsDisplay === 0);
                    const footer = api.table().container().querySelector(".rms-directory-pagination");
                    footer.hidden = info.recordsDisplay === 0;
                    footer.querySelector(".dataTables_paginate").hidden = info.pages <= 1;
                }
            } : {};

            const badgeIndex = labels.indexOf(tool.badgeLabel);
            const badgeColumn = badgeIndex >= 0 ? [{
                targets: badgeIndex,
                render: (value, type) => {
                    if (type !== "display") {
                        return value;
                    }
                    const role = key === "users" ? ` data-role="${value === "Cleaner" ? "cleaner" : "waiter"}"` : "";
                    return `<span class="rms-directory-badge"${role}>${renderText.display(String(value ?? ""))}</span>`;
                }
            }] : [];
            const textColumns = labels.slice(0, -1).map((_, index) => index).filter(index => index !== badgeIndex);

            const showDirectory = () => {
                form.hidden = true;
                directoryList.hidden = false;
                title.textContent = listTitle;
            };

            const focusListAction = () => {
                const editButton = panel.querySelector(`[data-rms-edit="${returnToEdit}"]`);
                (editButton || panel.querySelector('[data-rms-edit="0"]')).focus();
                returnToEdit = null;
            };

            const load = () => {
                if (pendingList) {
                    pendingList.abort();
                }
                status.text("Loading…");
                const listRequest = request(tool.list, "GET");
                pendingList = listRequest;
                listRequest.done(response => {
                    if (!response || Number(response.SUCCESS) < 0 || !Array.isArray(response.RS)) {
                        status.text("Could not load this list.");
                        return;
                    }
                    status.empty();
                    rowsById.clear();
                    if (!table) {
                        if (search) {
                            tableElement.closest(".table-responsive").prop("hidden", false);
                        }
                        table = tableElement.DataTable({
                            autoWidth: false,
                            lengthChange: false,
                            language: {emptyTable: tool.empty},
                            ...directoryTableOptions,
                            createdRow: (_, data, index, cells) => cells.forEach((cell, column) => { cell.dataset.label = labels[column]; }),
                            columnDefs: [
                                {targets: labels.length - 1, orderable: false, searchable: false},
                                {targets: textColumns, render: renderText, defaultContent: ""},
                                ...badgeColumn
                            ]
                        });
                    }
                    const records = tool.filter ? response.RS.filter(tool.filter) : response.RS;
                    const listRows = records.map(row => {
                        const id = Number(row.ID);
                        rowsById.set(id, row);
                        const removeButton = tool.remove ? `<button type="button" class="btn btn-sm btn-outline-danger" data-rms-remove="${id}" aria-label="Delete mapping">Delete</button>` : "";
                        return [...tool.fields(row), `<div class="d-flex flex-wrap gap-2"><button type="button" class="btn btn-sm btn-outline-primary" data-rms-edit="${id}">Edit</button>${removeButton}</div>`];
                    });
                    const page = table.clear().rows.add(listRows).draw(false).page.info();
                    if (directoryList && page.pages > 0 && page.page >= page.pages) {
                        table.page("last").draw("page");
                    }
                    if (search) {
                        search.disabled = listRows.length === 0;
                        if (search.disabled && search.value) {
                            search.value = "";
                            table.search("").draw();
                        }
                    }
                }).fail((_, reason) => {
                    if (reason !== "abort") {
                        status.text("Could not load this list.");
                    }
                }).always((_, reason) => {
                    if (pendingList === listRequest) {
                        pendingList = null;
                    }
                    if (reason !== "abort" && returnToEdit !== null && form.hidden && panel.classList.contains("show")) {
                        focusListAction();
                    }
                });
            };

            if (search) {
                search.addEventListener("input", () => table.search(search.value).draw());
                panel.addEventListener("show.bs.offcanvas", event => {
                    if (event.relatedTarget) {
                        openingControl = event.relatedTarget.closest(".dropdown")?.querySelector('[data-bs-toggle="dropdown"]') || event.relatedTarget;
                    }
                });
                panel.addEventListener("hidden.bs.offcanvas", () => {
                    showDirectory();
                    returnToEdit = null;
                    openingControl?.focus();
                    openingControl = null;
                });
                cancel.addEventListener("click", () => {
                    showDirectory();
                    focusListAction();
                });
            }
            panel.addEventListener("shown.bs.offcanvas", load);
            $(panel).on("click", "[data-rms-edit]", function () {
                const id = Number(this.dataset.rmsEdit);
                form.reset();
                const row = rowsById.get(id);
                if (row) {
                    for (const field of form.elements) {
                        if (field.name && row[field.name] != null) {
                            field.value = row[field.name];
                        }
                    }
                    if (key === "kitchen_stations") {
                        const product = productForStation(row);
                        form.elements.PRICING_ID.value = product ? product.value : "";
                    }
                }
                if (directoryList) {
                    form.elements.ID.value = row ? String(id) : "0";
                    returnToEdit = id;
                    title.textContent = row ? tool.editTitle : tool.addTitle;
                    directoryList.hidden = true;
                    form.hidden = false;
                    form.querySelector(".form-control, .form-select").focus();
                } else {
                    panel.addEventListener("hidden.bs.offcanvas", () => editor.show(), {once: true});
                    list.hide();
                }
            });

            (directoryList ? panel : form).addEventListener("hide.bs.offcanvas", event => {
                if (save.prop("disabled")) {
                    event.preventDefault();
                }
            });
            if (editor) {
                form.addEventListener("hidden.bs.offcanvas", () => list.show());
            }
            $(form).on("submit", event => {
                event.preventDefault();
                if (save.prop("disabled")) {
                    return;
                }
                if (key === "tables" && form.elements.SEATING_CAPACITY.value === "") {
                    form.elements.SEATING_CAPACITY.value = "0";
                }
                if (key === "kitchen_stations") {
                    form.elements.ITEM_ID.value = form.elements.PRICING_ID.selectedOptions[0].dataset.itemId || 0;
                }
                save.prop("disabled", true);
                if (cancel) {
                    cancel.disabled = true;
                }
                request(tool.save, "POST", $(form).serialize()).done(response => {
                    if (!(Number(response?.SUCCESS) > 0)) {
                        toastr.error(response?.MESSAGE || response?.MASSAGE || "Could not save changes.");
                        return;
                    }
                    toastr.success("Changes saved.");
                    save.prop("disabled", false);
                    if (directoryList) {
                        showDirectory();
                        load();
                    } else {
                        editor.hide();
                    }
                    if (tool.onSave) {
                        tool.onSave();
                    }
                }).fail(() => toastr.error("Could not save changes. Try again.")).always(() => {
                    save.prop("disabled", false);
                    if (cancel) {
                        cancel.disabled = false;
                    }
                });
            });

            if (tool.remove) {
                $(panel).on("click", "[data-rms-remove]", function () {
                    const button = $(this);
                    const id = Number(this.dataset.rmsRemove);
                    button.prop("disabled", true);
                    Swal.fire({title: "Delete station mapping?", icon: "warning", showCancelButton: true, confirmButtonText: "Delete"}).then(result => {
                        if (!result.isConfirmed) {
                            button.prop("disabled", false);
                            return;
                        }
                        request(tool.remove, "POST", {ID: id}).done(response => {
                            if (Number(response.SUCCESS) > 0) {
                                toastr.success("Station mapping deleted.");
                                load();
                            } else {
                                toastr.error(response.MESSAGE || response.MASSAGE || "Could not delete station mapping.");
                            }
                        }).fail(() => toastr.error("Could not delete station mapping.")).always(() => button.prop("disabled", false));
                    });
                });
            }

            return [key, trigger => list.show(trigger)];
        }));

        openTool = (key, trigger) => {
            const show = panels.get(key);
            if (!show) {
                return false;
            }
            show(trigger);
            return true;
        };
        $(document).on("click", "[data-rms-management]", function () {
            openTool(this.dataset.rmsManagement, this);
        });
    };

    window.RmsManagement = {init, open: key => openTool(key)};
})(window.jQuery, window.bootstrap, window.toastr);
