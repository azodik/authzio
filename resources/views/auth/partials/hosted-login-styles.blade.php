{{-- Shared hosted-login surface. Page must set --primary and --bg. --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Syne:wght@500;600;700&display=swap" rel="stylesheet">
<style>
    @font-face {
        font-family: "Clash Display";
        src: url("/fonts/azodik/clash-display-500.woff2") format("woff2");
        font-weight: 500;
        font-style: normal;
        font-display: swap;
    }
    @font-face {
        font-family: "Clash Display";
        src: url("/fonts/azodik/clash-display-600.woff2") format("woff2");
        font-weight: 600;
        font-style: normal;
        font-display: swap;
    }
    @font-face {
        font-family: "Clash Display";
        src: url("/fonts/azodik/clash-display-700.woff2") format("woff2");
        font-weight: 700;
        font-style: normal;
        font-display: swap;
    }
    @font-face {
        font-family: "Figtree";
        src: url("/fonts/azodik/figtree-400.woff2") format("woff2");
        font-weight: 400;
        font-style: normal;
        font-display: swap;
    }
    @font-face {
        font-family: "Figtree";
        src: url("/fonts/azodik/figtree-500.woff2") format("woff2");
        font-weight: 500;
        font-style: normal;
        font-display: swap;
    }
    @font-face {
        font-family: "Figtree";
        src: url("/fonts/azodik/figtree-600.woff2") format("woff2");
        font-weight: 600;
        font-style: normal;
        font-display: swap;
    }
    :root, html.theme-light {
        --ink: #111827;
        --muted: #5b6572;
        --faint: #8b95a1;
        --paper: #ffffff;
        --line: #e5e7eb;
        --field: #f9fafb;
        --danger: #dc2626;
        --ok: #047857;
        --ring: color-mix(in srgb, var(--primary, #0F766E) 25%, transparent);
        --shadow-card: 0 1px 2px rgba(16, 24, 40, 0.05), 0 16px 40px -20px rgba(16, 24, 40, 0.22);
        --shadow-pop: 0 1px 2px rgba(16, 24, 40, 0.08);
        color-scheme: light;
    }
    html.theme-dark {
        --ink: #edf2ef;
        --muted: #a8b3ac;
        --faint: #7a8680;
        --paper: #151c19;
        --line: #2a3531;
        --field: #1c2622;
        --danger: #f97066;
        --ok: #47cd89;
        --ring: color-mix(in srgb, var(--primary, #0F766E) 40%, transparent);
        --shadow-card: 0 1px 2px rgba(0, 0, 0, 0.5), 0 20px 48px -20px rgba(0, 0, 0, 0.7);
        --shadow-pop: 0 1px 2px rgba(0, 0, 0, 0.55);
        color-scheme: dark;
    }
    html { color-scheme: light; }
    html.theme-dark { color-scheme: dark; }
    html.theme-preset-azodik {
        --ink: #0f172a;
        --muted: #64748b;
        --faint: #94a3b8;
        --paper: #ffffff;
        --line: #e2e8f0;
        --field: #ffffff;
        --bg: #f8fafc;
        --primary: #0f766e;
        --primary-foreground: #ffffff;
        --primary-hover: #115e59;
    }
    html.theme-dark.theme-preset-azodik {
        --ink: #f8fafc;
        --muted: #94a3b8;
        --faint: #64748b;
        --paper: #121a22;
        --line: #26313c;
        --field: #0b1116;
        --bg: #0b1116;
        --primary: #14e3c7;
        --primary-foreground: #0b1116;
        --primary-hover: #0dbfa5;
    }
    html.theme-preset-midnight {
        --ink: #11152f;
        --muted: #5b608a;
        --faint: #8b92c4;
        --paper: #ffffff;
        --line: #e0e3f5;
        --field: #f6f7ff;
    }
    html.theme-dark.theme-preset-midnight {
        --ink: #f4f6ff;
        --muted: #9aa3c7;
        --faint: #7f88b3;
        --paper: #11162a;
        --line: #222a49;
        --field: #171d35;
        --bg: #090c18;
        --primary: #818cf8;
        --primary-foreground: #090c18;
        --primary-hover: #6366f1;
    }
    html.theme-preset-ocean {
        --ink: #082032;
        --muted: #4d6980;
        --faint: #7fa0b3;
        --paper: #ffffff;
        --line: #d7e6f5;
        --field: #f3f9ff;
    }
    html.theme-dark.theme-preset-ocean {
        --ink: #f0f9ff;
        --muted: #93b4c6;
        --faint: #7fa0b3;
        --paper: #0c202b;
        --line: #173847;
        --field: #112b37;
        --bg: #06131a;
        --primary: #38bdf8;
        --primary-foreground: #06131a;
        --primary-hover: #0ea5e9;
    }
    html.theme-preset-forest {
        --ink: #0b2417;
        --muted: #4a6b5a;
        --faint: #7da08e;
        --paper: #ffffff;
        --line: #d5e8db;
        --field: #f3faf5;
    }
    html.theme-dark.theme-preset-forest {
        --ink: #f0fdf4;
        --muted: #93b4a2;
        --faint: #7da08e;
        --paper: #0e2118;
        --line: #1b3a2a;
        --field: #122b1f;
        --bg: #07130d;
        --primary: #34d399;
        --primary-foreground: #07130d;
        --primary-hover: #10b981;
    }
    html.theme-preset-sunset {
        --ink: #2a1308;
        --muted: #7c5a47;
        --faint: #a98470;
        --paper: #ffffff;
        --line: #f3dfcf;
        --field: #fffaf5;
    }
    html.theme-dark.theme-preset-sunset {
        --ink: #fff7ed;
        --muted: #b99786;
        --faint: #a98470;
        --paper: #24140c;
        --line: #3d2416;
        --field: #2b180e;
        --bg: #160c07;
        --primary: #fb923c;
        --primary-foreground: #160c07;
        --primary-hover: #f97316;
    }
    html.theme-preset-rose {
        --ink: #2b0b1a;
        --muted: #7d5364;
        --faint: #a27e8e;
        --paper: #ffffff;
        --line: #f3d9e5;
        --field: #fff7fb;
    }
    html.theme-dark.theme-preset-rose {
        --ink: #fdf2f8;
        --muted: #b990a3;
        --faint: #a27e8e;
        --paper: #241019;
        --line: #3d1d2d;
        --field: #2b131e;
        --bg: #160a10;
        --primary: #f472b6;
        --primary-foreground: #160a10;
        --primary-hover: #ec4899;
    }
    html.theme-preset-mono {
        --ink: #09090b;
        --muted: #71717a;
        --faint: #a1a1aa;
        --paper: #ffffff;
        --line: #e4e4e7;
        --field: #fafafa;
    }
    html.theme-dark.theme-preset-mono {
        --ink: #fafafa;
        --muted: #a1a1aa;
        --faint: #71717a;
        --paper: #18181b;
        --line: #2a2a2e;
        --field: #1f1f23;
        --bg: #09090b;
        --primary: #fafafa;
        --primary-foreground: #09090b;
        --primary-hover: #e4e4e7;
    }
    * { box-sizing: border-box; }
    body {
        margin: 0;
        min-height: 100vh;
        font-family: "Source Sans 3", system-ui, sans-serif;
        -webkit-font-smoothing: antialiased;
        text-rendering: optimizeLegibility;
        color: var(--ink);
        background: var(--bg, #f3f4f6);
    }
    .layout {
        min-height: 100vh;
        display: grid;
        grid-template-columns: minmax(240px, 38%) 1fr;
    }
    .layout--form-right {
        grid-template-columns: minmax(240px, 38%) 1fr;
    }
    .layout--form-left {
        grid-template-columns: 1fr minmax(240px, 38%);
    }
    .layout--form-left .brand { order: 2; }
    .layout--form-left .main { order: 1; }
    .layout--centered {
        grid-template-columns: 1fr;
    }
    .layout--centered .brand { display: none; }
    .layout--centered .mobile-brand { display: flex; }
    .layout--centered .main {
        min-height: 100vh;
        place-items: center;
    }
    .brand {
        position: relative;
        overflow: hidden;
        padding: 40px 36px;
        color: #fff;
        background:
            radial-gradient(120% 90% at 88% -12%, color-mix(in srgb, var(--primary, #0F766E) 55%, #fff) 0%, transparent 55%),
            linear-gradient(158deg, color-mix(in srgb, var(--primary, #0F766E) 82%, #000) 0%, var(--primary, #0F766E) 52%, color-mix(in srgb, var(--primary, #0F766E) 68%, #fff) 135%);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        animation: brand-in 520ms cubic-bezier(0.22, 1, 0.36, 1) both;
    }
    .brand::after {
        content: "";
        position: absolute;
        inset: auto -20% -30% 20%;
        height: 70%;
        background: radial-gradient(circle, rgba(255,255,255,0.16), transparent 65%);
        pointer-events: none;
    }
    .brand-top, .brand-bottom { position: relative; z-index: 1; }
    .brand-mark {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        object-fit: contain;
        background: rgba(255,255,255,0.16);
        display: grid;
        place-items: center;
        font-family: "Syne", sans-serif;
        font-weight: 700;
        font-size: 1.2rem;
        border: 1px solid rgba(255,255,255,0.22);
        box-shadow: 0 4px 12px -4px rgba(0,0,0,0.25), inset 0 1px 0 rgba(255,255,255,0.18);
    }
    .brand-mark img {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        object-fit: contain;
        background: #fff;
    }
    .brand--image {
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
    }
    .brand h2 {
        margin: 28px 0 0;
        font-family: "Syne", sans-serif;
        font-size: clamp(1.8rem, 3vw, 2.35rem);
        font-weight: 650;
        letter-spacing: -0.03em;
        line-height: 1.12;
        max-width: 12ch;
        text-wrap: balance;
    }
    .brand p {
        margin: 14px 0 0;
        max-width: 28ch;
        font-size: 0.95rem;
        line-height: 1.6;
        color: rgba(255,255,255,0.82);
    }
    .brand-bottom {
        font-size: 0.74rem;
        font-weight: 600;
        color: rgba(255,255,255,0.68);
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }
    .main {
        display: grid;
        place-items: center;
        padding: 48px 24px;
        background:
            radial-gradient(900px 480px at 72% -8%, color-mix(in srgb, var(--primary, #0F766E) 6%, transparent) 0%, transparent 60%),
            linear-gradient(180deg, color-mix(in srgb, var(--bg, #f3f4f6) 28%, var(--paper)) 0%, color-mix(in srgb, var(--bg, #f3f4f6) 68%, var(--paper)) 100%);
        animation: form-in 480ms 60ms cubic-bezier(0.22, 1, 0.36, 1) both;
    }
    .form-chrome {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        margin-bottom: 8px;
        min-height: 28px;
    }
    .locale-switch {
        position: relative;
        display: inline-flex;
        align-items: center;
    }
    .locale-switch > svg {
        position: absolute;
        left: 10px;
        width: 14px;
        height: 14px;
        color: var(--muted);
        pointer-events: none;
        z-index: 1;
    }
    .locale-trigger {
        appearance: none;
        border: 1px solid var(--line);
        background: var(--field);
        color: var(--ink);
        border-radius: 8px;
        font: inherit;
        font-size: 0.8rem;
        font-weight: 550;
        padding: 6px 28px 6px 30px;
        background-image: linear-gradient(45deg, transparent 50%, var(--muted) 50%), linear-gradient(135deg, var(--muted) 50%, transparent 50%);
        background-position: calc(100% - 14px) calc(50% - 2px), calc(100% - 9px) calc(50% - 2px);
        background-size: 5px 5px, 5px 5px;
        background-repeat: no-repeat;
        cursor: pointer;
        transition: border-color 160ms ease, box-shadow 160ms ease;
    }
    .locale-trigger:hover { border-color: color-mix(in srgb, var(--faint) 55%, var(--line)); }
    .locale-trigger:focus-visible {
        outline: none;
        border-color: var(--primary, #0F766E);
        box-shadow: 0 0 0 3px var(--ring);
    }
    .locale-menu {
        position: absolute;
        top: calc(100% + 6px);
        right: 0;
        z-index: 30;
        width: 200px;
        border: 1px solid var(--line);
        border-radius: 10px;
        background: var(--field);
        box-shadow: 0 14px 34px color-mix(in srgb, var(--ink) 16%, transparent);
        padding: 6px;
    }
    .locale-search-wrap {
        display: flex;
        align-items: center;
        gap: 6px;
        border-bottom: 1px solid var(--line);
        padding: 4px 4px 7px;
    }
    .locale-search-wrap svg {
        width: 14px;
        height: 14px;
        flex: none;
        color: var(--muted);
    }
    .locale-search {
        width: 100%;
        min-width: 0;
        border: 0;
        outline: none;
        background: transparent;
        color: var(--ink);
        font: inherit;
        font-size: 0.78rem;
    }
    .locale-options {
        max-height: 200px;
        overflow-y: auto;
        margin-top: 4px;
    }
    .locale-option {
        display: flex;
        width: 100%;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        border: 0;
        border-radius: 6px;
        background: transparent;
        color: var(--ink);
        padding: 7px 8px;
        font: inherit;
        font-size: 0.8rem;
        text-align: left;
        cursor: pointer;
    }
    .locale-option:hover,
    .locale-option[aria-selected="true"] {
        background: color-mix(in srgb, var(--primary, #0F766E) 8%, transparent);
    }
    .locale-option[aria-selected="true"] {
        color: var(--primary, #0F766E);
        font-weight: 600;
    }
    .locale-check {
        width: 14px;
        height: 14px;
        flex: none;
        opacity: 0;
    }
    .locale-option[aria-selected="true"] .locale-check {
        opacity: 1;
    }
    @keyframes brand-in {
        from { opacity: 0; transform: translateX(-10px); }
        to { opacity: 1; transform: none; }
    }
    @keyframes form-in {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: none; }
    }
    @media (prefers-reduced-motion: reduce) {
        .brand, .main { animation: none; }
        *, *::before, *::after { transition-duration: 0.01ms !important; }
    }
    .form-wrap {
        width: min(100%, 420px);
        background: var(--paper);
        border: 1px solid var(--line);
        border-radius: 18px;
        padding: 34px 32px;
        box-shadow: var(--shadow-card);
    }
    .mobile-brand {
        display: none;
        align-items: center;
        gap: 12px;
        margin-bottom: 28px;
    }
    .mobile-brand .mark {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: var(--primary, #0F766E);
        color: #fff;
        display: grid;
        place-items: center;
        font-family: "Syne", sans-serif;
        font-weight: 700;
        box-shadow: 0 2px 6px -2px color-mix(in srgb, var(--primary, #0F766E) 60%, transparent);
    }
    .mobile-brand .mark img {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        object-fit: contain;
    }
    .mobile-brand span {
        font-weight: 650;
        font-size: 0.95rem;
    }
    h1 {
        margin: 0;
        font-family: "Syne", sans-serif;
        font-size: 1.65rem;
        font-weight: 650;
        letter-spacing: -0.03em;
        line-height: 1.2;
    }
    .lede {
        margin: 8px 0 0;
        color: var(--muted);
        font-size: 0.95rem;
        line-height: 1.55;
    }
    .methods {
        display: flex;
        gap: 4px;
        margin: 26px 0 8px;
        padding: 4px;
        background: var(--field);
        border: 1px solid var(--line);
        border-radius: 12px;
    }
    .methods button {
        flex: 1 1 0;
        border: 0;
        background: none;
        padding: 8px 10px;
        border-radius: 9px;
        font: inherit;
        font-size: 0.88rem;
        font-weight: 600;
        color: var(--faint);
        cursor: pointer;
        white-space: nowrap;
        transition: color 160ms ease, background 160ms ease, box-shadow 160ms ease;
    }
    .methods button:hover { color: var(--ink); }
    .methods button:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px var(--ring);
    }
    .methods button.active {
        color: var(--ink);
        font-weight: 650;
        background: var(--paper);
        box-shadow: var(--shadow-pop), 0 0 0 1px color-mix(in srgb, var(--line) 70%, transparent);
    }
    .step { display: none; }
    .step.active { display: block; }
    .alert {
        margin-top: 16px;
        padding: 12px 14px 12px 17px;
        border-radius: 10px;
        font-size: 0.875rem;
        line-height: 1.45;
        border: 1px solid;
    }
    .alert.error {
        color: color-mix(in srgb, var(--danger) 78%, var(--ink));
        background: color-mix(in srgb, var(--danger) 8%, var(--paper));
        border-color: color-mix(in srgb, var(--danger) 30%, transparent);
        box-shadow: inset 3px 0 0 var(--danger);
    }
    .alert.ok {
        color: color-mix(in srgb, var(--ok) 82%, var(--ink));
        background: color-mix(in srgb, var(--ok) 9%, var(--paper));
        border-color: color-mix(in srgb, var(--ok) 30%, transparent);
        box-shadow: inset 3px 0 0 var(--ok);
    }
    .social { margin-top: 22px; display: grid; gap: 10px; }
    .divider {
        display: grid;
        grid-template-columns: 1fr auto 1fr;
        gap: 12px;
        align-items: center;
        margin: 20px 0 4px;
        color: var(--faint);
        font-size: 0.72rem;
        font-weight: 600;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }
    .divider::before, .divider::after {
        content: "";
        height: 1px;
        background: var(--line);
    }
    label.field {
        display: block;
        margin-top: 18px;
        font-size: 0.8rem;
        font-weight: 650;
        color: var(--ink);
    }
    label.field input {
        display: block;
        width: 100%;
        margin-top: 7px;
        border: 1px solid var(--line);
        background: var(--field);
        color: var(--ink);
        border-radius: 11px;
        padding: 12px 14px;
        font: inherit;
        font-size: 0.9375rem;
        outline: none;
        transition: border-color 160ms ease, box-shadow 160ms ease, background 160ms ease;
    }
    label.field input::placeholder { color: var(--faint); }
    label.field input:hover { border-color: color-mix(in srgb, var(--faint) 55%, var(--line)); }
    label.field input:focus {
        border-color: var(--primary, #0F766E);
        background: var(--paper);
        box-shadow: 0 0 0 3px var(--ring);
    }
    .hint {
        margin: 8px 0 0;
        font-size: 0.82rem;
        color: var(--muted);
        line-height: 1.45;
    }
    .row-links {
        display: flex;
        justify-content: flex-end;
        margin-top: 10px;
    }
    .row-links a, .meta a, .legal a, .text-link {
        color: var(--primary, #0F766E);
        font-weight: 650;
        text-decoration: none;
        border-radius: 4px;
        transition: color 160ms ease;
    }
    .row-links a:hover, .meta a:hover, .legal a:hover, .text-link:hover {
        text-decoration: underline;
    }
    .row-links a, .text-link { font-size: 0.84rem; }
    button.text-link, a.text-link {
        border: 0;
        background: none;
        padding: 0;
        cursor: pointer;
        font: inherit;
    }
    .legal {
        display: flex;
        gap: 10px;
        align-items: flex-start;
        margin-top: 16px;
        font-size: 0.8rem;
        color: var(--muted);
        line-height: 1.45;
    }
    .legal input[type="checkbox"] {
        width: 16px;
        height: 16px;
        margin-top: 2px;
        flex-shrink: 0;
        accent-color: var(--primary, #0F766E);
    }
    button.primary, a.primary {
        display: grid;
        place-items: center;
        width: 100%;
        margin-top: 22px;
        border: 0;
        border-radius: 11px;
        background: var(--primary, #0F766E);
        color: #fff;
        font: inherit;
        font-weight: 700;
        font-size: 0.95rem;
        padding: 13px 16px;
        min-height: 48px;
        cursor: pointer;
        text-decoration: none;
        box-shadow: 0 1px 2px rgba(16, 24, 40, 0.14), inset 0 1px 0 rgba(255, 255, 255, 0.14);
        transition: background 160ms ease, transform 160ms ease, box-shadow 160ms ease, opacity 160ms ease;
    }
    button.primary:hover, a.primary:hover {
        background: color-mix(in srgb, var(--primary, #0F766E) 88%, #000);
    }
    button.primary:active, a.primary:active {
        transform: translateY(1px);
        box-shadow: 0 1px 1px rgba(16, 24, 40, 0.1);
    }
    button.primary:focus-visible, a.primary:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px var(--ring), 0 1px 2px rgba(16, 24, 40, 0.14);
    }
    button.primary:disabled, a.primary:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        transform: none;
    }
    button.ghost, a.ghost {
        display: grid;
        place-items: center;
        width: 100%;
        margin-top: 10px;
        border: 1px solid var(--line);
        border-radius: 11px;
        background: transparent;
        color: var(--ink);
        font: inherit;
        font-weight: 600;
        font-size: 0.92rem;
        padding: 12px 16px;
        min-height: 46px;
        cursor: pointer;
        text-decoration: none;
        transition: background 160ms ease, border-color 160ms ease, transform 160ms ease, box-shadow 160ms ease;
    }
    button.ghost:hover, a.ghost:hover {
        background: var(--field);
        border-color: color-mix(in srgb, var(--faint) 45%, var(--line));
        transform: translateY(-1px);
        box-shadow: var(--shadow-pop);
    }
    button.ghost:active, a.ghost:active { transform: none; }
    button.ghost:focus-visible, a.ghost:focus-visible {
        outline: none;
        border-color: var(--primary, #0F766E);
        box-shadow: 0 0 0 3px var(--ring);
    }
    .footer {
        margin-top: 28px;
        display: grid;
        gap: 10px;
    }
    .meta {
        margin: 0;
        font-size: 0.875rem;
        color: var(--muted);
    }
    .fine {
        margin: 0;
        font-size: 0.72rem;
        color: var(--faint);
        letter-spacing: 0.01em;
    }
    .preview-badge {
        position: fixed;
        top: 14px;
        right: 14px;
        z-index: 5;
        background: #111827;
        color: #fff;
        font-size: 0.68rem;
        font-weight: 650;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        padding: 7px 10px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
    }
    .sr-only {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }
    @media (max-width: 860px) {
        .layout { grid-template-columns: 1fr; }
        .brand { display: none; }
        .mobile-brand { display: flex; }
        .main {
            padding: 28px 20px 40px;
            min-height: 100vh;
            align-content: start;
            place-items: stretch;
        }
        .form-wrap {
            width: 100%;
            max-width: 420px;
            margin: 0 auto;
            padding: 28px 22px;
        }
    }
    /* Unified hosted-auth shell */
    body {
        font-family: "Figtree", "Noto Sans Devanagari", system-ui, sans-serif;
    }
    .layout {
        display: block;
        min-height: 100vh;
    }
    .brand { display: none; }
    .layout--form-right,
    .layout--form-left {
        display: grid;
        min-height: 100vh;
        grid-template-columns: minmax(240px, 38%) 1fr;
    }
    .layout--form-left {
        grid-template-columns: 1fr minmax(240px, 38%);
    }
    .layout--form-right .brand,
    .layout--form-left .brand {
        display: flex;
    }
    .layout--form-right .mobile-brand,
    .layout--form-left .mobile-brand {
        display: none;
    }
    .layout--form-right .form-wrap::before,
    .layout--form-left .form-wrap::before {
        inset: 0;
    }
    .layout--form-left .brand { order: 2; }
    .layout--form-left .main { order: 1; }
    @media (max-width: 860px) {
        .layout--form-right,
        .layout--form-left {
            display: block;
        }
        .layout--form-right .brand,
        .layout--form-left .brand {
            display: none;
        }
        .layout--form-right .mobile-brand,
        .layout--form-left .mobile-brand {
            display: flex;
        }
        .layout--form-right .form-wrap::before,
        .layout--form-left .form-wrap::before {
            inset: 56px 0 0 0;
        }
    }
    .main {
        min-height: 100vh;
        min-height: 100dvh;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 16px 20px;
        background: radial-gradient(900px 420px at 50% -80px, color-mix(in srgb, var(--primary, #0F766E) 9%, transparent), transparent 70%);
    }
    .form-wrap:has(.methods) {
        min-height: 597px;
    }
    .form-wrap {
        position: relative;
        isolation: isolate;
        display: flex;
        flex-direction: column;
        width: min(100%, 440px);
        padding: 0 36px 28px;
        background: transparent;
        border: 0;
        border-radius: 0;
        box-shadow: none;
    }
    .form-wrap::before {
        content: "";
        position: absolute;
        inset: 56px 0 0 0;
        z-index: -1;
        border: 1px solid var(--line);
        border-radius: 20px;
        background: var(--paper);
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 16px 40px -20px rgba(15, 23, 42, 0.2);
    }
    html.theme-dark .form-wrap::before {
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.35), 0 20px 48px -20px rgba(0, 0, 0, 0.6);
    }
    .form-wrap > * {
        order: 2;
    }
    .mobile-brand {
        display: flex;
        order: 0;
        justify-content: center;
        gap: 10px;
        height: 56px;
        margin: 0;
    }
    .mobile-brand .mark,
    .mobile-brand .mark img {
        width: 40px;
        height: 40px;
        border-radius: 11px;
    }
    .mobile-brand .mark {
        display: grid;
        place-items: center;
        background: var(--primary, #0F766E);
        color: var(--primary-foreground, #fff);
        font-family: "Clash Display", "Figtree", sans-serif;
        font-size: 1.05rem;
        font-weight: 600;
    }
    .mobile-brand .mark img {
        object-fit: contain;
    }
    .mobile-brand span {
        font-family: "Clash Display", "Figtree", sans-serif;
        font-size: 1.55rem;
        font-weight: 600;
        letter-spacing: -0.03em;
        color: var(--ink);
    }
    .form-wrap .form-chrome {
        margin-top: 16px;
        margin-bottom: 0;
        min-height: 28px;
    }
    .app-context {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 24px;
        font-size: 0.875rem;
        line-height: 1.35;
        color: var(--muted);
    }
    .form-chrome + .app-context {
        margin-top: 10px;
    }
    .app-context-mark {
        display: grid;
        place-items: center;
        flex: 0 0 28px;
        width: 28px;
        height: 28px;
        overflow: hidden;
        border: 1px solid var(--line);
        border-radius: 8px;
        background: var(--field);
        color: var(--ink);
        font-size: 0.8rem;
        font-weight: 600;
    }
    .app-context-mark img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
    .app-context-text {
        min-width: 0;
    }
    .app-context-text strong {
        color: var(--ink);
        font-weight: 600;
    }
    h1 {
        margin-top: 12px;
        font-family: "Clash Display", "Figtree", sans-serif;
        font-size: 1.75rem;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.15;
    }
    .lede {
        margin-top: 6px;
        font-size: 0.95rem;
        line-height: 1.55;
        color: var(--muted);
    }
    .locale-trigger {
        border-color: var(--line);
        border-radius: 8px;
        background: transparent;
        font-weight: 500;
    }
    .methods {
        margin-top: 18px;
        border-radius: 10px;
        background: var(--field);
    }
    .methods button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }
    .method-icon {
        width: 15px;
        height: 15px;
        flex: 0 0 15px;
    }
    .divider {
        margin: 16px 0 4px;
        font-size: 0.8125rem;
        font-weight: 400;
        letter-spacing: 0;
        text-transform: none;
    }
    label.field {
        margin-top: 11px;
        font-size: 0.875rem;
        font-weight: 500;
    }
    label.field input {
        height: 44px;
        margin-top: 5px;
        padding: 0 14px;
        border-color: color-mix(in srgb, var(--faint) 42%, var(--line));
        border-radius: 10px;
        background: var(--field);
        font-size: 1rem;
    }
    label.field input:focus {
        border-color: var(--primary, #0F766E);
        background: var(--field);
        box-shadow: 0 0 0 3px var(--ring);
    }
    label.field input[aria-invalid="true"] {
        border-color: var(--danger);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--danger) 16%, transparent);
    }
    .password-field {
        position: relative;
        margin-top: 5px;
    }
    .password-field input {
        margin-top: 0 !important;
        padding-right: 48px;
    }
    .password-toggle {
        position: absolute;
        top: 50%;
        right: 6px;
        transform: translateY(-50%);
        display: grid;
        place-items: center;
        width: 36px;
        height: 36px;
        padding: 0;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: var(--muted);
        cursor: pointer;
    }
    .password-toggle:hover { color: var(--ink); background: color-mix(in srgb, var(--ink) 6%, transparent); }
    .password-toggle:focus-visible { outline: none; box-shadow: 0 0 0 3px var(--ring); }
    .password-toggle svg { width: 20px; height: 20px; }
    .field-error {
        margin-top: 6px;
        font-size: 0.78rem;
        font-weight: 500;
        color: var(--danger);
    }
    .alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
    }
    .alert.error::before,
    .alert.ok::before {
        display: grid;
        place-items: center;
        flex: 0 0 20px;
        width: 20px;
        height: 20px;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 700;
        line-height: 1;
    }
    .alert.error::before {
        content: "!";
        background: color-mix(in srgb, var(--danger) 14%, var(--paper));
        color: var(--danger);
    }
    .alert.ok::before {
        content: "✓";
        background: color-mix(in srgb, var(--ok) 14%, var(--paper));
        color: var(--ok);
    }
    button.primary, a.primary {
        min-height: 44px;
        margin-top: 16px;
        border-radius: 10px;
        background: var(--primary, #0F766E);
        color: var(--primary-foreground, #fff);
        font-weight: 600;
        box-shadow: none;
    }
    button.primary:hover, a.primary:hover {
        background: var(--primary-hover, var(--primary, #0F766E));
    }
    button.ghost, a.ghost {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 44px;
        border-color: color-mix(in srgb, var(--faint) 42%, var(--line));
        border-radius: 10px;
        background: transparent;
        font-weight: 500;
    }
    .social-icon {
        width: 18px;
        height: 18px;
        flex: 0 0 18px;
    }
    .footer { margin-top: 16px; }
    .auth-footer {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 16px;
        width: min(100%, 440px);
        margin-top: 14px;
        font-size: 0.78rem;
        color: var(--faint);
    }
    .auth-footer-links {
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .auth-footer-links a {
        color: var(--muted);
        font-weight: 500;
        text-decoration: none;
    }
    .auth-footer-links a:hover {
        color: var(--ink);
        text-decoration: underline;
    }
    .permissions { display: grid; gap: 10px; margin: 18px 0 22px; }
    .permission {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: color-mix(in srgb, var(--field) 60%, var(--paper));
    }
    .permission-check {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 22px;
        width: 22px;
        height: 22px;
        border-radius: 999px;
        background: var(--primary);
        color: var(--primary-foreground, #fff);
        font-size: 12px;
        font-weight: 700;
    }
    .permission strong { display: block; font-size: 14px; }
    .permission .hint { display: block; margin-top: 2px; }
    @media (max-width: 640px) {
        .main { padding: 16px; }
        .form-wrap { padding: 0 22px 28px; }
        .form-wrap:has(.methods) { min-height: 0; }
        .auth-footer { width: 100%; }
    }
    .theme-switch {
        position: relative;
        display: inline-flex;
        align-items: center;
    }
    .theme-switch .theme-trigger {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding-left: 10px;
    }
    .theme-trigger-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 14px;
        height: 14px;
        color: var(--muted);
    }
    .theme-trigger-icon svg {
        display: none;
        width: 14px;
        height: 14px;
    }
    .theme-trigger-icon svg.is-visible {
        display: block;
    }
    .theme-menu {
        min-width: 160px;
    }
    .theme-option-label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .theme-option-label svg {
        width: 15px;
        height: 15px;
        flex: 0 0 15px;
        color: var(--muted);
    }
    .theme-option[aria-selected="true"] .theme-option-label svg {
        color: var(--primary);
    }
    @php
        $customThemeTokens = is_array($client->login_theme_tokens ?? null) ? $client->login_theme_tokens : [];
    @endphp
    @if ($customThemeTokens !== [])
    @foreach ($customThemeTokens as $token => $value)
        @if (is_array($value))
            @if (isset($value['light']) && $value['light'] !== '')
    html.theme-light { --{{ $token }}: {{ $value['light'] }}; }
            @endif
            @if (isset($value['dark']) && $value['dark'] !== '')
    html.theme-dark { --{{ $token }}: {{ $value['dark'] }}; }
            @endif
        @else
    :root, html.theme-light, html.theme-dark { --{{ $token }}: {{ $value }}; }
        @endif
    @endforeach
    @endif
</style>
@if ($allow_theme_switch ?? false)
<script>
(() => {
    const key = @json('authzio-hosted-theme-'.$client->id);
    const labels = {
        light: @json(__('console.theme.light')),
        dark: @json(__('console.theme.dark')),
        system: @json(__('console.theme.system')),
    };
    const root = document.documentElement;
    const media = window.matchMedia('(prefers-color-scheme: dark)');

    const readMode = () => {
        try {
            const value = localStorage.getItem(key);
            if (value === 'light' || value === 'dark' || value === 'system') return value;
        } catch (error) {
            /* ignore */
        }
        return root.classList.contains('theme-dark') ? 'dark' : 'light';
    };

    let mode = readMode();

    const apply = (next) => {
        mode = next;
        const dark = next === 'dark' || (next === 'system' && media.matches);
        root.classList.toggle('theme-dark', dark);
        root.classList.toggle('theme-light', !dark);
        root.style.colorScheme = dark ? 'dark' : 'light';

        const label = document.querySelector('[data-theme-label]');
        if (label) label.textContent = labels[next];
        document.querySelectorAll('[data-theme-icon]').forEach((icon) => {
            icon.classList.toggle('is-visible', icon.dataset.themeIcon === next);
        });
        document.querySelectorAll('[data-theme-option]').forEach((option) => {
            option.setAttribute('aria-selected', option.dataset.themeOption === next ? 'true' : 'false');
        });
    };

    apply(mode);

    const bind = () => {
        const trigger = document.querySelector('[data-theme-trigger]');
        const menu = document.querySelector('[data-theme-menu]');
        const options = Array.from(document.querySelectorAll('[data-theme-option]'));

        const close = () => {
            if (!menu || !trigger) return;
            menu.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
        };

        if (trigger && menu) {
            trigger.addEventListener('click', () => {
                if (menu.hidden) {
                    menu.hidden = false;
                    trigger.setAttribute('aria-expanded', 'true');
                } else {
                    close();
                }
            });
        }

        options.forEach((option) => {
            option.addEventListener('click', () => {
                const next = option.dataset.themeOption;
                if (next !== 'light' && next !== 'dark' && next !== 'system') return;
                try {
                    localStorage.setItem(key, next);
                } catch (error) {
                    /* ignore */
                }
                apply(next);
                close();
                trigger?.focus();
            });
        });

        document.addEventListener('pointerdown', (event) => {
            if (!trigger || !menu) return;
            if (!trigger.contains(event.target) && !menu.contains(event.target)) close();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                close();
                trigger?.focus();
            }
        });

        apply(mode);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bind);
    } else {
        bind();
    }

    media.addEventListener('change', () => {
        if (mode === 'system') apply('system');
    });
})();
</script>
@endif
