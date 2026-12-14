<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Informasi Sistem') — RENBANG Kwarda Jawa Barat</title>
    <link rel="icon" type="image/png" href="/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
            background-color: #FAF8F4;
            color: #241A12;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .top-bar {
            height: 4px;
            background: linear-gradient(90deg, #2D1E12, #C58B2B, #2D1E12);
        }
        .wrap {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }
        .card {
            width: 100%;
            max-width: 520px;
            background: #FFFFFF;
            border: 1px solid #E8E0D5;
            border-radius: 24px;
            padding: 36px 28px;
            text-align: center;
            box-shadow: 0 18px 45px -20px rgba(45, 30, 18, 0.16);
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding: 10px 16px;
            background: #FAF8F4;
            border: 1px solid #E8E0D5;
            border-radius: 16px;
            margin-bottom: 24px;
            text-align: left;
        }
        .brand img {
            width: 42px;
            height: 42px;
            object-fit: contain;
            flex-shrink: 0;
        }
        .brand-title {
            font-size: 14px;
            font-weight: 700;
            color: #2D1E12;
            line-height: 1.25;
        }
        .brand-sub {
            font-size: 11px;
            font-weight: 600;
            color: #9A6512;
            margin-top: 2px;
        }
        .pill {
            display: inline-block;
            font-size: 11px;
            font-weight: 600;
            color: #9A6512;
            background: #FBF3E4;
            border: 1px solid #EBD6AE;
            border-radius: 999px;
            padding: 4px 12px;
            margin-bottom: 14px;
        }
        h1 {
            font-size: 22px;
            font-weight: 700;
            color: #2D1E12;
            line-height: 1.3;
            margin-bottom: 10px;
        }
        p.desc {
            font-size: 14px;
            color: #6B5B4D;
            line-height: 1.6;
            margin-bottom: 26px;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #2D1E12;
            color: #FAF8F4;
            font-size: 13px;
            font-weight: 600;
            padding: 11px 20px;
            border-radius: 12px;
            text-decoration: none;
            transition: background 0.15s ease;
        }
        .btn-primary:hover { background: #432D1B; }
        .btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #FAF8F4;
            color: #2D1E12;
            border: 1px solid #DDD2C3;
            font-size: 13px;
            font-weight: 600;
            padding: 11px 20px;
            border-radius: 12px;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .btn-secondary:hover { background: #EFE9DF; }
        .foot {
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px solid #F0EAE1;
            font-size: 11px;
            color: #8E7F70;
        }
    </style>
</head>
<body>
    <div class="top-bar"></div>
    <main class="wrap">
        <div class="card">
            <div class="brand">
                <img src="/logo.png" alt="Logo Kwarda Jawa Barat">
                <div>
                    <div class="brand-title">RENBANG Kwarda Jawa Barat</div>
                    <div class="brand-sub">Bidang Perencanaan &amp; Pengembangan</div>
                </div>
            </div>

            <div class="pill">@yield('badge', 'Informasi Layanan')</div>
            <h1>@yield('heading')</h1>
            <p class="desc">@yield('message')</p>

            <div class="actions">
                <a href="{{ url('/') }}" class="btn-primary">Kembali ke Beranda</a>
                <button type="button" onclick="history.back()" class="btn-secondary">Halaman Sebelumnya</button>
            </div>

            <div class="foot">
                &copy; {{ date('Y') }} Bidang Perencanaan dan Pengembangan Gerakan Pramuka Kwarda Jawa Barat
            </div>
        </div>
    </main>
</body>
</html>
