import { reportCsv } from '../report-csv';

it('exports only the expiry fields, with spreadsheet-safe names', () => {
  const csv = reportCsv('contract-expiry', [{
    id: 3, employee_id: 8, employee: { first_name: ' =SUM(A1)', last_name: 'A;"B"' },
    contract_type: 'CDD', end_date: '2027-01-01', salary: 9000, clauses: 'confidential', signed_document_path: 'private.pdf',
  }], 'fr');
  expect(csv.charCodeAt(0)).toBe(0xfeff);
  expect(csv).toContain('"\' =SUM(A1) A;""B"""');
  expect(csv).not.toMatch(/9000|confidential|private/);
});

it('exports decimal payroll values for the selected period', () => {
  const data = { period: '2026-09', count: 1, total_gross: '6000.50', total_net: 5000, total_ir: -12, draft: 0, validated: 1 };
  expect(reportCsv('payroll-summary', data, 'tr')).toContain('"6000,50";"5000";"-12"');
  expect(reportCsv('payroll-summary', data, 'en')).toContain('"6000.50","5000","-12"');
  expect(() => reportCsv('payroll-summary', { ...data, total_net: null }, 'fr')).toThrow();
});

it('keeps the headcount total separate from each breakdown', () => {
  const csv = reportCsv('headcount', {
    total: 10, by_department: [{ department_id: 5, count: '6' }], by_contract_type: [], by_gender: [{ gender: null, count: 2 }],
  }, 'en');
  expect(csv).toContain('"total","","10"');
  expect(csv).toContain('"by_department","5","6"');
  expect(csv).toContain('"by_gender","","2"');
});

it('preserves leave types and fractional days', () => {
  const csv = reportCsv('leave-balances', [{
    year: 2026, employee_id: 2, absence_type: { name: 'Congé payé' }, balance: 2.5, used: 1, pending: 0,
  }], 'fr');
  expect(csv).toContain('"Congé payé";"2,5";"1";"0"');
});

it('handles empty training results and rejects invalid counts', () => {
  expect(reportCsv('training-progress', [], 'ar')).toContain('التسجيلات');
  expect(reportCsv('training-progress', { completed: 17 }, 'en')).toContain('"completed","17"');
  expect(() => reportCsv('training-progress', { message: 'unavailable' }, 'en')).toThrow();
});

it.each([
  ['fr', 'Période'],
  ['en', 'Period'],
  ['ar', 'الفترة'],
  ['tr', 'Dönem'],
] as const)('localizes CSV headers in %s', (locale, expectedHeader) => {
  const csv = reportCsv('payroll-summary', {
    period: '2026-12', count: 0, total_gross: 0, total_net: 0, total_ir: 0, draft: 0, validated: 0,
  }, locale);
  expect(csv).toContain(expectedHeader);
});
