import type { AppLocale } from './i18n';

const headers = {
  'payroll-summary': {
    fr: ['Période', 'Bulletins', 'Brut', 'Net', 'Impôt sur le revenu', 'Brouillons', 'Validés'],
    en: ['Period', 'Payslips', 'Gross', 'Net', 'Income tax', 'Drafts', 'Validated'],
    ar: ['الفترة', 'القسائم', 'الإجمالي', 'الصافي', 'ضريبة الدخل', 'المسودات', 'المعتمدة'],
    tr: ['Dönem', 'Bordrolar', 'Brüt', 'Net', 'Gelir vergisi', 'Taslaklar', 'Onaylananlar'],
  },
  'contract-expiry': {
    fr: ['Contrat', 'ID salarié', 'Salarié', 'Type', 'Début', 'Fin', 'Statut'],
    en: ['Contract', 'Employee ID', 'Employee', 'Type', 'Start', 'End', 'Status'],
    ar: ['العقد', 'رقم الموظف', 'الموظف', 'النوع', 'البداية', 'النهاية', 'الحالة'],
    tr: ['Sözleşme', 'Çalışan no', 'Çalışan', 'Tür', 'Başlangıç', 'Bitiş', 'Durum'],
  },
  'leave-balances': {
    fr: ['Année', 'ID salarié', 'Salarié', 'Type de congé', 'Solde', 'Utilisé', 'En attente'],
    en: ['Year', 'Employee ID', 'Employee', 'Leave type', 'Balance', 'Used', 'Pending'],
    ar: ['السنة', 'رقم الموظف', 'الموظف', 'نوع الإجازة', 'الرصيد', 'المستخدم', 'قيد الانتظار'],
    tr: ['Yıl', 'Çalışan no', 'Çalışan', 'İzin türü', 'Bakiye', 'Kullanılan', 'Bekleyen'],
  },
  headcount: {
    fr: ['Répartition', 'Groupe', 'Nombre'],
    en: ['Breakdown', 'Group', 'Count'],
    ar: ['التوزيع', 'المجموعة', 'العدد'],
    tr: ['Dağılım', 'Grup', 'Sayı'],
  },
  'training-progress': {
    fr: ['Statut', 'Inscriptions'],
    en: ['Status', 'Enrollments'],
    ar: ['الحالة', 'التسجيلات'],
    tr: ['Durum', 'Kayıtlar'],
  },
};

type Row = Record<string, unknown>;
function record(value: unknown): Row {
  if (!value || typeof value !== 'object' || Array.isArray(value)) throw new Error('Expected report record');
  return value as Row;
}

function numeric(value: unknown) {
  if (typeof value === 'number' && Number.isFinite(value)) return value;
  if (typeof value === 'string' && /^-?\d+(\.\d+)?$/.test(value)) return value;
  throw new Error('Invalid report number');
}

function employee(row: Row) {
  const person = record(row.employee ?? {});
  return [person.first_name, person.last_name].filter(Boolean).join(' ');
}

// Project only the fields needed for the report. ContractResource also contains
// salary, clauses and document paths that do not belong in an expiry list.
function rowsFor(id: keyof typeof headers, data: unknown): unknown[][] {
  if (id === 'contract-expiry' || id === 'leave-balances') {
    if (!Array.isArray(data)) throw new Error('Invalid report collection');
    return data.map(item => {
      const r = record(item);
      const person = [numeric(r.employee_id), employee(r)];
      if (id === 'contract-expiry') {
        if (!r.end_date) throw new Error('Missing expiry');
        return [numeric(r.id), ...person, r.contract_type ?? r.type, r.start_date, r.end_date, r.status];
      }
      return [numeric(r.year), ...person, record(r.absence_type ?? {}).name ?? r.absence_type_id,
        numeric(r.balance), numeric(r.used), numeric(r.pending)];
    });
  }
  if (id === 'training-progress') {
    // PHP serializes an empty status map as [].
    if (Array.isArray(data) && !data.length) return [];
    return Object.entries(record(data)).map(([status, count]) => [status, numeric(count)]);
  }
  const r = record(data);
  if (id === 'payroll-summary') {
    if (typeof r.period !== 'string' || !/^\d{4}-(0[1-9]|1[0-2])$/.test(r.period)) throw new Error('Invalid period');
    return [[r.period, ...['count', 'total_gross', 'total_net', 'total_ir', 'draft', 'validated'].map(k => numeric(r[k]))]];
  }
  const rows: unknown[][] = [['total', '', numeric(r.total)]];
  for (const [group, key] of [['by_department', 'department_id'], ['by_contract_type', 'contract_type'], ['by_gender', 'gender']]) {
    const entries = r[group];
    if (!Array.isArray(entries)) throw new Error('Missing breakdown');
    for (const entry of entries) {
      const item = record(entry);
      rows.push([group, item[key], numeric(item.count)]);
    }
  }
  return rows;
}

export function reportCsv(id: string, data: unknown, locale: AppLocale): string {
  if (!Object.hasOwn(headers, id)) throw new Error('Unsupported report');
  const key = id as keyof typeof headers;
  const separator = locale === 'fr' || locale === 'tr' ? ';' : ',';
  function cell(value: unknown) {
    if (value == null) return '""';
    if (typeof value !== 'number' && typeof value !== 'string') throw new Error('Expected scalar');
    let text = String(value);
    if (/^-?\d+(\.\d+)?$/.test(text)) {
      if (separator === ';') text = text.replace('.', ',');
    } else if (/^[\s\u0000-\u001f]*[=+@-]/u.test(text)) {
      // Quoting alone does not prevent spreadsheet formula evaluation.
      text = "'" + text;
    }
    return '"' + text.replaceAll('"', '""') + '"';
  }
  const rows = [headers[key][locale], ...rowsFor(key, data)];
  return '\uFEFF' + rows.map(row => row.map(cell).join(separator)).join('\r\n') + '\r\n';
}
