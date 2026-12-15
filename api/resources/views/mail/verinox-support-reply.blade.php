<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#f4f7f5;font-family:Arial,Helvetica,sans-serif;color:#102b34">
  <main style="max-width:560px;margin:32px auto;padding:32px;background:#fff;border:1px solid #dfe9e4;border-radius:12px">
    <p style="margin:0 0 24px;color:#0b796d;font-size:22px;font-weight:700">verinox.</p>
    <h1 style="font-size:22px">{{ $title }}</h1>
    <p style="color:#60777b;line-height:1.6">{{ $body }}</p>
    <p style="margin:20px 0"><a href="{{ $portalUrl }}" style="display:inline-block;padding:13px 18px;border-radius:7px;background:#09232b;color:#fff;text-decoration:none;font-weight:700">{{ __('notifications.verinox_support_reply_cta') }}</a></p>
  </main>
</body>
</html>
