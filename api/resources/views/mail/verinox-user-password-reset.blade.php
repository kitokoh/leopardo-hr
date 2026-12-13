<!doctype html>
<html lang="tr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#f4f7f5;font-family:Arial,Helvetica,sans-serif;color:#102b34">
  <main style="max-width:560px;margin:32px auto;padding:32px;background:#fff;border:1px solid #dfe9e4;border-radius:12px">
    <p style="margin:0 0 24px;color:#0b796d;font-size:22px;font-weight:700">verinox.</p>
    <h1 style="font-size:22px">Parolanızı sıfırlayın</h1>
    <p style="color:#60777b;line-height:1.6">Verinox müşteri hesabınız için parola sıfırlama talebi aldık. Talep size ait değilse bu e-postayı yok sayabilirsiniz; mevcut parolanız değişmez.</p>
    <p style="margin:24px 0"><a href="{{ $resetUrl }}" style="display:inline-block;padding:13px 18px;border-radius:7px;background:#09232b;color:#fff;text-decoration:none;font-weight:700">Parolayı sıfırla</a></p>
    <p style="color:#60777b;line-height:1.6">Sıfırlama kodu 60 dakika geçerlidir ve yalnızca bir kez kullanılabilir. Sayfayı düğmeyle açın, e-posta adresinizi ve aşağıdaki kodu girin:</p>
    <p style="padding:16px;background:#f4f7f5;border-radius:7px;text-align:center;font-size:20px;font-weight:700;letter-spacing:3px">{{ $token }}</p>
    <p style="color:#60777b;font-size:12px;line-height:1.6">Bu kodu veya bağlantıyı kimseyle paylaşmayın. Verinox ekibi parolanızı ya da sıfırlama kodunuzu istemez.</p>
  </main>
</body>
</html>
