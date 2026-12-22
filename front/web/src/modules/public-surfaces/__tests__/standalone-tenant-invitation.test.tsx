import { render, screen } from '@testing-library/react';
import { getBrandLineCopy } from '../copy/brand-line-copy';
import { localizeSurfaceIdentity } from '../copy/surfaces-copy';
import { SurfaceTenantInvitation } from '../kernel/components/SurfaceTenantInvitation';
import { RESTAURANT_SURFACE } from '../restaurants/identity/restaurant-identity';
import { TRAVEL_SURFACE } from '../travel/identity/travel-identity';
import { RETAIL_SURFACE } from '../retail/identity/retail-identity';
import { TRADE_SURFACE } from '../trade/identity/trade-identity';
import { HOSPITALITY_SURFACE } from '../hospitality/identity/hospitality-identity';
import { PHARMACY_SURFACE } from '../pharmacy/identity/pharmacy-identity';
import { MOBILITY_SURFACE } from '../vtc/identity/mobility-identity';
import { getSurfaceTenantOrigins } from '@/lib/dashboard-app-url';

describe('professional entry points for the opted-in standalone builds', () => {
  beforeEach(() => {
    jest.replaceProperty(process, 'env', { ...process.env });
    delete process.env.NEXT_PUBLIC_STANDALONE_TENANT_SURFACE;
    delete process.env.PORTAL_APP_URL;
    delete process.env.NEXT_PUBLIC_PORTAL_APP_URL;
    delete process.env.DASHBOARD_APP_URL;
    delete process.env.NEXT_PUBLIC_DASHBOARD_APP_URL;
  });

  afterEach(() => jest.restoreAllMocks());

  it.each([
    { identity: RESTAURANT_SURFACE, brand: 'Zeat', brandKey: 'restaurants', pack: 'restaurant', sector: 'restaurant', profil: 'principal' },
    { identity: TRAVEL_SURFACE, brand: 'Gvoyage', brandKey: 'travel', pack: 'agence-de-voyage', sector: 'travel', profil: null },
    { identity: RETAIL_SURFACE, brand: 'Tijaroq', brandKey: 'retail', pack: 'retail', sector: 'commerce', profil: null },
    { identity: TRADE_SURFACE, brand: 'Daryli', brandKey: 'trade', pack: 'trade', sector: 'commerce', profil: null },
    { identity: HOSPITALITY_SURFACE, brand: 'Rouvana', brandKey: 'hospitality', pack: 'hospitality', sector: 'hospitality', profil: null },
    { identity: PHARMACY_SURFACE, brand: 'Pharmax', brandKey: 'pharmacy', pack: 'pharmacy', sector: 'pharmacy', profil: null },
    { identity: MOBILITY_SURFACE, brand: 'Rimaya', brandKey: 'vtc', pack: 'vtc', sector: 'mobility', profil: null },
  ])('renders the professional links and brand for $brand', ({ identity, brand, brandKey, pack, sector, profil }) => {
    process.env.NEXT_PUBLIC_STANDALONE_TENANT_SURFACE = identity.vertical;
    for (const locale of ['fr', 'en', 'tr', 'ar']) {
      expect(localizeSurfaceIdentity(identity, locale).displayName).toBe(brand);
      expect(getBrandLineCopy(brandKey, locale)?.displayName).toBe(brand);
    }
    render(<SurfaceTenantInvitation identity={identity} locale="tr" />);

    const [signupLink, loginLink] = screen.getAllByRole('link');
    const signup = new URL(signupLink.getAttribute('href')!);
    const login = new URL(loginLink.getAttribute('href')!);
    expect(signup.origin).toBe('https://leopardo-web-prod.leopardo-prod.workers.dev');
    expect(signup.pathname).toBe('/business/signup');
    expect(Object.fromEntries(signup.searchParams)).toEqual({ pack, sector, lang: 'tr' });
    expect(login.origin).toBe('https://leopardo-dashboard-prod.leopardo-prod.workers.dev');
    expect(login.pathname).toBe('/auth/login');
    expect(login.searchParams.get('vertical')).toBe(identity.vertical);
    expect(login.searchParams.get('profil')).toBe(profil);
    expect(login.searchParams.get('lang')).toBe('tr');
  });

  it('honors valid runtime and build origins with sensible fallback', () => {
    process.env.NEXT_PUBLIC_STANDALONE_TENANT_SURFACE = 'restaurant';
    process.env.PORTAL_APP_URL = 'javascript:alert(1)';
    process.env.NEXT_PUBLIC_PORTAL_APP_URL = 'https://portal.example.test/';
    process.env.DASHBOARD_APP_URL = 'http://localhost:3003/';
    process.env.NEXT_PUBLIC_DASHBOARD_APP_URL = 'https://dashboard.example.test/';
    expect(getSurfaceTenantOrigins('restaurant')).toEqual({
      signupOrigin: 'https://portal.example.test',
      dashboardOrigin: 'http://localhost:3003',
    });
  });

  it('leaves other surfaces and the main portal unchanged', () => {
    process.env.DASHBOARD_APP_URL = 'https://dashboard.example.test/';
    expect(getSurfaceTenantOrigins('restaurant')).toEqual({
      dashboardOrigin: 'https://dashboard.example.test',
    });
    process.env.NEXT_PUBLIC_STANDALONE_TENANT_SURFACE = 'restaurant';
    expect(getSurfaceTenantOrigins('retail')).toEqual({
      dashboardOrigin: 'https://dashboard.example.test',
    });
  });
});
