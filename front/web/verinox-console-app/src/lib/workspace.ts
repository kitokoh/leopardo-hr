type Row = Record<string, unknown>;
type Summary = { title: string; status: string; detail: string[]; amount?: string };
export type Section = { state: 'available'; items: Summary[] } | { state: 'unavailable' | 'error' };
const states = new Map([
  ['active', 'Etkin'], ['pending', 'Bekliyor'], ['suspended', 'Askıda'],
  ['expired', 'Süresi doldu'], ['paid', 'Ödendi'], ['refunded', 'İade edildi'],
  ['open', 'Açık'], ['unpaid', 'Ödenmedi'], ['overdue', 'Vadesi geçti'], ['cancelled', 'İptal edildi'],
]);
const isRow = (value: unknown): value is Row => !!value && typeof value === 'object' && !Array.isArray(value);
const isCount = (value: unknown): value is number => typeof value === 'number' && Number.isSafeInteger(value) && value >= 0;

function amount(minor: unknown, currency: unknown) {
  if (!isCount(minor) || currency !== 'TRY') return undefined;
  const digits = String(minor).padStart(3, '0');
  const units = Number(digits.slice(0, -2)).toLocaleString('tr-TR');
  return `${units},${digits.slice(-2)} TRY`;
}

const workspaceDate = /^(\d{4})-(\d{2})-(\d{2})(?:T(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d(?:\.\d{1,6})?)?(?:Z|[+-](?:[01]\d|2[0-3]):[0-5]\d))?$/;
const utcCalendar = new Intl.DateTimeFormat('tr-TR', {
  day: '2-digit', month: '2-digit', year: 'numeric', timeZone: 'UTC',
});

function isZonedInstant(value: unknown): value is string {
  return typeof value === 'string' && value.includes('T');
}

function date(value: unknown) {
  if (typeof value !== 'string' || value.length > 32) return null;
  const parts = workspaceDate.exec(value);
  if (!parts || parts[1] === '0000') return null;
  const day = new Date(value.slice(0, 10));
  if (!Number.isFinite(day.getTime()) || day.toISOString().slice(0, 10) !== value.slice(0, 10)) return null;
  // Civil dates are already final. Zoned instants use UTC, not device time.
  if (value.length === 10) return [parts[3], parts[2], parts[1]].join('.');
  const instant = new Date(value);
  if (!Number.isFinite(instant.getTime())) return null;
  const { day: d, month, year } = Object.fromEntries(
    utcCalendar.formatToParts(instant).map(part => [part.type, part.value]),
  );
  return year.length <= 4 ? [d, month, year.padStart(4, '0')].join('.') : null;
}

function bytes(value: number) {
  const index = value < 1024 ? 0 : value < 1024 ** 2 ? 1 : value < 1024 ** 3 ? 2 : 3;
  const size = (value / 1024 ** index).toLocaleString('tr-TR', { maximumFractionDigits: 1 });
  return `${size} ${['B', 'KB', 'MB', 'GB'][index]}`;
}

function readSection(
  value: unknown, label: string, describe: (row: Row) => Pick<Summary, 'detail' | 'amount'>,
): Section {
  const error = { state: 'error' } as const;
  if (!isRow(value) || !Array.isArray(value.items)) return error;
  if (value.status === 'unavailable') {
    return value.items.length === 0 && typeof value.reason_code === 'string'
      && ['provider_not_configured', 'billing_not_configured'].includes(value.reason_code)
      ? { state: 'unavailable' } : error;
  }
  if (value.status !== 'available' || value.reason_code != null) return error;
  const items: Summary[] = [];
  for (const row of value.items) {
    if (!isRow(row)) return error;
    const title = row[label];
    if (typeof title !== 'string' || !title.trim() || title.length > 320 || typeof row.status !== 'string') return error;
    items.push({ title: title.trim(), status: states.get(row.status) ?? 'Bilinmiyor', ...describe(row) });
  }
  return { state: 'available', items };
}

// Project only fields intended for display. Never pass provider responses to the browser.
export function parseWorkspace(payload: unknown) {
  if (!isRow(payload) || !isRow(payload.data)) return null;
  return {
    services: readSection(payload.data.services, 'name', row => {
      const renewal = date(row.renewal_at);
      const zone = isZonedInstant(row.renewal_at) ? ' (UTC)' : '';
      return { detail: [renewal ? `Yenileme${zone}: ${renewal}` : 'Yenileme tarihi belirtilmedi.'] };
    }),
    mailboxes: readSection(payload.data.mailboxes, 'address', row => {
      const detail = [];
      if (isCount(row.used_bytes)) detail.push(`Kullanılan alan: ${bytes(row.used_bytes)}`);
      if (isCount(row.quota_bytes)) detail.push(`Kota: ${bytes(row.quota_bytes)}`);
      return { detail };
    }),
    invoices: readSection(payload.data.invoices, 'number', row => {
      const total = amount(row.total_minor, row.currency);
      const due = date(row.due_at);
      const paid = row.status === 'paid' && date(row.paid_at);
      const detail = [];
      if (!total) detail.push('Tutar bilgisi gösterilemiyor.');
      if (due) detail.push(`Son ödeme tarihi${isZonedInstant(row.due_at) ? ' (UTC)' : ''}: ${due}`);
      if (paid) detail.push(`Ödeme tarihi${isZonedInstant(row.paid_at) ? ' (UTC)' : ''}: ${paid}`);
      return { amount: total, detail };
    }),
  };
}
