@php($primary = $theme->color('primary_color'))
<!DOCTYPE html>
<html lang="en">
<body style="margin:0;padding:0;background:#f4f4f7;font-family:-apple-system,'Segoe UI',Roboto,Arial,sans-serif;color:#1f2937;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f7;padding:28px 12px;">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:440px;background:#ffffff;border-radius:16px;overflow:hidden;">
            <tr><td style="height:6px;background:{{ $primary }};"></td></tr>
            <tr><td style="padding:28px 28px 8px;text-align:center;">
                @if ($logo)
                    <img src="{{ $logo }}" alt="{{ $client->name }}" style="max-height:56px;max-width:160px;">
                @else
                    <div style="font-size:20px;font-weight:800;">{{ $client->name }}</div>
                @endif
            </td></tr>
            <tr><td style="padding:8px 28px 0;font-size:15px;line-height:1.5;">
                Hi {{ $customerName }},<br>use this code to sign in to your {{ $client->name }} membership:
            </td></tr>
            <tr><td style="padding:20px 28px;text-align:center;">
                <div style="display:inline-block;font-size:34px;letter-spacing:10px;font-weight:800;padding:12px 18px 12px 28px;border-radius:12px;background:#f3f4f6;color:{{ $primary }};font-family:'SFMono-Regular',Menlo,Consolas,monospace;">{{ $code }}</div>
            </td></tr>
            <tr><td style="padding:0 28px 26px;font-size:13px;line-height:1.5;color:#6b7280;">
                The code works for {{ $minutes }} minutes. If you didn't try to sign in, you can ignore this e-mail &mdash; nobody can get in without this code.
            </td></tr>
        </table>
        <div style="font-size:11px;color:#9ca3af;margin-top:14px;">Sent by Qaccounting for {{ $client->name }}</div>
    </td></tr>
</table>
</body>
</html>
