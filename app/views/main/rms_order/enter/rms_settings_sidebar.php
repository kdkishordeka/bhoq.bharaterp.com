<style>
    .rms-settings-layout {
        display: grid;
        grid-template-columns: 162px minmax(0, 1fr);
        align-items: start;
        gap: 16px;
    }
    .rms-settings-sidebar fieldset { min-width: 0; }
    .rms-settings-navigation {
        position: sticky;
        top: 0;
        z-index: 1;
        background: var(--directory-canvas);
    }
    .rms-settings-section-list { display: grid; gap: 4px; }
    .rms-settings-section-list button {
        min-height: 44px;
        padding: 8px 12px;
        border: 1px solid transparent;
        border-radius: 8px;
        background: transparent;
        color: var(--directory-muted);
        font-weight: 600;
        text-align: start;
        transition: none;
    }
    .rms-settings-section-list button:hover,
    .rms-settings-section-list button[aria-pressed="true"] {
        background: var(--directory-accent-bg);
        color: var(--directory-accent);
    }
    .rms-settings-section-list button[aria-pressed="true"] { border-color: var(--directory-accent); }
    .rms-settings-section-picker { display: none; }
    .rms-settings-section {
        padding: clamp(14px, 2.5vw, 20px);
        border: 1px solid var(--directory-border);
        border-radius: 12px;
        background: var(--directory-surface);
    }
    .rms-settings-section h3 {
        margin: 0 0 16px;
        color: var(--directory-text);
        font-size: 18px;
        font-weight: 700;
    }
    .rms-settings-sidebar .form-label { color: var(--directory-text); font-weight: 600; }
    .rms-settings-sidebar :is(.form-control, .form-select, .btn) { min-height: 44px; }
    .rms-settings-sidebar :is(.form-control, .form-select) {
        border-color: var(--directory-border);
        border-radius: 8px;
        background-color: var(--directory-surface);
        color: var(--directory-text);
    }
    .rms-settings-sidebar :is(.form-control, .form-select, .form-check-input, button):focus-visible {
        outline: 2px solid var(--directory-accent);
        outline-offset: 2px;
    }
    .rms-settings-sidebar .rms-settings-switch {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        min-height: 48px;
        margin: 0;
        padding: 10px 12px;
        border: 1px solid var(--directory-border);
        border-radius: 8px;
        color: var(--directory-text);
        cursor: pointer;
    }
    .rms-settings-switch .form-check-input {
        float: none;
        flex: 0 0 auto;
        width: 34px;
        height: 18px;
        margin: 0;
        cursor: inherit;
    }
    .rms-settings-switch > span { min-width: 0; overflow-wrap: anywhere; }
    .rms-settings-switch span { color: inherit; }
    .rms-settings-switch small,
    .rms-settings-sidebar .rms-settings-hint,
    .rms-settings-load { color: var(--directory-muted); }
    .rms-settings-sidebar .rms-directory-footer { display: flex; justify-content: flex-end; }
    .rms-settings-sidebar .rms-directory-footer .btn { min-width: 145px; }
    @media (max-width: 767px) {
        .rms-settings-layout { grid-template-columns: minmax(0, 1fr); gap: 10px; }
        .rms-settings-section-list { display: none; }
        .rms-settings-section-picker { display: block; padding-bottom: 4px; }
        .rms-settings-section :is(input, select) { scroll-margin-top: 84px; }
        .rms-settings-sidebar .rms-directory-footer .btn { width: 100%; }
    }
</style>
<div class="offcanvas offcanvas-end rms-directory-sidebar rms-settings-sidebar" tabindex="-1" id="rms_settings_sidebar" aria-labelledby="rms_settings_title">
    <header class="offcanvas-header">
        <span class="rms-directory-panel-icon" aria-hidden="true"><i class="ti ti-settings"></i></span>
        <h2 class="offcanvas-title" id="rms_settings_title">Restaurant Settings</h2>
        <button type="button" class="btn rms-directory-close" data-bs-dismiss="offcanvas" aria-label="Close settings"><i class="ti ti-x" aria-hidden="true"></i></button>
    </header>
    <div class="offcanvas-body">
        <div class="rms-settings-load">
            <p class="mb-2" id="rms_settings_status" role="status">Loading settings…</p>
            <button type="button" class="btn btn-outline-primary" id="retry_rms_settings_btn" hidden>Retry</button>
        </div>
        <form id="rms_settings_form" novalidate>
            <fieldset id="rms_settings_fields" hidden disabled>
                <div class="rms-settings-layout">
                    <div class="rms-settings-navigation">
                        <nav class="rms-settings-section-list" id="rms_settings_sections" aria-label="Settings sections"></nav>
                        <div class="rms-settings-section-picker">
                            <label class="form-label" for="rms_settings_section">Section</label>
                            <select class="form-select" id="rms_settings_section"></select>
                        </div>
                    </div>
                    <div id="rms_settings_panels"></div>
                </div>
            </fieldset>
        </form>
    </div>
    <footer class="rms-directory-footer">
        <button type="submit" form="rms_settings_form" class="btn btn-primary" id="submit_rms_settings_btn" disabled>Save Settings</button>
    </footer>
</div>
