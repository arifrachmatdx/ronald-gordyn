{{-- Login overlay: rapi, responsif, fokus ke form --}}
{{-- Paksa light mode di halaman login agar teks form tidak hilang saat OS/browser dark --}}
<script>
    (function () {
        const forceLoginLight = () => {
            if (!document.querySelector('.rg-login-stage')) {
                return;
            }

            document.documentElement.classList.remove('dark');
            document.documentElement.style.colorScheme = 'light';
        };

        forceLoginLight();
        document.addEventListener('DOMContentLoaded', forceLoginLight);
        document.addEventListener('livewire:navigated', forceLoginLight);
    })();
</script>
<style>
    .fi-body:has(.rg-login-stage),
    .dark .fi-body:has(.rg-login-stage) {
        background: #efe6d8 !important;
        color-scheme: light !important;
    }

    .fi-simple-layout:has(.rg-login-stage) {
        position: relative;
        min-height: 100dvh;
        overflow-x: hidden;
        overflow-y: auto;
        display: flex;
        align-items: center;
        justify-content: center;
        background: transparent;
    }

    /* ===== Latar kain / gordyn ===== */
    .rg-login-stage {
        position: absolute;
        inset: 0;
        z-index: 0;
        pointer-events: none;
        background: linear-gradient(160deg, #2a1f12 0%, #5c4018 36%, #a3782f 68%, #d4b06a 100%);
    }

    .rg-login-stage__wash {
        position: absolute;
        inset: 0;
        background:
            radial-gradient(ellipse 90% 70% at 20% 20%, rgba(255, 236, 200, 0.28), transparent 55%),
            radial-gradient(ellipse 70% 60% at 90% 80%, rgba(255, 255, 255, 0.12), transparent 50%),
            linear-gradient(180deg, transparent 40%, rgba(20, 14, 8, 0.35) 100%);
    }

    .rg-login-stage__folds {
        position: absolute;
        inset: 0;
        display: flex;
        opacity: 0.45;
        mix-blend-mode: soft-light;
    }

    .rg-login-stage__folds span {
        flex: 1;
        background: linear-gradient(
            90deg,
            rgba(0, 0, 0, 0.28) 0%,
            rgba(255, 255, 255, 0.18) 45%,
            rgba(0, 0, 0, 0.22) 100%
        );
        transform-origin: top center;
        animation: rg-fold-sway 10s ease-in-out infinite;
    }

    .rg-login-stage__folds span:nth-child(2) { animation-delay: -1.2s; opacity: 0.85; }
    .rg-login-stage__folds span:nth-child(3) { animation-delay: -2.4s; opacity: 0.7; }
    .rg-login-stage__folds span:nth-child(4) { animation-delay: -0.6s; opacity: 0.9; }
    .rg-login-stage__folds span:nth-child(5) { animation-delay: -3s; opacity: 0.75; }
    .rg-login-stage__folds span:nth-child(6) { animation-delay: -1.8s; opacity: 0.8; }

    .rg-login-stage__orb {
        position: absolute;
        border-radius: 9999px;
        filter: blur(60px);
    }

    .rg-login-stage__orb--1 {
        width: 22rem; height: 22rem;
        top: -6rem; left: -4rem;
        background: rgba(255, 220, 160, 0.35);
        animation: rg-orb-float 12s ease-in-out infinite;
    }

    .rg-login-stage__orb--2 {
        width: 18rem; height: 18rem;
        bottom: -4rem; right: -2rem;
        background: rgba(255, 255, 255, 0.18);
        animation: rg-orb-float 14s ease-in-out infinite reverse;
    }

    .rg-login-stage__orb--3 {
        width: 12rem; height: 12rem;
        top: 40%; left: 55%;
        background: rgba(176, 125, 43, 0.35);
        animation: rg-orb-float 9s ease-in-out infinite;
    }

    /* ===== Kartu form ===== */
    .fi-simple-layout:has(.rg-login-stage) > .fi-simple-main-ctn {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        min-height: 100dvh;
        padding: clamp(1rem, 3vw, 2rem);
        box-sizing: border-box;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-simple-main {
        width: min(100%, 26rem) !important;
        max-width: none !important;
        background: transparent !important;
        box-shadow: none !important;
        border: none !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-simple-page {
        width: 100%;
        animation: rg-card-in 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-simple-page-content {
        width: 100%;
        box-sizing: border-box;
        padding: clamp(1.35rem, 3.5vw, 1.85rem) clamp(1.2rem, 3.5vw, 1.85rem);
        border-radius: clamp(1rem, 2.5vw, 1.25rem);
        background: rgba(255, 252, 247, 0.96) !important;
        border: 1px solid rgba(255, 255, 255, 0.55);
        box-shadow:
            0 1px 0 rgba(255, 255, 255, 0.65) inset,
            0 28px 60px -28px rgba(28, 18, 8, 0.55);
        backdrop-filter: blur(14px);
        color: #3a2a14 !important;
    }

    /* ===== Header rapi ===== */
    .fi-simple-layout:has(.rg-login-stage) .fi-simple-header {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 0.35rem;
        margin: 0 0 1.15rem;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-simple-header::before {
        content: 'RG';
        display: grid;
        place-items: center;
        width: 2.85rem;
        height: 2.85rem;
        margin-bottom: 0.35rem;
        border-radius: 0.85rem;
        font-weight: 800;
        font-size: 0.9rem;
        letter-spacing: 0.04em;
        color: #fff;
        background: linear-gradient(145deg, #8a5f20, #b07d2b 55%, #c99a3f);
        box-shadow: 0 10px 22px -10px rgba(176, 125, 43, 0.8);
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-simple-header-heading {
        margin: 0;
        font-size: clamp(1.15rem, 2.8vw, 1.35rem);
        font-weight: 800;
        letter-spacing: -0.02em;
        color: #3a2a14 !important;
        line-height: 1.25;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-simple-header-subheading {
        margin: 0;
        font-size: clamp(0.8rem, 2.2vw, 0.875rem);
        line-height: 1.45;
        color: #7a6a52 !important;
        max-width: 22rem;
    }

    /* ===== Form: jarak & lebar penuh ===== */
    .fi-simple-layout:has(.rg-login-stage) .fi-sc-form,
    .fi-simple-layout:has(.rg-login-stage) .fi-sc-has-gap {
        gap: 0.85rem !important;
        row-gap: 0.85rem !important;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-fo-field {
        width: 100%;
        gap: 0.35rem !important;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-fo-field-label-col,
    .fi-simple-layout:has(.rg-login-stage) .fi-fo-field-content-col {
        width: 100%;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-fo-field-label {
        margin: 0;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-fo-field-label-content,
    .dark .fi-simple-layout:has(.rg-login-stage) .fi-fo-field-label-content {
        font-size: 0.875rem;
        font-weight: 600;
        color: #3f2d12 !important;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-input-wrp,
    .dark .fi-simple-layout:has(.rg-login-stage) .fi-input-wrp {
        display: flex !important;
        align-items: center !important;
        width: 100%;
        min-height: 2.85rem;
        height: 2.85rem;
        border-radius: 0.75rem !important;
        border-color: rgba(176, 125, 43, 0.22) !important;
        background: #fff !important;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-input-wrp:focus-within {
        border-color: #b07d2b !important;
        box-shadow: 0 0 0 3px rgba(176, 125, 43, 0.16);
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-input-wrp-content-ctn {
        display: flex !important;
        align-items: center !important;
        width: 100%;
        height: 100%;
        min-height: 0;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-input,
    .fi-simple-layout:has(.rg-login-stage) .fi-input-wrp input,
    .dark .fi-simple-layout:has(.rg-login-stage) .fi-input,
    .dark .fi-simple-layout:has(.rg-login-stage) .fi-input-wrp input {
        display: block;
        width: 100%;
        height: 2.85rem !important;
        min-height: 2.85rem !important;
        margin: 0 !important;
        padding: 0 0.9rem !important;
        font-size: 0.95rem !important;
        line-height: 2.85rem !important;
        box-sizing: border-box;
        vertical-align: middle;
        color: #3a2a14 !important;
        -webkit-text-fill-color: #3a2a14 !important;
        caret-color: #3a2a14 !important;
        background: transparent !important;
        opacity: 1 !important;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-input::placeholder,
    .fi-simple-layout:has(.rg-login-stage) .fi-input-wrp input::placeholder,
    .dark .fi-simple-layout:has(.rg-login-stage) .fi-input::placeholder,
    .dark .fi-simple-layout:has(.rg-login-stage) .fi-input-wrp input::placeholder {
        color: #8a7a62 !important;
        -webkit-text-fill-color: #8a7a62 !important;
        opacity: 1 !important;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-input:-webkit-autofill,
    .fi-simple-layout:has(.rg-login-stage) .fi-input:-webkit-autofill:hover,
    .fi-simple-layout:has(.rg-login-stage) .fi-input:-webkit-autofill:focus,
    .dark .fi-simple-layout:has(.rg-login-stage) .fi-input:-webkit-autofill {
        -webkit-text-fill-color: #3a2a14 !important;
        box-shadow: 0 0 0 1000px #fff inset !important;
        transition: background-color 99999s ease-in-out 0s;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-input.fi-revealable {
        padding-right: 2.75rem !important;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-checkbox-input,
    .dark .fi-simple-layout:has(.rg-login-stage) .fi-checkbox-input {
        border-color: rgba(176, 125, 43, 0.45) !important;
        background: #fff !important;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-input-wrp-suffix,
    .fi-simple-layout:has(.rg-login-stage) .fi-input-wrp-actions {
        display: flex;
        align-items: center;
        height: 100%;
    }

    /* Checkbox sejajar rapi */
    .fi-simple-layout:has(.rg-login-stage) .fi-fo-field:has(.fi-checkbox-input) {
        display: flex;
        flex-direction: row;
        align-items: center;
        gap: 0.55rem !important;
        margin-top: 0.1rem;
        margin-bottom: 0.15rem;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-fo-field:has(.fi-checkbox-input) .fi-fo-field-label-col {
        order: 2;
        width: auto;
        flex: 1;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-fo-field:has(.fi-checkbox-input) .fi-fo-field-content-col {
        order: 1;
        width: auto;
        flex: 0 0 auto;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-fo-field:has(.fi-checkbox-input) .fi-fo-field-label-content,
    .dark .fi-simple-layout:has(.rg-login-stage) .fi-fo-field:has(.fi-checkbox-input) .fi-fo-field-label-content {
        font-weight: 500;
        color: #5c4c36 !important;
        font-size: 0.875rem;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-fo-field:has(.fi-checkbox-input) .fi-fo-field-label-required-mark {
        display: none;
    }

    /* Tombol */
    .fi-simple-layout:has(.rg-login-stage) .fi-sc-actions,
    .fi-simple-layout:has(.rg-login-stage) .fi-ac-btn-ctn {
        width: 100%;
        margin-top: 0.35rem;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-btn-primary {
        width: 100%;
        min-height: 2.85rem;
        font-size: 0.95rem !important;
        font-weight: 700 !important;
        letter-spacing: 0.01em;
        border-radius: 0.75rem !important;
        background: linear-gradient(180deg, #c08a35, #b07d2b) !important;
        color: #fff !important;
        box-shadow: 0 12px 24px -12px rgba(176, 125, 43, 0.75);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .fi-simple-layout:has(.rg-login-stage) .fi-btn-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 16px 28px -12px rgba(176, 125, 43, 0.85);
    }

    @keyframes rg-card-in {
        from { opacity: 0; transform: translateY(12px) scale(0.985); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }

    @keyframes rg-fold-sway {
        0%, 100% { transform: scaleX(1); }
        50% { transform: scaleX(1.04); }
    }

    @keyframes rg-orb-float {
        0%, 100% { transform: translate(0, 0); }
        50% { transform: translate(12px, -10px); }
    }

    /* Tablet+ */
    @media (min-width: 640px) {
        .fi-simple-layout:has(.rg-login-stage) .fi-simple-main {
            width: min(100%, 30rem) !important;
        }

        .fi-simple-layout:has(.rg-login-stage) .fi-simple-page-content {
            padding: 1.9rem 2rem 1.75rem;
        }
    }

    /* Desktop */
    @media (min-width: 1024px) {
        .fi-simple-layout:has(.rg-login-stage) .fi-simple-main {
            width: min(100%, 32rem) !important;
        }
    }

    /* Layar pendek: kurangi padding vertikal */
    @media (max-height: 720px) {
        .fi-simple-layout:has(.rg-login-stage) > .fi-simple-main-ctn {
            align-items: flex-start;
            padding-top: 1.25rem;
            padding-bottom: 1.25rem;
        }

        .fi-simple-layout:has(.rg-login-stage) .fi-simple-page-content {
            padding-top: 1.25rem;
            padding-bottom: 1.15rem;
        }

        .fi-simple-layout:has(.rg-login-stage) .fi-simple-header {
            margin-bottom: 0.9rem;
        }

        .fi-simple-layout:has(.rg-login-stage) .fi-simple-header::before {
            width: 2.5rem;
            height: 2.5rem;
            margin-bottom: 0.2rem;
        }
    }

    /* HP kecil */
    @media (max-width: 400px) {
        .fi-simple-layout:has(.rg-login-stage) > .fi-simple-main-ctn {
            padding: 0.75rem;
        }

        .fi-simple-layout:has(.rg-login-stage) .fi-simple-page-content {
            padding: 1.15rem 1rem 1.05rem;
            border-radius: 1rem;
        }

        .fi-simple-layout:has(.rg-login-stage) .fi-input-wrp,
        .fi-simple-layout:has(.rg-login-stage) .fi-input {
            min-height: 2.7rem !important;
            height: 2.7rem !important;
        }

        .fi-simple-layout:has(.rg-login-stage) .fi-input {
            line-height: 2.7rem !important;
        }
    }
</style>
