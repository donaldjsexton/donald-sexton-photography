<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Your verification code</title></head>
<body style="margin:0; padding:32px; background:#f6f1ea; color:#2c2018; font:16px/1.6 Arial, sans-serif;">
    <div style="max-width:600px; margin:0 auto; background:#fffdfa; border:1px solid #e6d9ca; padding:40px 32px;">
        <p style="margin:0 0 4px; font-size:11px; letter-spacing:0.2em; text-transform:uppercase; color:#7a6555;">{{ $brandName }}</p>
        <h1 style="margin:0 0 24px; font-size:24px; line-height:1.2; font-weight:400;">Your verification code</h1>
        <p style="margin:0 0 16px; color:#4a3f36;">Enter this code to {{ $context }}. It expires in {{ $minutes }} minutes.</p>
        <p style="margin:0 0 24px; font-size:34px; letter-spacing:0.3em; font-weight:700; color:#2d1d15;">{{ $code }}</p>
        <p style="margin:0; font-size:13px; color:#7a6555;">If you didn&rsquo;t ask for this, you can ignore this email. Nobody can sign or log in without the code.</p>
    </div>
</body>
</html>
