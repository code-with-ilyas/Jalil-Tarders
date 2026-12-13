<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="4">
    <title>Server Busy — Reconnecting</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            padding: 20px; background: #F1F5F9; color: #0A2540;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .card {
            width: 100%; max-width: 420px; background: #ffffff; border-radius: 22px;
            border: 1px solid #e2e8f0; box-shadow: 0 20px 45px rgba(10, 37, 64, 0.12);
            overflow: hidden; text-align: center;
        }
        .bar { height: 6px; background: linear-gradient(90deg, #E11D2E, #0A2540, #00A651); }
        .body { padding: 28px 22px; }
        .icon {
            width: 60px; height: 60px; margin: 0 auto 14px; border-radius: 16px;
            background: #FEF2F2; border: 1px solid #FECACA; color: #E11D2E;
            display: flex; align-items: center; justify-content: center; font-size: 28px;
        }
        .badge {
            display: inline-block; padding: 4px 12px; border-radius: 9999px;
            background: #EFF6FF; color: #0A2540; border: 1px solid #BFDBFE;
            font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase;
            margin-bottom: 10px;
        }
        h1 { font-size: 20px; font-weight: 900; margin: 0 0 8px; }
        p { font-size: 13.5px; color: #475569; line-height: 1.55; margin: 0 0 18px; }
        .actions { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; }
        .btn {
            padding: 10px 18px; border-radius: 9999px; border: 0; font-size: 13px;
            font-weight: 800; cursor: pointer; text-decoration: none; display: inline-block;
        }
        .btn-primary { background: #0A2540; color: #ffffff; }
        .btn-green { background: #00A651; color: #ffffff; }
    </style>
</head>
<body>
    <div class="card">
        <div class="bar"></div>
        <div class="body">
            <div class="icon">&#9203;</div>
            <div class="badge">Temporary Server Load</div>
            <h1>Server Abhi Busy Hai</h1>
            <p>
                Traffic zyada hone ki wajah se database temporary busy hai.
                <strong id="cnt">3</strong> second mein page khud reload ho jayega. Aapka koi data zaya nahi hua.
            </p>
            <div class="actions">
                <button type="button" onclick="window.location.reload()" class="btn btn-primary">Retry Now</button>
                <a href="/driver/pos" class="btn btn-green">Driver POS</a>
            </div>
        </div>
    </div>
    <script>
        (function () {
            var left = 3;
            var el = document.getElementById('cnt');
            var timer = setInterval(function () {
                left--;
                if (el) el.textContent = String(Math.max(0, left));
                if (left <= 0) {
                    clearInterval(timer);
                    window.location.reload();
                }
            }, 1000);
        })();
    </script>
</body>
</html>
