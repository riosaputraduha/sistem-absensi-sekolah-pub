<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sedang Maintenance</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Inter, Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background:
                radial-gradient(circle at top left, rgba(37, 99, 235, 0.35), transparent 35%),
                radial-gradient(circle at bottom right, rgba(16, 185, 129, 0.25), transparent 35%),
                linear-gradient(135deg, #0f172a, #111827);
            color: #ffffff;
            padding: 24px;
        }

        .maintenance-card {
            width: 100%;
            max-width: 560px;
            text-align: center;
            padding: 44px 34px;
            border-radius: 28px;
            background: rgba(255, 255, 255, 0.09);
            border: 1px solid rgba(255, 255, 255, 0.16);
            box-shadow: 0 24px 80px rgba(0, 0, 0, 0.35);
            backdrop-filter: blur(18px);
        }

        .icon {
            width: 82px;
            height: 82px;
            margin: 0 auto 24px;
            border-radius: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #2563eb, #14b8a6);
            box-shadow: 0 16px 40px rgba(20, 184, 166, 0.35);
            font-size: 38px;
        }

        .badge {
            display: inline-block;
            margin-bottom: 18px;
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 13px;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #bfdbfe;
            background: rgba(59, 130, 246, 0.14);
            border: 1px solid rgba(147, 197, 253, 0.22);
        }

        h1 {
            font-size: clamp(30px, 5vw, 46px);
            line-height: 1.1;
            margin-bottom: 16px;
            font-weight: 800;
        }

        p {
            font-size: 17px;
            line-height: 1.7;
            color: #cbd5e1;
            margin-bottom: 28px;
        }

        .info {
            padding: 16px;
            border-radius: 18px;
            background: rgba(15, 23, 42, 0.55);
            color: #e2e8f0;
            font-size: 14px;
            line-height: 1.6;
        }

        .loader {
            width: 44px;
            height: 44px;
            margin: 0 auto 24px;
            border-radius: 50%;
            border: 4px solid rgba(255, 255, 255, 0.2);
            border-top-color: #38bdf8;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        @media (max-width: 480px) {
            .maintenance-card {
                padding: 36px 24px;
            }
        }
    </style>
</head>
<body>
    <main class="maintenance-card">
        <div class="icon">⚙️</div>

        <div class="badge">Website Update</div>

        <h1>Sedang Maintenance</h1>

        <div class="loader"></div>

        <p>
            Website sedang kami perbarui untuk meningkatkan layanan.
            Silakan kembali beberapa saat lagi.
        </p>

        <div class="info">
            Terima kasih atas pengertiannya.<br>
            Sistem akan segera aktif kembali setelah proses update selesai.
        </div>
    </main>
</body>
</html>