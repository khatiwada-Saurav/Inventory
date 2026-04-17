<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>You're invited to {{ $shopName }}</title>
  <style>
    body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #F3F4F6; margin: 0; padding: 32px 16px; }
    .card { background: #fff; border-radius: 12px; max-width: 520px; margin: 0 auto; padding: 40px; box-shadow: 0 2px 12px rgba(0,0,0,0.06); }
    .logo { font-size: 32px; margin-bottom: 8px; }
    .brand { font-size: 22px; font-weight: 800; color: #1E1B4B; margin: 0 0 4px; }
    .shop { font-size: 14px; color: #6B7280; margin: 0 0 28px; }
    h2 { font-size: 18px; color: #111827; margin: 0 0 12px; }
    p { color: #374151; font-size: 15px; line-height: 1.6; margin: 0 0 16px; }
    .creds { background: #F5F3FF; border: 1px solid #DDD6FE; border-radius: 8px; padding: 16px 20px; margin: 20px 0; }
    .creds p { margin: 4px 0; font-size: 14px; color: #374151; }
    .creds strong { color: #1E1B4B; }
    .btn { display: inline-block; background: #4F46E5; color: #fff; text-decoration: none; padding: 12px 28px; border-radius: 8px; font-weight: 600; font-size: 15px; margin: 8px 0 24px; }
    .warning { background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 8px; padding: 12px 16px; font-size: 13px; color: #92400E; margin-top: 16px; }
    .footer { font-size: 12px; color: #9CA3AF; margin-top: 32px; padding-top: 20px; border-top: 1px solid #E5E7EB; }
  </style>
</head>
<body>
  <div class="card">
    <div class="logo">📦</div>
    <p class="brand">InventoryPro</p>
    <p class="shop">{{ $shopName }}</p>

    <h2>Hi {{ $recipientName }}, you've been added!</h2>

    <p>
      @if($role === 'admin')
        You've been set up as an <strong>Admin</strong> for <strong>{{ $shopName }}</strong>.
        You have full access to manage products, sales, purchases, reports, and team members.
      @else
        You've been invited to join <strong>{{ $shopName }}</strong> as a <strong>Staff</strong> member.
        You can view inventory and create sales.
      @endif
    </p>

    <p>Use the credentials below to sign in for the first time:</p>

    <div class="creds">
      <p><strong>Email:</strong> {{ $email }}</p>
      <p><strong>Temporary Password:</strong> {{ $temporaryPassword }}</p>
    </div>

    <a href="{{ $loginUrl }}" class="btn">Sign in to InventoryPro →</a>

    <div class="warning">
      ⚠️ Please change your password immediately after signing in.
      Go to <strong>Profile</strong> → <strong>Change Password</strong>.
    </div>

    <div class="footer">
      This invitation was sent by {{ $shopName }} via InventoryPro.
      If you were not expecting this, you can safely ignore this email.
    </div>
  </div>
</body>
</html>
