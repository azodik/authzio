{{-- Shared hosted-login surface. Page must set --primary and --bg. --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Syne:wght@500;600;700&display=swap" rel="stylesheet">
<style>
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
    .locale-switch svg {
        position: absolute;
        left: 10px;
        width: 14px;
        height: 14px;
        color: var(--muted);
        pointer-events: none;
    }
    .locale-switch select {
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
    .locale-switch select:hover { border-color: color-mix(in srgb, var(--faint) 55%, var(--line)); }
    .locale-switch select:focus {
        outline: none;
        border-color: var(--primary, #0F766E);
        box-shadow: 0 0 0 3px var(--ring);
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
