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
        font-size: 0.6875rem !important;
        letter-spacing: 0.06em !important;
        text-transform: uppercase !important;
        color: var(--gw-ink-muted) !important;
        font-weight: 600 !important;
    }

    .fi-sidebar-item-button {
        border-radius: 9999px !important;
        padding-inline: 0.875rem !important;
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
</style>
