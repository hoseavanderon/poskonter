<style>
    .kamus-page {
        --kamus-sans: var(--font-sf, ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif);
        --kamus-mono: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
        width: 100%;
        max-width: 1152px;
        margin: 0 auto;
        padding: 8px 4px 28px;
        color: var(--pos-text, var(--text-primary, #1d1d1f));
        font-family: var(--kamus-sans);
    }

    .kamus-page * {
        box-sizing: border-box;
    }

    .kamus-mono {
        font-family: var(--kamus-mono);
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum" 1;
    }

    .kamus-hero {
        padding: 18px 18px 16px;
        border: 1px solid var(--border-hairline, rgba(0, 0, 0, 0.06));
        border-radius: 22px;
        background: var(--surface, #fff);
        box-shadow: var(--shadow-card, 0 8px 30px rgba(0, 0, 0, 0.06));
    }

    .kamus-hero-top,
    .kamus-hero-bottom,
    .kamus-filter-row,
    .kamus-footer,
    .kamus-card-head,
    .kamus-lcd-strip,
    .kamus-list-top,
    .kamus-group-head,
    .kamus-group-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .kamus-hero-top {
        align-items: flex-start;
    }

    .kamus-brand-lockup {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        min-width: 0;
    }

    .kamus-phone-icon {
        width: 42px;
        height: 42px;
        display: grid;
        place-items: center;
        flex: 0 0 auto;
        border-radius: 14px;
        background: var(--accent-soft, rgba(0, 122, 255, 0.10));
        color: var(--accent, #007aff);
    }

    .kamus-title-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .kamus-title {
        margin: 0;
        font-size: 22px;
        font-weight: 750;
        letter-spacing: -0.03em;
    }

    .kamus-count-badge,
    .kamus-brand-pill,
    .kamus-lcd-badge {
        display: inline-flex;
        align-items: center;
        min-height: 22px;
        padding: 0 8px;
        border-radius: 999px;
        background: var(--accent-soft, rgba(0, 122, 255, 0.10));
        color: var(--accent, #007aff);
        font-size: 11px;
        font-weight: 700;
    }

    .kamus-hint {
        margin: 4px 0 0;
        font-size: 12px;
        line-height: 1.45;
        color: var(--text-muted, #86868b);
    }

    .kamus-hero-actions,
    .kamus-quick-actions,
    .kamus-switch,
    .kamus-chip-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .kamus-chip-row {
        position: relative;
        isolation: isolate;
    }

    .kamus-chip-pill {
        position: absolute;
        top: 0;
        left: 0;
        z-index: 0;
        width: 0;
        height: 0;
        border-radius: 999px;
        background: var(--accent, #007aff);
        pointer-events: none;
        transform: translate3d(0, 0, 0);
        will-change: transform, width, height;
        transition: none;
    }

    .kamus-chip-row.is-ready .kamus-chip-pill {
        transition:
            transform 300ms cubic-bezier(0.22, 1, 0.36, 1),
            width 300ms cubic-bezier(0.22, 1, 0.36, 1),
            height 300ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .kamus-chip-row.noanim .kamus-chip-pill {
        transition: none !important;
    }

    .kamus-chip-row:not(.is-ready) .kamus-chip-pill {
        visibility: hidden;
    }

    .kamus-btn,
    .kamus-btn-primary,
    .kamus-btn-ghost,
    .kamus-chip,
    .kamus-dash,
    .kamus-icon-btn {
        border: 0;
        cursor: pointer;
        font: inherit;
    }

    .kamus-btn,
    .kamus-btn-primary,
    .kamus-btn-ghost {
        height: 40px;
        padding: 0 14px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 700;
    }

    .kamus-btn {
        background: var(--surface-secondary, #f2f2f7);
        color: inherit;
    }

    .kamus-btn-primary {
        background: var(--accent, #007aff);
        color: #fff;
        box-shadow: 0 8px 18px rgba(0, 122, 255, 0.22);
    }

    .kamus-btn-ghost {
        background: transparent;
        color: var(--accent, #007aff);
    }

    .kamus-btn .kamus-mono,
    .kamus-btn-primary .kamus-mono {
        min-width: 18px;
        height: 18px;
        padding: 0 5px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.2);
        font-size: 11px;
        line-height: 18px;
        text-align: center;
    }

    .kamus-btn .kamus-mono {
        background: var(--accent-soft, rgba(0, 122, 255, 0.10));
        color: var(--accent, #007aff);
    }

    .kamus-hero-bottom {
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid var(--divider, #e5e5ea);
        align-items: stretch;
    }

    .kamus-search-wrap {
        position: relative;
        flex: 1;
        min-width: 0;
    }

    .kamus-page input.kamus-search[type="search"] {
        width: 100%;
        height: 46px;
        padding: 0 44px 0 42px !important;
        border: 1px solid var(--border-hairline, rgba(0, 0, 0, 0.08)) !important;
        border-radius: 14px !important;
        background: var(--surface-secondary, #f2f2f7) !important;
        color: inherit;
        outline: none;
    }

    .kamus-search::-webkit-search-decoration,
    .kamus-search::-webkit-search-cancel-button,
    .kamus-search::-webkit-search-results-button,
    .kamus-search::-webkit-search-results-decoration {
        display: none;
        -webkit-appearance: none;
    }

    .kamus-page input.kamus-search[type="search"]:focus {
        border-color: var(--accent, #007aff) !important;
        box-shadow: var(--shadow-focus, 0 0 0 3px rgba(0, 122, 255, 0.12)) !important;
        background: var(--surface, #fff) !important;
    }

    .kamus-search-icon,
    .kamus-search-clear,
    .kamus-search-slash {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
    }

    .kamus-search-icon {
        left: 14px;
        color: var(--text-muted, #86868b);
        pointer-events: none;
    }

    .kamus-search-clear {
        right: 12px;
        width: 22px;
        height: 22px;
        border: 0;
        border-radius: 999px;
        background: transparent;
        color: var(--text-muted, #86868b);
        cursor: pointer;
    }

    .kamus-search-slash {
        right: 12px;
        min-width: 20px;
        height: 20px;
        display: grid;
        place-items: center;
        border-radius: 6px;
        background: var(--surface, #fff);
        color: var(--text-muted, #86868b);
        font-size: 11px;
        font-weight: 700;
    }

    .kamus-suggest {
        position: absolute;
        z-index: 30;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        overflow: hidden;
        border: 1px solid var(--border-hairline, rgba(0, 0, 0, 0.08));
        border-radius: 14px;
        background: var(--surface, #fff);
        box-shadow: 0 16px 40px rgba(0, 0, 0, 0.12);
    }

    .kamus-suggest button {
        width: 100%;
        padding: 10px 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        border: 0;
        background: transparent;
        color: inherit;
        text-align: left;
        cursor: pointer;
    }

    .kamus-suggest button:hover,
    .kamus-suggest button.is-on {
        background: var(--surface-secondary, #f2f2f7);
    }

    .kamus-suggest small {
        display: inline-flex;
        margin-top: 3px;
        padding: 1px 6px;
        border-radius: 999px;
        background: var(--accent-soft, rgba(0, 122, 255, 0.10));
        color: var(--accent, #007aff);
        font-size: 11px;
        font-weight: 700;
    }

    .kamus-switch {
        padding: 4px;
        border-radius: 14px;
        background: var(--surface-secondary, #f2f2f7);
        flex: 0 0 auto;
    }

    .kamus-switch-track {
        position: relative;
        isolation: isolate;
        display: inline-flex;
        align-items: center;
        gap: 2px;
        min-width: max-content;
        width: 100%;
    }

    .kamus-switch-pill {
        position: absolute;
        top: 0;
        left: 0;
        z-index: 0;
        height: 100%;
        width: 0;
        border-radius: 10px;
        background: var(--accent, #007aff);
        pointer-events: none;
        transform: translate3d(0, 0, 0);
        will-change: transform, width;
        transition: none;
    }

    .kamus-switch.is-ready .kamus-switch-pill {
        transition:
            transform 300ms cubic-bezier(0.22, 1, 0.36, 1),
            width 300ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .kamus-switch.noanim .kamus-switch-pill {
        transition: none !important;
    }

    .kamus-switch:not(.is-ready) .kamus-switch-pill {
        visibility: hidden;
    }

    .kamus-switch button {
        position: relative;
        z-index: 1;
        height: 38px;
        padding: 0 12px;
        border: 0;
        border-radius: 10px;
        background: transparent;
        color: var(--text-muted, #86868b);
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: color 200ms ease;
    }

    .kamus-switch button.is-on,
    .kamus-switch:not(.is-ready) button.is-on {
        background: transparent;
        color: #fff;
        box-shadow: none;
    }

    .kamus-switch:not(.is-ready) button.is-on {
        background: var(--accent, #007aff);
    }

    .kamus-filter-row {
        margin: 16px 0;
        min-width: 0;
    }

    .kamus-brand-row {
        flex: 1 1 auto;
        min-width: 0;
        flex-wrap: nowrap;
        overflow-x: auto;
        overflow-y: hidden;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior-x: contain;
        scrollbar-width: none;
        -ms-overflow-style: none;
        padding: 2px 1px;
    }

    .kamus-brand-row::-webkit-scrollbar {
        display: none;
        width: 0;
        height: 0;
    }

    .kamus-brand-row .kamus-chip {
        flex: 0 0 auto;
        white-space: nowrap;
    }

    .kamus-quick-actions {
        flex: 0 0 auto;
    }

    .kamus-chip {
        height: 34px;
        padding: 0 12px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border-radius: 999px;
        background: var(--surface, #fff);
        color: inherit;
        border: 1px solid var(--border-hairline, rgba(0, 0, 0, 0.08));
        font-size: 13px;
        font-weight: 650;
        cursor: pointer;
    }

    .kamus-page input.kamus-brand-edit:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]),
    .kamus-page input.kamus-brand-edit:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):focus {
        min-width: 42px;
        height: 22px;
        margin: 0;
        padding: 0 !important;
        border: 0 !important;
        border-bottom: 1px solid currentColor !important;
        border-radius: 0 !important;
        background: transparent !important;
        background-color: transparent !important;
        color: inherit !important;
        box-shadow: none !important;
        outline: none !important;
        caret-color: currentColor !important;
        cursor: text !important;
        font: inherit;
        line-height: 22px;
        --tw-ring-shadow: 0 0 #0000 !important;
        --tw-ring-offset-shadow: 0 0 #0000 !important;
    }

    .kamus-chip.is-on input.kamus-brand-edit:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]),
    .kamus-chip.is-on input.kamus-brand-edit:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):focus {
        color: #fff !important;
        caret-color: #fff !important;
        border-bottom-color: rgba(255, 255, 255, 0.85) !important;
    }

    .kamus-chip {
        position: relative;
        z-index: 1;
        transition: color 200ms ease, border-color 200ms ease, background-color 200ms ease;
    }

    .kamus-chip.is-on,
    .kamus-chip-row:not(.is-ready) .kamus-chip.is-on {
        background: var(--accent, #007aff);
        border-color: var(--accent, #007aff);
        color: #fff;
    }

    .kamus-chip-row.is-ready .kamus-chip.is-on {
        background: transparent;
        border-color: transparent;
        color: #fff;
    }

    .kamus-dash {
        height: 34px;
        padding: 0 12px;
        border: 1px dashed var(--border, #d1d1d6);
        border-radius: 999px;
        background: transparent;
        color: var(--accent, #007aff);
        font-size: 13px;
        font-weight: 700;
    }

    .kamus-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 14px;
    }

    .kamus-device-card,
    .kamus-list-card,
    .kamus-group-card,
    .kamus-empty {
        border: 1px solid var(--border-hairline, rgba(0, 0, 0, 0.06));
        border-radius: 18px;
        background: var(--surface, #fff);
        box-shadow: var(--shadow-card, 0 4px 20px rgba(0, 0, 0, 0.06));
    }

    .kamus-device-card,
    .kamus-group-card {
        display: flex;
        flex-direction: column;
        min-height: 100%;
        padding: 14px;
    }

    .kamus-card-head {
        align-items: flex-start;
        margin-bottom: 12px;
    }

    .kamus-card-head>div {
        flex: 1;
        min-width: 0;
    }

    .kamus-device-card h3,
    .kamus-group-card h3,
    .kamus-list-name {
        margin: 6px 0 0;
        font-size: 18px;
        font-weight: 750;
        letter-spacing: -0.03em;
        cursor: pointer;
    }

    .kamus-device-card h3:hover,
    .kamus-group-card h3:hover,
    .kamus-list-name:hover {
        color: var(--accent, #007aff);
    }

    .kamus-page input.kamus-name-edit:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]),
    .kamus-page input.kamus-name-edit:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):focus {
        display: block;
        width: 100%;
        height: 36px;
        margin: 6px 0 0;
        padding: 0 10px !important;
        border: 1px solid var(--accent, #007aff) !important;
        border-color: var(--accent, #007aff) !important;
        border-radius: 10px !important;
        background: var(--surface, #fff) !important;
        background-color: var(--surface, #fff) !important;
        color: var(--text-primary, #1d1d1f) !important;
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--accent, #007aff) 18%, transparent) !important;
        outline: none !important;
        caret-color: var(--accent, #007aff) !important;
        cursor: text !important;
        font-size: 16px;
        font-weight: 750;
        letter-spacing: -0.03em;
        line-height: 34px;
        --tw-ring-shadow: 0 0 #0000 !important;
        --tw-ring-offset-shadow: 0 0 #0000 !important;
    }

    .kamus-index {
        color: var(--text-muted, #86868b);
        font-size: 12px;
        font-weight: 700;
    }

    .kamus-copy-btn {
        width: 32px;
        height: 32px;
        flex: 0 0 auto;
        display: inline-grid;
        place-items: center;
        border: 0;
        border-radius: 10px;
        background: var(--surface-secondary, #f2f2f7);
        color: var(--accent, #007aff);
        cursor: pointer;
    }

    .kamus-copy-btn svg {
        width: 16px;
        height: 16px;
    }

    .kamus-copy-btn.is-copied {
        color: #059669;
    }

    .kamus-list-id {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
    }

    .kamus-list-id-main {
        min-width: 0;
    }

    .kamus-price-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }

    .kamus-price-box {
        min-height: 62px;
        padding: 8px 10px;
        border-radius: 12px;
        background: var(--surface-secondary, #f2f2f7);
        cursor: pointer;
    }

    .kamus-price-box.has-price {
        border: 1px solid var(--border, #d1d1d6);
    }

    .kamus-price-box.is-empty {
        border: 1px dashed var(--border, #d1d1d6);
    }

    .kamus-price-box span {
        display: block;
        overflow: hidden;
        font-size: 11px;
        color: var(--text-muted, #86868b);
        font-weight: 650;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .kamus-price-box strong,
    .kamus-price-box input {
        display: block;
        margin-top: 4px;
        font-size: 18px;
        font-weight: 750;
    }

    .kamus-price-box input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]),
    .kamus-price-box input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):focus {
        width: 100%;
        height: 28px;
        margin: 4px 0 0;
        padding: 0 !important;
        border: 0 !important;
        border-radius: 0 !important;
        background: transparent !important;
        background-color: transparent !important;
        color: inherit !important;
        box-shadow: none !important;
        outline: none !important;
        font-family: var(--kamus-mono);
        font-variant-numeric: tabular-nums;
        line-height: 28px;
        --tw-ring-shadow: 0 0 #0000 !important;
        --tw-ring-offset-shadow: 0 0 #0000 !important;
    }

    .kamus-price-grid.is-compact,
    .kamus-list-prices.is-compact {
        gap: 6px;
    }

    .kamus-price-grid.is-compact .kamus-price-box,
    .kamus-list-prices.is-compact .kamus-price-box {
        min-height: 52px;
        padding: 6px 8px;
        border-radius: 10px;
    }

    .kamus-price-grid.is-compact .kamus-price-box span,
    .kamus-list-prices.is-compact .kamus-price-box span {
        font-size: 10px;
    }

    .kamus-price-grid.is-compact .kamus-price-box strong,
    .kamus-price-grid.is-compact .kamus-price-box input,
    .kamus-list-prices.is-compact .kamus-price-box strong,
    .kamus-list-prices.is-compact .kamus-price-box input {
        font-size: 16px;
    }

    .kamus-price-grid.is-tight,
    .kamus-list-prices.is-tight {
        gap: 5px;
    }

    .kamus-price-grid.is-tight {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .kamus-price-grid.is-tight .kamus-price-box,
    .kamus-list-prices.is-tight .kamus-price-box {
        min-height: 46px;
        padding: 5px 7px;
        border-radius: 9px;
    }

    .kamus-price-grid.is-tight .kamus-price-box span,
    .kamus-list-prices.is-tight .kamus-price-box span {
        font-size: 10px;
    }

    .kamus-price-grid.is-tight .kamus-price-box strong,
    .kamus-price-grid.is-tight .kamus-price-box input,
    .kamus-list-prices.is-tight .kamus-price-box strong,
    .kamus-list-prices.is-tight .kamus-price-box input {
        margin-top: 2px;
        font-size: 14px;
    }

    .kamus-price-grid.is-mini,
    .kamus-list-prices.is-mini {
        gap: 4px;
    }

    .kamus-price-grid.is-mini {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .kamus-price-grid.is-mini .kamus-price-box,
    .kamus-list-prices.is-mini .kamus-price-box {
        min-height: 40px;
        padding: 4px 6px;
        border-radius: 8px;
    }

    .kamus-price-grid.is-mini .kamus-price-box span,
    .kamus-list-prices.is-mini .kamus-price-box span {
        font-size: 9px;
    }

    .kamus-price-grid.is-mini .kamus-price-box strong,
    .kamus-price-grid.is-mini .kamus-price-box input,
    .kamus-list-prices.is-mini .kamus-price-box strong,
    .kamus-list-prices.is-mini .kamus-price-box input {
        margin-top: 1px;
        font-size: 13px;
    }

    .kamus-price-grid.is-mini .kamus-price-box input,
    .kamus-price-grid.is-tight .kamus-price-box input,
    .kamus-list-prices.is-mini .kamus-price-box input,
    .kamus-list-prices.is-tight .kamus-price-box input {
        height: 20px;
        line-height: 20px;
    }

    .kamus-lcd-strip {
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid var(--divider, #e5e5ea);
        align-items: flex-start;
    }

    .kamus-lcd-strip-main {
        min-width: 0;
        flex: 1;
    }

    .kamus-lcd-label {
        margin: 0 0 6px;
        font-size: 12px;
        font-weight: 700;
        color: var(--text-muted, #86868b);
    }

    .kamus-peer-chip,
    .kamus-group-chip {
        height: 28px;
        padding: 0 10px;
        border: 0;
        border-radius: 999px;
        background: var(--surface-secondary, #f2f2f7);
        color: inherit;
        font-size: 12px;
        font-weight: 650;
        cursor: pointer;
    }

    .kamus-group-chip.is-main {
        background: var(--accent, #007aff);
        color: #fff;
    }

    .kamus-badge-box {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        min-height: 46px;
        margin-bottom: 8px;
        padding: 6px 8px;
        border-radius: 12px;
        border: 1px solid var(--border-hairline, rgba(0, 0, 0, 0.1));
        background: var(--surface-secondary, #f2f2f7);
    }

    .kamus-badge-box:focus-within {
        border-color: var(--accent, #007aff);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--accent, #007aff) 22%, transparent);
    }

    .kamus-alias-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        max-width: 100%;
        height: 28px;
        padding: 0 8px 0 10px;
        border: 0;
        border-radius: 999px;
        background: var(--accent, #007aff);
        color: #fff;
        font-size: 12px;
        font-weight: 700;
    }

    .kamus-alias-badge.is-locked {
        padding-right: 10px;
        background: color-mix(in srgb, var(--accent, #007aff) 16%, var(--surface, #fff));
        color: var(--accent, #007aff);
    }

    .kamus-alias-badge button {
        width: 16px;
        height: 16px;
        border: 0;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.22);
        color: #fff;
        font-size: 12px;
        line-height: 1;
        cursor: pointer;
    }

    .kamus-modal .kamus-badge-box input,
    .kamus-modal .kamus-badge-box input:focus,
    html.dark .kamus-modal .kamus-badge-box input,
    html.dark .kamus-modal .kamus-badge-box input:focus {
        flex: 1 1 140px;
        width: auto;
        min-width: 140px;
        height: 32px;
        margin: 0;
        padding: 0 6px;
        border: 0 !important;
        border-radius: 8px !important;
        background: transparent !important;
        background-color: transparent !important;
        box-shadow: none !important;
        outline: none !important;
    }

    .kamus-badge-hint {
        margin: -2px 0 12px;
        color: var(--text-muted, #86868b);
        font-size: 12px;
    }

    .kamus-icon-btn {
        width: 28px;
        height: 28px;
        border-radius: 999px;
        background: var(--surface-secondary, #f2f2f7);
        color: var(--accent, #007aff);
        font-size: 18px;
        line-height: 1;
    }

    .kamus-list {
        display: grid;
        gap: 12px;
    }

    .kamus-list-card {
        padding: 14px;
    }

    .kamus-list-top {
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px;
        align-items: start;
    }

    .kamus-list-id {
        min-width: 0;
        width: 100%;
    }

    .kamus-list-prices {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }

    .kamus-group-head {
        align-items: flex-start;
    }

    .kamus-group-card .kamus-chip-row {
        margin-top: 12px;
    }

    .kamus-group-foot {
        margin-top: auto;
        padding-top: 12px;
        justify-content: flex-end;
    }

    .kamus-empty {
        padding: 48px 20px;
        border-style: dashed;
        text-align: center;
        color: var(--text-muted, #86868b);
    }

    .kamus-empty svg {
        margin: 0 auto 12px;
        color: var(--accent, #007aff);
    }

    .kamus-footer {
        margin-top: 16px;
        color: var(--text-muted, #86868b);
        font-size: 13px;
    }

    .kamus-status {
        color: var(--accent, #007aff);
        font-weight: 700;
    }

    .kamus-error {
        margin: 0 0 12px;
        color: #ff3b30;
        font-size: 13px;
    }

    .kamus-modal-overlay {
        position: fixed;
        inset: 0;
        z-index: 90;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(0, 0, 0, 0.42);
    }

    .kamus-modal {
        width: min(100%, 460px);
        max-height: min(88vh, 720px);
        overflow: auto;
        padding: 20px;
        border-radius: 18px;
        background: var(--surface, #fff);
        color: inherit;
        box-shadow: var(--shadow-modal, 0 20px 60px rgba(0, 0, 0, 0.12));
    }

    .kamus-modal.is-select-open {
        overflow: visible;
    }

    .kamus-modal h3 {
        margin: 0 0 6px;
        font-size: 18px;
    }

    .kamus-modal p {
        margin: 0 0 14px;
        color: var(--text-muted, #86868b);
        font-size: 13px;
    }

    .kamus-modal label {
        display: block;
        margin: 0 0 6px;
        font-size: 12px;
        font-weight: 700;
        color: var(--text-muted, #86868b);
    }

    .kamus-modal input {
        width: 100%;
        height: 42px;
        margin-bottom: 12px;
        padding: 0 12px;
        border-radius: 12px;
        border: 1px solid var(--border-hairline, rgba(0, 0, 0, 0.1));
        background: var(--surface-secondary, #f2f2f7);
        color: inherit;
        outline: none;
    }

    .kamus-select {
        position: relative;
        margin-bottom: 12px;
    }

    .kamus-select-btn {
        width: 100%;
        height: 42px;
        padding: 0 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        border-radius: 12px;
        border: 1px solid var(--border-hairline, rgba(0, 0, 0, 0.1));
        background: var(--surface-secondary, #f2f2f7);
        color: inherit;
        font: inherit;
        text-align: left;
        cursor: pointer;
    }

    .kamus-select-btn.is-open,
    .kamus-select-btn:focus-visible {
        border-color: var(--accent, #007aff);
        box-shadow: var(--shadow-focus, 0 0 0 3px rgba(0, 122, 255, 0.12));
        outline: none;
    }

    .kamus-select-btn .is-placeholder {
        color: var(--text-muted, #86868b);
    }

    .kamus-select-btn svg {
        flex: 0 0 auto;
        color: var(--text-muted, #86868b);
        transition: transform 200ms ease;
    }

    .kamus-select-btn.is-open svg {
        transform: rotate(180deg);
    }

    .kamus-select-menu {
        position: absolute;
        z-index: 5;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        max-height: 220px;
        overflow: auto;
        padding: 6px;
        border: 1px solid var(--border-hairline, rgba(0, 0, 0, 0.08));
        border-radius: 14px;
        background: var(--surface, #fff);
        box-shadow: 0 16px 40px rgba(0, 0, 0, 0.12);
    }

    .kamus-select-menu button {
        width: 100%;
        min-height: 38px;
        padding: 8px 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        border: 0;
        border-radius: 10px;
        background: transparent;
        color: inherit;
        font: inherit;
        font-size: 13px;
        font-weight: 650;
        text-align: left;
        cursor: pointer;
    }

    .kamus-select-menu button:hover,
    .kamus-select-menu button.is-on {
        background: var(--accent-soft, rgba(0, 122, 255, 0.10));
        color: var(--accent, #007aff);
    }

    .kamus-select-empty {
        padding: 10px;
        color: var(--text-muted, #86868b);
        font-size: 13px;
    }

    .kamus-modal-actions {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        margin-top: 6px;
    }

    .kamus-existing-groups {
        max-height: 140px;
        overflow: auto;
        margin-bottom: 8px;
    }

    .kamus-existing-group {
        margin-bottom: 8px;
        padding: 10px;
        border-radius: 12px;
        background: var(--surface-secondary, #f2f2f7);
        font-size: 13px;
    }

    .kamus-toast {
        position: fixed;
        right: 20px;
        bottom: 24px;
        z-index: 100;
        padding: 10px 14px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 700;
        color: #fff;
        background: #1d1d1f;
    }

    .kamus-toast.is-ok {
        background: #059669;
    }

    @media (min-width: 768px) {
        .kamus-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .kamus-list-top {
            grid-template-columns: 256px minmax(0, 1fr);
        }

        .kamus-list-id {
            width: 256px;
        }

        .kamus-list-prices {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }

        .kamus-list-prices.is-tight {
            grid-template-columns: repeat(5, minmax(0, 1fr));
        }

        .kamus-list-prices.is-mini {
            grid-template-columns: repeat(6, minmax(0, 1fr));
        }
    }

    @media (min-width: 1100px) {
        .kamus-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (prefers-reduced-motion: reduce) {

        .kamus-switch-pill,
        .kamus-switch button,
        .kamus-chip-pill,
        .kamus-chip {
            transition: none !important;
        }
    }

    @media (max-width: 860px) {

        .kamus-hero-top,
        .kamus-hero-bottom,
        .kamus-filter-row,
        .kamus-footer {
            flex-direction: column;
            align-items: stretch;
        }

        .kamus-brand-row {
            width: 100%;
        }

        .kamus-quick-actions {
            justify-content: flex-end;
        }

        .kamus-hero-actions,
        .kamus-switch {
            width: 100%;
        }

        .kamus-switch-track {
            width: 100%;
        }

        .kamus-switch button {
            flex: 1;
        }
    }

    html.dark .kamus-page {
        color: #f5f5f7;
    }

    html.dark .kamus-hero,
    html.dark .kamus-device-card,
    html.dark .kamus-list-card,
    html.dark .kamus-group-card,
    html.dark .kamus-empty,
    html.dark .kamus-modal,
    html.dark .kamus-suggest {
        background: #1c1c1e;
        color: #f5f5f7;
    }

    html.dark .kamus-switch button:not(.is-on) {
        color: #aeaeb2;
    }

    html.dark .kamus-switch button.is-on {
        color: #fff;
    }

    html.dark .kamus-search,
    html.dark .kamus-btn,
    html.dark .kamus-price-box,
    html.dark .kamus-peer-chip,
    html.dark .kamus-group-chip,
    html.dark .kamus-icon-btn,
    html.dark .kamus-copy-btn,
    html.dark .kamus-switch,
    html.dark .kamus-chip,
    html.dark .kamus-dash,
    html.dark .kamus-modal input,
    html.dark .kamus-badge-box,
    html.dark .kamus-select-btn,
    html.dark .kamus-existing-group,
    html.dark .kamus-search-slash {
        background: #2c2c2e;
        color: #f5f5f7;
        border-color: rgba(255, 255, 255, 0.12);
    }

    html.dark .kamus-select-menu {
        background: #1c1c1e;
        border-color: rgba(255, 255, 255, 0.12);
    }

    html.dark .kamus-copy-btn {
        color: var(--accent, #0a84ff);
    }

    html.dark .kamus-copy-btn.is-copied {
        color: #34d399;
    }

    html.dark .kamus-chip.is-on,
    html.dark .kamus-chip-row:not(.is-ready) .kamus-chip.is-on,
    html.dark .kamus-group-chip.is-main {
        background: var(--accent, #0a84ff);
        color: #fff;
    }

    html.dark .kamus-chip-row.is-ready .kamus-chip.is-on {
        background: transparent;
        border-color: transparent;
        color: #fff;
    }

    .kamus-price-box:focus-within,
    html.dark .kamus-price-box:focus-within {
        border-style: solid;
        border-color: var(--accent, #007aff);
        box-shadow: var(--shadow-focus, 0 0 0 3px rgba(0, 122, 255, 0.16));
    }
</style>

<div class="kamus-page" x-data="kamusService()" x-init="init()" @keydown.escape.window="onEscape()"
    @keydown.window="onSlash($event)">
    <section class="kamus-hero">
        <div class="kamus-hero-top">
            <div class="kamus-brand-lockup">
                <div class="kamus-phone-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                        <rect x="7" y="3" width="10" height="18" rx="2.4" stroke="currentColor"
                            stroke-width="1.8" />
                        <path d="M10 18.5h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                    </svg>
                </div>
                <div>
                    <div class="kamus-title-row">
                        <h2 class="kamus-title">Kamus Service</h2>
                        <span class="kamus-count-badge kamus-mono" x-text="devices.length + ' Tipe HP'"></span>
                    </div>
                </div>
            </div>
            <div class="kamus-hero-actions">
                <button type="button" class="kamus-btn" @click="onHeaderLcdClick()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M7 7h7M7 12h10M7 17h7" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" />
                        <path d="M16 5l3 3-3 3M16 14l3 3-3 3" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    Persamaan LCD
                    <span class="kamus-mono"
                        x-text="devices.filter((device) => (device.lcd_labels || []).length).length"></span>
                </button>
                <button type="button" class="kamus-btn-primary" @click="openDeviceModal()">+ Tambah Tipe HP</button>
            </div>
        </div>

        <div class="kamus-hero-bottom">
            <div class="kamus-search-wrap">
                <svg class="kamus-search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none"
                    aria-hidden="true">
                    <circle cx="11" cy="11" r="6.5" stroke="currentColor" stroke-width="2" />
                    <path d="M16 16.5L20 20.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                </svg>
                <input class="kamus-search" type="search" x-ref="searchInput" x-model="query"
                    placeholder="Ketik Tipe Hp..." @focus="searchOpen = true"
                    @input="searchOpen = true; highlightIndex = 0" @keydown.arrow-down.prevent="moveHighlight(1)"
                    @keydown.arrow-up.prevent="moveHighlight(-1)" @keydown.enter.prevent="chooseHighlighted()">
                <button type="button" class="kamus-search-clear" x-show="query" @click="clearSearch()"
                    aria-label="Hapus pencarian">×</button>
                <span class="kamus-search-slash kamus-mono" x-show="!query">/</span>
                <div class="kamus-suggest" x-show="searchOpen && searchSuggestions.length" x-cloak>
                    <template x-for="(item, index) in searchSuggestions" :key="'sug-' + item.device.id">
                        <button type="button" :class="{ 'is-on': highlightIndex === index }"
                            @mousedown.prevent="applySuggestion(item)">
                            <span>
                                <strong x-text="deviceLabel(item.device)"></strong>
                                <small x-show="item.lcdMatch" x-text="'Cocok LCD: ' + item.lcdMatch"></small>
                            </span>
                            <span class="kamus-mono" x-text="lcdPriceLabel(item.device)"></span>
                        </button>
                    </template>
                </div>
            </div>
            <div class="kamus-switch" role="tablist" aria-label="Mode tampilan">
                <div class="kamus-switch-track" x-ref="viewSwitch">
                    <div class="kamus-switch-pill" aria-hidden="true"></div>
                    <button type="button" data-kamus-mode="grid" :class="{ 'is-on': viewMode === 'grid' }"
                        @click="setViewMode('grid')">Grid</button>
                    <button type="button" data-kamus-mode="list" :class="{ 'is-on': viewMode === 'list' }"
                        @click="setViewMode('list')">Daftar</button>
                    <button type="button" data-kamus-mode="lcd" :class="{ 'is-on': viewMode === 'lcd' }"
                        @click="setViewMode('lcd')">Persamaan LCD</button>
                </div>
            </div>
        </div>
    </section>

    <div class="kamus-filter-row">
        <div class="kamus-chip-row kamus-brand-row" x-ref="brandSwitch">
            <div class="kamus-chip-pill" aria-hidden="true"></div>
            <button type="button" class="kamus-chip" data-kamus-brand=""
                :class="{ 'is-on': brandFilter === '' }" @click="selectBrand('')">
                Semua <span class="kamus-mono" x-text="'(' + devices.length + ')'"></span>
            </button>
            <template x-for="brand in brands" :key="brand.id">
                <div class="kamus-chip" :data-kamus-brand="brand.id"
                    :class="{ 'is-on': Number(brandFilter) === Number(brand.id) }" x-show="isBrandEdit(brand.id)">
                    <input class="kamus-brand-edit" type="text" maxlength="80" x-model="edit.value"
                        data-kamus-edit autocomplete="off" spellcheck="false"
                        :style="'width:' + Math.max(4, String(edit.value || '').length + 1) + 'ch'"
                        @keydown.enter.prevent="saveEdit()" @keydown.escape.prevent="cancelEdit()"
                        @blur="brandEditLock || saveEdit()" @click.stop>
                    <span class="kamus-mono" x-text="'(' + brandDeviceCount(brand.id) + ')'"></span>
                </div>
            </template>
            <template x-for="brand in brands" :key="'brand-btn-' + brand.id">
                <button type="button" class="kamus-chip" :data-kamus-brand="brand.id"
                    :class="{ 'is-on': Number(brandFilter) === Number(brand.id) }" x-show="!isBrandEdit(brand.id)"
                    title="Klik dua kali untuk ubah nama brand" @click="selectBrand(brand.id)"
                    @dblclick.prevent="beginBrandEdit(brand)">
                    <span x-text="brand.brand"></span>
                    <span class="kamus-mono" x-text="'(' + brandDeviceCount(brand.id) + ')'"></span>
                </button>
            </template>
        </div>
        <div class="kamus-quick-actions">
            <button type="button" class="kamus-dash" @click="openModal('brand')">+ Brand</button>
            <button type="button" class="kamus-dash" @click="openModal('type')">+ Servis</button>
        </div>
    </div>

    <p class="kamus-error" x-show="error" x-text="error"></p>
    <p class="kamus-hint" x-show="loading">Memuat kamus service...</p>

    <div x-show="!loading && viewMode === 'grid' && filteredDevices.length" class="kamus-grid">
        <template x-for="device in filteredDevices" :key="'grid-' + device.id">
            <article class="kamus-device-card">
                <div class="kamus-card-head">
                    <div>
                        <span class="kamus-brand-pill" x-text="device.brand"></span>
                        <template x-if="isNameEdit(device.id)">
                            <input class="kamus-name-edit" type="text" maxlength="80" x-model="edit.value"
                                data-kamus-edit autocomplete="off" spellcheck="false"
                                @keydown.enter.prevent="saveEdit()" @keydown.escape.prevent="cancelEdit()"
                                @blur="saveEdit()" @click.stop>
                        </template>
                        <template x-if="!isNameEdit(device.id)">
                            <h3 x-text="deviceLabel(device)" title="Klik dua kali untuk ubah nama"
                                @dblclick.prevent="beginNameEdit(device)"></h3>
                        </template>
                    </div>
                    <button type="button" class="kamus-copy-btn" :class="{ 'is-copied': copiedDeviceId === device.id }"
                        :title="copiedDeviceId === device.id ? 'Disalin' : 'Salin persamaan LCD'"
                        :aria-label="'Salin persamaan LCD ' + deviceLabel(device)"
                        @click.stop="copyLcdInfo(device)">
                        <svg x-show="copiedDeviceId !== device.id" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <rect x="8" y="8" width="11" height="11" rx="2" stroke="currentColor" stroke-width="1.8" />
                            <path d="M6 16H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" />
                        </svg>
                        <svg x-show="copiedDeviceId === device.id" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 12.5 9.5 17 19 7.5" stroke="currentColor" stroke-width="1.8"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                </div>
                <div class="kamus-price-grid" :class="'is-' + priceDensity()">
                    <template x-for="type in types" :key="'gprice-' + device.id + '-' + type.id">
                        <div class="kamus-price-box" :class="hasPrice(device, type) ? 'has-price' : 'is-empty'"
                            title="Klik dua kali untuk ubah harga" @dblclick.prevent="beginPriceEdit(device, type)">
                            <span x-text="type.name"></span>
                            <template x-if="isPriceEdit(device.id, type.id)">
                                <input type="text" inputmode="numeric" x-model="edit.value" data-kamus-edit
                                    @keydown.enter.prevent="saveEdit()" @keydown.escape.prevent="cancelEdit()"
                                    @blur="saveEdit()" @click.stop>
                            </template>
                            <template x-if="!isPriceEdit(device.id, type.id)">
                                <strong class="kamus-mono" x-text="formatPrice(device.prices[type.id])"></strong>
                            </template>
                        </div>
                    </template>
                </div>
                <div class="kamus-lcd-strip">
                    <div class="kamus-lcd-strip-main">
                        <template x-if="deviceLcdPeers(device).length">
                            <div>
                                <p class="kamus-lcd-label"
                                    x-text="'Persamaan LCD (' + deviceLcdPeers(device).length + ')'"></p>
                                <div class="kamus-chip-row">
                                    <template x-for="peer in deviceLcdPeers(device)"
                                        :key="'peer-' + device.id + '-' + peer.id">
                                        <button type="button" class="kamus-peer-chip" @click="jumpToLcd(peer)"
                                            x-text="peer.label"></button>
                                    </template>
                                </div>
                            </div>
                        </template>
                        <template x-if="!deviceLcdPeers(device).length">
                            <p class="kamus-lcd-label">Belum ada persamaan LCD</p>
                        </template>
                    </div>
                    <button type="button" class="kamus-icon-btn" x-show="deviceLcdPeers(device).length"
                        title="Tambah persamaan" @click="openLcdModal(device)">+</button>
                    <button type="button" class="kamus-btn" x-show="!deviceLcdPeers(device).length"
                        @click="openLcdModal(device)">+ Persamaan</button>
                </div>
            </article>
        </template>
    </div>

    <div x-show="!loading && viewMode === 'list' && filteredDevices.length" class="kamus-list">
        <template x-for="(device, index) in filteredDevices" :key="'list-' + device.id">
            <article class="kamus-list-card">
                <div class="kamus-list-top">
                    <div class="kamus-list-id">
                        <div class="kamus-list-id-main">
                            <span class="kamus-index kamus-mono" x-text="padIndex(index)"></span>
                            <template x-if="isNameEdit(device.id)">
                                <input class="kamus-name-edit" type="text" maxlength="80" x-model="edit.value"
                                    data-kamus-edit autocomplete="off" spellcheck="false"
                                    @keydown.enter.prevent="saveEdit()" @keydown.escape.prevent="cancelEdit()"
                                    @blur="saveEdit()" @click.stop>
                            </template>
                            <template x-if="!isNameEdit(device.id)">
                                <div class="kamus-list-name" x-text="deviceLabel(device)"
                                    title="Klik dua kali untuk ubah nama" @dblclick.prevent="beginNameEdit(device)"></div>
                            </template>
                            <span class="kamus-brand-pill" x-text="device.brand"></span>
                        </div>
                        <button type="button" class="kamus-copy-btn" :class="{ 'is-copied': copiedDeviceId === device.id }"
                            :title="copiedDeviceId === device.id ? 'Disalin' : 'Salin persamaan LCD'"
                            :aria-label="'Salin persamaan LCD ' + deviceLabel(device)"
                            @click.stop="copyLcdInfo(device)">
                            <svg x-show="copiedDeviceId !== device.id" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <rect x="8" y="8" width="11" height="11" rx="2" stroke="currentColor" stroke-width="1.8" />
                                <path d="M6 16H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" stroke="currentColor"
                                    stroke-width="1.8" stroke-linecap="round" />
                            </svg>
                            <svg x-show="copiedDeviceId === device.id" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M5 12.5 9.5 17 19 7.5" stroke="currentColor" stroke-width="1.8"
                                    stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                    </div>
                    <div class="kamus-list-prices" :class="'is-' + priceDensity()">
                        <template x-for="type in types" :key="'lprice-' + device.id + '-' + type.id">
                            <div class="kamus-price-box" :class="hasPrice(device, type) ? 'has-price' : 'is-empty'"
                                title="Klik dua kali untuk ubah harga"
                                @dblclick.prevent="beginPriceEdit(device, type)">
                                <span x-text="type.name"></span>
                                <template x-if="isPriceEdit(device.id, type.id)">
                                    <input type="text" inputmode="numeric" x-model="edit.value" data-kamus-edit
                                        @keydown.enter.prevent="saveEdit()" @keydown.escape.prevent="cancelEdit()"
                                        @blur="saveEdit()" @click.stop>
                                </template>
                                <template x-if="!isPriceEdit(device.id, type.id)">
                                    <strong class="kamus-mono" x-text="formatPrice(device.prices[type.id])"></strong>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="kamus-lcd-strip">
                    <div class="kamus-lcd-strip-main">
                        <template x-if="deviceLcdPeers(device).length">
                            <div>
                                <p class="kamus-lcd-label"
                                    x-text="'Persamaan LCD (' + deviceLcdPeers(device).length + ')'"></p>
                                <div class="kamus-chip-row">
                                    <template x-for="peer in deviceLcdPeers(device)"
                                        :key="'lpeer-' + device.id + '-' + peer.id">
                                        <button type="button" class="kamus-peer-chip" @click="jumpToLcd(peer)"
                                            x-text="peer.label"></button>
                                    </template>
                                </div>
                            </div>
                        </template>
                        <template x-if="!deviceLcdPeers(device).length">
                            <p class="kamus-lcd-label">Belum ada persamaan LCD</p>
                        </template>
                    </div>
                    <button type="button" class="kamus-btn" @click="openLcdModal(device)">+ Persamaan</button>
                </div>
            </article>
        </template>
    </div>

    <div x-show="!loading && viewMode === 'lcd' && filteredLcdGroups.length" class="kamus-grid">
        <template x-for="device in filteredLcdGroups" :key="'group-' + device.id">
            <article class="kamus-group-card">
                <div class="kamus-group-head">
                    <div>
                        <span class="kamus-brand-pill" x-text="device.brand || 'LCD'"></span>
                        <div class="kamus-index kamus-mono" x-text="lcdGroupCode(device)"></div>
                    </div>
                    <button type="button" class="kamus-copy-btn" :class="{ 'is-copied': copiedDeviceId === device.id }"
                        :title="copiedDeviceId === device.id ? 'Disalin' : 'Salin persamaan LCD'"
                        :aria-label="'Salin persamaan LCD ' + deviceLabel(device)"
                        @click.stop="copyLcdInfo(device)">
                        <svg x-show="copiedDeviceId !== device.id" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <rect x="8" y="8" width="11" height="11" rx="2" stroke="currentColor" stroke-width="1.8" />
                            <path d="M6 16H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" />
                        </svg>
                        <svg x-show="copiedDeviceId === device.id" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 12.5 9.5 17 19 7.5" stroke="currentColor" stroke-width="1.8"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                </div>
                <template x-if="isNameEdit(device.id)">
                    <input class="kamus-name-edit" type="text" maxlength="80" x-model="edit.value"
                        data-kamus-edit autocomplete="off" spellcheck="false" @keydown.enter.prevent="saveEdit()"
                        @keydown.escape.prevent="cancelEdit()" @blur="saveEdit()" @click.stop>
                </template>
                <template x-if="!isNameEdit(device.id)">
                    <h3 x-text="deviceLabel(device)" title="Klik dua kali untuk ubah nama"
                        @dblclick.prevent="beginNameEdit(device)"></h3>
                </template>
                <div class="kamus-chip-row">
                    <button type="button" class="kamus-group-chip is-main" @click="jumpToGrid(device)"
                        x-text="deviceLabel(device)"></button>
                    <template x-for="peer in deviceLcdPeers(device)" :key="'gchip-' + device.id + '-' + peer.id">
                        <button type="button" class="kamus-group-chip" @click="jumpToLcd(peer)"
                            x-text="peer.label"></button>
                    </template>
                </div>
                <div class="kamus-group-foot">
                    <button type="button" class="kamus-btn-primary" @click="openLcdModal(device)">+ Tambah
                        Tipe</button>
                </div>
            </article>
        </template>
    </div>

    <div class="kamus-empty" x-show="!loading && isEmptyResult()">
        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="11" cy="11" r="6.5" stroke="currentColor" stroke-width="1.8" />
            <path d="M16 16.5L20 20.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
        </svg>
        <p>Tidak ada tipe HP yang cocok dengan pencarian atau filter saat ini.</p>
        <button type="button" class="kamus-btn-primary" @click="resetFilters()">Reset Pencarian & Filter</button>
    </div>

    <footer class="kamus-footer">
        <span class="kamus-mono" x-text="footerSummary()"></span>
        <span class="kamus-status" x-show="statusNote" x-text="statusNote"></span>
    </footer>

    <template x-teleport="body">
        <div class="kamus-modal-overlay" x-show="modal.kind === 'device'" x-cloak @click.self="closeModal()">
            <div class="kamus-modal" :class="{ 'is-select-open': selectOpen === 'brand' }" @click.stop>
                <h3>Tambah Tipe HP</h3>
                <p>Pilih merek dan isi nama tipe HP.</p>
                <label>Merek</label>
                <div class="kamus-select" @click.outside="selectOpen === 'brand' && closeSelect()">
                    <button type="button" class="kamus-select-btn"
                        :class="{ 'is-open': selectOpen === 'brand' }" @click="toggleSelect('brand')"
                        aria-haspopup="listbox" :aria-expanded="selectOpen === 'brand'">
                        <span :class="{ 'is-placeholder': !modal.brandId }"
                            x-text="brandLabel(modal.brandId) || 'Pilih merek'"></span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </button>
                    <div class="kamus-select-menu" x-show="selectOpen === 'brand'" x-cloak role="listbox">
                        <template x-if="!brands.length">
                            <div class="kamus-select-empty">Belum ada merek. Tambah brand dulu.</div>
                        </template>
                        <template x-for="brand in brands" :key="'modal-brand-' + brand.id">
                            <button type="button" role="option"
                                :class="{ 'is-on': Number(modal.brandId) === Number(brand.id) }"
                                @click="chooseBrand(brand.id)">
                                <span x-text="brand.brand"></span>
                            </button>
                        </template>
                    </div>
                </div>
                <label>Nama tipe HP</label>
                <input type="text" x-model="modal.value" data-kamus-modal placeholder="Contoh Y20"
                    @keydown.enter.prevent="saveDeviceModal()">
                <div class="kamus-modal-actions">
                    <button type="button" class="kamus-btn" @click="closeModal()">Batal</button>
                    <button type="button" class="kamus-btn-primary" @click="saveDeviceModal()">Simpan</button>
                </div>
            </div>
        </div>
    </template>

    <template x-teleport="body">
        <div class="kamus-modal-overlay" x-show="modal.kind === 'brand' || modal.kind === 'type'" x-cloak
            @click.self="closeModal()">
            <div class="kamus-modal" @click.stop>
                <h3 x-text="modal.kind === 'brand' ? 'Tambah Brand' : 'Tambah Servis'"></h3>
                <p
                    x-text="modal.kind === 'brand' ? 'Merek baru langsung muncul di filter.' : 'Servis baru langsung menambah kotak harga di semua tipe HP.'">
                </p>
                <input type="text" x-model="modal.value" data-kamus-modal
                    :placeholder="modal.kind === 'brand' ? 'Nama brand, contoh Vivo' : 'Jenis servis, contoh Ganti LCD'"
                    @keydown.enter.prevent="saveModal()" @keydown.escape.prevent="closeModal()">
                <div class="kamus-modal-actions">
                    <button type="button" class="kamus-btn" @click="closeModal()">Batal</button>
                    <button type="button" class="kamus-btn-primary" @click="saveModal()">Simpan</button>
                </div>
            </div>
        </div>
    </template>

    <template x-teleport="body">
        <div class="kamus-modal-overlay" x-show="modal.kind === 'lcd'" x-cloak @click.self="closeModal()">
            <div class="kamus-modal" @click.stop>
                <h3>Persamaan LCD</h3>
                <p>Ketik tipe HP yang memakai LCD sama. Nama langsung tampil di kartu ini, dan tidak harus ada di kamus.
                </p>
                <label>Sama dengan</label>
                <div class="kamus-badge-box" @click="$refs.lcdAliasInput?.focus()">
                    <template x-if="modal.anchorLabel">
                        <span class="kamus-alias-badge is-locked" x-text="modal.anchorLabel"></span>
                    </template>
                    <template x-for="(label, index) in modal.labels" :key="'lcd-badge-' + index + '-' + label">
                        <span class="kamus-alias-badge">
                            <span x-text="label"></span>
                            <button type="button" @click.stop="removeLcdLabel(index)" aria-label="Hapus">×</button>
                        </span>
                    </template>
                    <input type="text" x-ref="lcdAliasInput" x-model="modal.draft" data-kamus-modal
                        placeholder="Ketik tipe HP, lalu spasi 2 kali" @keydown.stop="onLcdAliasKey($event)"
                        @keydown.enter.prevent.stop="commitLcdDraft(true)">
                </div>
                <p class="kamus-badge-hint">Ketik nama lengkap, termasuk spasinya. Tekan spasi sekali lagi untuk
                    membuat badge.</p>
                <div class="kamus-modal-actions">
                    <button type="button" class="kamus-btn" @click="closeModal()">Batal</button>
                    <button type="button" class="kamus-btn-primary" @click="saveLcdPair()">Simpan</button>
                </div>
            </div>
        </div>
    </template>

    <template x-teleport="body">
        <div class="kamus-toast" x-show="toast.show" x-cloak :class="toast.ok ? 'is-ok' : ''"
            x-text="toast.message"></div>
    </template>
</div>

@include('repair.kamus-script', ['kamusUi' => $kamusUi ?? 'pos'])
