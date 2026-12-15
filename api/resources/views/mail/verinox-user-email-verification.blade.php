<!doctype html>
<html lang="tr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#f4f7f5;font-family:Arial,Helvetica,sans-serif;color:#102b34">
  <main style="max-width:560px;margin:32px auto;padding:32px;background:#fff;border:1px solid #dfe9e4;border-radius:12px">
    <p style="margin:0 0 24px;color:#0b796d;font-size:22px;font-weight:700">verinox.</p>
    <h1 style="font-size:22px">E-posta adresinizi doğrulayın</h1>
    <p style="color:#60777b;line-height:1.6">Verinox müşteri hesabı oluşturma isteği aldık. Hesabınızı ancak bu adrese erişiminiz doğrulandıktan sonra oluşturacağız. İsteği siz başlatmadıysanız e-postayı yok sayabilirsiniz.</p>
    <p style="margin:24px 0"><a href="{{ $verificationUrl }}" style="display:inline-block;padding:13px 18px;border-radius:7px;background:#09232b;color:#fff;text-decoration:none;font-weight:700">Doğrulama sayfasını aç</a></p>
    <p style="color:#60777b;line-height:1.6">Sayfada sekiz haneli kodu girin. Kod 20 dakika geçerlidir ve en fazla beş deneme yapılabilir:</p>
    <p style="padding:16px;background:#f4f7f5;border-radius:7px;text-align:center;font-size:24px;font-weight:700;letter-spacing:5px">{{ $code }}</p>
    <p style="color:#60777b;font-size:12px;line-height:1.6">Bu kodu kimseyle paylaşmayın. Verinox ekibi doğrulama kodunuzu istemez.</p>
  </main>
</body>
</html>
