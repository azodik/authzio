{{-- Standalone error shell: no Vite/DB so 500 pages still render. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0A6565">
    <title>@yield('title') — Authzio</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('images/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Syne:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #0a1210;
            --ink-soft: #24312c;
            --paper: #f5f6f4;
            --paper-elevated: #fcfcfb;
            --mist: #d5dbd6;
            --teal: #0a6565;
            --teal-bright: #0e8585;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: "Source Sans 3", ui-sans-serif, system-ui, sans-serif;
            background:
                radial-gradient(ellipse 80% 50% at 50% -10%, color-mix(in srgb, var(--teal) 14%, transparent), transparent),
                var(--paper);
            color: var(--ink);
            -webkit-font-smoothing: antialiased;
        }
        a { color: inherit; text-decoration: none; }
        .wrap {
            width: min(42rem, calc(100% - 2rem));
            margin: auto;
            padding: 3rem 0;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
            margin-bottom: 2rem;
        }
        .brand img { width: 1.75rem; height: 1.75rem; }
        .brand span {
            font-family: Syne, ui-sans-serif, system-ui, sans-serif;
            font-weight: 700;
            font-size: 1.15rem;
            letter-spacing: -0.02em;
        }
        .panel {
            position: relative;
            overflow: hidden;
            border: 1px solid var(--mist);
            border-radius: 1rem;
            background: linear-gradient(180deg, var(--paper-elevated), var(--paper));
            padding: 2.25rem 2rem;
            box-shadow:
                0 1px 2px rgb(13 21 18 / 0.05),
                0 24px 64px -32px rgb(13 21 18 / 0.25),
                0 0 0 1px color-mix(in srgb, var(--ink) 5%, transparent);
        }
        .panel::before {
            content: "";
            position: absolute;
            inset: 0 2.5rem auto;
            height: 1px;
            background: linear-gradient(90deg, transparent, color-mix(in srgb, var(--ink) 14%, transparent), transparent);
        }
        .code {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.75rem;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--teal);
            margin: 0 0 0.75rem;
        }
        h1 {
            font-family: Syne, ui-sans-serif, system-ui, sans-serif;
            font-size: clamp(1.6rem, 4vw, 2rem);
            font-weight: 700;
            letter-spacing: -0.03em;
            margin: 0 0 0.75rem;
            line-height: 1.2;
        }
        p {
            margin: 0;
            color: color-mix(in srgb, var(--ink-soft) 82%, transparent);
            line-height: 1.6;
            font-size: 1rem;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 1.75rem;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.7rem 1.1rem;
            font-size: 0.875rem;
            font-weight: 600;
            border: 1px solid transparent;
            border-radius: 0.625rem;
            transition: background-color 150ms ease, box-shadow 150ms ease, transform 150ms ease;
        }
        .btn:active { transform: translateY(1px); }
        .btn-primary {
            background: var(--teal);
            color: #ffffff;
            box-shadow: 0 1px 2px rgb(13 21 18 / 0.08);
        }
        .btn-primary:hover { background: var(--teal-bright); }
        .btn-ghost {
            border-color: var(--mist);
            background: var(--paper-elevated);
            color: var(--ink);
        }
        .btn-ghost:hover { background: color-mix(in srgb, var(--mist) 35%, transparent); }
    </style>
</head>
<body>
    <main class="wrap">
        <a href="{{ url('/') }}" class="brand" aria-label="Authzio home">
            <img src="{{ asset('images/logo.svg') }}" alt="" width="40" height="40">
            <span>Authzio</span>
        </a>
        <div class="panel">
            @yield('content')
        </div>
    </main>
</body>
</html>
