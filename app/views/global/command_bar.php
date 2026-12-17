<?php if (Session::is_login()) { ?>
    <div id="commandBar"
         class="command-bar d-none"
         data-auth-key="<?= htmlspecialchars(Session::getAppKey(), ENT_QUOTES) ?>"
         data-company-id="<?= htmlspecialchars(Session::getCompanyId(), ENT_QUOTES) ?>"
         data-user-id="<?= htmlspecialchars(Session::getAppUserId(), ENT_QUOTES) ?>">
        <div class="command-bar__backdrop" data-command-close></div>
        <div class="command-bar__panel" role="dialog" aria-modal="true" aria-label="Universal search">
            <div class="command-bar__search">
                <i class="ti ti-search"></i>
                <input type="text" id="commandBarInput" autocomplete="off" placeholder="Search invoice, customer, item, ledger, booking, employee, report...">
                <span class="command-bar__shortcut">Esc</span>
            </div>
            <div id="commandBarResults" class="command-bar__results">
                <div class="command-bar__hint">Type at least 2 characters to search across the ERP.</div>
            </div>
        </div>
    </div>
<?php } ?>
