<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $website->url }} is down!</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            margin: 0;
            padding: 40px 20px;
        }
        .container {
            max-width: 560px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
        }
        .header {
            background: #dc2626;
            color: #fff;
            padding: 28px 32px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
        }
        .body {
            padding: 32px;
            color: #374151;
            font-size: 16px;
            line-height: 1.6;
        }
        .url {
            font-weight: 700;
            color: #dc2626;
            word-break: break-all;
        }
        .footer {
            padding: 20px 32px;
            background: #f9fafb;
            border-top: 1px solid #e5e7eb;
            font-size: 12px;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>⚠️ Website Down Alert</h1>
        </div>
        <div class="body">
            <p>
                <span class="url">{{ $website->url }}</span> is down!
            </p>
            <p>
                Our monitoring system detected that the above website is currently unreachable
                or returned an error. Please investigate as soon as possible.
            </p>
            @if($website->last_error)
            <p style="background:#fef2f2; border:1px solid #fecaca; border-radius:4px; padding:12px; font-size:14px; color:#991b1b;">
                <strong>Error:</strong> {{ $website->last_error }}
            </p>
            @endif
            <p style="font-size:14px; color:#6b7280;">
                Detected at: {{ now()->format('Y-m-d H:i:s T') }}
            </p>
        </div>
        <div class="footer">
            This is an automated alert from Uptime Monitor. Do not reply to this email.
        </div>
    </div>
</body>
</html>
