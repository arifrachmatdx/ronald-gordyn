{{-- Tema PD Ronald Gordyn (global ringan) + styling khusus Pemesanan --}}
<style>
    :root {
        --rg-gold: #b07d2b;
        --rg-gold-dark: #6b4a18;
        --rg-gold-soft: rgba(176, 125, 43, 0.12);
        --rg-radius: 1rem;
        --rg-shadow: 0 1px 2px rgba(74, 52, 19, 0.04), 0 8px 22px -14px rgba(74, 52, 19, 0.14);
    }

    /* ====== Penyempurnaan ringan komponen Filament ====== */
    .fi-section,
    .fi-wi-stats-overview-stat,
    .fi-ta-ctn,
    .fi-modal-window,
    .fi-fo-tabs,
    .fi-in-entry-wrp {
        border-radius: var(--rg-radius) !important;
    }

    .fi-section {
        box-shadow: var(--rg-shadow);
    }

    .fi-section-header-description,
    .fi-header-subheading {
        font-size: 0.875rem !important;
        line-height: 1.45 !important;
        color: #6b5a3e !important;
        max-width: 42rem;
    }

    .dark .fi-section-header-description,
    .dark .fi-header-subheading {
        color: #c4b39a !important;
    }

    .fi-wi-stats-overview-stat {
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        box-shadow: var(--rg-shadow);
    }

    .fi-wi-stats-overview-stat:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px -14px rgba(176, 125, 43, 0.5);
    }

    .fi-header {
        margin-bottom: 0.35rem;
    }

    .fi-header-heading,
    .fi-section-header-heading {
        font-weight: 700;
        letter-spacing: -0.02em;
        font-size: 1.35rem;
    }

    .fi-section-header-heading {
        font-size: 1.05rem !important;
    }

    /* Role permissions: heading resource lebih jelas di dark mode */
    .fi-resource-edit-record-page .fi-fo-tabs .fi-section-header,
    .fi-resource-create-record-page .fi-fo-tabs .fi-section-header {
        border-bottom: 1px solid rgba(176, 125, 43, 0.22);
        margin-bottom: 0.35rem;
        padding-bottom: 0.45rem;
    }

    .fi-resource-edit-record-page .fi-fo-tabs .fi-section-header-heading,
    .fi-resource-create-record-page .fi-fo-tabs .fi-section-header-heading {
        color: var(--rg-gold) !important;
        font-size: 1rem !important;
    }

    .dark .fi-resource-edit-record-page .fi-fo-tabs .fi-section-header-heading,
    .dark .fi-resource-create-record-page .fi-fo-tabs .fi-section-header-heading {
        color: #e2b56a !important;
    }

    /* ====== Role permissions UI (modern + rapi) ====== */
    .rg-role-permissions {
        --rg-perm-border: rgba(176, 125, 43, 0.18);
        --rg-perm-surface: rgba(176, 125, 43, 0.06);
        --rg-perm-hover: rgba(176, 125, 43, 0.12);
        --rg-perm-active: rgba(176, 125, 43, 0.2);
    }

    .dark .rg-role-permissions {
        --rg-perm-border: rgba(226, 181, 106, 0.22);
        --rg-perm-surface: rgba(255, 255, 255, 0.03);
        --rg-perm-hover: rgba(226, 181, 106, 0.1);
        --rg-perm-active: rgba(226, 181, 106, 0.18);
    }

    .rg-role-permissions .fi-fo-tabs {
        border: none !important;
        box-shadow: none !important;
        background: transparent !important;
        padding: 0 !important;
    }

    .rg-role-permissions .fi-tabs-header {
        margin-bottom: 1rem;
        padding: 0.35rem;
        border-radius: 0.9rem;
        background: var(--rg-perm-surface);
        border: 1px solid var(--rg-perm-border);
    }

    .rg-role-permissions .fi-section {
        border: 1px solid var(--rg-perm-border) !important;
        background: var(--rg-perm-surface) !important;
        box-shadow: none !important;
        border-radius: 0.95rem !important;
        overflow: hidden;
        transition: border-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
    }

    .rg-role-permissions .fi-section:hover {
        border-color: rgba(176, 125, 43, 0.45) !important;
        box-shadow: 0 8px 24px -18px rgba(176, 125, 43, 0.55) !important;
    }

    .rg-role-permissions .fi-section-header {
        border-bottom: none !important;
        margin-bottom: 0 !important;
        padding: 0.85rem 1rem !important;
        cursor: pointer;
    }

    .rg-role-permissions .fi-section-header-heading {
        font-size: 0.95rem !important;
        font-weight: 700 !important;
        letter-spacing: -0.01em;
        color: #5c4520 !important;
    }

    .dark .rg-role-permissions .fi-section-header-heading {
        color: #f0d7a4 !important;
    }

    .rg-role-permissions .fi-section-header-description,
    .rg-role-permissions .rg-role-perm-count {
        font-size: 0.75rem !important;
        font-weight: 600;
        letter-spacing: 0.02em;
        color: #8a734f !important;
        max-width: none !important;
    }

    .dark .rg-role-permissions .fi-section-header-description,
    .dark .rg-role-permissions .rg-role-perm-count {
        color: #cbb892 !important;
    }

    .rg-role-permissions .fi-section-content {
        padding: 0.35rem 0.85rem 0.95rem !important;
    }

    .rg-role-permissions .fi-fo-checkbox-list-actions {
        margin-bottom: 0.65rem !important;
        padding-bottom: 0.55rem;
        border-bottom: 1px dashed var(--rg-perm-border);
    }

    .rg-role-permissions .fi-fo-checkbox-list-actions .fi-link {
        font-size: 0.8rem;
        font-weight: 600;
    }

    .rg-role-permissions .fi-fo-checkbox-list-options {
        gap: 0.5rem !important;
    }

    .rg-role-permissions .fi-fo-checkbox-list-option {
        align-items: center !important;
        gap: 0.7rem !important;
        min-height: 2.65rem;
        padding: 0.55rem 0.75rem !important;
        border-radius: 0.75rem;
        border: 1px solid transparent;
        background: rgba(255, 255, 255, 0.55);
        transition: background 0.15s ease, border-color 0.15s ease, transform 0.12s ease;
    }

    .dark .rg-role-permissions .fi-fo-checkbox-list-option {
        background: rgba(0, 0, 0, 0.22);
    }

    .rg-role-permissions .fi-fo-checkbox-list-option:hover {
        background: var(--rg-perm-hover);
        border-color: var(--rg-perm-border);
    }

    .rg-role-permissions .fi-fo-checkbox-list-option:has(.fi-checkbox-input:checked) {
        background: var(--rg-perm-active);
        border-color: rgba(176, 125, 43, 0.45);
    }

    .rg-role-permissions .fi-fo-checkbox-list-option .fi-checkbox-input {
        margin-top: 0 !important;
    }

    .rg-role-permissions .fi-fo-checkbox-list-option-label {
        font-size: 0.875rem !important;
        font-weight: 600 !important;
        line-height: 1.25 !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        color: #3f3118 !important;
    }

    .dark .rg-role-permissions .fi-fo-checkbox-list-option-label {
        color: #f5e7cc !important;
    }

    .fi-sidebar-nav {
        padding-top: 0.35rem;
    }

    .fi-sidebar-group {
        margin-bottom: 0.55rem;
    }

    .fi-sidebar-group-label {
        text-transform: none !important;
        letter-spacing: -0.01em !important;
        font-size: 0.8rem !important;
        font-weight: 700 !important;
        opacity: 1 !important;
        color: #5c4a2a !important;
        padding-inline: 0.65rem;
        margin-bottom: 0.2rem;
    }

    .dark .fi-sidebar-group-label {
        color: #d6c4a8 !important;
    }

    .fi-sidebar-item {
        margin-block: 0.12rem;
    }

    .fi-sidebar-item-button {
        border-radius: 0.65rem;
        padding-block: 0.55rem !important;
        gap: 0.65rem;
    }

    .fi-sidebar-item-label {
        font-size: 0.875rem;
        font-weight: 500;
    }

    .fi-sidebar-item-active .fi-sidebar-item-button {
        background: linear-gradient(90deg, rgba(176, 125, 43, 0.18), rgba(176, 125, 43, 0.06));
        font-weight: 600;
        box-shadow: inset 3px 0 0 var(--rg-gold);
    }

    .dark .fi-sidebar-item-active .fi-sidebar-item-button {
        background: linear-gradient(90deg, rgba(176, 125, 43, 0.28), rgba(176, 125, 43, 0.1));
    }

    .fi-sidebar-item-active .fi-sidebar-item-label {
        font-weight: 600;
        color: var(--rg-gold-dark);
    }

    .dark .fi-sidebar-item-active .fi-sidebar-item-label {
        color: #f5deb3;
    }

    .fi-btn {
        border-radius: 0.6rem;
        font-weight: 600;
    }

    .fi-ta-ctn {
        box-shadow: var(--rg-shadow);
        overflow: hidden;
    }

    .fi-ta-header-toolbar {
        padding-block: 0.65rem;
    }

    .fi-ta-empty-state-heading {
        font-size: 1.05rem !important;
        font-weight: 700 !important;
        letter-spacing: -0.01em;
    }

    .fi-ta-empty-state-description {
        font-size: 0.875rem !important;
        line-height: 1.5 !important;
        max-width: 28rem;
        margin-inline: auto;
        color: #6b5a3e !important;
    }

    .dark .fi-ta-empty-state-description {
        color: #c4b39a !important;
    }

    .fi-badge {
        border-radius: 0.5rem;
        font-weight: 600;
    }

    .rg-guide {
        display: block;
        margin-top: 0.35rem;
        padding: 0.65rem 0.85rem;
        border-radius: 0.75rem;
        background: var(--rg-gold-soft);
        border: 1px solid rgba(176, 125, 43, 0.18);
        color: #5c4a2a;
        font-size: 0.8125rem;
        line-height: 1.45;
    }

    .dark .rg-guide {
        background: rgba(176, 125, 43, 0.14);
        border-color: rgba(176, 125, 43, 0.28);
        color: #e8d5b5;
    }

    .rg-guide strong {
        color: var(--rg-gold-dark);
        font-weight: 700;
    }

    .dark .rg-guide strong {
        color: #f5deb3;
    }

    .rg-welcome__hint {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        margin-top: 0.65rem;
        padding: 0.35rem 0.7rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.28);
        color: #fff;
    }

    /* =========================================================
       Resource board (hero + kartu) — dipakai semua list resource
       ========================================================= */
    .rg-resource,
    .rg-orders {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .rg-resource__hero,
    .rg-orders__hero {
        position: relative;
        overflow: hidden;
        border-radius: 1.25rem;
        padding: 1.35rem 1.5rem;
        color: #fff;
        background: linear-gradient(125deg, #3f2d12 0%, #7a5420 48%, #b07d2b 100%);
        box-shadow: 0 16px 36px -20px rgba(74, 52, 19, 0.55);
    }

    .rg-resource__hero::after,
    .rg-orders__hero::after {
        content: '';
        position: absolute;
        right: -2rem;
        top: -3rem;
        width: 12rem;
        height: 12rem;
        border-radius: 9999px;
        background: rgba(255, 255, 255, 0.12);
        filter: blur(2px);
        pointer-events: none;
    }

    .rg-resource__hero-title,
    .rg-orders__hero-title {
        margin: 0;
        font-size: 1.35rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        position: relative;
        z-index: 1;
    }

    .rg-resource__hero-desc,
    .rg-orders__hero-desc {
        margin: 0.35rem 0 0;
        max-width: 40rem;
        font-size: 0.875rem;
        color: rgba(255, 244, 224, 0.88);
        position: relative;
        z-index: 1;
        line-height: 1.45;
    }

    .rg-resource__hero-desc b,
    .rg-orders__hero-desc b {
        color: #fff;
        font-weight: 600;
    }

    .rg-resource__board,
    .rg-orders__board {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.75rem;
    }

    @media (min-width: 768px) {
        .rg-resource__board {
            grid-template-columns: repeat(var(--rg-board-cols, 3), minmax(0, 1fr));
        }

        .rg-orders__board {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    .rg-resource__card,
    .rg-orders__card {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        padding: 1rem 1.1rem;
        border-radius: 1rem;
        background: #fff;
        border: 1px solid rgba(176, 125, 43, 0.14);
        box-shadow: var(--rg-shadow);
        position: relative;
        overflow: hidden;
    }

    .dark .rg-resource__card,
    .dark .rg-orders__card {
        background: rgba(255, 255, 255, 0.04);
        border-color: rgba(255, 255, 255, 0.1);
        box-shadow: none;
    }

    .rg-resource__card::before,
    .rg-orders__card::before {
        content: '';
        position: absolute;
        inset-block: 0;
        inset-inline-start: 0;
        width: 4px;
        background: var(--rg-gold);
    }

    .rg-resource__card--wait::before,
    .rg-resource__card--warning::before,
    .rg-orders__card--wait::before { background: #d97706; }

    .rg-resource__card--done::before,
    .rg-resource__card--success::before,
    .rg-orders__card--done::before { background: #059669; }

    .rg-resource__card--type::before,
    .rg-resource__card--info::before,
    .rg-orders__card--type::before { background: #0284c7; }

    .rg-resource__card--danger::before { background: #e11d48; }
    .rg-resource__card--primary::before { background: var(--rg-gold); }

    .rg-resource__card-label,
    .rg-orders__card-label {
        font-size: 0.75rem;
        font-weight: 600;
        color: #6b5a3e;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .dark .rg-resource__card-label,
    .dark .rg-orders__card-label {
        color: #d6c4a8;
    }

    .rg-resource__card-value,
    .rg-orders__card-value {
        font-size: 1.75rem;
        font-weight: 800;
        line-height: 1;
        color: #3f2d12;
        letter-spacing: -0.03em;
    }

    .dark .rg-resource__card-value,
    .dark .rg-orders__card-value {
        color: #fff7ed;
    }

    .rg-resource__card-meta,
    .rg-orders__card-meta {
        font-size: 0.8rem;
        color: #7a6a52;
    }

    .dark .rg-resource__card-meta,
    .dark .rg-orders__card-meta {
        color: #b9a88c;
    }

    /* Semua list resource: sembunyikan heading ganda + tabel konsisten */
    .fi-resource-list-records-page:has(.rg-resource) .fi-header-heading,
    .fi-resource-list-records-page:has(.rg-orders) .fi-header-heading {
        display: none;
    }

    .fi-resource-list-records-page .fi-ta-ctn {
        border: 1px solid rgba(176, 125, 43, 0.14);
        background: #fffefb;
    }

    .dark .fi-resource-list-records-page .fi-ta-ctn {
        border-color: rgba(255, 255, 255, 0.1);
        background: rgba(255, 255, 255, 0.03);
    }

    .fi-resource-list-records-page .fi-ta-header-toolbar {
        background: linear-gradient(180deg, #faf6ef 0%, #fff 100%);
        border-bottom: 1px solid rgba(176, 125, 43, 0.1);
    }

    .dark .fi-resource-list-records-page .fi-ta-header-toolbar {
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.05) 0%, rgba(255, 255, 255, 0.02) 100%);
        border-bottom-color: rgba(255, 255, 255, 0.08);
    }

    .fi-resource-list-records-page .fi-ta-header-cell {
        background: #f7f1e6 !important;
        font-size: 0.72rem !important;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        color: #6b5a3e !important;
    }

    .dark .fi-resource-list-records-page .fi-ta-header-cell {
        background: rgba(255, 255, 255, 0.05) !important;
        color: #c4b39a !important;
    }

    .fi-resource-list-records-page .fi-ta-row:hover {
        background: rgba(176, 125, 43, 0.05) !important;
    }

    .dark .fi-resource-list-records-page .fi-ta-row:hover {
        background: rgba(176, 125, 43, 0.12) !important;
    }

    /* ====== Banner sambutan dashboard ====== */
    .rg-welcome {
        position: relative;
        overflow: hidden;
        border-radius: 1.25rem;
        padding: 1.75rem;
        color: #fff;
        background: linear-gradient(120deg, #4a3413 0%, #7a5420 42%, #b07d2b 78%, #c99a3f 100%);
        box-shadow: 0 18px 40px -22px rgba(74, 52, 19, 0.65);
    }

    @media (min-width: 640px) {
        .rg-welcome { padding: 2.25rem; }
    }

    .rg-welcome__glow {
        position: absolute;
        border-radius: 9999px;
        filter: blur(40px);
        pointer-events: none;
    }

    .rg-welcome__glow--1 {
        width: 16rem; height: 16rem;
        top: -5rem; right: -3rem;
        background: rgba(255, 255, 255, 0.16);
    }

    .rg-welcome__glow--2 {
        width: 13rem; height: 13rem;
        bottom: -6rem; right: 7rem;
        background: rgba(255, 236, 200, 0.14);
    }

    .rg-welcome__row {
        position: relative;
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    @media (min-width: 768px) {
        .rg-welcome__row {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
        }
    }

    .rg-welcome__left {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .rg-mark {
        flex-shrink: 0;
        display: grid;
        place-items: center;
        width: 3.5rem;
        height: 3.5rem;
        border-radius: 1rem;
        font-weight: 800;
        font-size: 1.15rem;
        letter-spacing: 0.02em;
        color: #fff;
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.28);
        backdrop-filter: blur(6px);
    }

    .rg-date {
        font-size: 0.8rem;
        font-weight: 500;
        color: rgba(255, 244, 224, 0.85);
        margin: 0 0 0.15rem;
    }

    .rg-greeting {
        font-size: 1.5rem;
        line-height: 1.2;
        font-weight: 700;
        margin: 0;
    }

    @media (min-width: 640px) {
        .rg-greeting { font-size: 1.75rem; }
    }

    .rg-desc {
        margin: 0.4rem 0 0;
        max-width: 34rem;
        font-size: 0.875rem;
        color: rgba(255, 244, 224, 0.82);
    }

    .rg-desc b { color: #fff; font-weight: 600; }

    .rg-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 0.6rem;
    }

    .rg-chip {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.7rem 1rem;
        border-radius: 0.85rem;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(6px);
        min-width: 9rem;
    }

    .rg-chip__num {
        font-size: 1.4rem;
        font-weight: 800;
        line-height: 1;
    }

    .rg-chip__label {
        font-size: 0.72rem;
        line-height: 1.15;
        color: rgba(255, 244, 224, 0.85);
    }

    /* ====== Tabel rincian biaya produksi ====== */
    .rg-price-breakdown {
        width: 100%;
    }

    .rg-price-breakdown__empty {
        padding: 1.25rem 1rem;
        border-radius: 0.85rem;
        border: 1px dashed rgba(176, 125, 43, 0.35);
        background: rgba(176, 125, 43, 0.05);
        text-align: center;
    }

    .rg-price-breakdown__empty p {
        margin: 0;
        font-size: 0.875rem;
        color: #6b7280;
    }

    .dark .rg-price-breakdown__empty p {
        color: #9ca3af;
    }

    .rg-price-breakdown__card {
        overflow: hidden;
        border-radius: var(--rg-radius);
        border: 1px solid rgba(176, 125, 43, 0.18);
        background: #fff;
        box-shadow: 0 1px 2px rgba(74, 52, 19, 0.04), 0 8px 20px -14px rgba(74, 52, 19, 0.12);
    }

    .dark .rg-price-breakdown__card {
        background: rgba(255, 255, 255, 0.03);
        border-color: rgba(255, 255, 255, 0.1);
    }

    .rg-price-breakdown__header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.85rem 1rem;
        border-bottom: 1px solid rgba(176, 125, 43, 0.15);
        background: linear-gradient(90deg, rgba(176, 125, 43, 0.08), rgba(176, 125, 43, 0.02));
    }

    .dark .rg-price-breakdown__header {
        background: linear-gradient(90deg, rgba(176, 125, 43, 0.14), rgba(176, 125, 43, 0.04));
    }

    .rg-price-breakdown__title {
        margin: 0;
        font-size: 0.9rem;
        font-weight: 700;
        color: #3f2d12;
        letter-spacing: -0.01em;
    }

    .dark .rg-price-breakdown__title {
        color: #f3e8d4;
    }

    .rg-price-breakdown__badge {
        display: inline-flex;
        align-items: center;
        padding: 0.2rem 0.55rem;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--rg-gold-dark);
        background: rgba(176, 125, 43, 0.14);
        border: 1px solid rgba(176, 125, 43, 0.22);
        white-space: nowrap;
    }

    .dark .rg-price-breakdown__badge {
        color: #f5deb3;
    }

    .rg-price-breakdown__scroll {
        overflow-x: auto;
    }

    .rg-price-breakdown__table {
        width: 100%;
        min-width: 40rem;
        border-collapse: collapse;
        font-size: 0.84rem;
    }

    .rg-price-breakdown__table thead th {
        padding: 0.7rem 0.85rem;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #6b7280;
        background: #f9fafb;
        border-bottom: 1px solid #e5e7eb;
        white-space: nowrap;
    }

    .dark .rg-price-breakdown__table thead th {
        color: #9ca3af;
        background: rgba(255, 255, 255, 0.04);
        border-bottom-color: rgba(255, 255, 255, 0.08);
    }

    .rg-price-breakdown__table tbody td {
        padding: 0.75rem 0.85rem;
        border-bottom: 1px solid #f3f4f6;
        vertical-align: middle;
    }

    .dark .rg-price-breakdown__table tbody td {
        border-bottom-color: rgba(255, 255, 255, 0.06);
    }

    .rg-price-breakdown__table tbody tr:nth-child(even) td {
        background: rgba(176, 125, 43, 0.03);
    }

    .rg-price-breakdown__table tbody tr:hover td {
        background: rgba(176, 125, 43, 0.07);
    }

    .rg-price-breakdown__col-no {
        width: 2.5rem;
        text-align: center;
        color: #9ca3af;
        font-weight: 600;
        font-size: 0.78rem;
    }

    .rg-price-breakdown__col-name {
        text-align: left;
        font-weight: 600;
        color: #111827;
        min-width: 12rem;
    }

    .dark .rg-price-breakdown__col-name {
        color: #f9fafb;
    }

    .rg-price-breakdown__col-num {
        text-align: right;
        white-space: nowrap;
    }

    .rg-price-breakdown__qty {
        display: inline-block;
        padding: 0.15rem 0.45rem;
        border-radius: 0.45rem;
        font-size: 0.78rem;
        font-weight: 600;
        color: #374151;
        background: #f3f4f6;
    }

    .rg-price-breakdown__qty--total {
        color: #7c4a12;
        background: rgba(176, 125, 43, 0.12);
    }

    .dark .rg-price-breakdown__qty {
        color: #e5e7eb;
        background: rgba(255, 255, 255, 0.08);
    }

    .rg-price-breakdown__money {
        font-variant-numeric: tabular-nums;
        color: #4b5563;
    }

    .rg-price-breakdown__money--strong {
        font-weight: 700;
        color: #111827;
    }

    .rg-price-breakdown__money--highlight {
        font-size: 0.95rem;
        font-weight: 800;
        color: var(--rg-gold-dark);
    }

    .rg-price-breakdown__money--grand {
        font-size: 1rem;
        font-weight: 800;
        color: #111827;
    }

    .dark .rg-price-breakdown__money {
        color: #d1d5db;
    }

    .dark .rg-price-breakdown__money--strong,
    .dark .rg-price-breakdown__money--grand {
        color: #fff;
    }

    .dark .rg-price-breakdown__money--highlight {
        color: #f5deb3;
    }

    .rg-price-breakdown__table tfoot td {
        padding: 0.8rem 0.85rem;
        border-top: 2px solid rgba(176, 125, 43, 0.2);
        background: #faf8f5;
    }

    .dark .rg-price-breakdown__table tfoot td {
        background: rgba(255, 255, 255, 0.04);
        border-top-color: rgba(176, 125, 43, 0.25);
    }

    .rg-price-breakdown__foot-label {
        text-align: right;
        font-size: 0.82rem;
        font-weight: 600;
        color: #4b5563;
    }

    .dark .rg-price-breakdown__foot-label {
        color: #d1d5db;
    }

    .rg-price-breakdown__foot-row--grand td {
        background: linear-gradient(90deg, rgba(176, 125, 43, 0.1), rgba(176, 125, 43, 0.03)) !important;
    }

    .rg-shortage-alert {
        margin-bottom: 1rem;
        padding: 1rem 1.1rem;
        border-radius: var(--rg-radius);
        border: 1px solid rgba(220, 38, 38, 0.25);
        background: linear-gradient(135deg, rgba(254, 226, 226, 0.9), rgba(254, 242, 242, 0.7));
    }

    .dark .rg-shortage-alert {
        border-color: rgba(248, 113, 113, 0.35);
        background: linear-gradient(135deg, rgba(127, 29, 29, 0.35), rgba(69, 10, 10, 0.25));
    }

    .rg-shortage-alert__header {
        display: flex;
        gap: 0.75rem;
        align-items: flex-start;
        margin-bottom: 0.85rem;
    }

    .rg-shortage-alert__icon {
        font-size: 1.25rem;
        line-height: 1;
    }

    .rg-shortage-alert__title {
        margin: 0;
        font-size: 0.95rem;
        font-weight: 700;
        color: #991b1b;
    }

    .dark .rg-shortage-alert__title {
        color: #fecaca;
    }

    .rg-shortage-alert__desc {
        margin: 0.25rem 0 0;
        font-size: 0.8rem;
        color: #7f1d1d;
        line-height: 1.45;
    }

    .dark .rg-shortage-alert__desc {
        color: #fca5a5;
    }

    .rg-shortage-alert__list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 0.55rem;
    }

    .rg-shortage-alert__item {
        padding: 0.65rem 0.75rem;
        border-radius: 0.65rem;
        background: rgba(255, 255, 255, 0.75);
        border: 1px solid rgba(220, 38, 38, 0.12);
    }

    .dark .rg-shortage-alert__item {
        background: rgba(0, 0, 0, 0.2);
        border-color: rgba(248, 113, 113, 0.15);
    }

    .rg-shortage-alert__info {
        display: flex;
        flex-direction: column;
        gap: 0.15rem;
        font-size: 0.8rem;
        color: #4b5563;
    }

    .rg-shortage-alert__info strong {
        color: #111827;
        font-size: 0.85rem;
    }

    .dark .rg-shortage-alert__info {
        color: #d1d5db;
    }

    .dark .rg-shortage-alert__info strong {
        color: #fff;
    }

    /* ====== Form pesanan pelanggan ====== */
    .rg-order-total-highlight .fi-fo-placeholder-content {
        font-size: 1.1rem;
        font-weight: 800;
        color: var(--rg-gold-dark);
        letter-spacing: -0.02em;
    }

    .dark .rg-order-total-highlight .fi-fo-placeholder-content {
        color: #f5deb3;
    }

    .rg-order-stock-hint {
        display: block;
        margin-top: 0.2rem;
        font-size: 0.72rem;
        font-weight: 500;
        color: #6b7280;
    }

    .dark .rg-order-stock-hint {
        color: #9ca3af;
    }

    .rg-order-payment {
        padding: 1rem 1.1rem;
        border-radius: var(--rg-radius);
        border: 1px solid rgba(176, 125, 43, 0.2);
        background: linear-gradient(135deg, rgba(250, 248, 245, 0.95), rgba(255, 255, 255, 0.9));
        margin-bottom: 0.5rem;
    }

    .dark .rg-order-payment {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.06), rgba(255, 255, 255, 0.02));
        border-color: rgba(176, 125, 43, 0.25);
    }

    .rg-order-payment__total {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 0.75rem;
    }

    .rg-order-payment__label {
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #6b7280;
    }

    .rg-order-payment__amount {
        font-size: 1.35rem;
        font-weight: 800;
        color: var(--rg-gold-dark);
        letter-spacing: -0.02em;
    }

    .dark .rg-order-payment__amount {
        color: #f5deb3;
    }

    .rg-order-payment__grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.65rem;
        margin-bottom: 0.65rem;
    }

    .rg-order-payment__chip {
        padding: 0.65rem 0.75rem;
        border-radius: 0.65rem;
        background: rgba(255, 255, 255, 0.8);
        border: 1px solid rgba(176, 125, 43, 0.12);
    }

    .dark .rg-order-payment__chip {
        background: rgba(0, 0, 0, 0.2);
    }

    .rg-order-payment__chip--dp {
        border-color: rgba(176, 125, 43, 0.3);
        background: rgba(176, 125, 43, 0.08);
    }

    .rg-order-payment__chip-label {
        display: block;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #6b7280;
        margin-bottom: 0.2rem;
    }

    .rg-order-payment__chip-value {
        font-size: 0.95rem;
        font-weight: 700;
        color: #111827;
    }

    .dark .rg-order-payment__chip-value {
        color: #f9fafb;
    }

    .rg-order-payment__hint {
        margin: 0;
        font-size: 0.78rem;
        line-height: 1.45;
        color: #6b7280;
    }

    .dark .rg-order-payment__hint {
        color: #9ca3af;
    }

    .fi-resource-create-record-page .fi-fo-repeater-item,
    .fi-resource-edit-record-page .fi-fo-repeater-item {
        border-radius: 0.75rem !important;
        border-color: rgba(176, 125, 43, 0.15) !important;
        background: rgba(250, 248, 245, 0.5);
    }

    .dark .fi-resource-create-record-page .fi-fo-repeater-item,
    .dark .fi-resource-edit-record-page .fi-fo-repeater-item {
        background: rgba(255, 255, 255, 0.03);
    }

    /* ====== Tabel data resource (modern & rapi) ====== */
    .fi-ta-ctn {
        overflow: hidden;
        border: 1px solid rgba(176, 125, 43, 0.12);
        box-shadow: 0 1px 2px rgba(74, 52, 19, 0.04), 0 10px 24px -18px rgba(74, 52, 19, 0.18);
    }

    .dark .fi-ta-ctn {
        border-color: rgba(255, 255, 255, 0.1);
        box-shadow: none;
    }

    .fi-ta-table {
        font-size: 0.875rem;
    }

    .fi-ta-header-cell {
        font-size: 0.68rem !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #6b7280 !important;
        background: linear-gradient(180deg, #faf8f5 0%, #f5f2ec 100%) !important;
        border-bottom: 1px solid rgba(176, 125, 43, 0.15) !important;
    }

    .dark .fi-ta-header-cell {
        color: #c4b39a !important;
        background: rgba(255, 255, 255, 0.05) !important;
        border-bottom-color: rgba(255, 255, 255, 0.08) !important;
    }

    .fi-ta-row {
        transition: background-color 0.12s ease;
    }

    .fi-ta-row:nth-child(even) .fi-ta-cell {
        background: rgba(176, 125, 43, 0.025);
    }

    .dark .fi-ta-row:nth-child(even) .fi-ta-cell {
        background: rgba(255, 255, 255, 0.025);
    }

    .fi-ta-row:hover .fi-ta-cell {
        background: rgba(176, 125, 43, 0.07) !important;
    }

    .dark .fi-ta-row:hover .fi-ta-cell {
        background: rgba(176, 125, 43, 0.14) !important;
    }

    .fi-ta-cell {
        padding-top: 0.7rem !important;
        padding-bottom: 0.7rem !important;
        vertical-align: middle;
    }

    .fi-ta-text-item-label {
        font-weight: 600;
        color: #1f2937;
        letter-spacing: -0.01em;
    }

    .dark .fi-ta-text-item-label {
        color: #f3f4f6;
    }

    .dark .fi-ta-text-description {
        color: #a8a29e;
    }

    .dark .fi-wi-stats-overview-stat {
        background: rgba(255, 255, 255, 0.04);
        border-color: rgba(255, 255, 255, 0.1);
        box-shadow: none;
    }

    .dark .rg-dash__eyebrow,
    .dark .rg-dash__tip-icon {
        color: #f5deb3;
    }

    .dark .rg-dash__tip {
        background: rgba(176, 125, 43, 0.1);
        border-top-color: rgba(255, 255, 255, 0.08);
    }

    .dark .rg-order-payment__label,
    .dark .rg-order-payment__chip-label {
        color: #a8a29e;
    }

    .fi-ta-text-description {
        font-size: 0.75rem;
        margin-top: 0.15rem;
    }

    .fi-ta-actions {
        gap: 0.35rem;
    }

    .fi-ta-actions .fi-btn {
        font-size: 0.78rem;
        padding: 0.35rem 0.65rem;
    }

    .fi-ta-empty-state {
        padding: 2.5rem 1rem;
    }

    .fi-ta-empty-state-heading {
        font-weight: 700;
        letter-spacing: -0.01em;
    }

    /* ====== Dashboard ringkasan per role ====== */
    .rg-dash {
        overflow: hidden;
        border-radius: var(--rg-radius);
        border: 1px solid rgba(176, 125, 43, 0.16);
        background: #fff;
        box-shadow: var(--rg-shadow);
    }

    .dark .rg-dash {
        background: rgba(255, 255, 255, 0.03);
        border-color: rgba(255, 255, 255, 0.08);
    }

    .rg-dash__hero {
        padding: 1.15rem 1.25rem 1rem;
        background: linear-gradient(135deg, rgba(176, 125, 43, 0.1), rgba(176, 125, 43, 0.02) 55%, transparent);
        border-bottom: 1px solid rgba(176, 125, 43, 0.1);
    }

    .rg-dash__eyebrow {
        margin: 0 0 0.25rem;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: var(--rg-gold-dark);
        opacity: 0.85;
    }

    .rg-dash__title {
        margin: 0;
        font-size: 1.15rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: #3f2d12;
        line-height: 1.25;
    }

    .dark .rg-dash__title {
        color: #f5e6cc;
    }

    .rg-dash__desc {
        margin: 0.4rem 0 0;
        max-width: 40rem;
        font-size: 0.875rem;
        line-height: 1.5;
        color: #6b5a3e;
    }

    .dark .rg-dash__desc {
        color: #c4b39a;
    }

    .rg-dash__board {
        display: grid;
        grid-template-columns: repeat(var(--rg-dash-cols, 4), minmax(0, 1fr));
        gap: 0.75rem;
        padding: 1rem 1.15rem;
    }

    @media (max-width: 1024px) {
        .rg-dash__board {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .rg-dash__board {
            grid-template-columns: 1fr;
        }
    }

    .rg-dash__card {
        position: relative;
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        min-height: 6.5rem;
        padding: 0.95rem 1rem 0.9rem;
        border-radius: 0.85rem;
        border: 1px solid rgba(176, 125, 43, 0.12);
        background: #fbfaf7;
        overflow: hidden;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .rg-dash__card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 22px -16px rgba(74, 52, 19, 0.35);
    }

    .dark .rg-dash__card {
        background: rgba(255, 255, 255, 0.04);
        border-color: rgba(255, 255, 255, 0.08);
    }

    .rg-dash__card::before {
        content: '';
        position: absolute;
        inset-block: 0;
        inset-inline-start: 0;
        width: 3px;
        background: var(--rg-gold);
    }

    .rg-dash__card--wait::before,
    .rg-dash__card--warning::before { background: #d97706; }

    .rg-dash__card--done::before,
    .rg-dash__card--success::before { background: #059669; }

    .rg-dash__card--info::before { background: #0284c7; }

    .rg-dash__card--danger::before { background: #e11d48; }

    .rg-dash__card-label {
        font-size: 0.78rem;
        font-weight: 700;
        color: #6b5a3e;
        letter-spacing: -0.01em;
    }

    .dark .rg-dash__card-label {
        color: #d6c4a8;
    }

    .rg-dash__card-value {
        font-size: 1.65rem;
        font-weight: 800;
        line-height: 1.1;
        letter-spacing: -0.03em;
        color: #2a1e0c;
        font-variant-numeric: tabular-nums;
    }

    .dark .rg-dash__card-value {
        color: #fff7ed;
    }

    .rg-dash__card-meta {
        margin-top: auto;
        font-size: 0.78rem;
        line-height: 1.4;
        color: #7a6a52;
    }

    .dark .rg-dash__card-meta {
        color: #b9a88c;
    }

    .rg-dash__tip {
        display: flex;
        align-items: flex-start;
        gap: 0.65rem;
        padding: 0.85rem 1.15rem 1.05rem;
        border-top: 1px solid rgba(176, 125, 43, 0.1);
        background: rgba(176, 125, 43, 0.06);
    }

    .rg-dash__tip-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 1.5rem;
        height: 1.5rem;
        border-radius: 9999px;
        background: rgba(176, 125, 43, 0.18);
        color: var(--rg-gold-dark);
        font-size: 0.85rem;
        font-weight: 800;
        flex-shrink: 0;
        margin-top: 0.05rem;
    }

    .rg-dash__tip-text {
        margin: 0;
        font-size: 0.84rem;
        line-height: 1.5;
        color: #5c4a2a;
        font-weight: 500;
    }

    .dark .rg-dash__tip-text {
        color: #e8d5b5;
    }

    /* Judul tabel widget dashboard lebih ramah */
    .fi-wi-table .fi-section-header-heading {
        font-size: 1.05rem !important;
    }
</style>
