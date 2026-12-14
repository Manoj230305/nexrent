<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Account Status — NexRent Owner Portal</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}" />
  <link rel="stylesheet" href="{{ asset('admin/css/style.css') }}" />
</head>
<body class="login-page">
  <main class="login-stage" style="align-items:center;justify-content:center;">
    <div class="card" style="max-width:540px;width:100%;padding:34px 30px;">
      @php
        $approval = $profile?->approval_status ?? 'pending';
        $account = $profile?->account_status ?? 'active';
        $isSuspended = $account === 'suspended';
        $badgeClass = $isSuspended || $approval === 'rejected' ? 'badge-overdue' : 'badge-pending';
        $statusLabel = $isSuspended
            ? 'Account Suspended'
            : ($approval === 'rejected' ? 'Registration Rejected' : 'Pending Super Admin Approval');
      @endphp

      <div style="margin-bottom:16px;">
        <span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span>
      </div>

      <h1 style="font-size:1.45rem;font-weight:700;color:var(--text-primary);margin-bottom:10px;">
        Hello, {{ $owner->name }}
      </h1>

      @if($isSuspended)
        <p style="color:var(--text-secondary);line-height:1.6;margin-bottom:18px;">
          Your owner account ({{ $profile?->business_name ?? $owner->email }}) is currently suspended by the NexGenDev platform administrator. Your listings are temporarily hidden from the public User Portal.
        </p>
      @elseif($approval === 'rejected')
        <p style="color:var(--text-secondary);line-height:1.6;margin-bottom:18px;">
          Your owner registration was not approved at this time.
        </p>
        @if($profile?->rejection_reason)
          <div style="background:var(--status-overdue-bg);border:1px solid var(--status-overdue-border);color:var(--status-overdue-text);padding:12px 14px;border-radius:10px;margin-bottom:18px;font-size:0.9rem;">
            <strong>Reason:</strong> {{ $profile->rejection_reason }}
          </div>
        @endif
      @else
        <p style="color:var(--text-secondary);line-height:1.6;margin-bottom:18px;">
          Thank you for registering <strong>{{ $profile?->business_name ?? $owner->name }}</strong> on NexRent. Your owner account is currently under review by NexGenDev. Once approved, you can sign in to publish properties, manage tenants, and track rent.
        </p>
      @endif

      <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-top:22px;">
        <a href="{{ route('home') }}" class="btn btn-secondary">Visit User Portal</a>
        <form method="POST" action="{{ route('admin.logout') }}" style="margin-left:auto;">
          @csrf
          <button type="submit" class="btn btn-primary">Sign Out</button>
        </form>
      </div>
    </div>
  </main>
</body>
</html>
