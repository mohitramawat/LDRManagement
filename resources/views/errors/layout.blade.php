<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('code') - @yield('title') | Shri L.D. Ramawat Travels</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: 'Instrument Sans', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #FBF7F2 0%, #F7F9FC 55%, #F3ECE6 100%);
            color: #442E3A;
        }
        .card {
            width: 100%;
            max-width: 480px;
            background: #FFFFFF;
            border: 1px solid rgba(212, 165, 116, 0.45);
            border-radius: 24px;
            padding: 40px 32px;
            text-align: center;
            box-shadow: 0 20px 45px -20px rgba(68, 46, 58, 0.18);
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 24px;
            font-size: 13px;
            font-weight: 700;
            color: #8B6F7E;
            letter-spacing: 0.02em;
        }
        .brand img {
            width: 36px;
            height: 36px;
            border-radius: 9999px;
            object-fit: contain;
            border: 1px solid rgba(212, 165, 116, 0.5);
        }
        .code {
            font-size: 64px;
            font-weight: 800;
            line-height: 1;
            color: #442E3A;
            letter-spacing: -0.04em;
        }
        .divider {
            width: 56px;
            height: 3px;
            border-radius: 999px;
            background: linear-gradient(90deg, #D4A574, #B6844E);
            margin: 16px auto;
        }
        h1 {
            font-size: 20px;
            font-weight: 800;
            margin-bottom: 10px;
            color: #442E3A;
        }
        p {
            font-size: 14px;
            line-height: 1.6;
            color: #64748B;
            margin-bottom: 28px;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 20px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.2s ease;
            border: 1px solid #442E3A;
            cursor: pointer;
        }
        .btn-primary {
            background: #442E3A;
            color: #FFFFFF;
        }
        .btn-primary:hover {
            background: #D4A574;
            color: #442E3A;
            border-color: #B6844E;
        }
        .btn-secondary {
            background: #FDF6EE;
            color: #442E3A;
            border-color: rgba(212, 165, 116, 0.7);
        }
        .btn-secondary:hover {
            background: #F5E8D8;
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="brand">
            <img src="{{ asset('assets/images/sldr-logo-web.png') }}" alt="SLDR Travels">
            <span>Shri L.D. Ramawat Travels</span>
        </div>
        <div class="code">@yield('code')</div>
        <div class="divider"></div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            @yield('actions')
        </div>
    </main>
</body>
</html>
