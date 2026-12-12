import { ImageResponse } from 'next/og';

export const alt = 'Verinox dijital altyapı çözümleri';
export const size = { width: 1200, height: 630 };
export const contentType = 'image/png';

export default function OpenGraphImage() {
  return new ImageResponse(
    <div style={{ width: '100%', height: '100%', display: 'flex', flexDirection: 'column', justifyContent: 'space-between', padding: '68px', background: 'linear-gradient(135deg, #f5faf6 0%, #d8f3e8 55%, #a6ddc9 100%)', color: '#102b34', fontFamily: 'Arial, sans-serif' }}>
      <div style={{ display: 'flex', alignItems: 'center', gap: '16px', fontSize: 34, fontWeight: 800, letterSpacing: '-1px' }}><span style={{ width: 48, height: 48, borderRadius: 14, display: 'flex', alignItems: 'center', justifyContent: 'center', background: '#0b796d', color: 'white' }}>V</span>verinox<span style={{ color: '#0b796d', marginLeft: '-16px' }}>.</span></div>
      <div style={{ display: 'flex', flexDirection: 'column', maxWidth: 930 }}><div style={{ color: '#0b796d', fontSize: 20, fontWeight: 700, letterSpacing: '3px', textTransform: 'uppercase' }}>İşletmeler için dijital altyapı</div><div style={{ marginTop: 22, fontSize: 64, lineHeight: 1.08, fontWeight: 700, letterSpacing: '-3px' }}>Dijital dünyada sağlam bir yeriniz olsun.</div></div>
      <div style={{ fontSize: 20, color: '#55716b' }}>Alan adı · Web hosting · VDS · Kurumsal e-posta</div>
    </div>,
    { ...size },
  );
}
