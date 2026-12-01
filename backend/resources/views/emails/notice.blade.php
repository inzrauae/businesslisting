<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $subjectLine }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f4f2;font-family:Arial,Helvetica,sans-serif;color:#1b1b1f">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f2;padding:24px 12px">
  <tr><td align="center">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:14px;overflow:hidden">
      <tr><td style="background:#0b0b0c;padding:20px 28px;border-bottom:4px solid #f9b233">
        <span style="color:#ffffff;font-size:20px;font-weight:bold;letter-spacing:3px">TRILINK</span>
        <span style="color:#f9b233;font-size:11px;font-weight:bold;letter-spacing:5px;margin-left:6px">HOLDINGS</span>
      </td></tr>
      <tr><td style="padding:28px">
        <h1 style="margin:0 0 14px;font-size:21px;line-height:1.3;color:#0b0b0c">{{ $heading }}</h1>
        @if ($code)
          <p style="margin:0 0 8px;font-size:15px;line-height:1.6">Your one-time code is:</p>
          <p style="margin:0 0 18px;font-size:34px;font-weight:bold;letter-spacing:10px;color:#0b0b0c;background:#fff7e6;border:1px dashed #f9b233;border-radius:10px;padding:14px;text-align:center">{{ $code }}</p>
        @endif
        @foreach ($lines as $line)
          <p style="margin:0 0 12px;font-size:15px;line-height:1.6">{{ $line }}</p>
        @endforeach
        @if ($actionUrl)
          <p style="margin:22px 0 6px"><a href="{{ $actionUrl }}" style="display:inline-block;background:#f9b233;color:#0b0b0c;font-weight:bold;font-size:15px;text-decoration:none;padding:12px 22px;border-radius:8px">{{ $actionText ?? 'Open' }}</a></p>
        @endif
      </td></tr>
      <tr><td style="background:#fafafa;padding:16px 28px;font-size:12px;line-height:1.6;color:#6b6f76;border-top:1px solid #e7e7ea">
        Trilink Holdings · Your Link to Better Deals<br>
        Call / WhatsApp {{ \App\Support\Phone::display(\App\Models\Setting::get('site_phone')) }} · <a href="{{ url('/') }}" style="color:#e09a17">{{ preg_replace('#^https?://#', '', url('/')) }}</a><br>
        This is an automatic email. Please do not reply to it.
      </td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
