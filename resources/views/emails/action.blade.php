{{-- Account email with one button (password reset, email verification). Inline styles only:
     mail apps drop <style> and external CSS. No images, so nothing is hidden when images are blocked. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f1e8;font-family:Arial,Helvetica,sans-serif;color:#14251f;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f1e8;">
<tr><td align="center" style="padding:32px 16px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border:1px solid #d9d4c5;border-radius:10px;">
    <tr><td style="padding:22px 28px;background:#053b30;border-radius:10px 10px 0 0;font-size:22px;font-weight:bold;color:#ffffff;">RuteStrip</td></tr>
    <tr><td style="padding:28px;">
        <h1 style="margin:0 0 16px;font-size:22px;line-height:1.3;color:#053b30;">{{ $subject }}</h1>
        <p style="margin:0 0 8px;font-size:16px;line-height:1.6;">{{ __('Halo :name,', ['name' => $name]) }}</p>
        <p style="margin:0 0 24px;font-size:16px;line-height:1.6;">{{ $intro }}</p>
        <table role="presentation" cellpadding="0" cellspacing="0"><tr>
            <td style="background:#047857;border-radius:8px;">
                <a href="{{ $url }}" style="display:inline-block;padding:14px 26px;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">{{ $button }}</a>
            </td>
        </tr></table>
        <p style="margin:24px 0 0;font-size:14px;line-height:1.6;color:#4b5b55;">{{ $note }}</p>
        <p style="margin:20px 0 6px;font-size:14px;line-height:1.6;color:#4b5b55;">{{ __('Tombol tidak bisa ditekan? Salin alamat ini ke browser:') }}</p>
        <p style="margin:0;font-size:13px;line-height:1.5;word-break:break-all;"><a href="{{ $url }}" style="color:#047857;">{{ $url }}</a></p>
    </td></tr>
    <tr><td style="padding:16px 28px;border-top:1px solid #e6e1d3;font-size:13px;line-height:1.5;color:#4b5b55;">
        {{ __('Email ini dikirim otomatis dari rutestrip.ai.id. Balasan ke alamat ini tidak dibaca.') }}
    </td></tr>
    </table>
</td></tr>
</table>
</body>
</html>
