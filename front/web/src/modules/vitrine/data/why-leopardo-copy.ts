import type { AppLocale } from '@/lib/i18n';

/**
 * Copy du bloc « Pourquoi Leopardo ».
 *
 * ## Pourquoi ce fichier existe
 *
 * Ces chaînes vivaient dans `components/sections/WhyLeopardoSection.tsx`.
 * La garde `check-i18n-diff.js` (PA2-I18N-014) les a signalées dès qu'elles
 * ont été modifiées — à raison : une chaîne d'interface en dur dans un
 * composant n'est pas traduisible.
 *
 * Le dépôt a déjà tranché ce cas pour la vitrine : `modules/vitrine/data/`
 * **est** le mécanisme i18n de cette surface (exemption documentée dans
 * `dev-hub/tools/check-i18n-diff.js`, issue #3183). La vitrine est une
 * surface publique autonome, dont le catalogue vit à côté d'elle plutôt que
 * dans `shared/i18n` — propagé au backend et au mobile, où la vitrine
 * n'existe pas.
 *
 * Le composant ne garde donc que la mise en page ; le texte vit ici, dans un
 * `Record<AppLocale, …>` exhaustif que le typecheck vérifie (une locale
 * manquante est une erreur de compilation, pas un repli silencieux).
 */

export type WhyLeopardoCopy = {
  badge: string;
  title: string;
  highlight: string;
  subtitle: string;
  cards: Array<{ title: string; text: string }>;
  ctaPrimary: { label: string; href: string };
  ctaSecondary: { label: string; href: string };
};

export const whyLeopardoCopy: Record<AppLocale, WhyLeopardoCopy> = {
  fr: {
    badge: 'Pourquoi Leopardo',
    title: 'Une suite métier qui vous appartient,',
    highlight: 'vraiment.',
    subtitle:
      'Avec Leopardo, vous choisissez le cloud ou vos propres serveurs — sans surprise sur la facture ni dépendance à un éditeur.',
    cards: [
      {
        title: 'Vos données chez vous',
        text: 'Hébergez la paie et les dossiers du personnel sur vos serveurs ou dans le cloud de votre choix. Vous gardez le contrôle, y compris hors ligne.',
      },
      {
        title: 'Pas de prix par utilisateur',
        text: 'Ajoutez des employés, des managers et des sites sans voir la facture grimper. Le coût ne punit pas votre croissance.',
      },
      {
        title: 'Zéro lock-in',
        text: 'Données exportables, API ouverte, hébergement au choix. Si vous partez un jour, vous partez avec tout — mais rien ne vous y oblige.',
      },
    ],
    ctaPrimary: { label: 'Comparer cloud et auto-hébergement', href: '/business/pricing' },
    ctaSecondary: { label: 'Découvrir les packs métiers', href: '/business/restaurateur' },
  },
  en: {
    badge: 'Why Leopardo',
    title: 'A business suite you actually',
    highlight: 'own.',
    subtitle:
      'With Leopardo, you choose the cloud or your own servers — no billing surprises and no vendor dependency.',
    cards: [
      {
        title: 'Your data stays yours',
        text: 'Host payroll and employee records on your servers or in the cloud you choose. You keep control, even offline.',
      },
      {
        title: 'No per-user pricing',
        text: 'Add employees, managers, and sites without watching the bill climb. Cost never punishes your growth.',
      },
      {
        title: 'Zero lock-in',
        text: 'Exportable data, open API, hosting of your choice. If you ever leave, you leave with everything — but nothing forces you to.',
      },
    ],
    ctaPrimary: { label: 'Compare cloud vs self-hosting', href: '/business/pricing' },
    ctaSecondary: { label: 'Explore the business packs', href: '/business/restaurateur' },
  },
  tr: {
    badge: 'Neden Leopardo',
    title: 'Gerçekten size ait bir',
    // Corrigé au passage : ce libellé était resté en français (« suite
    // métier. ») dans la locale turque — un reliquat du remplacement de
    // l'ancienne catégorie de positionnement qui n'avait pas été traduit.
    highlight: 'iş paketi.',
    subtitle:
      'Leopardo ile bulutu veya kendi sunucularınızı seçersiniz — fatura sürprizi yok, tedarikçi bağımlılığı yok.',
    cards: [
      {
        title: 'Verileriniz sizde kalır',
        text: 'Bordro ve personel dosyalarını kendi sunucularınızda veya seçtiğiniz bulutta barındırın. Kontrol sizde, çevrimdışı bile.',
      },
      {
        title: 'Kullanıcı başına ücret yok',
        text: 'Çalışan, yönetici ve şube ekledikçe fatura büyümez. Maliyet, büyümenizi cezalandırmaz.',
      },
      {
        title: 'Sıfır bağımlılık',
        text: 'Dışa aktarılabilir veri, açık API, dilediğiniz barındırma. Bir gün ayrılırsanız her şeyinizle ayrılırsınız — ama hiçbir şey sizi zorlamaz.',
      },
    ],
    ctaPrimary: { label: 'Bulut ve kendi sunucunuzu karşılaştırın', href: '/business/pricing' },
    ctaSecondary: { label: 'İş paketlerini keşfedin', href: '/business/restaurateur' },
  },
  ar: {
    badge: 'لماذا ليوباردو',
    title: 'نظام تشغيل أعمال',
    highlight: 'تملكه فعلاً.',
    subtitle:
      'مع ليوباردو تختار السحابة أو خوادمك الخاصة — دون مفاجآت في الفاتورة ودون الارتباط بمورّد واحد.',
    cards: [
      {
        title: 'بياناتك تبقى عندك',
        text: 'استضف الرواتب وملفات الموظفين على خوادمك أو في السحابة التي تختارها. تحتفظ بالتحكم حتى دون اتصال.',
      },
      {
        title: 'لا تسعير لكل مستخدم',
        text: 'أضف موظفين ومديرين وفروعا دون أن ترتفع الفاتورة. التكلفة لا تعاقب نموك.',
      },
      {
        title: 'صفر احتكار',
        text: 'بيانات قابلة للتصدير، واجهة API مفتوحة، واستضافة من اختيارك. إن غادرت يوما تغادر بكل شيء — ولا شيء يجبرك على ذلك.',
      },
    ],
    ctaPrimary: { label: 'قارن بين السحابة والاستضافة الذاتية', href: '/business/pricing' },
    ctaSecondary: { label: 'اكتشف حزم الأعمال', href: '/business/restaurateur' },
  },
};

export function getWhyLeopardoCopy(locale: AppLocale): WhyLeopardoCopy {
  return whyLeopardoCopy[locale] ?? whyLeopardoCopy.fr;
}
