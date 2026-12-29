/** Keep the resolved language on a same-site public link, without touching API queries. */
export function surfaceLocaleHref(href: string, locale?: string): string {
  if (!locale || !href.startsWith('/') || href.startsWith('//') || href.includes('\\')) return href;
  const url = new URL(href, 'https://surface.invalid');
  url.searchParams.set('lang', locale);
  return `${url.pathname}${url.search}${url.hash}`;
}
