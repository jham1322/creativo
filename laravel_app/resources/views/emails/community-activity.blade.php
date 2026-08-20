<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $details['subject'] ?? 'CreativeQuad Community update' }}</title>
</head>
<body style="margin:0;background:#06111c;color:#eff6ff;font-family:Arial,sans-serif">
    <div style="max-width:620px;margin:0 auto;padding:36px 20px">
        <div style="border:1px solid #6d42ff44;border-radius:24px;background:#0a1d2a;padding:30px">
            <p style="margin:0 0 12px;color:#c084fc;font-size:12px;font-weight:700;letter-spacing:.16em;text-transform:uppercase">CreativeQuad Community</p>
            <h1 style="margin:0 0 18px;font-size:28px;line-height:1.2">{{ $details['heading'] ?? 'New community activity' }}</h1>
            <p style="margin:0 0 18px;color:#b7cad7;line-height:1.7">{{ $details['intro'] ?? '' }}</p>
            @if (! empty($details['excerpt']))
                <div style="margin:0 0 24px;border-left:3px solid #a855f7;background:#071721;padding:14px 16px;color:#dce8ef;line-height:1.65">
                    {{ $details['excerpt'] }}
                </div>
            @endif
            <a href="{{ $details['url'] ?? route('community.index') }}" style="display:inline-block;border-radius:999px;background:#a855f7;padding:13px 20px;color:#fff;text-decoration:none;font-weight:700">
                {{ $details['action'] ?? 'Open community' }}
            </a>
            <p style="margin:22px 0 0;color:#7891a1;font-size:12px;line-height:1.6">You will be asked to log in before protected community content is shown.</p>
        </div>
    </div>
</body>
</html>
