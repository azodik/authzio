<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Demo boundary — Authzio</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            font-family: "Plus Jakarta Sans", system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
            background: #f4f7f6;
            color: #14201e;
            padding: 24px;
        }
        .card {
            width: min(100%, 440px);
            background: #fff;
            border: 1px solid rgba(20, 32, 30, 0.1);
            border-radius: 18px;
            padding: 32px;
            box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05), 0 16px 40px -20px rgba(16, 24, 40, 0.22);
        }
        h1 { margin: 0 0 12px; font-size: 1.4rem; letter-spacing: -0.02em; }
        p { margin: 0; color: rgba(20, 32, 30, 0.7); line-height: 1.5; }
        a {
            display: inline-block;
            margin-top: 20px;
            color: #0F766E;
            font-weight: 650;
            text-decoration: none;
            border-radius: 4px;
        }
        a:hover { text-decoration: underline; }
        a:focus-visible {
            outline: none;
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.25);
        }
    </style>
</head>
<body>
<div class="card">
    <h1>Demo account boundary</h1>
    <p>{{ $message }}</p>
    <p style="margin-top:12px">Sign up for your own organization to use hosted login and make permanent changes.</p>
    <a href="{{ url('/console/register') }}">Create a free account</a>
</div>
</body>
</html>
