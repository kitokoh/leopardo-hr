import type { SurfaceVertical } from '../kernel/domain/surface-identity';

export const SURFACE_LISTINGS_ID = 'surface-listings';

type Entry = readonly [title: string, action: string, empty: string, description: string];
const entries: Record<string, Record<SurfaceVertical, Entry>> = {
  fr: {
    restaurant: ["Trouvez votre prochaine table","Voir les restaurants","Aucun restaurant ne correspond pour le moment.","Consultez les adresses et leurs fiches pour préparer votre sortie."],
    travel: ["Trouvez un trajet qui vous convient","Chercher un trajet","Aucun trajet ne correspond pour le moment.","Choisissez les villes de départ et d’arrivée, puis consultez les trajets proposés."],
    retail: ["Explorez les commerces de proximité","Chercher une boutique","Aucune boutique ne correspond pour le moment.","Consultez les fiches des boutiques et leurs catalogues lorsqu’ils sont disponibles."],
    trade: ["Trouvez un fournisseur pour votre activité","Chercher un fournisseur","Aucun fournisseur ne correspond pour le moment.","Explorez les fiches d’entreprises pour préparer votre recherche de fournisseurs."],
    hospitality: ["Trouvez un hébergement pour votre séjour","Chercher un hébergement","Aucun hébergement ne correspond pour le moment.","Parcourez les établissements et consultez leurs fiches."],
    pharmacy: ["Trouvez une pharmacie près de vous","Chercher une pharmacie","Aucune pharmacie ne correspond pour le moment.","Cherchez par nom ou ville, puis consultez la fiche de l’officine."],
    vtc: ["Trouvez un opérateur de transport","Chercher un opérateur","Aucun opérateur ne correspond pour le moment.","Cherchez par nom ou ville et comparez les fiches des opérateurs."],
    careers: ["Découvrez les entreprises qui recrutent","Chercher une entreprise","Aucune entreprise ne correspond pour le moment.","Cherchez une entreprise et consultez les offres qu’elle publie."],
  },
  en: {
    restaurant: ["Find your next table","Browse restaurants","No restaurants match right now.","Browse restaurants and view their details to plan your outing."],
    travel: ["Find a trip that works for you","Search trips","No trips match right now.","Choose your origin and destination, then see the trips listed."],
    retail: ["Explore shops nearby","Search shops","No shops match right now.","Browse shop profiles and open catalogues where available."],
    trade: ["Find a supplier for your business","Search suppliers","No suppliers match right now.","Explore company profiles to prepare your supplier search."],
    hospitality: ["Find a place for your stay","Search stays","No stays match right now.","Browse properties and view their details."],
    pharmacy: ["Find a pharmacy near you","Search pharmacies","No pharmacies match right now.","Search by name or city, then view the pharmacy profile."],
    vtc: ["Find a ride provider","Search operators","No operators match right now.","Search by name or city and compare provider profiles."],
    careers: ["Discover employers that are hiring","Search employers","No employers match right now.","Find an employer and see the jobs it lists."],
  },
  tr: {
    restaurant: ["Bir sonraki restoranınızı bulun","Restoranlara bakın","Şu anda eşleşen restoran yok.","Planınızı yapmak için restoranlara ve profillerine göz atın."],
    travel: ["Size uygun bir sefer bulun","Sefer arayın","Şu anda eşleşen sefer yok.","Kalkış ve varış şehirlerini seçip listelenen seferlere bakın."],
    retail: ["Yakınınızdaki mağazaları keşfedin","Mağaza arayın","Şu anda eşleşen mağaza yok.","Mağaza profillerini ve varsa kataloglarını inceleyin."],
    trade: ["İşletmeniz için tedarikçi bulun","Tedarikçi arayın","Şu anda eşleşen tedarikçi yok.","Tedarikçi aramanız için şirket profillerini inceleyin."],
    hospitality: ["Konaklayacağınız yeri bulun","Konaklama yeri arayın","Şu anda eşleşen konaklama yeri yok.","Konaklama yerlerine ve ayrıntılarına göz atın."],
    pharmacy: ["Yakınınızda bir eczane bulun","Eczane arayın","Şu anda eşleşen eczane yok.","Ad veya şehirle arayın, ardından eczane profiline bakın."],
    vtc: ["Bir ulaşım işletmesi bulun","İşletme arayın","Şu anda eşleşen ulaşım işletmesi yok.","Ad veya şehirle arayın ve işletme profillerini karşılaştırın."],
    careers: ["İşe alım yapan şirketleri keşfedin","Şirket arayın","Şu anda eşleşen şirket yok.","Bir şirket bulun ve yayınladığı ilanlara bakın."],
  },
  ar: {
    restaurant: ["ابحث عن طاولتك القادمة","تصفّح المطاعم","لا توجد مطاعم مطابقة حاليًا.","تصفّح المطاعم واطّلع على تفاصيلها قبل الخروج."],
    travel: ["اعثر على رحلة تناسبك","ابحث عن رحلة","لا توجد رحلات مطابقة حاليًا.","اختر مدينتي المغادرة والوجهة، ثم اطّلع على الرحلات المدرجة."],
    retail: ["اكتشف المتاجر القريبة","ابحث عن متجر","لا توجد متاجر مطابقة حاليًا.","تصفّح صفحات المتاجر وكتالوجاتها عند توفرها."],
    trade: ["اعثر على مورّد لنشاطك","ابحث عن مورّد","لا يوجد مورّدون مطابقون حاليًا.","اطّلع على صفحات الشركات قبل اختيار الموردين."],
    hospitality: ["اعثر على مكان للإقامة","ابحث عن مكان إقامة","لا توجد أماكن إقامة مطابقة حاليًا.","تصفّح أماكن الإقامة واطّلع على تفاصيلها."],
    pharmacy: ["اعثر على صيدلية قريبة","ابحث عن صيدلية","لا توجد صيدليات مطابقة حاليًا.","ابحث بالاسم أو المدينة، ثم اطّلع على صفحة الصيدلية."],
    vtc: ["اعثر على مزوّد خدمة نقل","ابحث عن مزوّد","لا يوجد مزوّدو نقل مطابقون حاليًا.","ابحث بالاسم أو المدينة وقارن صفحات مزوّدي النقل."],
    careers: ["اكتشف الشركات التي توظّف","ابحث عن شركة","لا توجد شركات مطابقة حاليًا.","ابحث عن شركة واطّلع على الوظائف التي تنشرها."],
  },
};

const labels: Record<string, readonly [origin: string, destination: string, follow: string]> = {
  fr: ["Départ","Arrivée","Suivre une candidature"],
  en: ["Origin","Destination","Track an application"],
  tr: ["Kalkış","Varış","Başvuruyu takip edin"],
  ar: ["المغادرة","الوجهة","تابع طلب التوظيف"],
};

const journeyLabels: Record<string, Record<SurfaceVertical, readonly [string, string]>> = {
  fr: {
    restaurant: ["Quartier ou cuisine","Carte et horaires"],
    travel: ["Ville de départ","Ville d’arrivée"],
    retail: ["Boutiques du quartier","Catalogue du commerce"],
    trade: ["Activité recherchée","Fiche de l’entreprise"],
    hospitality: ["Destination","Fiche de l’hébergement"],
    pharmacy: ["Nom ou ville","Fiche de l’officine"],
    vtc: ["Ville ou opérateur","Fiche de transport"],
    careers: ["Entreprise","Offres publiées"],
  },
  en: {
    restaurant: ["Area or cuisine","Menu and opening hours"],
    travel: ["Departure city","Arrival city"],
    retail: ["Neighbourhood shops","Store catalogue"],
    trade: ["Business activity","Company profile"],
    hospitality: ["Destination","Property profile"],
    pharmacy: ["Name or city","Pharmacy profile"],
    vtc: ["City or provider","Provider profile"],
    careers: ["Employer","Published jobs"],
  },
  tr: {
    restaurant: ["Semt veya mutfak","Menü ve çalışma saatleri"],
    travel: ["Kalkış şehri","Varış şehri"],
    retail: ["Mahalle mağazaları","Mağaza kataloğu"],
    trade: ["Faaliyet alanı","Şirket profili"],
    hospitality: ["Varış yeri","Konaklama profili"],
    pharmacy: ["Ad veya şehir","Eczane profili"],
    vtc: ["Şehir veya işletme","Ulaşım profili"],
    careers: ["Şirket","Yayınlanan ilanlar"],
  },
  ar: {
    restaurant: ["الحي أو نوع المطبخ","القائمة وساعات العمل"],
    travel: ["مدينة المغادرة","مدينة الوصول"],
    retail: ["متاجر الحي","كتالوج المتجر"],
    trade: ["نوع النشاط","صفحة الشركة"],
    hospitality: ["الوجهة","صفحة مكان الإقامة"],
    pharmacy: ["الاسم أو المدينة","صفحة الصيدلية"],
    vtc: ["المدينة أو المزوّد","صفحة شركة النقل"],
    careers: ["الشركة","الوظائف المنشورة"],
  },
};

export function getSurfaceDiscoveryCopy(vertical: SurfaceVertical, locale?: string | null) {
  const language = locale && Object.hasOwn(entries, locale) ? locale : 'fr';
  const [title, action, empty, description] = entries[language][vertical];
  const [origin, destination, follow] = labels[language];
  return { title, action, empty, description, origin, destination, follow, journey: journeyLabels[language][vertical] };
}
