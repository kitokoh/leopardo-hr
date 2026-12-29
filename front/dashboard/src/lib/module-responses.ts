import type { AppLocale } from './i18n';

export const moduleMessages = {
  fr: {
    unavailable: 'Données indisponibles. Réessayez.',
    retry: 'Réessayer',
    partial: 'Les indicateurs portent sur les lignes affichées.',
    failed: 'Téléchargement impossible.',
    previous: 'Précédent',
    next: 'Suivant',
    today: 'Pointage du jour',
    attendance: 'Consultez les entrées et sorties enregistrées aujourd’hui.',
    view: 'Vue',
    team: 'Équipe',
    individual: 'Individuelle',
    people: 'Personnes',
    entries: 'Pointages',
    loading: 'Chargement…',
    empty: 'Aucun pointage à afficher aujourd’hui.',
    mine: 'Mon pointage',
    noEntry: 'Sans entrée',
    noExit: 'Sans sortie',
    contracts: 'Suivez les échéances et téléchargez les contrats en PDF.',
    training: 'Consultez les formations et leurs prochaines sessions.',
    employees: 'Gérez les collaborateurs, les rôles et les invitations.',
    payroll: 'Consultez les bulletins et suivez les cycles de paie.',
    pipeline: 'Suivez les opportunités par étape et date de clôture prévue.',
    denied: 'Accès refusé. Vérifiez vos droits auprès du responsable.',
    reason: 'Motif du déverrouillage',
    more: 'Charger la suite',
    download: 'Téléchargement lancé.',
  },
  en: {
    unavailable: 'Data unavailable. Try again.',
    retry: 'Retry',
    partial: 'Figures cover the displayed rows only.',
    failed: 'Download failed.',
    previous: 'Previous',
    next: 'Next',
    today: 'Today’s attendance',
    attendance: 'Review today’s check-ins and check-outs.',
    view: 'View',
    team: 'Team',
    individual: 'Individual',
    people: 'People',
    entries: 'Attendance',
    loading: 'Loading…',
    empty: 'No attendance records to show today.',
    mine: 'My attendance',
    noEntry: 'No check-in',
    noExit: 'No check-out',
    contracts: 'Track deadlines and download contracts as PDFs.',
    training: 'Browse courses and upcoming sessions.',
    employees: 'Manage employees, roles and invitations.',
    payroll: 'Review payslips and track payroll runs.',
    pipeline: 'Track opportunities by stage and expected closing date.',
    denied: 'Access denied. Check your permissions with your manager.',
    reason: 'Reason for unlocking',
    more: 'Load more',
    download: 'Download started.',
  },
  ar: {
    unavailable: 'البيانات غير متاحة. حاول مرة أخرى.',
    retry: 'إعادة المحاولة',
    partial: 'تشمل المؤشرات الصفوف المعروضة فقط.',
    failed: 'تعذر التنزيل.',
    previous: 'السابق',
    next: 'التالي',
    today: 'حضور اليوم',
    attendance: 'راجع أوقات الحضور والانصراف المسجلة اليوم.',
    view: 'العرض',
    team: 'الفريق',
    individual: 'فردي',
    people: 'عدد الأشخاص',
    entries: 'سجلات الحضور',
    loading: 'جارٍ التحميل…',
    empty: 'لا توجد سجلات حضور لعرضها اليوم.',
    mine: 'حضوري',
    noEntry: 'لا يوجد دخول',
    noExit: 'لا يوجد خروج',
    contracts: 'تابع تواريخ الانتهاء ونزّل العقود بصيغة PDF.',
    training: 'تصفّح الدورات والجلسات القادمة.',
    employees: 'أدر الموظفين والأدوار والدعوات.',
    payroll: 'راجع قسائم الرواتب وتابع دورات الرواتب.',
    pipeline: 'تابع الفرص حسب المرحلة وتاريخ الإغلاق المتوقع.',
    denied: 'تم رفض الوصول. راجع صلاحياتك مع المسؤول.',
    reason: 'سبب إلغاء القفل',
    more: 'تحميل المزيد',
    download: 'بدأ التنزيل.',
  },
  tr: {
    unavailable: 'Verilere ulaşılamıyor. Tekrar deneyin.',
    retry: 'Tekrar dene',
    partial: 'Göstergeler yalnızca görüntülenen satırları kapsar.',
    failed: 'İndirme başarısız oldu.',
    previous: 'Önceki',
    next: 'Sonraki',
    today: 'Bugünkü puantaj',
    attendance: 'Bugünkü giriş ve çıkışları inceleyin.',
    view: 'Görünüm',
    team: 'Ekip',
    individual: 'Bireysel',
    people: 'Kişi sayısı',
    entries: 'Puantaj',
    loading: 'Yükleniyor…',
    empty: 'Bugün gösterilecek kayıt yok.',
    mine: 'Puantajım',
    noEntry: 'Giriş yok',
    noExit: 'Çıkış yok',
    contracts: 'Bitiş tarihlerini takip edin ve sözleşmeleri PDF olarak indirin.',
    training: 'Eğitimleri ve yaklaşan oturumları inceleyin.',
    employees: 'Çalışanları, rolleri ve davetleri yönetin.',
    payroll: 'Bordroları ve maaş dönemlerini inceleyin.',
    pipeline: 'Fırsatları aşamaya ve tahmini kapanış tarihine göre takip edin.',
    denied: 'Erişim reddedildi. Yetkilerinizi yöneticinizle kontrol edin.',
    reason: 'Kilidi açma nedeni',
    more: 'Daha fazla yükle',
    download: 'İndirme başlatıldı.',
  },
} satisfies Record<AppLocale, Record<string, string>>;

export function requireRows<T>(rows: T[] | undefined | null): T[] {
  if (!Array.isArray(rows) || rows.some(row => !row || typeof row !== 'object' || Array.isArray(row))) {
    throw new Error('Invalid collection');
  }
  return rows;
}

// Some proxies answer with a login page or a JSON error and HTTP 200.
export async function pdfBlob(response: Response): Promise<Blob> {
  const blob = await response.blob();
  if (blob.size < 12 || await blob.slice(0, 5).text() !== '%PDF-' || !(await blob.slice(-1024).text()).includes('%%EOF')) {
    throw new Error('Expected PDF');
  }
  return blob;
}

export type PageMeta = { current_page: number; last_page: number; total?: number };

export function readPage<T extends { id: number }>(
  payload: { data?: T[]; meta?: PageMeta }, page: number,
) {
  const rows = requireRows(payload.data);
  const meta = payload.meta;
  if (!Number.isSafeInteger(page) || page < 1
    || !meta
    || !Number.isSafeInteger(meta.current_page) || meta.current_page !== page
    || !Number.isSafeInteger(meta.last_page) || meta.last_page < page
    || meta.last_page < meta.current_page
    || (meta.total !== undefined && (!Number.isSafeInteger(meta.total) || meta.total < 0))) {
    throw new Error('Invalid page');
  }
  const ids = new Set<number>();
  if (rows.some(row => {
    if (!Number.isSafeInteger(row.id) || row.id < 1 || ids.has(row.id)) return true;
    ids.add(row.id);
    return false;
  })) throw new Error('Invalid page');
  return { rows, next: meta.last_page > page ? page + 1 : 0, lastPage: meta.last_page, total: meta.total };
}

export function mergePage<T extends { id: number }>(existing: T[], incoming: T[]): T[] {
  return [...new Map([...existing, ...incoming].map(row => [row.id, row])).values()];
}

export async function loadAllPages<T extends { id: number }>(
  fetchPage: (page: number) => Promise<{ data?: T[]; meta?: PageMeta }>,
): Promise<T[]> {
  let page = 1;
  let lastPage: number | undefined;
  let total: number | undefined;
  let rows: T[] = [];

  while (page > 0) {
    const result = readPage(await fetchPage(page), page);
    if (result.total === undefined || !Number.isSafeInteger(result.total)) throw new Error('Invalid page');
    if (lastPage === undefined) {
      lastPage = result.lastPage;
      total = result.total;
    } else if (lastPage !== result.lastPage || total !== result.total) {
      throw new Error('Collection changed during pagination');
    }

    rows = mergePage(rows, result.rows);
    page = result.next;
  }

  if (rows.length !== total) throw new Error('Incomplete collection');
  return rows;
}
