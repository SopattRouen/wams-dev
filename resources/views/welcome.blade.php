<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>API Status</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f5f7fa, #e4ecf5);
            font-family: Arial, Helvetica, sans-serif;
            color: #1f2937;
        }

        .status-card {
            background: #ffffff;
            padding: 40px 50px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            text-align: center;
            min-width: 320px;
        }

        .status-icon {
            width: 70px;
            height: 70px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: #dcfce7;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: #16a34a;
        }

        h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        p {
            font-size: 16px;
            color: #6b7280;
        }

        .status-badge {
            display: inline-block;
            margin-top: 20px;
            padding: 8px 18px;
            background: #16a34a;
            color: white;
            border-radius: 999px;
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
    </style>
</head>
<body>
    <div class="status-card">
        <div class="status-icon">
            ✓
        </div>

        <h1>API Service</h1>

        <p>Your API server is running successfully.</p>

        <div class="status-badge">
            ONLINE
        </div>
    </div>
</body>
</html>