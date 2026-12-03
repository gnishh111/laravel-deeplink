<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Open {{ $appName }}</title>
    <style>
        :root {
            --primary: {{ $primaryColor }};
            --accent: {{ $accentColor }};
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f8fafc;
            color: var(--primary);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border-radius: 16px;
            padding: 32px 24px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            border: 1px solid #e2e8f0;
        }
        .logo {
            max-height: 56px;
            max-width: 180px;
            margin: 0 auto 16px;
            display: block;
            object-fit: contain;
        }
        h1 { font-size: 20px; font-weight: 700; margin-bottom: 8px; }
        p { font-size: 14px; color: #475569; line-height: 1.5; margin-bottom: 20px; }
        .referral-box {
            background: #f1f5f9;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            padding: 10px 14px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #334155;
        }
        .referral-box strong { font-size: 15px; letter-spacing: 0.5px; color: var(--primary); }
        .btn {
            display: block;
            width: 100%;
            padding: 13px 18px;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            margin-bottom: 10px;
            transition: opacity 0.15s ease;
        }
        .btn:hover { opacity: 0.92; }
        .btn-primary { background: var(--accent); color: #ffffff; }
        .btn-secondary { background: #e2e8f0; color: var(--primary); margin-bottom: 0; }
    </style>
</head>
<body>
    <div class="card">
        @if(!empty($logoUrl))
            <img src="{{ $logoUrl }}" alt="{{ $appName }}" class="logo">
        @endif

        <h1>Opening {{ $appName }}...</h1>
        <p>If the app doesn't open automatically, tap below to open it or download it from the store.</p>

        @if(!empty($referralCode))
            <div class="referral-box">
                Referral Code: <strong>{{ $referralCode }}</strong>
            </div>
        @endif

        <a href="{{ $deepLink }}" class="btn btn-primary">Open {{ $appName }}</a>
        <a href="{{ $fallback }}" class="btn btn-secondary">
            {{ $isIos ? 'Get on App Store' : 'Download App' }}
        </a>
    </div>

    <script>
        (function () {
            window.location.href = @json($deepLink);
            setTimeout(function () {
                if (!document.hidden) {
                    window.location.href = @json($fallback);
                }
            }, 1800);
        })();
    </script>
</body>
</html>
