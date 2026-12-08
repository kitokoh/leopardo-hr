import type { AppLocale } from '@/lib/i18n';

/**
 * #10066 — libellés des champs de qualification du formulaire de démo.
 *
 * ## Pourquoi ce fichier existe
 *
 * Ces libellés vivaient d'abord en clair dans `app/business/demo/page.tsx`.
 * La garde `check-i18n-diff.js` (PA2-I18N-014) les a signalés — à raison :
 * une chaîne d'interface en dur dans un composant n'est pas traduisible.
 *
 * Le dépôt a déjà tranché ce cas pour la vitrine : `modules/vitrine/data/`
 * **est** le mécanisme i18n de cette surface (voir l'exemption documentée
 * dans `dev-hub/tools/check-i18n-diff.js`, issue #3183). La vitrine est une
 * surface publique autonome, dont le catalogue vit à côté d'elle plutôt que
 * dans `shared/i18n` — propagé au backend et au mobile, où la vitrine
 * n'existe pas.
 *
 * Ce fichier suit donc la même convention que `vitrine-locale.ts` et
 * `case-studies.ts` : un `Record<AppLocale, …>` exhaustif, vérifié par le
 * typecheck (une locale manquante est une erreur de compilation, pas un
 * repli silencieux vers le français).
 *
 * ## Ce que ce fichier n'est pas
 *
 * Ce n'est pas une liste de valeurs métier : les valeurs envoyées à l'API
 * (`cfo`, `2-5`, `legacy_onprem`…) restent dans `validation.ts` et dans le
 * schéma zod de la route. Ici, uniquement ce que l'utilisateur **lit**.
 */

export type QualificationCopy = {
  legalEntities: string;
  role: string;
  sector: string;
  currentTool: string;
  deadline: string;
  select: string;
  roles: Record<string, string>;
  sectors: Record<string, string>;
  tools: Record<string, string>;
  deadlines: Record<string, string>;
};

export const qualificationCopy: Record<AppLocale, QualificationCopy> = {
  fr: {
    legalEntities: 'Entités juridiques',
    role: 'Votre rôle',
    sector: 'Secteur',
    currentTool: 'Outil actuel',
    deadline: 'Échéance du projet',
    select: 'Sélectionnez',
    roles: {
      founder: 'Dirigeant',
      manager: 'Manager',
      hr: 'RH',
      operations: 'Opérations',
      cfo: 'DAF / CFO',
      daf: 'DAF / CFO',
      other: 'Autre',
    },
    sectors: {
      travel: 'Voyage',
      restaurant: 'Restauration',
      retail: 'Commerce',
      hospitality: 'Hôtellerie',
      trade: 'Négoce',
      pharmacy: 'Pharmacie',
      mobility: 'Mobilité',
      education: 'Éducation',
      healthcare: 'Santé',
      construction: 'Construction',
      logistics: 'Logistique',
      other: 'Autre',
    },
    tools: {
      legacy_onprem: 'Outil interne / on-premise',
      competitor_ending: 'Concurrent (fin de contrat)',
      competitor: 'Concurrent',
      spreadsheets: 'Tableurs',
      none: 'Aucun',
    },
    deadlines: {
      immediate: 'Immédiat',
      quarter: 'Ce trimestre',
      year: 'Cette année',
      none: 'Pas encore défini',
    },
  },
  en: {
    legalEntities: 'Legal entities',
    role: 'Your role',
    sector: 'Industry',
    currentTool: 'Current tool',
    deadline: 'Project timeline',
    select: 'Select',
    roles: {
      founder: 'Founder',
      manager: 'Manager',
      hr: 'HR',
      operations: 'Operations',
      cfo: 'CFO',
      daf: 'CFO',
      other: 'Other',
    },
    sectors: {
      travel: 'Travel',
      restaurant: 'Restaurant',
      retail: 'Retail',
      hospitality: 'Hospitality',
      trade: 'Trade',
      pharmacy: 'Pharmacy',
      mobility: 'Mobility',
      education: 'Education',
      healthcare: 'Healthcare',
      construction: 'Construction',
      logistics: 'Logistics',
      other: 'Other',
    },
    tools: {
      legacy_onprem: 'In-house / on-premise',
      competitor_ending: 'Competitor (contract ending)',
      competitor: 'Competitor',
      spreadsheets: 'Spreadsheets',
      none: 'None',
    },
    deadlines: {
      immediate: 'Immediate',
      quarter: 'This quarter',
      year: 'This year',
      none: 'Not defined yet',
    },
  },
  tr: {
    legalEntities: 'Tüzel kişilik sayısı',
    role: 'Rolünüz',
    sector: 'Sektör',
    currentTool: 'Mevcut araç',
    deadline: 'Proje takvimi',
    select: 'Seçin',
    roles: {
      founder: 'Kurucu',
      manager: 'Yönetici',
      hr: 'İK',
      operations: 'Operasyon',
      cfo: 'CFO',
      daf: 'CFO',
      other: 'Diğer',
    },
    sectors: {
      travel: 'Seyahat',
      restaurant: 'Restoran',
      retail: 'Perakende',
      hospitality: 'Konaklama',
      trade: 'Ticaret',
      pharmacy: 'Eczane',
      mobility: 'Mobilite',
      education: 'Eğitim',
      healthcare: 'Sağlık',
      construction: 'İnşaat',
      logistics: 'Lojistik',
      other: 'Diğer',
    },
    tools: {
      legacy_onprem: 'Şirket içi / on-premise',
      competitor_ending: 'Rakip (sözleşme bitiyor)',
      competitor: 'Rakip',
      spreadsheets: 'Elektronik tablo',
      none: 'Yok',
    },
    deadlines: {
      immediate: 'Hemen',
      quarter: 'Bu çeyrek',
      year: 'Bu yıl',
      none: 'Henüz belirlenmedi',
    },
  },
  ar: {
    legalEntities: 'عدد الكيانات القانونية',
    role: 'دورك',
    sector: 'القطاع',
    currentTool: 'الأداة الحالية',
    deadline: 'موعد المشروع',
    select: 'اختر',
    roles: {
      founder: 'مؤسس',
      manager: 'مدير',
      hr: 'موارد بشرية',
      operations: 'العمليات',
      cfo: 'المدير المالي',
      daf: 'المدير المالي',
      other: 'أخرى',
    },
    sectors: {
      travel: 'السفر',
      restaurant: 'المطاعم',
      retail: 'التجزئة',
      hospitality: 'الضيافة',
      trade: 'التجارة',
      pharmacy: 'الصيدلة',
      mobility: 'التنقل',
      education: 'التعليم',
      healthcare: 'الصحة',
      construction: 'البناء',
      logistics: 'اللوجستيك',
      other: 'أخرى',
    },
    tools: {
      legacy_onprem: 'أداة داخلية',
      competitor_ending: 'منافس (انتهاء العقد)',
      competitor: 'منافس',
      spreadsheets: 'جداول بيانات',
      none: 'لا شيء',
    },
    deadlines: {
      immediate: 'فوري',
      quarter: 'هذا الربع',
      year: 'هذه السنة',
      none: 'غير محدد بعد',
    },
  },
};

export function getQualificationCopy(locale: AppLocale): QualificationCopy {
  return qualificationCopy[locale] ?? qualificationCopy.fr;
}
