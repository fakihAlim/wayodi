<style>
    /* GOWA-inspired Calm Design System (Light-first + full Dark Mode) */
    :root {
        --gw-bg: #f4f7f9;
        --gw-surface: #ffffff;
        --gw-surface-muted: #f8fafc;
        --gw-border: #e2e8f0;
        --gw-border-strong: #cbd5e1;
        --gw-ink: #0f172a;
        --gw-ink-muted: #64748b;
        --gw-accent: #0e7490;
        --gw-accent-hover: #0c627a;
        --gw-accent-soft: #d9eef5;
        --gw-accent-soft-ink: #0b5d73;
        --gw-danger: #dc2626;
        --gw-danger-soft: #fef2f2;
        --gw-warning: #d97706;
        --gw-warning-soft: #fffbeb;
        --gw-success: #059669;
        --gw-success-soft: #ecfdf5;
        --gw-radius: 14px;
        --gw-radius-sm: 10px;
        --gw-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .dark {
        --gw-bg: #0d1418;
        --gw-surface: #141e24;
        --gw-surface-muted: #1b2830;
        --gw-border: #25343d;
        --gw-border-strong: #334652;
        --gw-ink: #e8eff4;
        --gw-ink-muted: #93a7b4;
        --gw-accent: #22a6c7;
        --gw-accent-hover: #35b8d9;
        --gw-accent-soft: rgba(34, 166, 199, 0.16);
        --gw-accent-soft-ink: #7dd3e8;
        --gw-danger: #f87171;
        --gw-danger-soft: rgba(239, 68, 68, 0.14);
        --gw-warning: #fbbf24;
        --gw-warning-soft: rgba(245, 158, 11, 0.14);
        --gw-success: #34d399;
        --gw-success-soft: rgba(16, 185, 129, 0.14);
        --gw-shadow: 0 1px 2px rgba(0, 0, 0, 0.25);
    }

    /* Filament shell harmonization */
    .fi-body {
        background-color: var(--gw-bg) !important;
        color: var(--gw-ink);
    }

    .fi-sidebar {
        background-color: var(--gw-surface) !important;
        border-inline-end: 1px solid var(--gw-border) !important;
    }

    .fi-topbar {
        background-color: var(--gw-surface) !important;
        border-bottom: 1px solid var(--gw-border) !important;
        box-shadow: none !important;
    }

    .fi-sidebar-group-label {
        font-size: 0.65rem !important;
        letter-spacing: 0.06em !important;
        text-transform: uppercase !important;
        color: var(--gw-ink-muted) !important;
        font-weight: 700 !important;
    }

    .fi-sidebar-nav-groups {
        gap: 0.65rem !important;
    }

    .fi-sidebar-group-items {
        gap: 0.125rem !important;
    }

    .fi-sidebar-item-button {
        border-radius: 9999px !important;
        padding-inline: 0.75rem !important;
        padding-block: 0.42rem !important;
        font-size: 0.84rem !important;
        transition: background-color 0.15s ease, color 0.15s ease !important;
    }

    .fi-sidebar-item-active > .fi-sidebar-item-button,
    .fi-sidebar-item-button[aria-current="page"] {
        background-color: var(--gw-accent-soft) !important;
        color: var(--gw-accent-soft-ink) !important;
        font-weight: 600 !important;
    }

    .fi-sidebar-item-active > .fi-sidebar-item-button .fi-sidebar-item-icon,
    .fi-sidebar-item-button[aria-current="page"] .fi-sidebar-item-icon {
        color: var(--gw-accent) !important;
    }

    .fi-section {
        background-color: var(--gw-surface) !important;
        border: 1px solid var(--gw-border) !important;
        border-radius: var(--gw-radius) !important;
        box-shadow: var(--gw-shadow) !important;
    }

    .fi-header-heading {
        font-weight: 700 !important;
        letter-spacing: -0.02em !important;
        color: var(--gw-ink) !important;
    }

    /* Reusable GOWA-style Page Utilities */
    .gw-page {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
        max-width: 980px;
    }

    .gw-page-wide {
        max-width: 1180px;
    }

    .gw-subtitle {
        font-size: 0.875rem;
        color: var(--gw-ink-muted);
        margin-top: -0.5rem;
    }

    .gw-card {
        background: var(--gw-surface);
        border: 1px solid var(--gw-border);
        border-radius: var(--gw-radius);
        box-shadow: var(--gw-shadow);
        overflow: hidden;
    }

    .gw-card-header {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid var(--gw-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .gw-card-body {
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    .gw-card-footer {
        padding: 1rem 1.5rem;
        border-top: 1px solid var(--gw-border);
        background: var(--gw-surface-muted);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .gw-section-title {
        font-size: 1rem;
        font-weight: 700;
        color: var(--gw-ink);
        margin: 0;
    }

    .gw-section-desc {
        font-size: 0.8125rem;
        color: var(--gw-ink-muted);
        line-height: 1.55;
        margin: 0.25rem 0 0;
    }

    /* Stepper (matching GOWA Create Blast wizard) */
    .gw-stepper {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 1.25rem;
    }

    .gw-step {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--gw-ink-muted);
        background: none;
        border: none;
        padding: 0;
        cursor: pointer;
    }

    .gw-step.active {
        color: var(--gw-ink);
        font-weight: 700;
    }

    .gw-step.done {
        color: var(--gw-accent);
        font-weight: 600;
    }

    .gw-step-num {
        width: 26px;
        height: 26px;
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.75rem;
        font-weight: 700;
        background: var(--gw-surface-muted);
        border: 1px solid var(--gw-border);
        color: var(--gw-ink-muted);
    }

    .gw-step.active .gw-step-num {
        background: var(--gw-accent);
        border-color: var(--gw-accent);
        color: #ffffff;
    }

    .gw-step.done .gw-step-num {
        background: var(--gw-accent-soft);
        border-color: var(--gw-accent-soft);
        color: var(--gw-accent-soft-ink);
    }

    /* Form Controls */
    .gw-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 1.125rem;
    }

    .gw-span-full {
        grid-column: 1 / -1;
    }

    .gw-field {
        display: flex;
        flex-direction: column;
        gap: 0.375rem;
    }

    .gw-label {
        font-size: 0.8125rem;
        font-weight: 600;
        color: var(--gw-ink);
    }

    .gw-req {
        color: var(--gw-danger);
    }

    .gw-input,
    .gw-select,
    .gw-textarea {
        width: 100%;
        padding: 0.625rem 0.875rem;
        border-radius: var(--gw-radius-sm);
        border: 1px solid var(--gw-border-strong);
        background: var(--gw-surface);
        color: var(--gw-ink);
        font-size: 0.875rem;
        line-height: 1.5;
        outline: none;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .gw-input::placeholder,
    .gw-textarea::placeholder {
        color: var(--gw-ink-muted);
    }

    .gw-input:focus,
    .gw-select:focus,
    .gw-textarea:focus {
        border-color: var(--gw-accent);
        box-shadow: 0 0 0 3px var(--gw-accent-soft);
    }

    .gw-textarea {
        resize: vertical;
        min-height: 120px;
    }

    .gw-file {
        width: 100%;
        padding: 0.6rem 0.875rem;
        border-radius: 9999px;
        border: 1px solid var(--gw-border-strong);
        background: var(--gw-surface);
        color: var(--gw-ink-muted);
        font-size: 0.85rem;
        cursor: pointer;
    }

    .gw-file:hover {
        border-color: var(--gw-accent);
    }

    .gw-help {
        font-size: 0.75rem;
        color: var(--gw-ink-muted);
        line-height: 1.45;
        margin: 0;
    }

    /* Segmented Toggle */
    .gw-segmented {
        display: inline-flex;
        padding: 4px;
        border-radius: 9999px;
        background: var(--gw-surface-muted);
        border: 1px solid var(--gw-border);
        gap: 4px;
    }

    .gw-seg-btn {
        padding: 6px 14px;
        border-radius: 9999px;
        border: none;
        background: transparent;
        color: var(--gw-ink-muted);
        font-size: 0.8125rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .gw-seg-btn.active {
        background: var(--gw-surface);
        color: var(--gw-ink);
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
    }

    /* Pill Buttons */
    .gw-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        padding: 0.55rem 1.125rem;
        border-radius: 9999px;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        border: 1px solid transparent;
        transition: background-color 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
    }

    .gw-btn:disabled {
        opacity: 0.48;
        cursor: not-allowed;
    }

    .gw-btn-primary {
        background: var(--gw-accent);
        color: #ffffff;
    }

    .gw-btn-primary:hover:not(:disabled) {
        background: var(--gw-accent-hover);
    }

    .gw-btn-outline {
        background: var(--gw-surface);
        border-color: var(--gw-border-strong);
        color: var(--gw-ink);
    }

    .gw-btn-outline:hover:not(:disabled) {
        background: var(--gw-surface-muted);
    }

    .gw-tag {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 600;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        background: var(--gw-accent-soft);
        color: var(--gw-accent-soft-ink);
        border: none;
        cursor: pointer;
    }

    .gw-banner {
        padding: 0.75rem 1rem;
        border-radius: var(--gw-radius-sm);
        font-size: 0.8125rem;
        border: 1px solid var(--gw-border);
        background: var(--gw-surface-muted);
        color: var(--gw-ink);
    }

    .gw-banner-warn {
        border-color: rgba(217, 119, 6, 0.35);
        background: var(--gw-warning-soft);
        color: var(--gw-ink);
    }

    .gw-banner-accent {
        border-color: rgba(14, 116, 144, 0.28);
        background: var(--gw-accent-soft);
        color: var(--gw-accent-soft-ink);
    }

    .gw-stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 0.875rem;
    }

    .gw-stat-box {
        padding: 0.875rem 1rem;
        border-radius: var(--gw-radius-sm);
        border: 1px solid var(--gw-border);
        background: var(--gw-surface-muted);
    }

    .gw-stat-label {
        font-size: 0.72rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--gw-ink-muted);
    }

    .gw-stat-value {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--gw-ink);
        margin-top: 2px;
    }

    .gw-check-row {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.84rem;
        color: var(--gw-ink);
        cursor: pointer;
    }

    .gw-check-row input[type="checkbox"] {
        width: 16px;
        height: 16px;
        accent-color: var(--gw-accent);
        cursor: pointer;
    }

    .gw-code {
        display: block;
        padding: 0.875rem 1rem;
        border-radius: var(--gw-radius-sm);
        background: #0f172a;
        color: #7dd3fc;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 0.78rem;
        overflow-x: auto;
        line-height: 1.6;
    }

    .gw-preview-bubble {
        max-width: 440px;
        padding: 0.75rem 1rem;
        border-radius: 12px;
        border-top-right-radius: 3px;
        background: #d9fdd3;
        color: #111b21;
        font-size: 0.875rem;
        line-height: 1.5;
        white-space: pre-wrap;
        word-break: break-word;
        box-shadow: 0 1px 1px rgba(15, 23, 42, 0.12);
    }

    .dark .gw-preview-bubble {
        background: #005c4b;
        color: #e9edef;
    }

    .gw-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.83rem;
    }

    .gw-table th {
        text-align: left;
        padding: 0.7rem 0.875rem;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--gw-ink-muted);
        border-bottom: 1px solid var(--gw-border);
        background: var(--gw-surface-muted);
    }

    .gw-table td {
        padding: 0.75rem 0.875rem;
        border-bottom: 1px solid var(--gw-border);
        color: var(--gw-ink);
    }

    .gw-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 9999px;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.02em;
    }

    .gw-badge-ok {
        background: var(--gw-success-soft);
        color: var(--gw-success);
    }

    .gw-badge-warn {
        background: var(--gw-warning-soft);
        color: var(--gw-warning);
    }

    .gw-badge-err {
        background: var(--gw-danger-soft);
        color: var(--gw-danger);
    }

    .gw-badge-info {
        background: var(--gw-accent-soft);
        color: var(--gw-accent-soft-ink);
    }

    /* Compact Shared-Inbox-style two-card locked-viewport workspace */
    .fi-main:has(.gw-split-root) {
        max-width: 100% !important;
        padding-inline: 1.25rem !important;
    }

    .fi-page:has(.gw-split-root) .fi-page-header-main-ctn,
    .fi-page:has(.gw-split-root) .fi-page-content {
        gap: 0.65rem !important;
        padding-top: 0.65rem !important;
        padding-bottom: 0.65rem !important;
    }

    .fi-page:has(.gw-split-root) .fi-header-heading {
        font-size: 1.3rem !important;
    }

    .gw-split-root {
        --gc-card: #ffffff;
        --gc-canvas: #ffffff;
        --gc-muted-bg: #f4f7f9;
        --gc-hover: #f5f9fb;
        --gc-active: #e2f1f8;
        --gc-border: #e2e8f0;
        --gc-border-strong: #cbd5e1;
        --gc-ink: #0f172a;
        --gc-muted: #64748b;
        --gc-accent: #0e7490;
        --gc-accent-hover: #0c627a;
        --gc-accent-soft: #d9eef5;
        --gc-accent-ink: #0b5d73;
        --gc-danger: #dc2626;
        color: var(--gc-ink);
    }

    .dark .gw-split-root {
        --gc-card: #141e24;
        --gc-canvas: #10191e;
        --gc-muted-bg: #1b2830;
        --gc-hover: #1b2830;
        --gc-active: #1c3a47;
        --gc-border: #25343d;
        --gc-border-strong: #334652;
        --gc-ink: #e8eff4;
        --gc-muted: #93a7b4;
        --gc-accent: #22a6c7;
        --gc-accent-hover: #35b8d9;
        --gc-accent-soft: rgba(34, 166, 199, 0.18);
        --gc-accent-ink: #7dd3e8;
        --gc-danger: #f87171;
    }

    .gw-split-grid {
        display: grid;
        grid-template-columns: 300px minmax(0, 1fr);
        gap: 14px;
        height: calc(100vh - 9.25rem);
        min-height: 440px;
        max-width: 100%;
        overflow: hidden;
    }

    .gw-split-grid-narrow {
        grid-template-columns: 248px minmax(0, 1fr);
    }

    @media (max-width: 960px) {
        .gw-split-grid,
        .gw-split-grid-narrow {
            grid-template-columns: 1fr;
            height: auto;
            overflow: visible;
        }
        .gw-split-left {
            max-height: 300px;
        }
        .gw-split-right {
            min-height: 440px;
        }
    }

    .gw-split-card {
        display: flex;
        flex-direction: column;
        min-height: 0;
        min-width: 0;
        background: var(--gc-card);
        border: 1px solid var(--gc-border);
        border-radius: 14px;
        overflow: hidden;
    }

    .gw-split-top {
        padding: 11px 12px;
        display: flex;
        flex-direction: column;
        gap: 7px;
        flex-shrink: 0;
        border-bottom: 1px solid var(--gc-border);
    }

    .gw-split-search {
        display: flex;
        align-items: center;
        gap: 7px;
        padding: 5px 11px;
        border-radius: 9999px;
        border: 1px solid var(--gc-border-strong);
        background: var(--gc-card);
        min-width: 0;
    }

    .gw-split-search input {
        width: 100%;
        min-width: 0;
        border: none;
        outline: none;
        background: transparent;
        font-size: 12.5px;
        color: var(--gc-ink);
    }

    .gw-split-search input::placeholder {
        color: var(--gc-muted);
    }

    .gw-split-list {
        flex: 1;
        min-height: 0;
        margin: 10px 12px 0;
        border: 1px solid var(--gc-border);
        border-radius: 12px;
        overflow-y: auto;
        overflow-x: hidden;
    }

    .gw-split-row {
        width: 100%;
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 8px 10px;
        border: none;
        border-bottom: 1px solid var(--gc-border);
        background: transparent;
        text-align: left;
        cursor: pointer;
        color: inherit;
        min-width: 0;
        transition: background 0.12s ease;
    }

    .gw-split-row:last-child {
        border-bottom: none;
    }

    .gw-split-row:hover {
        background: var(--gc-hover);
    }

    .gw-split-row.active {
        background: var(--gc-active);
    }

    .gw-split-row:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .gw-split-avatar {
        width: 30px;
        height: 30px;
        border-radius: 9999px;
        background: var(--gc-accent-soft);
        color: var(--gc-accent-ink);
        font-size: 12px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .gw-split-avatar.done {
        background: var(--gw-success-soft);
        color: var(--gw-success);
    }

    .gw-split-row-body {
        flex: 1;
        min-width: 0;
    }

    .gw-split-row-title {
        font-size: 12.5px;
        font-weight: 600;
        color: var(--gc-ink);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .gw-split-row-sub {
        font-size: 11px;
        color: var(--gc-muted);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .gw-split-count {
        min-width: 22px;
        height: 19px;
        padding: 0 6px;
        border-radius: 9999px;
        background: var(--gc-muted-bg);
        color: var(--gc-muted);
        font-size: 10.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .gw-split-row.active .gw-split-count {
        background: var(--gc-accent);
        color: #ffffff;
    }

    .gw-split-group-label {
        padding: 5px 10px;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--gc-muted);
        background: var(--gc-muted-bg);
        border-bottom: 1px solid var(--gc-border);
    }

    .gw-split-head {
        padding: 10px 14px;
        border-bottom: 1px solid var(--gc-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-shrink: 0;
        min-width: 0;
    }

    .gw-split-toolbar {
        padding: 7px 14px;
        border-bottom: 1px solid var(--gc-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 12px;
        flex-shrink: 0;
        min-width: 0;
    }

    .gw-split-frame {
        flex: 1;
        min-height: 0;
        margin: 10px 14px 8px;
        border: 1px solid var(--gc-border);
        border-radius: 12px;
        background: var(--gc-canvas);
        padding: 12px 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        overflow-y: auto;
        overflow-x: hidden;
    }

    .gw-split-foot {
        padding: 8px 14px;
        border-top: 1px solid var(--gc-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-shrink: 0;
        font-size: 11.5px;
        color: var(--gc-muted);
    }

    .gw-pill-select {
        min-width: 0;
        padding: 5px 10px;
        border-radius: 9999px;
        border: 1px solid var(--gc-border-strong);
        background: var(--gc-card);
        color: var(--gc-ink);
        font-size: 12px;
        outline: none;
        cursor: pointer;
    }

    .gw-pill-input {
        min-width: 0;
        padding: 5px 12px;
        border-radius: 9999px;
        border: 1px solid var(--gc-border-strong);
        background: var(--gc-card);
        color: var(--gc-ink);
        font-size: 12.5px;
        outline: none;
    }

    .gw-pill-input:focus,
    .gw-pill-select:focus {
        border-color: var(--gc-accent);
    }

    .gw-pill-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        padding: 5px 11px;
        border-radius: 9999px;
        border: 1px solid var(--gc-border-strong);
        background: var(--gc-card);
        color: var(--gc-ink);
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .gw-pill-btn:hover {
        background: var(--gc-hover);
    }

    .gw-pill-btn.active {
        background: var(--gc-accent-soft);
        border-color: var(--gc-accent);
        color: var(--gc-accent-ink);
    }

    .gw-pill-send {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 6px 15px;
        border-radius: 9999px;
        border: none;
        background: var(--gc-accent);
        color: #ffffff;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        flex-shrink: 0;
        text-decoration: none;
    }

    .gw-pill-send:hover:not(:disabled) {
        background: var(--gc-accent-hover);
    }

    .gw-pill-send:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .gw-mini-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 6px;
    }

    .gw-mini-stat {
        padding: 6px 8px;
        border-radius: 10px;
        border: 1px solid var(--gc-border);
        background: var(--gc-muted-bg);
        text-align: center;
    }

    .gw-mini-stat-val {
        font-size: 13px;
        font-weight: 700;
        color: var(--gc-ink);
        line-height: 1.2;
    }

    .gw-mini-stat-lbl {
        font-size: 10px;
        color: var(--gc-muted);
    }

    .gw-fill-textarea {
        flex: 1;
        min-height: 140px;
        width: 100%;
        padding: 10px 12px;
        border-radius: 10px;
        border: 1px solid var(--gc-border-strong);
        background: var(--gc-card);
        color: var(--gc-ink);
        font-size: 13px;
        line-height: 1.5;
        resize: none;
        outline: none;
    }

    .gw-fill-textarea:focus {
        border-color: var(--gc-accent);
    }

    /* Embedded Filament table locked inside right card */
    .gw-table-host {
        flex: 1;
        min-height: 0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .gw-table-host .fi-ta,
    .gw-table-host .fi-ta-ctn {
        flex: 1 1 auto;
        min-height: 0;
        height: 100%;
        display: flex;
        flex-direction: column;
        border: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        background: transparent !important;
        overflow: hidden;
    }

    .gw-table-host .fi-ta-ctn > :not(.fi-ta-content-ctn) {
        flex-shrink: 0;
    }

    .gw-table-host .fi-ta-content-ctn {
        flex: 1 1 auto;
        min-height: 0;
        overflow: auto !important;
        border-top: 1px solid var(--gc-border);
        border-bottom: 1px solid var(--gc-border);
    }

    .gw-table-host .fi-ta-header-cell {
        position: sticky;
        top: 0;
        z-index: 2;
        background: var(--gc-muted-bg) !important;
        padding-block: 0.48rem !important;
        font-size: 0.72rem !important;
        white-space: nowrap;
    }

    .gw-table-host .fi-ta-cell {
        padding-block: 0.42rem !important;
        font-size: 0.79rem !important;
    }

    .gw-table-host .fi-ta-row {
        height: auto !important;
    }

    /* Compact code snippet card with copy header */
    .gw-code-card {
        border: 1px solid #1e293b;
        border-radius: 12px;
        background: #0f172a;
        overflow: hidden;
        flex-shrink: 0;
    }

    .gw-code-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 7px 12px;
        background: #162235;
        border-bottom: 1px solid #24344c;
        font-size: 11.5px;
        font-weight: 600;
        color: #cbd5e1;
    }

    .gw-code-copy {
        padding: 3px 10px;
        border-radius: 9999px;
        border: 1px solid #334a66;
        background: #1e2f47;
        color: #e2e8f0;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .gw-code-copy:hover {
        background: #0e7490;
        border-color: #0e7490;
        color: #ffffff;
    }

    .gw-code-pre {
        margin: 0;
        padding: 12px 14px;
        overflow-x: auto;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 12px;
        line-height: 1.58;
        color: #e2e8f0;
        background: #0f172a;
        white-space: pre;
    }

    .gw-copy-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 7px 10px;
        border-radius: 10px;
        border: 1px solid var(--gc-border);
        background: var(--gc-muted-bg);
        min-width: 0;
    }

    .gw-copy-row code {
        flex: 1;
        min-width: 0;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 11.5px;
        color: var(--gc-accent-ink);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .gw-danger-link {
        background: none;
        border: none;
        color: var(--gw-danger);
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        padding: 3px 6px;
        border-radius: 6px;
    }

    .gw-danger-link:hover {
        background: var(--gw-danger-soft);
    }

    .gw-feature-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 8px;
    }

    .gw-feature-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 10px;
        border-radius: 10px;
        border: 1px solid var(--gc-border);
        background: var(--gc-muted-bg);
        font-size: 12.5px;
        color: var(--gc-ink);
    }

    .gw-feature-item.off {
        color: var(--gc-muted);
    }
</style>
