'use client';

import { useEffect, useState } from 'react';

export default function NotificationPreferences() {
  const [emailEnabled, setEmailEnabled] = useState(true);
  const [whatsappEnabled, setWhatsappEnabled] = useState(false);
  const [whatsappAvailable, setWhatsappAvailable] = useState(false);
  const [whatsappPhoneVerified, setWhatsappPhoneVerified] = useState(false);
  const [phone, setPhone] = useState('');
  const [currentPassword, setCurrentPassword] = useState('');
  const [phoneCode, setPhoneCode] = useState('');
  const [phoneCodeSent, setPhoneCodeSent] = useState(false);
  const [phoneFormOpen, setPhoneFormOpen] = useState(false);
  const [phoneBusy, setPhoneBusy] = useState(false);
  const [loaded, setLoaded] = useState(false);
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');

  useEffect(() => {
    let active = true;
    void fetch('/api/verinox/notification-preferences', { headers: { Accept: 'application/json' }, cache: 'no-store' })
      .then(async (response) => {
        const payload: unknown = await response.json();
        if (!response.ok || !payload || typeof payload !== 'object') throw new Error('Bildirim tercihi yüklenemedi.');
        const data = (payload as Record<string, unknown>).data;
        if (!data || typeof data !== 'object') throw new Error('Bildirim yanıtı geçersiz.');
        const preferences = data as Record<string, unknown>;
        if (typeof preferences.support_email_enabled !== 'boolean' || typeof preferences.support_whatsapp_enabled !== 'boolean' || typeof preferences.whatsapp_available !== 'boolean' || typeof preferences.whatsapp_phone_verified !== 'boolean') throw new Error('Bildirim yanıtı geçersiz.');
        if (active) {
          setEmailEnabled(preferences.support_email_enabled);
          setWhatsappEnabled(preferences.support_whatsapp_enabled);
          setWhatsappAvailable(preferences.whatsapp_available);
          setWhatsappPhoneVerified(preferences.whatsapp_phone_verified);
        }
      })
      .catch((reason: unknown) => { if (active) setError(reason instanceof Error ? reason.message : 'Bildirim tercihi yüklenemedi.'); })
      .finally(() => { if (active) setLoaded(true); });
    return () => { active = false; };
  }, []);

  async function save() {
    if (!loaded || busy) return;
    setBusy(true); setError(''); setMessage('');
    try {
      const response = await fetch('/api/verinox/notification-preferences', { method: 'PATCH', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ support_email_enabled: emailEnabled, support_whatsapp_enabled: whatsappEnabled }), cache: 'no-store' });
      const payload: unknown = await response.json();
      if (!response.ok || !payload || typeof payload !== 'object') {
        const detail = payload && typeof payload === 'object' ? (payload as Record<string, unknown>).error : null;
        throw new Error(typeof detail === 'string' ? detail : 'Tercih kaydedilemedi.');
      }
      setMessage('Tercihiniz kaydedildi.');
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Tercih kaydedilemedi.'); }
    finally { setBusy(false); }
  }

  async function verifyPhone(operation: 'request' | 'verify') {
    if (phoneBusy) return;
    setPhoneBusy(true); setError(''); setMessage('');
    try {
      const response = await fetch('/api/verinox/phone-verification', {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({ operation, phone_e164: phone, current_password: currentPassword, ...(operation === 'verify' ? { code: phoneCode } : {}) }),
        cache: 'no-store',
      });
      const payload: unknown = await response.json();
      if (!response.ok || !payload || typeof payload !== 'object') {
        const detail = payload && typeof payload === 'object' ? (payload as Record<string, unknown>).error : null;
        throw new Error(typeof detail === 'string' ? detail : 'Telefon doğrulanamadı.');
      }
      if (operation === 'request') {
        const data = (payload as Record<string, unknown>).data;
        if (data && typeof data === 'object' && (data as Record<string, unknown>).already_verified === true) {
          setPhoneFormOpen(false);
          setPhone('');
          setCurrentPassword('');
          setMessage('Bu telefon numarası hesabınızda zaten doğrulanmış.');
          return;
        }
        setPhoneCodeSent(true);
        setMessage('Doğrulama kodu gönderildi.');
      } else {
        const preferencesResponse = await fetch('/api/verinox/notification-preferences', { headers: { Accept: 'application/json' }, cache: 'no-store' });
        const preferencesPayload: unknown = await preferencesResponse.json();
        const preferencesData = preferencesPayload && typeof preferencesPayload === 'object' ? (preferencesPayload as Record<string, unknown>).data : null;
        if (!preferencesResponse.ok || !preferencesData || typeof preferencesData !== 'object') throw new Error('Telefon doğrulandı ancak tercihleri yenileyemiyoruz.');
        const data = preferencesData as Record<string, unknown>;
        setEmailEnabled(data.support_email_enabled === true);
        setWhatsappEnabled(data.support_whatsapp_enabled === true);
        setWhatsappPhoneVerified(data.whatsapp_phone_verified === true);
        setWhatsappAvailable(data.whatsapp_available === true);
        setPhoneCodeSent(false);
        setPhoneCode('');
        setPhoneFormOpen(false);
        setPhone('');
        setCurrentPassword('');
        setMessage('Telefon numaranız doğrulandı.');
      }
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Telefon doğrulanamadı.'); }
    finally { setPhoneBusy(false); }
  }

  return <section className="card" aria-labelledby="notification-preferences-heading">
    <h2 id="notification-preferences-heading">Bildirim tercihleri</h2>
    <p>Destek talepleriniz yanıtlandığında e-posta veya WhatsApp üzerinden haber almayı seçebilirsiniz. Hesap içi bildirimleriniz gelen kutusunda kalır.</p>
    <label className="notification-preference"><input type="checkbox" checked={emailEnabled} disabled={!loaded || busy} onChange={(event) => setEmailEnabled(event.target.checked)} /> Destek yanıtları için e-posta gönder</label>
    <label className="notification-preference"><input type="checkbox" checked={whatsappEnabled} disabled={!loaded || busy || (!whatsappAvailable && !whatsappEnabled)} onChange={(event) => setWhatsappEnabled(event.target.checked)} /> Destek yanıtları için WhatsApp bildirimi gönder</label>
    {!whatsappAvailable && <p className="notice">WhatsApp bildirimini açmak için {whatsappPhoneVerified ? 'Verinox WhatsApp hizmetinin etkinleştirilmesi' : 'telefon numaranızın doğrulanması ve Verinox WhatsApp hizmetinin etkinleştirilmesi'} gerekir.</p>}
    {whatsappPhoneVerified && !phoneFormOpen && <button type="button" className="support-secondary" onClick={() => setPhoneFormOpen(true)}>Telefon numarasını değiştir</button>}
    {whatsappPhoneVerified && phoneFormOpen && <button type="button" className="support-secondary" onClick={() => { setPhoneFormOpen(false); setPhoneCodeSent(false); setPhone(''); setPhoneCode(''); setCurrentPassword(''); }}>İptal</button>}
    {(!whatsappPhoneVerified || phoneFormOpen) && <div className="notification-phone-verification">
      <h3>{whatsappPhoneVerified ? 'Telefon numaranızı değiştirin' : 'Telefon numaranızı doğrulayın'}</h3>
      <p>Numaranızı uluslararası biçimde girin (ör. +905551234567). SMS kodu numara sahipliğinizi doğrular; WhatsApp bildirimleri yalnızca bu tercihi açtığınızda gönderilir.</p>
      <label>Telefon numarası<input autoComplete="tel" inputMode="tel" value={phone} disabled={phoneBusy || phoneCodeSent} onChange={(event) => setPhone(event.target.value)} placeholder="+905551234567" /></label>
      <label>Mevcut parola<input autoComplete="current-password" type="password" value={currentPassword} disabled={phoneBusy} onChange={(event) => setCurrentPassword(event.target.value)} /></label>
      {phoneCodeSent ? <>
        <label>Doğrulama kodu<input inputMode="numeric" autoComplete="one-time-code" maxLength={6} value={phoneCode} disabled={phoneBusy} onChange={(event) => setPhoneCode(event.target.value.replace(/\D/g, '').slice(0, 6))} /></label>
        <button type="button" className="submit" disabled={phoneBusy || phoneCode.length !== 6} onClick={() => void verifyPhone('verify')}>{phoneBusy ? 'Doğrulanıyor…' : 'Telefonu doğrula'}</button>
        <button type="button" className="support-secondary" disabled={phoneBusy} onClick={() => void verifyPhone('request')}>Yeni kod gönder</button>
      </> : <button type="button" className="submit" disabled={phoneBusy || !phone.trim() || !currentPassword} onClick={() => void verifyPhone('request')}>{phoneBusy ? 'Kod gönderiliyor…' : 'Doğrulama kodu gönder'}</button>}
    </div>}
    {error && <p className="form-status" role="alert">{error}</p>}
    {message && <p className="form-status success" role="status">{message}</p>}
    <button type="button" className="submit" disabled={!loaded || busy} onClick={() => void save()}>{busy ? 'Kaydediliyor…' : 'Tercihi kaydet'}</button>
  </section>;
}
