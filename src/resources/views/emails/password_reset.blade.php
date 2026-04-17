<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Reset your password</title>
  <style>
    body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #F3F4F6; margin: 0; padding: 32px 16px; }
    .card { background: #fff; border-radius: 12px; max-width: 520px; margin: 0 auto; padding: 40px; box-shadow: 0 2px 12px rgba(0,0,0,0.06); }
    .logo { font-size: 32px; margin-bottom: 8px; }
    .brand { font-size: 22px; font-weight: 800; color: #1E1B4B; margin: 0 0 28px; }
    h2 { font-size: 18px; color: #111827; margin: 0 0 12px; }
    p { color: #374151; font-size: 15px; line-height: 1.6; margin: 0 0 16px; }
    .btn { display: inline-block; background: #4F46E5; color: #fff; text-decoration: none; padding: 12px 28px; border-radius: 8px; font-weight: 600; font-size: 15px; margin: 8px 0 24px; }
    .expiry { font-size: 13px; color: #6B7280; }
    .footer { font-size: 12px; color: #9CA3AF; margin-top: 32px; padding-top: 20px; border-top: 1px solid #E5E7EB; }
  </style>
</head>
<body>
  <div class="card">
    <div class="logo">📦</div>
    <p class="brand">InventoryPro</p>

    <h2>Reset your password</h2>

    <p>Hi {{ $recipientName }},</p>
    <p>We received a request to reset the password for your account (<strong>{{ $email }}</strong>). Click the button below to choose a new password.</p>

    <a href="{{ $resetUrl }}" class="btn">Reset Password →</a>

    <p class="expiry">This link expires in <strong>60 minutes</strong>.</p>

    <p>If you did not request a password reset, no action is needed — your password will remain unchanged.</p>

    <div class="footer">
      InventoryPro · If the button doesn't work, copy and paste this URL into your browser:<br />
      <span style="word-break:break-all; color: #4F46E5;">{{ $resetUrl }}</span>
    </div>
  </div>
</body>
</html>
