/**
 * Catalogue de copie des vitrines publiques verticales — 4 locales.
 *
 * ## Pourquoi un catalogue inline plutôt que `shared/i18n`
 *
 * Les vitrines publiques sont des **surfaces autonomes** : elles portent leur
 * propre identité éditoriale (nom, accroche, libellés d'annuaire) et doivent
 * rester lisibles sans dépendre du catalogue applicatif, qui décrit l'espace de
 * travail connecté (tableau de bord, RH, paie) et non un site grand public.
 * C'est exactement la convention déjà retenue pour les modules publics
 * `toolbox/data/` et `library/data/` : le catalogue EST le mécanisme de
 * localisation du module.
 *
 * ## Contrat
 *
 * - **Toute** chaîne visible par un visiteur vit ici, jamais dans un composant.
 * - Les 4 locales sont obligatoires : `SurfaceCopy` est un type fermé, donc une
 *   locale manquante casse la compilation, pas le rendu.
 * - `getSurfaceCopy` retombe sur le français : une locale inconnue n'affiche
 *   jamais une clé brute.
 */

import type { SurfaceIdentity, SurfaceVertical } from '../kernel';

/** Locales servies par les vitrines. */
export const SURFACE_COPY_LOCALES = ['fr', 'en', 'tr', 'ar'] as const;

export type SurfaceCopyLocale = (typeof SURFACE_COPY_LOCALES)[number];

/** Copie éditoriale d'une verticale. */
export interface VerticalCopy {
  /** Nom public de la vitrine (marque de la surface, pas d'un tenant). */
  readonly displayName: string;
  /** Nom court pour barre de navigation, titre mobile et manifeste PWA. */
  readonly shortName: string;
  /** Accroche d'une ligne, orientée visiteur. */
  readonly tagline: string;
  /** Description SEO / Open Graph dédiée à la verticale. */
  readonly seoDescription: string;
  /** Mots-clés SEO de la verticale. */
  readonly keywords: readonly string[];
  /** Mention d'identité du pied de page sur le domaine dédié. */
  readonly footerTagline: string;
  /** Sur-titre du bandeau. */
  readonly eyebrow: string;
  /** Libellé du lien d'exploration. */
  readonly exploreCta: string;
  /**
   * Libellé du CTA principal du bandeau, quand la verticale en porte un.
   *
   * Optionnel : six vitrines n'en ont pas besoin (leur action est l'annuaire
   * lui-même). La mobilité en a un — « Demander un trajet » — et son libellé
   * doit rester dans le catalogue, jamais en dur dans le composant.
   */
  readonly actionCta?: string;
  /** Destination du CTA principal (chemin public existant, jamais inventé). */
  readonly actionHref?: string;
  /** Libellé de disponibilité propre à la verticale (badge de carte). */
  readonly bookableLabel?: string;
}

/** Libellés transverses aux vitrines. */
export interface SharedCopy {
  readonly noReviews: string;
  readonly unavailable: string;
  readonly empty: string;
  readonly priceOnRequest: string;
  readonly comingSoon: string;
  readonly bookable: string;
  readonly soldOut: string;
  readonly catalogEmpty: string;
  readonly product: string;
  readonly products: string;
  readonly place: string;
  readonly places: string;
  readonly address: string;
  readonly perNight: string;
  readonly from: string;
  readonly allShops: string;
  readonly allStays: string;
  readonly allCompanies: string;
  readonly allAddresses: string;
  readonly allDestinations: string;
  readonly company: string;
  readonly property: string;
  readonly pharmacy: string;
  readonly shop: string;
  readonly trip: string;
  readonly scheduleTbc: string;
  readonly importLabel: string;
  readonly exportLabel: string;
  readonly domesticLabel: string;
  readonly onDuty: string;
  readonly regularHours: string;
  readonly reviews: string;
  /* ───── Careers — verticale Emploi (#9826) ───── */
  /** Label du champ prénom (formulaire candidature). */
  readonly firstName: string;
  /** Label du champ nom (formulaire candidature). */
  readonly lastName: string;
  /** Label du champ e-mail. */
  readonly emailLabel: string;
  /** Label du champ téléphone. */
  readonly phoneLabel: string;
  /** Label du champ lettre de motivation. */
  readonly coverLetterLabel: string;
  /** Label du champ CV / upload. */
  readonly resumeLabel: string;
  /** Texte RGPD du consentement candidature. */
  readonly consentLabel: string;
  /** CTA du bouton « Postuler ». */
  readonly applySubmit: string;
  /** Message « déjà postulé ». */
  readonly alreadyApplied: string;
  /** Confirmation d'envoi de candidature. */
  readonly applicationSent: string;
  /** Sous-texte de confirmation (référence). */
  readonly applicationSentHint: string;
  /** CTA du bouton « Rechercher mes dossiers » (suivi). */
  readonly trackSubmit: string;
  /** CTA du lien vers le suivi de candidature. */
  readonly trackApplications: string;
  /** Label singulier : « offre ». */
  readonly offer: string;
  /** Label pluriel : « offres ». */
  readonly offers: string;
  /* ───── Retail — verticale Marché (#9826) ───── */
  /** CTA « Ajouter au panier ». */
  readonly addToCart: string;
  /**
   * Pagination des annuaires (#9657).
   *
   * Les adaptateurs acceptaient déjà `page` et l'API publique renvoie
   * `last_page`, mais aucune vitrine n'exposait de contrôle : au-delà de la
   * première page, les résultats étaient **inatteignables** pour un visiteur.
   */
  readonly previousPage: string;
  readonly nextPage: string;
  /** Gabarit du compteur, `{page}` et `{last}` remplacés à l'affichage. */
  readonly pageOf: string;
  /**
   * Recherche d'annuaire (#9657).
   *
   * Les adaptateurs acceptaient déjà `q` et `city`, et les pages les lisaient
   * depuis l'URL — mais **aucun annuaire n'affichait de champ**. Le filtre
   * n'était donc atteignable qu'en éditant l'URL à la main.
   */
  readonly searchLabel: string;
  readonly searchPlaceholder: string;
  readonly cityLabel: string;
  readonly cityPlaceholder: string;
  readonly searchSubmit: string;
  readonly searchReset: string;
  /**
   * Libellés des types d'hébergement (#9618).
   *
   * Le code vient de l'API (`hotel`, `guesthouse`…) : on ne l'affiche jamais
   * brut. Un code absent de cette table retombe sur `null` côté domaine, et la
   * carte affiche la ville seule plutôt qu'un `apartment_building` à l'écran.
   */
  readonly propertyKinds: Readonly<Record<string, string>>;
}

/** Catalogue complet d'une locale. */
export interface SurfaceCopy {
  readonly shared: SharedCopy;
  /** Recherche publique Voyage : messages de ville, résultat et tarif. */
  readonly travelCity: {
    readonly noPrice: string;
    readonly all: string;
    readonly none: string;
    readonly invalid: string;
    readonly results: string;
    readonly viewTrip: string;
  };
  readonly verticals: Readonly<Record<SurfaceVertical, VerticalCopy>>;
}

const FR: SurfaceCopy = {
  travelCity: {
    noPrice: 'Tarif non indiqué',
    all: 'Toutes les villes desservies',
    none: 'Aucune ville proposée pour le moment.',
    invalid: 'La ville demandée ne figure pas dans la liste. Sélectionnez une ville proposée.',
    results: 'Trajets proposés',
    viewTrip: 'Voir le trajet',
  },
  shared: {
    noReviews: 'Pas encore d’avis',
    unavailable: 'Le service est momentanément indisponible. Réessayez dans un instant.',
    empty: 'Aucun résultat ne correspond à votre recherche.',
    priceOnRequest: 'Tarif sur demande',
    comingSoon: 'Cette verticale sera publiée prochainement.',
    bookable: 'Réservable',
    soldOut: 'Complet',
    catalogEmpty: 'Catalogue vide',
    product: 'produit',
    products: 'produits',
    place: 'place',
    places: 'places',
    address: 'Adresse',
    perNight: 'la nuit',
    from: 'À partir de',
    allShops: 'Toutes les boutiques',
    allStays: 'Tous les séjours',
    allCompanies: 'Toutes les entreprises',
    allAddresses: 'Explorer toutes les adresses',
    allDestinations: 'Explorer les destinations',
    company: 'Entreprise',
    property: 'Hébergement',
    pharmacy: 'Officine',
    shop: 'Boutique',
    trip: 'Trajet',
    scheduleTbc: 'Horaires à confirmer',
    importLabel: 'Import',
    exportLabel: 'Export',
    domesticLabel: 'Marché domestique',
    onDuty: 'De garde',
    regularHours: 'Horaires habituels',
    reviews: 'avis',
    firstName: 'Prénom',
    lastName: 'Nom',
    emailLabel: 'Adresse e-mail',
    phoneLabel: 'Téléphone',
    coverLetterLabel: 'Lettre de motivation',
    resumeLabel: 'CV (PDF, DOC)',
    consentLabel: "J'accepte que mes données soient traitées dans le cadre de cette candidature.",
    applySubmit: 'Postuler',
    alreadyApplied: 'Vous avez déjà postulé à cette offre.',
    applicationSent: 'Candidature envoyée',
    applicationSentHint: 'Conservez cette référence pour suivre votre dossier.',
    trackSubmit: 'Rechercher mes dossiers',
    trackApplications: 'Suivre mes candidatures',
    offer: 'offre',
    offers: 'offres',
    addToCart: 'Ajouter au panier',
    previousPage: 'Page précédente',
    nextPage: 'Page suivante',
    pageOf: 'Page {page} sur {last}',
    searchLabel: 'Rechercher',
    searchPlaceholder: 'Nom, spécialité…',
    cityLabel: 'Ville',
    cityPlaceholder: 'Toutes les villes',
    searchSubmit: 'Rechercher',
    searchReset: 'Réinitialiser',
    propertyKinds: {
      hotel: 'Hôtel',
      residence: 'Résidence',
      apartment_building: 'Résidence hôtelière',
      guesthouse: 'Maison d’hôtes',
    },
  },
  verticals: {
    restaurant: {
      displayName: 'Zeat',
      shortName: 'Restaurants',
      tagline: 'Trouvez votre table, découvrez la carte, réservez en deux gestes.',
      seoDescription: 'Annuaire public des restaurants Zeat : menus, horaires, localisation et réservation ou commande directe sans compte.',
      keywords: ['restaurants', 'carte', 'menu', 'réservation table', 'commande en ligne'],
      footerTagline: 'Annuaire gastronomique et commande directe — restaurants partenaires.',
      eyebrow: 'Annuaire public',
      exploreCta: 'Explorer toutes les adresses',
    },
    retail: {
      displayName: 'Tijaroq',
      shortName: 'Marché',
      tagline: 'Les boutiques près de chez vous, leur catalogue et leurs nouveautés.',
      seoDescription: 'Achetez auprès des commerces et boutiques sur Tijaroq : catalogue en ligne, panier et suivi de commande.',
      keywords: ['boutiques', 'commerce', 'catalogue produits', 'achat en ligne', 'suivi commande'],
      footerTagline: 'Boutiques indépendantes, catalogue local et commande sécurisée.',
      eyebrow: 'Boutique',
      exploreCta: 'Toutes les boutiques',
    },
    hospitality: {
      displayName: 'Rouvana',
      shortName: 'Séjours',
      tagline: 'Hôtels, résidences et maisons d’hôtes — disponibilités et réservation directe.',
      seoDescription: 'Réservez votre séjour en direct sur Rouvana : hôtels, résidences hôtelières et maisons d’hôtes avec disponibilités en temps réel.',
      keywords: ['hôtels', 'résidences', 'maisons d’hôtes', 'séjours', 'réservation directe'],
      footerTagline: 'Hébergements et réservation directe sans intermédiaire.',
      eyebrow: 'Hébergement',
      exploreCta: 'Tous les séjours',
    },
    trade: {
      displayName: 'Daryli',
      shortName: 'Entreprises',
      tagline: 'Fournisseurs et négociants — import, export et marché domestique.',
      seoDescription: 'Trouvez des fournisseurs, grossistes et négociants sur Daryli : import, export, sourcing B2B et demandes de devis.',
      keywords: ['fournisseurs', 'import export', 'B2B', 'négociants', 'sourcing'],
      footerTagline: 'Réseau B2B des fournisseurs et négociants.',
      eyebrow: 'Entreprise',
      exploreCta: 'Toutes les entreprises',
    },
    travel: {
      displayName: 'Gvoyage',
      shortName: 'Voyages',
      tagline: 'Comparez les trajets, réservez votre place, recevez votre billet.',
      seoDescription: 'Comparez les trajets interurbains, choisissez votre place et achetez votre billet en ligne sur Gvoyage.',
      keywords: ['billets', 'voyage', 'trajets', 'transport interurbain', 'réservation siège'],
      footerTagline: 'Billetterie voyageurs — comparaison de trajets et e-billets.',
      eyebrow: 'Billetterie',
      exploreCta: 'Explorer les destinations',
    },
    pharmacy: {
      displayName: 'Pharmax',
      shortName: 'Pharmax',
      tagline: 'Trouvez une officine, ses horaires et sa garde, près de chez vous.',
      seoDescription: 'Consultez l’annuaire des pharmacies et officines de garde sur Pharmax : adresse, ville et horaires d’ouverture.',
      keywords: ['pharmacies', 'officine', 'pharmacie de garde', 'horaires pharmacie', 'santé'],
      footerTagline: 'Annuaire public des officines et permanences de garde.',
      eyebrow: 'Officines',
      exploreCta: 'Explorer toutes les adresses',
    },
    vtc: {
      displayName: 'Rimaya',
      shortName: 'Mobilité',
      tagline: 'Un chauffeur dans votre ville, maintenant — comparez les opérateurs et demandez votre course.',
      seoDescription: 'Comparez les opérateurs VTC et taxi, estimez le tarif et demandez votre course sur Rimaya.',
      keywords: ['VTC', 'taxi', 'chauffeur', 'course', 'mobilité urbaine'],
      footerTagline: 'Opérateurs VTC et chauffeurs de ville — devis et réservation directe.',
      eyebrow: 'Mobilité',
      exploreCta: 'Tous les opérateurs',
      actionCta: 'Demander un trajet',
      actionHref: '/operateurs',
      bookableLabel: 'Course possible',
    },
    careers: {
      displayName: 'Khedma',
      shortName: 'Carrières',
      tagline: 'Trouvez les offres des entreprises qui recrutent, postulez en quelques minutes.',
      seoDescription: 'Explorez les offres d’emploi des entreprises qui recrutent sur Khedma, postulez sans compte et suivez vos candidatures.',
      keywords: ['emploi', 'offres d’emploi', 'recrutement', 'candidature', 'carrières'],
      footerTagline: 'Portail emploi — offres et candidature directe.',
      eyebrow: 'Emploi',
      exploreCta: 'Toutes les entreprises',
    },
  },
};

const EN: SurfaceCopy = {
  travelCity: {
    noPrice: 'Price not listed',
    all: 'All served cities',
    none: 'No cities are currently listed.',
    invalid: 'The requested city is not listed. Select a city from the list.',
    results: 'Available trips',
    viewTrip: 'View trip',
  },
  shared: {
    noReviews: 'No reviews yet',
    unavailable: 'The service is temporarily unavailable. Please try again shortly.',
    empty: 'No result matches your search.',
    priceOnRequest: 'Price on request',
    comingSoon: 'This vertical will be published soon.',
    bookable: 'Bookable',
    soldOut: 'Sold out',
    catalogEmpty: 'Empty catalogue',
    product: 'product',
    products: 'products',
    place: 'seat',
    places: 'seats',
    address: 'Address',
    perNight: 'per night',
    from: 'From',
    allShops: 'All shops',
    allStays: 'All stays',
    allCompanies: 'All companies',
    allAddresses: 'Browse all addresses',
    allDestinations: 'Browse destinations',
    company: 'Company',
    property: 'Property',
    pharmacy: 'Pharmacy',
    shop: 'Shop',
    trip: 'Trip',
    scheduleTbc: 'Schedule to be confirmed',
    importLabel: 'Import',
    exportLabel: 'Export',
    domesticLabel: 'Domestic market',
    onDuty: 'On duty',
    regularHours: 'Regular hours',
    reviews: 'reviews',
    firstName: 'First name',
    lastName: 'Last name',
    emailLabel: 'Email address',
    phoneLabel: 'Phone',
    coverLetterLabel: 'Cover letter',
    resumeLabel: 'Resume (PDF, DOC)',
    consentLabel: 'I agree that my data will be processed for this application.',
    applySubmit: 'Apply',
    alreadyApplied: 'You have already applied for this position.',
    applicationSent: 'Application sent',
    applicationSentHint: 'Keep this reference to track your application.',
    trackSubmit: 'Search my applications',
    trackApplications: 'Track my applications',
    offer: 'opening',
    offers: 'openings',
    addToCart: 'Add to cart',
    previousPage: 'Previous page',
    nextPage: 'Next page',
    pageOf: 'Page {page} of {last}',
    searchLabel: 'Search',
    searchPlaceholder: 'Name, specialty…',
    cityLabel: 'City',
    cityPlaceholder: 'All cities',
    searchSubmit: 'Search',
    searchReset: 'Reset',
    propertyKinds: {
      hotel: 'Hotel',
      residence: 'Residence',
      apartment_building: 'Serviced residence',
      guesthouse: 'Guesthouse',
    },
  },
  verticals: {
    restaurant: {
      displayName: 'Zeat',
      shortName: 'Restaurants',
      tagline: 'Find your table, browse the menu, book in two taps.',
      seoDescription: 'Zeat public directory: browse menus, opening hours, locations and book or order directly without an account.',
      keywords: ['restaurants', 'menu', 'dining', 'table booking', 'online order'],
      footerTagline: 'Dining directory and direct ordering from partner restaurants.',
      eyebrow: 'Public directory',
      exploreCta: 'Browse all addresses',
    },
    retail: {
      displayName: 'Tijaroq',
      shortName: 'Market',
      tagline: 'Shops near you, their catalogue and their latest arrivals.',
      seoDescription: 'Shop from stores on Tijaroq: online catalogue, cart checkout and order tracking.',
      keywords: ['shops', 'retail', 'product catalogue', 'online store', 'order tracking'],
      footerTagline: 'Independent shops, local catalogue and direct checkout.',
      eyebrow: 'Shop',
      exploreCta: 'All shops',
    },
    hospitality: {
      displayName: 'Rouvana',
      shortName: 'Stays',
      tagline: 'Hotels, residences and guesthouses — availability and direct booking.',
      seoDescription: 'Book your stay directly on Rouvana: hotels, serviced residences and guesthouses with live availability.',
      keywords: ['hotels', 'residences', 'guesthouses', 'stays', 'direct booking'],
      footerTagline: 'Stays with direct availability and booking.',
      eyebrow: 'Property',
      exploreCta: 'All stays',
    },
    trade: {
      displayName: 'Daryli',
      shortName: 'Business',
      tagline: 'Suppliers and traders — import, export and domestic market.',
      seoDescription: 'Connect with suppliers and traders on Daryli: import, export, B2B sourcing and quote requests.',
      keywords: ['suppliers', 'import export', 'B2B', 'traders', 'sourcing'],
      footerTagline: 'B2B network of suppliers and traders.',
      eyebrow: 'Company',
      exploreCta: 'All companies',
    },
    travel: {
      displayName: 'Gvoyage',
      shortName: 'Voyages',
      tagline: 'Compare trips, book your seat, receive your ticket.',
      seoDescription: 'Compare intercity routes, pick your seat and book your ticket online on Gvoyage.',
      keywords: ['tickets', 'travel', 'intercity routes', 'seat booking', 'e-ticket'],
      footerTagline: 'Passenger ticketing — route search and instant e-tickets.',
      eyebrow: 'Ticketing',
      exploreCta: 'Browse destinations',
    },
    pharmacy: {
      displayName: 'Pharmax',
      shortName: 'Pharmax',
      tagline: 'Find a pharmacy, its opening hours and its on-duty schedule.',
      seoDescription: 'Browse the public pharmacy directory on Pharmax: addresses, cities, regular hours and on-duty pharmacies.',
      keywords: ['pharmacies', 'on duty pharmacy', 'opening hours', 'health'],
      footerTagline: 'Public pharmacy directory and on-duty schedules.',
      eyebrow: 'Pharmacies',
      exploreCta: 'Browse all addresses',
    },
    vtc: {
      displayName: 'Rimaya',
      shortName: 'Mobility',
      tagline: 'A driver in your city, right now — compare operators and request your ride.',
      seoDescription: 'Compare ride-hailing and taxi operators, estimate your fare and book a ride on Rimaya.',
      keywords: ['ride hailing', 'taxi', 'driver', 'urban mobility', 'ride estimate'],
      footerTagline: 'Ride-hailing and taxi operators in your city.',
      eyebrow: 'Mobility',
      exploreCta: 'All operators',
      actionCta: 'Request a ride',
      actionHref: '/operateurs',
      bookableLabel: 'Ride available',
    },
    careers: {
      displayName: 'Khedma',
      shortName: 'Carrières',
      tagline: 'Find openings from companies that are hiring, apply in minutes.',
      seoDescription: 'Explore open positions from hiring companies on Khedma, apply without creating an account and track your applications.',
      keywords: ['jobs', 'careers', 'hiring', 'apply online', 'open positions'],
      footerTagline: 'Public careers portal — direct applications without account barriers.',
      eyebrow: 'Jobs',
      exploreCta: 'All companies',
    },
  },
};

const TR: SurfaceCopy = {
  travelCity: {
    noPrice: 'Fiyat belirtilmemiş',
    all: 'Hizmet verilen tüm şehirler',
    none: 'Şu anda listelenen şehir yok.',
    invalid: 'İstenen şehir listede yok. Listeden bir şehir seçin.',
    results: 'Sunulan seferler',
    viewTrip: 'Seferi görüntüle',
  },
  shared: {
    noReviews: 'Henüz değerlendirme yok',
    unavailable: 'Hizmet şu anda kullanılamıyor. Lütfen biraz sonra tekrar deneyin.',
    empty: 'Aramanızla eşleşen sonuç yok.',
    priceOnRequest: 'Fiyat talep üzerine',
    comingSoon: 'Bu dikey yakında yayınlanacak.',
    bookable: 'Rezerve edilebilir',
    soldOut: 'Dolu',
    catalogEmpty: 'Katalog boş',
    product: 'ürün',
    products: 'ürün',
    place: 'koltuk',
    places: 'koltuk',
    address: 'Adres',
    perNight: 'gecelik',
    from: 'Başlangıç',
    allShops: 'Tüm mağazalar',
    allStays: 'Tüm konaklamalar',
    allCompanies: 'Tüm şirketler',
    allAddresses: 'Tüm adresleri keşfet',
    allDestinations: 'Destinasyonları keşfet',
    company: 'Şirket',
    property: 'Konaklama',
    pharmacy: 'Eczane',
    shop: 'Mağaza',
    trip: 'Sefer',
    scheduleTbc: 'Saatler teyit edilecek',
    importLabel: 'İthalat',
    exportLabel: 'İhracat',
    domesticLabel: 'Yurt içi pazar',
    onDuty: 'Nöbetçi',
    regularHours: 'Normal saatler',
    reviews: 'değerlendirme',
    firstName: 'Ad',
    lastName: 'Soyad',
    emailLabel: 'E-posta adresi',
    phoneLabel: 'Telefon',
    coverLetterLabel: 'Ön yazı',
    resumeLabel: 'Özgeçmiş (PDF, DOC)',
    consentLabel: 'Bu başvuru kapsamında verilerimin işlenmesini kabul ediyorum.',
    applySubmit: 'Başvur',
    alreadyApplied: 'Bu pozisyona zaten başvurdunuz.',
    applicationSent: 'Başvuru gönderildi',
    applicationSentHint: 'Başvurunuzu takip etmek için bu referansı saklayın.',
    trackSubmit: 'Başvurularımı ara',
    trackApplications: 'Başvurularımı takip et',
    offer: 'ilan',
    offers: 'ilan',
    addToCart: 'Sepete ekle',
    previousPage: 'Önceki sayfa',
    nextPage: 'Sonraki sayfa',
    pageOf: 'Sayfa {page} / {last}',
    searchLabel: 'Ara',
    searchPlaceholder: 'Ad, uzmanlık…',
    cityLabel: 'Şehir',
    cityPlaceholder: 'Tüm şehirler',
    searchSubmit: 'Ara',
    searchReset: 'Sıfırla',
    propertyKinds: {
      hotel: 'Otel',
      residence: 'Rezidans',
      apartment_building: 'Apart otel',
      guesthouse: 'Konuk evi',
    },
  },
  verticals: {
    restaurant: {
      displayName: 'Zeat',
      shortName: 'Restoranlar',
      tagline: 'Masanızı bulun, menüye göz atın, iki dokunuşla rezervasyon yapın.',
      seoDescription: 'Zeat açık rehberi: menüler, çalışma saatleri ve hesapsız doğrudan sipariş veya rezervasyon.',
      keywords: ['restoranlar', 'menü', 'masa rezervasyonu', 'online sipariş'],
      footerTagline: 'İş ortağı restoranlar rehberi ve doğrudan sipariş.',
      eyebrow: 'Herkese açık rehber',
      exploreCta: 'Tüm adresleri keşfet',
    },
    retail: {
      displayName: 'Tijaroq',
      shortName: 'Pazar',
      tagline: 'Yakınınızdaki mağazalar, katalogları ve yeni ürünleri.',
      seoDescription: 'Tijaroq üzerindeki doğrulanmış mağazalardan alışveriş yapın: ürün kataloğu, sepet ve sipariş takibi.',
      keywords: ['mağazalar', 'perakende', 'ürün kataloğu', 'sipariş takibi'],
      footerTagline: 'Doğrulanmış mağazalar, yerel katalog ve doğrudan ödeme.',
      eyebrow: 'Mağaza',
      exploreCta: 'Tüm mağazalar',
    },
    hospitality: {
      displayName: 'Rouvana',
      shortName: 'Konaklama',
      tagline: 'Oteller, rezidanslar ve konuk evleri — müsaitlik ve doğrudan rezervasyon.',
      seoDescription: 'Rouvana ile otel, rezidans ve konuk evlerini anlık müsaitlikle doğrudan rezerve edin.',
      keywords: ['oteller', 'rezidanslar', 'konuk evi', 'doğrudan rezervasyon'],
      footerTagline: 'Doğrulanmış konaklama tesisleri ve aracısız rezervasyon.',
      eyebrow: 'Konaklama',
      exploreCta: 'Tüm konaklamalar',
    },
    trade: {
      displayName: 'Daryli',
      shortName: 'İşletmeler',
      tagline: 'Doğrulanmış tedarikçiler ve tacirler — ithalat, ihracat ve yurt içi pazar.',
      seoDescription: 'Daryli üzerinde doğrulanmış tedarikçi ve tacirlerle iletişime geçin: ithalat, ihracat ve B2B teklif talepleri.',
      keywords: ['tedarikçiler', 'ithalat ihracat', 'B2B', 'tacirler'],
      footerTagline: 'Doğrulanmış B2B tedarikçiler ve tacirler ağı.',
      eyebrow: 'Şirket',
      exploreCta: 'Tüm şirketler',
    },
    travel: {
      displayName: 'Gvoyage',
      shortName: 'Voyages',
      tagline: 'Seferleri karşılaştırın, yerinizi ayırtın, biletinizi alın.',
      seoDescription: 'Gvoyage ile şehirlerarası seferleri karşılaştırın, koltuğunuzu seçin ve biletinizi çevrimiçi alın.',
      keywords: ['biletler', 'seyahat', 'seferler', 'koltuk seçimi'],
      footerTagline: 'Yolcu biletleme — sefer karşılaştırma ve e-bilet.',
      eyebrow: 'Bilet satışı',
      exploreCta: 'Destinasyonları keşfet',
    },
    pharmacy: {
      displayName: 'Pharmax',
      shortName: 'Pharmax',
      tagline: 'Bir eczane, çalışma saatleri ve nöbet bilgisi bulun.',
      seoDescription: 'Pharmax eczane rehberiyle size en yakın eczaneleri, çalışma saatlerini ve nöbetçi eczane bilgilerini görüntüleyin.',
      keywords: ['eczaneler', 'nöbetçi eczane', 'çalışma saatleri', 'sağlık'],
      footerTagline: 'Herkese açık eczane rehberi ve nöbet saatleri.',
      eyebrow: 'Eczaneler',
      exploreCta: 'Tüm adresleri keşfet',
    },
    vtc: {
      displayName: 'Rimaya',
      shortName: 'Ulaşım',
      tagline: 'Şehrinizde şimdi bir sürücü — operatörleri karşılaştırın ve yolculuğunuzu isteyin.',
      seoDescription: 'Doğrulanmış VTC ve taksi operatörlerini karşılaştırın, ücret tahmini alın ve Rimaya üzerinden yolculuk isteyin.',
      keywords: ['VTC', 'taksi', 'sürücü', 'şehir içi ulaşım'],
      footerTagline: 'Doğrulanmış VTC ve şehir içi ulaşım operatörleri.',
      eyebrow: 'Ulaşım',
      exploreCta: 'Tüm operatörler',
      actionCta: 'Yolculuk iste',
      actionHref: '/operateurs',
      bookableLabel: 'Yolculuk mümkün',
    },
    careers: {
      displayName: 'Khedma',
      shortName: 'Carrières',
      tagline: 'İşe alan şirketlerin ilanlarını bulun, dakikalar içinde başvurun.',
      seoDescription: 'Khedma üzerinden işe alım yapan şirketlerin açık pozisyonlarını inceleyin, hesap açmadan başvurun ve başvurunuzu takip edin.',
      keywords: ['iş ilanları', 'kariyer', 'başvuru', 'işe alım'],
      footerTagline: 'Herkese açık kariyer portalı — doğrudan başvuru ve takip.',
      eyebrow: 'İş ilanları',
      exploreCta: 'Tüm şirketler',
    },
  },
};

const AR: SurfaceCopy = {
  travelCity: {
    noPrice: 'السعر غير مذكور',
    all: 'جميع المدن المتاحة',
    none: 'لا توجد مدن مدرجة حاليًا.',
    invalid: 'المدينة المطلوبة غير مدرجة. اختر مدينة من القائمة.',
    results: 'الرحلات المتاحة',
    viewTrip: 'عرض الرحلة',
  },
  shared: {
    noReviews: 'لا توجد تقييمات بعد',
    unavailable: 'الخدمة غير متاحة مؤقتًا. يرجى المحاولة بعد قليل.',
    empty: 'لا يوجد نتيجة تطابق بحثك.',
    priceOnRequest: 'السعر عند الطلب',
    comingSoon: 'سيتم نشر هذا القطاع قريبًا.',
    bookable: 'قابل للحجز',
    soldOut: 'مكتمل',
    catalogEmpty: 'الكتالوج فارغ',
    product: 'منتج',
    products: 'منتجات',
    place: 'مقعد',
    places: 'مقاعد',
    address: 'العنوان',
    perNight: 'لكل ليلة',
    from: 'ابتداءً من',
    allShops: 'كل المتاجر',
    allStays: 'كل الإقامات',
    allCompanies: 'كل الشركات',
    allAddresses: 'استكشف كل العناوين',
    allDestinations: 'استكشف الوجهات',
    company: 'شركة',
    property: 'إقامة',
    pharmacy: 'صيدلية',
    shop: 'متجر',
    trip: 'رحلة',
    scheduleTbc: 'المواعيد قيد التأكيد',
    importLabel: 'استيراد',
    exportLabel: 'تصدير',
    domesticLabel: 'السوق المحلي',
    onDuty: 'صيدلية مناوبة',
    regularHours: 'ساعات العمل العادية',
    reviews: 'تقييم',
    firstName: 'الاسم الأول',
    lastName: 'اسم العائلة',
    emailLabel: 'البريد الإلكتروني',
    phoneLabel: 'الهاتف',
    coverLetterLabel: 'رسالة التقديم',
    resumeLabel: 'السيرة الذاتية (PDF, DOC)',
    consentLabel: 'أوافق على معالجة بياناتي في إطار هذا الطلب.',
    applySubmit: 'تقديم',
    alreadyApplied: 'لقد تقدمت بالفعل لهذه الوظيفة.',
    applicationSent: 'تم إرسال الطلب',
    applicationSentHint: 'احتفظ بهذا المرجع لتتبع طلبك.',
    trackSubmit: 'البحث عن طلباتي',
    trackApplications: 'تتبع طلباتي',
    offer: 'عرض',
    offers: 'عروض',
    addToCart: 'أضف إلى السلة',
    previousPage: 'الصفحة السابقة',
    nextPage: 'الصفحة التالية',
    pageOf: 'الصفحة {page} من {last}',
    searchLabel: 'بحث',
    searchPlaceholder: 'الاسم، التخصص…',
    cityLabel: 'المدينة',
    cityPlaceholder: 'كل المدن',
    searchSubmit: 'بحث',
    searchReset: 'إعادة تعيين',
    propertyKinds: {
      hotel: 'فندق',
      residence: 'إقامة',
      apartment_building: 'شقق فندقية',
      guesthouse: 'بيت ضيافة',
    },
  },
  verticals: {
    restaurant: {
      displayName: 'Zeat',
      shortName: 'مطاعم',
      tagline: 'اعثر على طاولتك، تصفح القائمة، واحجز بلمستين.',
      seoDescription: 'دليل المطاعم على Zeat: القوائم وساعات العمل والحجز أو الطلب المباشر بدون حساب.',
      keywords: ['مطاعم', 'قائمة الطعام', 'حجز طاولة', 'طلب عبر الإنترنت'],
      footerTagline: 'دليل المطاعم الشريكة والطلب المباشر.',
      eyebrow: 'دليل عام',
      exploreCta: 'استكشف كل العناوين',
    },
    retail: {
      displayName: 'Tijaroq',
      shortName: 'سوق',
      tagline: 'المتاجر القريبة منك وكتالوجاتها وأحدث منتجاتها.',
      seoDescription: 'تسوّق من المتاجر الموثوقة عبر Tijaroq: كتالوج المنتجات وسلة التسوق وتتبع الطلبات.',
      keywords: ['متاجر', 'تسوق', 'كتالوج منتجات', 'تتبع الطلب'],
      footerTagline: 'متاجر مستقلة وكتالوج محلي ودفع مباشر.',
      eyebrow: 'متجر',
      exploreCta: 'كل المتاجر',
    },
    hospitality: {
      displayName: 'Rouvana',
      shortName: 'إقامات',
      tagline: 'فنادق ومساكن وبيوت ضيافة — التوفر والحجز المباشر.',
      seoDescription: 'احجز إقامتك مباشرة عبر Rouvana: فنادق وشقق فندقية وبيوت ضيافة مع التوفر الفوري.',
      keywords: ['فنادق', 'مساكن', 'بيوت ضيافة', 'حجز مباشر'],
      footerTagline: 'أماكن إقامة موثوقة وحجز مباشر دون وسطاء.',
      eyebrow: 'إقامة',
      exploreCta: 'كل الإقامات',
    },
    trade: {
      displayName: 'Daryli',
      shortName: 'شركات',
      tagline: 'موردون وتجار موثوقون — استيراد وتصدير وسوق محلي.',
      seoDescription: 'تواصل مع موردين وتجار موثوقين على Daryli: الاستيراد والتصدير وطلبات عروض الأسعار B2B.',
      keywords: ['موردون', 'استيراد وتصدير', 'تجار', 'أعمال'],
      footerTagline: 'شبكة الأعمال للموردين والتجار الموثوقين.',
      eyebrow: 'شركة',
      exploreCta: 'كل الشركات',
    },
    travel: {
      displayName: 'Gvoyage',
      shortName: 'Voyages',
      tagline: 'قارن الرحلات، احجز مقعدك، واستلم تذكرتك.',
      seoDescription: 'قارن الرحلات بين المدن واختر مقعدك واحجز تذكرتك إلكترونيًا عبر Gvoyage.',
      keywords: ['تذاكر', 'سفر', 'رحلات', 'حجز مقعد'],
      footerTagline: 'بيع التذاكر — مقارنة الرحلات والتذكرة الإلكترونية.',
      eyebrow: 'بيع التذاكر',
      exploreCta: 'استكشف الوجهات',
    },
    pharmacy: {
      displayName: 'Pharmax',
      shortName: 'Pharmax',
      tagline: 'اعثر على صيدلية وساعات عملها وجدول المناوبة.',
      seoDescription: 'تصفح دليل Pharmax للعثور على أقرب صيدلية وساعات العمل وجدول المناوبة.',
      keywords: ['صيدليات', 'صيدلية مناوبة', 'ساعات العمل', 'صحة'],
      footerTagline: 'الدليل العام للصيدليات ومواعيد المناوبة.',
      eyebrow: 'صيدليات',
      exploreCta: 'استكشف كل العناوين',
    },
    vtc: {
      displayName: 'Rimaya',
      shortName: 'تنقل',
      tagline: 'سائق في مدينتك الآن — قارن المشغلين واطلب رحلتك.',
      seoDescription: 'قارن مشغلي النقل وسيارات الأجرة الموثوقين، واحصل على تقدير السعر واطلب رحلتك عبر Rimaya.',
      keywords: ['سيارة أجرة', 'توصيل', 'سائق', 'تنقل'],
      footerTagline: 'مشغلو النقل والسائقون الموثوقون في مدينتك.',
      eyebrow: 'تنقل',
      exploreCta: 'كل المشغلين',
      actionCta: 'اطلب رحلة',
      actionHref: '/operateurs',
      bookableLabel: 'الرحلة متاحة',
    },
    careers: {
      displayName: 'Khedma',
      shortName: 'Carrières',
      tagline: 'اعثر على الوظائف لدى الشركات التي توظّف، وقدّم في دقائق.',
      seoDescription: 'استكشف فرص العمل لدى الشركات الموظفة على Khedma وقدّم مباشرة دون إنشاء حساب.',
      keywords: ['وظائف', 'توظيف', 'فرص عمل', 'تقديم طلب'],
      footerTagline: 'بوابة الوظائف العامة — تقديم مباشر وتتبع الطلبات.',
      eyebrow: 'وظائف',
      exploreCta: 'كل الشركات',
    },
  },
};

/**
 * Copie de l'invitation professionnelle d'une vitrine (#9614).
 *
 * Le bandeau s'adresse au PROFESSIONNEL qui visite une vitrine grand public :
 * il nomme son métier et l'envoie vers l'espace existant. Le titre est décliné
 * par verticale — « Devenir pharmacien » n'a rien à voir avec « Devenir
 * hôtelier », et un libellé générique ferait perdre le visiteur.
 */
export interface TenantInvitationCopy {
  /** Sur-titre du bandeau. */
  readonly eyebrow: string;
  /** Corps : ce que le professionnel obtient. */
  readonly body: string;
  /** Libellé du bouton. */
  readonly cta: string;
  /** Libellé du lien de connexion pour un professionnel déjà inscrit. */
  readonly loginCta: string;
  /** Question affichée sur la fiche publique d'un établissement. */
  readonly loginPrompt: string;
  /** Titre par verticale — nomme le métier du visiteur. */
  readonly titles: Readonly<Partial<Record<SurfaceVertical, string>>>;
}

/** Invitation professionnelle, 4 locales. */
export const TENANT_INVITATION_COPY: Readonly<Record<SurfaceCopyLocale, TenantInvitationCopy>> = {
  fr: {
    eyebrow: 'Professionnels',
    body: 'Découvrez l’accès professionnel pour votre activité.',
    cta: 'Créer mon espace',
    loginCta: 'J’ai déjà un espace — Se connecter',
    loginPrompt: 'Vous gérez cet établissement ?',
    titles: {
      restaurant: 'Vous êtes restaurateur ?',
      retail: 'Vous tenez une boutique ?',
      hospitality: 'Vous gérez un hébergement ?',
      trade: 'Vous faites de l’import-export ?',
      travel: 'Vous vendez des billets ?',
      pharmacy: 'Vous êtes pharmacien ?',
      vtc: 'Vous exploitez des VTC ?',
    },
  },
  en: {
    eyebrow: 'For professionals',
    body: 'Explore the workspace for your business.',
    cta: 'Create my workspace',
    loginCta: 'I already have a workspace — Sign in',
    loginPrompt: 'Do you manage this business?',
    titles: {
      restaurant: 'Are you a restaurateur?',
      retail: 'Do you run a shop?',
      hospitality: 'Do you manage a property?',
      trade: 'Do you import or export?',
      travel: 'Do you sell tickets?',
      pharmacy: 'Are you a pharmacist?',
      vtc: 'Do you run a taxi or ride-hailing fleet?',
    },
  },
  tr: {
    eyebrow: 'Profesyoneller için',
    body: 'İşletmenize uygun profesyonel alanı inceleyin.',
    cta: 'Alanımı oluştur',
    loginCta: 'Zaten bir alanım var — Giriş yap',
    loginPrompt: 'Bu işletmeyi siz mi yönetiyorsunuz?',
    titles: {
      restaurant: 'Restoran işletiyor musunuz?',
      retail: 'Dükkân mı işletiyorsunuz?',
      hospitality: 'Konaklama mı yönetiyorsunuz?',
      trade: 'İthalat veya ihracat mı yapıyorsunuz?',
      travel: 'Bilet mi satıyorsunuz?',
      pharmacy: 'Eczacı mısınız?',
      vtc: 'Taksi veya VTC filonuz mu var?',
    },
  },
  ar: {
    eyebrow: 'للمهنيين',
    body: 'اطّلع على مساحة العمل المهنية لنشاطك.',
    cta: 'أنشئ مساحتي',
    loginCta: 'لدي مساحة بالفعل — تسجيل الدخول',
    loginPrompt: 'هل تدير هذا النشاط؟',
    titles: {
      restaurant: 'هل أنت صاحب مطعم؟',
      retail: 'هل تدير متجرًا؟',
      hospitality: 'هل تدير مكان إقامة؟',
      trade: 'هل تستورد أو تصدّر؟',
      travel: 'هل تبيع التذاكر؟',
      pharmacy: 'هل أنت صيدلي؟',
      vtc: 'هل تدير أسطول سيارات أجرة أو نقل؟',
    },
  },
};

/** Invitation professionnelle d'une locale, avec repli sur le français. */
export function getTenantInvitationCopy(locale: string | null | undefined): TenantInvitationCopy {
  if (locale && (SURFACE_COPY_LOCALES as readonly string[]).includes(locale)) {
    return TENANT_INVITATION_COPY[locale as SurfaceCopyLocale];
  }

  return TENANT_INVITATION_COPY.fr;
}

const CATALOGS: Readonly<Record<SurfaceCopyLocale, SurfaceCopy>> = {
  fr: FR,
  en: EN,
  tr: TR,
  ar: AR,
};

/**
 * Copie d'une locale, avec repli sur le français.
 *
 * Une locale inconnue (ou absente) ne doit jamais produire une clé brute à
 * l'écran : le visiteur voit du français, pas `verticals.restaurant.tagline`.
 */
export function getSurfaceCopy(locale: string | null | undefined): SurfaceCopy {
  if (locale && (SURFACE_COPY_LOCALES as readonly string[]).includes(locale)) {
    return CATALOGS[locale as SurfaceCopyLocale];
  }

  return CATALOGS.fr;
}

/** Copie éditoriale d'une verticale pour une locale donnée. */
export function getVerticalCopy(
  vertical: SurfaceVertical,
  locale: string | null | undefined,
): VerticalCopy {
  return getSurfaceCopy(locale).verticals[vertical];
}

/**
 * Retourne une identité localisée (`displayName`, `shortName`, `tagline`)
 * dans la langue du visiteur, sans muter l'objet canonique du registre.
 */
export function localizeSurfaceIdentity(
  identity: SurfaceIdentity,
  locale: string | null | undefined,
): SurfaceIdentity {
  const verticalCopy = getVerticalCopy(identity.vertical, locale);

  return {
    ...identity,
    displayName: verticalCopy.displayName,
    shortName: verticalCopy.shortName,
    tagline: verticalCopy.tagline,
  };
}
