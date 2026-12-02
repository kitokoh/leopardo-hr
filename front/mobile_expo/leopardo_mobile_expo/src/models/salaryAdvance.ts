import { getActiveMobileLocale, getMobileExpoCopy, type ExpoLocale } from '../i18n';

export type SalaryAdvance = {
  id: number;
  employee_id: number;
  status: string;
  amount: number | null;
  currency: string;
  reason?: string | null;
  decision_comment?: string | null;
  repayment_months?: number | null;
  monthly_deduction?: number | null;
  amount_remaining?: number | null;
  requested_at?: string | null;
  created_at?: string | null;
};

export function advanceStatusLabel(
  status: string,
  locale: ExpoLocale = getActiveMobileLocale(),
): string {
  return getMobileExpoCopy(locale).advances.statuses[status] ?? status;
}
