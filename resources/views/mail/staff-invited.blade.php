<!DOCTYPE html>
<html lang="en">
<body style="margin: 0; padding: 24px; background: #FBF8F1; font-family: Arial, sans-serif; color: #0B1526">
    <div style="max-width: 520px; margin: 0 auto; background: #FFFFFF; border-radius: 16px; padding: 28px">
        <p style="margin: 0 0 6px; font-size: 13px; font-weight: bold; letter-spacing: 0.1em; color: #8A6304">{{ strtoupper(config('church.short_name')) }}</p>
        <h1 style="margin: 0 0 16px; font-size: 22px; color: #0b2463">You're on the team, {{ $user->name }}</h1>
        <p style="margin: 0 0 12px; line-height: 1.5">You've been given <strong>{{ $user->roleName() }}</strong> access to the church admin dashboard.</p>
        @if ($setPasswordUrl)
            <p style="margin: 0 0 20px"><a href="{{ $setPasswordUrl }}" style="display: inline-block; background: #d6a80b; background-image: linear-gradient(135deg, #c08400, #deb406 55%, #c99a10); color: #081b4b; font-weight: bold; text-decoration: none; padding: 12px 20px; border-radius: 999px">Set your password</a></p>
            <p style="margin: 0 0 12px; font-size: 13px; color: #56627A; line-height: 1.5">This link expires in an hour. If it does, use "Forgot password" on the sign-in page.</p>
        @endif
        <p style="margin: 0"><a href="{{ route('admin.login') }}" style="color: #0b2463; font-weight: bold">Sign in to the admin dashboard</a></p>
    </div>
</body>
</html>
