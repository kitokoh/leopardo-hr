/** @jest-environment node */

import { NextRequest } from 'next/server';

const checkoutBody = {
  plan: 'pilot',
  billing: 'annual',
  success_url: 'http://localhost:3000/business/checkout/success?lang=fr&plan=pilot&billing=annual',
  cancel_url: 'http://localhost:3000/business/checkout?lang=fr&plan=pilot&billing=annual',
};

function request(body = checkoutBody, token?: string): NextRequest {
  return new NextRequest('http://localhost:3000/api/billing/checkout', {
    method: 'POST',
    headers: {
      'content-type': 'application/json',
      ...(token ? { cookie: `leopardo_token=${token}` } : {}),
    },
    body: JSON.stringify(body),
  });
}

describe('POST /api/billing/checkout', () => {
  const originalSandbox = process.env.SANDBOX_CHECKOUT;
  const originalSiteUrl = process.env.NEXT_PUBLIC_SITE_URL;

  afterEach(() => {
    jest.restoreAllMocks();
    jest.resetModules();
    if (originalSandbox === undefined) delete process.env.SANDBOX_CHECKOUT;
    else process.env.SANDBOX_CHECKOUT = originalSandbox;
    if (originalSiteUrl === undefined) delete process.env.NEXT_PUBLIC_SITE_URL;
    else process.env.NEXT_PUBLIC_SITE_URL = originalSiteUrl;
  });

  it('requires the tenant session for real checkout', async () => {
    delete process.env.SANDBOX_CHECKOUT;
    delete process.env.NEXT_PUBLIC_SITE_URL;
    const fetchSpy = jest.spyOn(global, 'fetch');
    const { POST } = await import('../route');

    const response = await POST(request());

    expect(response.status).toBe(401);
    await expect(response.json()).resolves.toMatchObject({
      success: false,
      error: 'AUTHENTICATION_REQUIRED',
    });
    expect(fetchSpy).not.toHaveBeenCalled();
  });

  it('forwards the selected interval with the tenant bearer token', async () => {
    delete process.env.SANDBOX_CHECKOUT;
    delete process.env.NEXT_PUBLIC_SITE_URL;
    const fetchSpy = jest.spyOn(global, 'fetch').mockResolvedValue(
      Response.json({
        data: {
          checkout_url: 'https://checkout.stripe.com/session/cs_test',
          session_id: 'cs_test',
        },
      }),
    );
    const { POST } = await import('../route');

    const response = await POST(request(checkoutBody, 'tenant-session-token'));

    expect(response.status).toBe(200);
    expect(fetchSpy).toHaveBeenCalledTimes(1);
    const [url, init] = fetchSpy.mock.calls[0];
    expect(String(url)).toContain('/api/v1/billing/checkout');
    expect(new Headers(init?.headers).get('authorization')).toBe('Bearer tenant-session-token');
    expect(JSON.parse(String(init?.body))).toMatchObject({ plan: 'pilot', billing: 'annual' });
    expect(JSON.parse(String(init?.body))).not.toHaveProperty('email');
  });

  it('simulates annual pricing without provisioning a trial tenant', async () => {
    process.env.SANDBOX_CHECKOUT = 'true';
    delete process.env.NEXT_PUBLIC_SITE_URL;
    const fetchSpy = jest.spyOn(global, 'fetch');
    const { POST } = await import('../route');

    const response = await POST(request());
    const data = await response.json();

    expect(response.status).toBe(200);
    expect(data).toMatchObject({ success: true, sandbox: true, amount: 29000, provisioned: false });
    expect(new URL(data.checkout_url).searchParams.get('amount')).toBe('29000');
    expect(new URL(data.checkout_url).pathname).toBe('/business/checkout/success');
    expect(fetchSpy).not.toHaveBeenCalled();
  });
});
