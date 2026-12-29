/**
 * @jest-environment node
 */
import { GET } from '../route';

const ORIGINAL_VERSION = process.env.NEXT_PUBLIC_RELEASE_VERSION;
const ORIGINAL_SHA = process.env.NEXT_PUBLIC_RELEASE_SHA;

afterEach(() => {
  if (ORIGINAL_VERSION === undefined) {
    delete process.env.NEXT_PUBLIC_RELEASE_VERSION;
  } else {
    process.env.NEXT_PUBLIC_RELEASE_VERSION = ORIGINAL_VERSION;
  }

  if (ORIGINAL_SHA === undefined) {
    delete process.env.NEXT_PUBLIC_RELEASE_SHA;
  } else {
    process.env.NEXT_PUBLIC_RELEASE_SHA = ORIGINAL_SHA;
  }
});

describe('GET /api/meta/version (#10705)', () => {
  it('returns the immutable release identity without caching', async () => {
    process.env.NEXT_PUBLIC_RELEASE_VERSION = 'v4.35.8';
    process.env.NEXT_PUBLIC_RELEASE_SHA = 'a'.repeat(40);

    const response = await GET();
    const payload = await response.json();

    expect(response.status).toBe(200);
    expect(payload).toEqual({ status: 'ok', version: 'v4.35.8', sha: 'a'.repeat(40) });
    expect(response.headers.get('Cache-Control')).toBe('no-store, max-age=0');
  });

  it('fails closed when either build identity field is absent or invalid', async () => {
    process.env.NEXT_PUBLIC_RELEASE_VERSION = 'latest';
    delete process.env.NEXT_PUBLIC_RELEASE_SHA;

    const response = await GET();

    expect(response.status).toBe(503);
    await expect(response.json()).resolves.toEqual({
      status: 'unavailable',
      version: null,
      sha: null,
    });
  });
});
