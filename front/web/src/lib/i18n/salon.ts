import type { AppLocale } from '../locale-core';

export const salonCopy: Record<AppLocale, {
  unavailableSlot: string;
  chooseDateTimeStaff: string;
  appointmentMoved: string;
  slotTaken: string;
  cannotReschedule: string;
  slotOutsideHours: string;
  rescheduleFailed: string;
  newDate: string;
  newTime: string;
  currencyEur: string;
  currencyTry: string;
  currencyUsd: string;
  currencyGbp: string;
  currencyChf: string;
  currencyCad: string;
  currencyAud: string;
  currencyMad: string;
  copyLinkFailed: string;
  linkCopied: string;
  copyLink: string;
  priceCurrency: string;
}> = {
  fr: {
    unavailableSlot: 'Ce créneau n’est plus disponible. Choisissez une heure d’ouverture libre.',
    chooseDateTimeStaff: 'Choisissez une date, une heure et un coiffeur actif.',
    appointmentMoved: 'Rendez-vous déplacé. Il attend une nouvelle confirmation du salon.',
    slotTaken: 'Ce créneau est déjà pris. Choisissez une autre heure ou un autre coiffeur.',
    cannotReschedule: 'Ce rendez-vous ne peut plus être déplacé.',
    slotOutsideHours: 'Ce créneau n’est pas libre ou se trouve hors des horaires du salon.',
    rescheduleFailed: 'Le déplacement a échoué. Réessayez.',
    newDate: 'Nouvelle date',
    newTime: 'Nouvelle heure',
    currencyEur: 'Euro',
    currencyTry: 'Livre turque',
    currencyUsd: 'Dollar américain',
    currencyGbp: 'Livre sterling',
    currencyChf: 'Franc suisse',
    currencyCad: 'Dollar canadien',
    currencyAud: 'Dollar australien',
    currencyMad: 'Dirham marocain',
    copyLinkFailed: 'Le lien n’a pas pu être copié. Ouvrez la vitrine puis copiez son adresse.',
    linkCopied: 'Lien copié',
    copyLink: 'Copier le lien',
    priceCurrency: 'Devise des prix',
  },
  en: {
    unavailableSlot: 'This time is no longer available. Choose an open business hour.',
    chooseDateTimeStaff: 'Choose a date, time, and active stylist.',
    appointmentMoved: 'Appointment moved. It is waiting for the salon to confirm it again.',
    slotTaken: 'This time is already taken. Choose another time or stylist.',
    cannotReschedule: 'This appointment can no longer be moved.',
    slotOutsideHours: 'This time is unavailable or outside the salon opening hours.',
    rescheduleFailed: 'The appointment could not be moved. Try again.',
    newDate: 'New date',
    newTime: 'New time',
    currencyEur: 'Euro',
    currencyTry: 'Turkish lira',
    currencyUsd: 'US dollar',
    currencyGbp: 'Pound sterling',
    currencyChf: 'Swiss franc',
    currencyCad: 'Canadian dollar',
    currencyAud: 'Australian dollar',
    currencyMad: 'Moroccan dirham',
    copyLinkFailed: 'The link could not be copied. Open the storefront and copy its address.',
    linkCopied: 'Link copied',
    copyLink: 'Copy link',
    priceCurrency: 'Price currency',
  },
  ar: {
    unavailableSlot: 'لم يعد هذا الموعد متاحًا. اختر وقتًا ضمن ساعات العمل.',
    chooseDateTimeStaff: 'اختر تاريخًا ووقتًا ومصففًا نشطًا.',
    appointmentMoved: 'تم نقل الموعد. وينتظر تأكيد الصالون من جديد.',
    slotTaken: 'هذا الموعد محجوز. اختر وقتًا أو مصففًا آخر.',
    cannotReschedule: 'لم يعد بالإمكان نقل هذا الموعد.',
    slotOutsideHours: 'هذا الموعد غير متاح أو خارج ساعات عمل الصالون.',
    rescheduleFailed: 'تعذر نقل الموعد. حاول مرة أخرى.',
    newDate: 'التاريخ الجديد',
    newTime: 'الوقت الجديد',
    currencyEur: 'اليورو',
    currencyTry: 'الليرة التركية',
    currencyUsd: 'الدولار الأمريكي',
    currencyGbp: 'الجنيه الإسترليني',
    currencyChf: 'الفرنك السويسري',
    currencyCad: 'الدولار الكندي',
    currencyAud: 'الدولار الأسترالي',
    currencyMad: 'الدرهم المغربي',
    copyLinkFailed: 'تعذر نسخ الرابط. افتح الواجهة وانسخ عنوانها.',
    linkCopied: 'تم نسخ الرابط',
    copyLink: 'نسخ الرابط',
    priceCurrency: 'عملة الأسعار',
  },
  tr: {
    unavailableSlot: 'Bu saat artık uygun değil. Açık çalışma saatlerinden birini seçin.',
    chooseDateTimeStaff: 'Bir tarih, saat ve aktif kuaför seçin.',
    appointmentMoved: 'Randevu taşındı. Salonun yeniden onayı bekleniyor.',
    slotTaken: 'Bu saat dolu. Başka bir saat veya kuaför seçin.',
    cannotReschedule: 'Bu randevu artık taşınamaz.',
    slotOutsideHours: 'Bu saat uygun değil veya salonun çalışma saatleri dışında.',
    rescheduleFailed: 'Randevu taşınamadı. Tekrar deneyin.',
    newDate: 'Yeni tarih',
    newTime: 'Yeni saat',
    currencyEur: 'Euro',
    currencyTry: 'Türk lirası',
    currencyUsd: 'ABD doları',
    currencyGbp: 'İngiliz sterlini',
    currencyChf: 'İsviçre frangı',
    currencyCad: 'Kanada doları',
    currencyAud: 'Avustralya doları',
    currencyMad: 'Fas dirhemi',
    copyLinkFailed: 'Bağlantı kopyalanamadı. Vitrini açıp adresini kopyalayın.',
    linkCopied: 'Bağlantı kopyalandı',
    copyLink: 'Bağlantıyı kopyala',
    priceCurrency: 'Fiyat para birimi',
  },
};

export function getSalonCopy(locale: AppLocale) {
  return salonCopy[locale];
}
