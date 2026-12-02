import { formatMoney } from '../models/payroll';
import {
  getActiveMobileLocale,
  getMobileExpoCopy,
  intlTagForLocale,
  type ExpoLocale,
} from '../i18n';

export function todayIso(): string {
  return new Date().toISOString().slice(0, 10);
}

export function isoDaysAgo(days: number): string {
  const date = new Date();
  date.setDate(date.getDate() - days);
  return date.toISOString().slice(0, 10);
}

export function formatDate(
  value: string | null | undefined,
  locale: ExpoLocale = getActiveMobileLocale(),
): string {
  if (!value) return '—';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return value;
  return date.toLocaleDateString(intlTagForLocale(locale), {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  });
}

export function formatDateTime(
  value: string | null | undefined,
  locale: ExpoLocale = getActiveMobileLocale(),
): string {
  if (!value) return '—';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return value;
  return date.toLocaleString(intlTagForLocale(locale), {
    day: '2-digit',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
  });
}

export function relativeTime(
  value: string | null | undefined,
  locale: ExpoLocale = getActiveMobileLocale(),
): string {
  if (!value) return '';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return '';
  const diffMs = Date.now() - date.getTime();
  const minutes = Math.round(diffMs / 60000);
  const copy = getMobileExpoCopy(locale).common;
  if (minutes < 1) return copy.justNow;
  if (minutes < 60) return copy.minutesAgo(minutes);
  const hours = Math.round(minutes / 60);
  if (hours < 24) return copy.hoursAgo(hours);
  const days = Math.round(hours / 24);
  return copy.daysAgo(days);
}

export { formatMoney };
