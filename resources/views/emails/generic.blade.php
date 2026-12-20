<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $heading }} — CakraHR</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="520" cellpadding="0" cellspacing="0" style="max-width:520px;width:100%;background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;">
                    <tr>
                        <td style="background:#0f172a;padding:20px 28px;">
                            <div style="color:#ffffff;font-size:17px;font-weight:bold;">CakraHR</div>
                            <div style="color:#94a3b8;font-size:11px;letter-spacing:2px;text-transform:uppercase;">Human Capital Platform</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <h1 style="margin:0 0 14px;font-size:20px;line-height:1.35;">{{ $heading }}</h1>
                            @foreach($lines as $line)
                                <p style="margin:0 0 10px;font-size:14px;line-height:1.6;color:#334155;">{{ $line }}</p>
                            @endforeach
                            @if($actionUrl)
                                <p style="margin:22px 0 4px;">
                                    <a href="{{ $actionUrl }}" style="display:inline-block;background:#059669;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:12px 22px;border-radius:10px;">{{ $actionText ?? 'Buka CakraHR' }}</a>
                                </p>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px;border-top:1px solid #e2e8f0;color:#94a3b8;font-size:12px;">
                            Email otomatis dari sistem CakraHR — mohon tidak membalas email ini.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
