import React, { createContext, useContext, useMemo, useState } from 'react';

export type ExpoLocale = 'fr' | 'en' | 'tr' | 'ar';

export const EXPO_LOCALES: readonly ExpoLocale[] = ['fr', 'en', 'tr', 'ar'];

const INTL_TAGS: Readonly<Record<ExpoLocale, string>> = {
  fr: 'fr-FR',
  en: 'en-US',
  tr: 'tr-TR',
  ar: 'ar-DZ',
};

export function normalizeExpoLocale(raw: string | null | undefined): ExpoLocale {
  const code = (raw ?? '').trim().toLowerCase().slice(0, 2);
  if (code === 'en' || code === 'tr' || code === 'ar' || code === 'fr') {
    return code;
  }
  return 'fr';
}

export function detectDeviceLocale(): ExpoLocale {
  try {
    const navLang = (globalThis as { navigator?: { language?: string } }).navigator?.language;
    if (navLang) return normalizeExpoLocale(navLang);
    const intlLocale = Intl.DateTimeFormat().resolvedOptions().locale;
    if (intlLocale) return normalizeExpoLocale(intlLocale);
  } catch {
    // Repli sur fr hors environnement Intl complet
  }
  return 'fr';
}

export function intlTagForLocale(locale: ExpoLocale): string {
  return INTL_TAGS[locale] ?? 'fr-FR';
}

export function isRtlLocale(locale: ExpoLocale): boolean {
  return locale === 'ar';
}

export type PublicExpoCopy = {
  common: {
    back: string;
    loading: string;
    retry: string;
    notFound: string;
    loadError: string;
    sending: string;
    unknown: string;
    search: string;
    noResults: string;
    tryOtherCityOrFilter: string;
    nameLabel: string;
    namePlaceholder: string;
    fullNameLabel: string;
    fullNamePlaceholder: string;
    emailLabel: string;
    emailPlaceholder: string;
    phoneLabel: string;
    phonePlaceholder: string;
    addressLabel: string;
    cityLabel: string;
    notesLabel: string;
    estimateLabel: string;
    referenceLabel: string;
    trackingCodeLabel: string;
    amountLabel: string;
    statusLabel: string;
    detailLabel: string;
    confirmReturnHome: string;
    trackMyRequest: string;
    keepReferenceHint: string;
    available: string;
    soon: string;
    unavailable: string;
    order: string;
    reserve: string;
    full: string;
    toConfirm: string;
    errorTimeout: string;
    errorNetwork: string;
    errorNotFound: string;
    errorServer: string;
    enterYourName: string;
    leaveEmailOrPhone: string;
    validationCheckFields: string;
  };
  statuses: Record<string, string>;
  home: {
    brand: string;
    heroTitle: string;
    heroSubtitle: string;
    exploreAccessibility: string;
    explorePlaceholder: string;
    ourServices: string;
    trackTitle: string;
    trackSubtitle: string;
    trackAccessibility: string;
    soonSuffix: string;
  };
  explore: {
    title: string;
    subtitleCount: (count: number) => string;
    searchPlaceholder: string;
  };
  track: {
    title: string;
    subtitle: string;
    kinds: Record<'restaurant' | 'stay' | 'ride' | 'market', { label: string; hint: string }>;
    restaurantSlugLabel: string;
    restaurantSlugPlaceholder: string;
    referencePlaceholder: string;
    codeLabel: string;
    codePlaceholder: string;
    submit: string;
    referenceRequired: string;
    slugRequired: string;
    codeRequired: string;
    notFoundTitle: string;
    failedTitle: string;
    notFoundHint: string;
    resultSectionTitle: string;
  };
  contact: {
    title: string;
    unavailableTitle: string;
    sectionTitle: string;
    messageLabel: string;
    messagePlaceholder: string;
    consentText: string;
    privacyHint: string;
    failedTitle: string;
    submit: string;
    invalidEmail: string;
    messageTooShort: string;
    consentRequired: string;
    consentAccepted: string;
    confirmationTitle: string;
    confirmationMessage: (targetName: string) => string;
  };
  restaurant: {
    fallbackTitle: string;
    emptyMenuTitle: string;
    emptyMenuHint: string;
    contactButton: string;
    menuSection: string;
    addItemA11y: (name: string) => string;
    removeItemA11y: (name: string) => string;
    cartItemsCount: (count: number) => string;
    estimatedTotal: (formatted: string) => string;
    checkoutTitle: string;
    summarySection: string;
    estimateNote: string;
    fulfillmentSection: string;
    takeaway: string;
    delivery: string;
    dineIn: string;
    yourDetails: string;
    kitchenNoteLabel: string;
    kitchenNotePlaceholder: string;
    deliveryAddressLabel: string;
    deliveryAddressPlaceholder: string;
    deliveryAddressRequired: string;
    failedTitle: string;
    submitOrder: string;
    confirmationTitle: string;
    confirmationMessage: (name: string) => string;
  };
  shop: {
    sellersTitle: string;
    sellersCount: (count: number) => string;
    productsCount: (count: number) => string;
    sellerA11y: (name: string, count: number) => string;
    noSellersTitle: string;
    noSellersMessage: string;
    emptyCatalogTitle: string;
    emptyCatalogMessage: string;
    onlyAvailableA11y: string;
    onlyAvailableLabel: string;
    addProductA11y: (name: string) => string;
    removeProductA11y: (name: string) => string;
    cartItemsCount: (count: number) => string;
    checkoutTitle: string;
    cartSection: string;
    estimateNote: string;
    deliverySection: string;
    addressPlaceholder: string;
    cityPlaceholder: string;
    instructionsPlaceholder: string;
    paymentSection: string;
    cashOnDelivery: string;
    payOnline: string;
    onlinePayNote: string;
    failedTitle: string;
    submitOrder: string;
    addressRequired: string;
    cityRequired: string;
    phoneRequired: string;
    confirmationTitle: string;
    confirmationOnline: (seller: string) => string;
    confirmationCash: (seller: string) => string;
  };
  stay: {
    fallbackTitle: string;
    datesSection: string;
    checkIn: string;
    checkOut: string;
    prevDay: string;
    nextDay: string;
    nightsCount: (count: number) => string;
    roomsSection: string;
    checkingAvailability: string;
    availabilityError: string;
    noRoomsTitle: string;
    noRoomsHint: string;
    noAvailabilityOnDates: string;
    roomsLeft: (count: number) => string;
    perNight: (price: string) => string;
    bookButton: string;
    bookTitle: string;
    staySection: string;
    roomLabel: string;
    guestsSection: string;
    adults: string;
    children: string;
    primaryGuestSection: string;
    failedTitle: string;
    amountConfirmHint: string;
    checkoutBeforeAfterError: string;
    submitBooking: string;
    confirmationTitle: string;
    confirmationMessage: (property: string, room: string) => string;
  };
  travel: {
    title: string;
    subtitle: string;
    emptyDirectoryTitle: string;
    emptyDirectoryMessage: string;
    departureLabel: string;
    swapA11y: string;
    swapText: string;
    destinationLabel: string;
    dateLabel: string;
    pickDifferentCities: string;
    searching: string;
    tripsCount: (count: number) => string;
    searchError: string;
    noTripsTitle: string;
    noTripsMessage: string;
    priceToConfirm: string;
    tripTitle: string;
    tripNotFoundTitle: string;
    tripNotFoundMessage: string;
    arrivalLabel: string;
    availableSeatsLabel: string;
    agencyLabel: string;
    adultFareLabel: string;
    passengerSection: string;
    failedTitle: string;
    submitBooking: string;
    tripFullHint: string;
    noFareError: string;
    seatsBadge: (seats: number) => string;
    fromPrice: (price: string) => string;
    confirmationTitle: string;
    confirmationMessage: string;
  };
  vtc: {
    title: string;
    operatorsCount: (count: number) => string;
    zoneUnspecified: string;
    noOperatorTitle: string;
    noOperatorMessage: string;
    rideTitle: string;
    pickupSection: string;
    pickupPlaceholder: string;
    destinationSection: string;
    dropoffPlaceholder: string;
    coordsHint: string;
    latitudeLabel: string;
    longitudeLabel: string;
    estimateButton: string;
    estimatedPriceLabel: string;
    operatorToConfirm: string;
    passengerSection: string;
    failedTitle: string;
    submitRide: string;
    confirmationTitle: string;
    confirmationMessage: (operator: string) => string;
  };
  pharmacy: {
    title: string;
    subtitleCount: (count: number) => string;
    emptyTitle: string;
    emptyMessage: string;
    searchPlaceholder: string;
    directContactUnavailable: string;
  };
  trade: {
    importTag: string;
    exportTag: string;
    internationalFallback: string;
    catalogSection: string;
    loadingCatalog: string;
    catalogError: string;
    emptyCatalog: string;
    emptyCatalogHint: string;
    unitPrefix: (unit: string) => string;
    moqPrefix: (moq: string | number) => string;
    originPrefix: (country: string) => string;
    indicative: string;
    quoteUnavailable: string;
    requestContact: string;
  };
  education: {
    title: string;
    subtitle: string;
    heroTitle: string;
    heroBody: string;
    noDirectoryTitle: string;
    haveLinkSection: string;
    portalCodeLabel: string;
    portalCodePlaceholder: string;
    codeTooShort: string;
    openPortal: string;
    noLinkSection: string;
    noLinkBody: string;
    portalDialogTitle: string;
    portalDialogBody: string;
  };
  fuel: {
    title: string;
    comingSoonTitle: string;
    whatExistsTitle: string;
    unavailableFallback: string;
  };
  verticals: Record<
    'restaurant' | 'commerce' | 'hospitality' | 'travel' | 'mobility' | 'health' | 'trade' | 'education' | 'fuel',
    { label: string; tagline: string; blocker?: string }
  >;
};

const FR_COPY: PublicExpoCopy = {
  common: {
    back: 'Retour',
    loading: 'Chargement…',
    retry: 'Réessayer',
    notFound: 'Introuvable',
    loadError: 'Impossible de charger',
    sending: 'Envoi…',
    unknown: 'Inconnu',
    search: 'Rechercher',
    noResults: 'Aucun résultat',
    tryOtherCityOrFilter: 'Essayez une autre ville ou retirez le filtre.',
    nameLabel: 'Nom',
    namePlaceholder: 'Votre nom',
    fullNameLabel: 'Nom complet',
    fullNamePlaceholder: 'Nom et prénom',
    emailLabel: 'Email',
    emailPlaceholder: 'vous@exemple.com',
    phoneLabel: 'Téléphone',
    phonePlaceholder: '+225 07 00 00 00 00',
    addressLabel: 'Adresse',
    cityLabel: 'Ville',
    notesLabel: 'Instructions',
    estimateLabel: 'Estimation',
    referenceLabel: 'Référence',
    trackingCodeLabel: 'Code de suivi',
    amountLabel: 'Montant',
    statusLabel: 'Statut',
    detailLabel: 'Détail',
    confirmReturnHome: "Retour à l'accueil",
    trackMyRequest: 'Suivre ma demande',
    keepReferenceHint:
      'Conservez ces informations : elles vous permettent de suivre votre demande sans compte.',
    available: 'Disponible',
    soon: 'Bientôt',
    unavailable: 'Indisponible',
    order: 'Commander',
    reserve: 'Réserver',
    full: 'Complet',
    toConfirm: 'À confirmer',
    errorTimeout: 'Le serveur met trop de temps à répondre. Vérifiez votre connexion.',
    errorNetwork: 'Pas de connexion. Vérifiez votre réseau et réessayez.',
    errorNotFound: 'Cette fiche n’est plus disponible.',
    errorServer: 'Le service est momentanément indisponible.',
    enterYourName: 'Indiquez votre nom.',
    leaveEmailOrPhone: 'Laissez au moins un email ou un téléphone.',
    validationCheckFields: 'Vérifiez les champs requis.',
  },
  statuses: {
    pending: 'En attente',
    confirmed: 'Confirmé',
    paid: 'Payé',
    completed: 'Terminé',
    served: 'Servi',
    delivered: 'Livré',
    cancelled: 'Annulé',
    canceled: 'Annulé',
    rejected: 'Refusé',
    failed: 'Échoué',
    expired: 'Expiré',
    draft: 'Brouillon',
    accepted: 'Accepté',
    in_progress: 'En cours',
    ready: 'Prêt',
    preparing: 'En préparation',
    assigned: 'Chauffeur assigné',
    arrived: 'Chauffeur sur place',
    started: 'Course démarrée',
  },
  home: {
    brand: 'Leopardo',
    heroTitle: 'Tout près de chez vous',
    heroSubtitle: 'Commandez, réservez, voyagez — sans créer de compte.',
    exploreAccessibility: 'Explorer tous les établissements',
    explorePlaceholder: 'Explorer les établissements',
    ourServices: 'Nos services',
    trackTitle: 'Suivre une commande',
    trackSubtitle: 'Avec votre référence et votre code',
    trackAccessibility: 'Suivre une commande ou une réservation',
    soonSuffix: 'bientôt disponible',
  },
  explore: {
    title: 'Explorer',
    subtitleCount: (count) => `${count} établissement(s)`,
    searchPlaceholder: 'Nom, ville, spécialité…',
  },
  track: {
    title: 'Suivre',
    subtitle: 'Sans compte, avec votre référence',
    kinds: {
      restaurant: { label: 'Restaurant', hint: 'Slug du restaurant + référence + secret' },
      stay: { label: 'Séjour', hint: 'Référence + code de réservation' },
      ride: { label: 'VTC', hint: 'Référence + code de course' },
      market: { label: 'Boutique', hint: 'Référence + jeton de suivi' },
    },
    restaurantSlugLabel: 'Restaurant (slug)',
    restaurantSlugPlaceholder: 'ex. le-baobab',
    referencePlaceholder: 'ex. RST-2026-0001',
    codeLabel: 'Code',
    codePlaceholder: 'Code reçu à la création',
    submit: 'Vérifier le statut',
    referenceRequired: 'Indiquez la référence reçue.',
    slugRequired: 'Indiquez le nom du restaurant.',
    codeRequired: 'Indiquez le code de suivi.',
    notFoundTitle: 'Aucune demande trouvée',
    failedTitle: 'Suivi impossible',
    notFoundHint: 'Vérifiez la référence et le code : ils doivent correspondre exactement.',
    resultSectionTitle: 'État de votre demande',
  },
  contact: {
    title: 'Contacter',
    unavailableTitle: 'Contact indisponible',
    sectionTitle: 'Votre demande',
    messageLabel: 'Message',
    messagePlaceholder: 'Décrivez votre besoin…',
    consentText: 'J’accepte que mes coordonnées soient transmises à cet établissement.',
    privacyHint:
      'Vos coordonnées sont transmises uniquement à cet établissement, pour répondre à votre demande.',
    failedTitle: 'Demande non envoyée',
    submit: 'Envoyer ma demande',
    invalidEmail: 'Un email valide est obligatoire pour vous répondre.',
    messageTooShort: 'Précisez votre demande (10 caractères minimum).',
    consentRequired: 'Cochez l’accord pour transmettre vos coordonnées.',
    consentAccepted: '✓ Accord donné',
    confirmationTitle: 'Demande envoyée',
    confirmationMessage: (targetName) =>
      `${targetName} a reçu votre demande et vous répondra par email.`,
  },
  restaurant: {
    fallbackTitle: 'Restaurant',
    emptyMenuTitle: 'Carte non publiée',
    emptyMenuHint:
      'Ce restaurant n’a pas encore publié sa carte en ligne. Vous pouvez le contacter directement.',
    contactButton: 'Contacter le restaurant',
    menuSection: 'La carte',
    addItemA11y: (name) => `Ajouter ${name}`,
    removeItemA11y: (name) => `Retirer ${name}`,
    cartItemsCount: (count) => `${count} article(s)`,
    estimatedTotal: (formatted) => `${formatted} estimé`,
    checkoutTitle: 'Votre commande',
    summarySection: 'Récapitulatif',
    estimateNote: 'Le montant définitif est calculé par le restaurant (prix et taxes à jour).',
    fulfillmentSection: 'Retrait ou livraison',
    takeaway: 'À emporter',
    delivery: 'Livraison',
    dineIn: 'Sur place',
    yourDetails: 'Vos coordonnées',
    kitchenNoteLabel: 'Note pour la cuisine',
    kitchenNotePlaceholder: 'Sans piment, allergie…',
    deliveryAddressLabel: 'Adresse de livraison',
    deliveryAddressPlaceholder: 'Rue, quartier, repère…',
    deliveryAddressRequired: 'Indiquez l’adresse de livraison.',
    failedTitle: 'Commande non envoyée',
    submitOrder: 'Envoyer la commande',
    confirmationTitle: 'Commande envoyée',
    confirmationMessage: (name) =>
      `${name} a reçu votre commande. Elle sera préparée dès que possible.`,
  },
  shop: {
    sellersTitle: 'Boutiques',
    sellersCount: (count) => `${count} boutique(s)`,
    productsCount: (count) => `${count} produit(s)`,
    sellerA11y: (name, count) => `${name}, ${count} produits`,
    noSellersTitle: 'Aucune boutique en ligne',
    noSellersMessage: 'Les boutiques partenaires n’ont pas encore ouvert leur vitrine.',
    emptyCatalogTitle: 'Catalogue vide',
    emptyCatalogMessage: 'Cette boutique n’a pas encore publié de produits.',
    onlyAvailableA11y: 'Afficher seulement les produits disponibles',
    onlyAvailableLabel: 'Seulement les produits disponibles',
    addProductA11y: (name) => `Ajouter ${name}`,
    removeProductA11y: (name) => `Retirer ${name}`,
    cartItemsCount: (count) => `${count} article(s)`,
    checkoutTitle: 'Commande',
    cartSection: 'Panier',
    estimateNote: 'Le montant définitif est calculé par la boutique (prix à jour).',
    deliverySection: 'Livraison',
    addressPlaceholder: 'Rue, quartier, repère',
    cityPlaceholder: 'Abidjan',
    instructionsPlaceholder: 'Étage, gardien…',
    paymentSection: 'Paiement',
    cashOnDelivery: 'À la livraison',
    payOnline: 'En ligne',
    onlinePayNote:
      'Vous recevrez un lien de paiement après confirmation de la commande.',
    failedTitle: 'Commande non envoyée',
    submitOrder: 'Valider la commande',
    addressRequired: 'Indiquez une adresse de livraison.',
    cityRequired: 'Indiquez la ville.',
    phoneRequired: 'Indiquez votre téléphone.',
    confirmationTitle: 'Commande envoyée',
    confirmationOnline: (seller) =>
      `${seller} a reçu votre commande. Réglez-la avec le lien de paiement sécurisé.`,
    confirmationCash: (seller) =>
      `${seller} a reçu votre commande. Le paiement se fera à la livraison.`,
  },
  stay: {
    fallbackTitle: 'Établissement',
    datesSection: 'Vos dates',
    checkIn: 'Arrivée',
    checkOut: 'Départ',
    prevDay: '‹ Précédent',
    nextDay: 'Suivant ›',
    nightsCount: (count) => `${count} nuit(s)`,
    roomsSection: 'Chambres',
    checkingAvailability: 'Vérification des disponibilités…',
    availabilityError: 'Disponibilités indisponibles',
    noRoomsTitle: 'Aucune chambre ouverte',
    noRoomsHint: 'Cet établissement n’a pas de type de chambre actif pour le moment.',
    noAvailabilityOnDates: 'Plus de disponibilité à ces dates.',
    roomsLeft: (count) => `${count} chambre(s) libre(s)`,
    perNight: (price) => `${price} / nuit`,
    bookButton: 'Réserver',
    bookTitle: 'Réserver',
    staySection: 'Séjour',
    roomLabel: 'Chambre',
    guestsSection: 'Voyageurs',
    adults: 'Adultes',
    children: 'Enfants',
    primaryGuestSection: 'Voyageur principal',
    failedTitle: 'Réservation non enregistrée',
    amountConfirmHint:
      'Le montant total est calculé par l’établissement et vous sera confirmé avec la réservation.',
    checkoutBeforeAfterError: 'La date de départ doit suivre la date d’arrivée.',
    submitBooking: 'Confirmer la réservation',
    confirmationTitle: 'Réservation envoyée',
    confirmationMessage: (property, room) =>
      `${property} a enregistré votre demande de réservation (${room}).`,
  },
  travel: {
    title: 'Billets',
    subtitle: 'Trajets inter-villes',
    emptyDirectoryTitle: 'Aucun trajet publié',
    emptyDirectoryMessage: 'Les agences partenaires n’ont pas encore publié de trajets.',
    departureLabel: 'Départ',
    swapA11y: 'Inverser départ et destination',
    swapText: 'Inverser',
    destinationLabel: 'Destination',
    dateLabel: 'Date',
    pickDifferentCities: 'Choisissez une ville de départ et une destination différentes.',
    searching: 'Recherche…',
    tripsCount: (count) => `${count} trajet(s)`,
    searchError: 'Recherche impossible',
    noTripsTitle: 'Aucun trajet ce jour',
    noTripsMessage: 'Essayez une autre date ou un autre itinéraire.',
    priceToConfirm: 'Prix à confirmer',
    tripTitle: 'Réserver un billet',
    tripNotFoundTitle: 'Trajet introuvable',
    tripNotFoundMessage: 'Ce trajet n’est plus disponible à la vente.',
    arrivalLabel: 'Arrivée',
    availableSeatsLabel: 'Places libres',
    agencyLabel: 'Agence',
    adultFareLabel: 'Tarif adulte',
    passengerSection: 'Passager',
    failedTitle: 'Réservation non enregistrée',
    submitBooking: 'Réserver ma place',
    tripFullHint: 'Ce trajet est complet.',
    noFareError: 'Aucun tarif disponible pour ce trajet.',
    seatsBadge: (seats) => `${seats} place(s)`,
    fromPrice: (price) => `dès ${price}`,
    confirmationTitle: 'Réservation confirmée',
    confirmationMessage:
      'Votre place est réservée. Présentez votre référence au départ. Le suivi se fait avec cette référence.',
  },
  vtc: {
    title: 'VTC & taxi',
    operatorsCount: (count) => `${count} opérateur(s)`,
    zoneUnspecified: 'Zone non précisée',
    noOperatorTitle: 'Aucun opérateur',
    noOperatorMessage: 'Aucun opérateur VTC n’est ouvert dans votre zone pour le moment.',
    rideTitle: 'Commander une course',
    pickupSection: 'Point de départ',
    pickupPlaceholder: 'Où êtes-vous ?',
    destinationSection: 'Destination',
    dropoffPlaceholder: 'Où allez-vous ?',
    coordsHint: 'Les coordonnées sont nécessaires pour calculer le tarif et envoyer un chauffeur.',
    latitudeLabel: 'Latitude',
    longitudeLabel: 'Longitude',
    estimateButton: 'Estimer le tarif',
    estimatedPriceLabel: 'Prix estimé',
    operatorToConfirm: 'Prix à confirmer par l’opérateur',
    passengerSection: 'Passager',
    failedTitle: 'Course non demandée',
    submitRide: 'Commander la course',
    confirmationTitle: 'Course demandée',
    confirmationMessage: (operator) =>
      `${operator} recherche un chauffeur. Suivez votre course avec votre référence.`,
  },
  pharmacy: {
    title: 'Pharmacies',
    subtitleCount: (count) => `${count} officine(s)`,
    emptyTitle: 'Aucune pharmacie publiée',
    emptyMessage: 'Les officines n’ont pas encore ouvert leur fiche publique.',
    searchPlaceholder: 'Nom, ville, quartier…',
    directContactUnavailable: 'Contact direct indisponible',
  },
  trade: {
    importTag: 'Import',
    exportTag: 'Export',
    internationalFallback: 'Commerce international',
    catalogSection: 'Catalogue',
    loadingCatalog: 'Chargement du catalogue…',
    catalogError: 'Catalogue indisponible',
    emptyCatalog: 'Catalogue non publié',
    emptyCatalogHint: 'Cette entreprise n’a pas encore publié son catalogue public.',
    unitPrefix: (unit) => `Unité : ${unit}`,
    moqPrefix: (moq) => `MOQ : ${moq}`,
    originPrefix: (country) => `Origine : ${country}`,
    indicative: 'indicatif',
    quoteUnavailable: 'Devis en ligne indisponible',
    requestContact: 'Demander un contact',
  },
  education: {
    title: 'Scolarité',
    subtitle: 'Portail des parents',
    heroTitle: 'Suivre la scolarité de votre enfant',
    heroBody:
      'Notes, absences, emploi du temps et paiements : l’accès se fait avec le lien transmis par l’établissement.',
    noDirectoryTitle: 'Pas d’annuaire public',
    haveLinkSection: 'J’ai reçu un lien',
    portalCodeLabel: 'Code du portail',
    portalCodePlaceholder: 'Collez le code reçu',
    codeTooShort: 'Le code transmis par l’école fait au moins 8 caractères.',
    openPortal: 'Ouvrir mon portail',
    noLinkSection: 'Je n’ai pas de lien',
    noLinkBody:
      'Demandez à l’administration de votre école le lien parent qui donne accès aux données de votre enfant.',
    portalDialogTitle: 'Portail scolarité',
    portalDialogBody:
      'Ouvrez le lien transmis par l’établissement dans votre navigateur pour consulter la scolarité. Ce code vous identifie, ne le partagez pas.',
  },
  fuel: {
    title: 'Carburant',
    comingSoonTitle: 'Bientôt disponible',
    whatExistsTitle: 'Ce qui existe aujourd’hui',
    unavailableFallback: 'Vitrine carburant en préparation.',
  },
  verticals: {
    restaurant: { label: 'Restaurants', tagline: 'Commander à emporter ou en livraison' },
    commerce: { label: 'Boutiques', tagline: 'Acheter en ligne, livraison à domicile' },
    hospitality: { label: 'Séjours', tagline: 'Hôtels, résidences, gestion locative' },
    travel: { label: 'Billets', tagline: 'Trajets inter-villes, réservation et e-billet' },
    mobility: { label: 'VTC & taxi', tagline: 'Réserver une course, suivre son chauffeur' },
    health: {
      label: 'Pharmacies',
      tagline: 'Trouver une officine proche de vous',
      blocker:
        'La prise de contact directe n’est pas encore ouverte pour les pharmacies. Vous pouvez consulter l’annuaire et vous rendre sur place.',
    },
    trade: {
      label: 'Entreprises',
      tagline: 'Sourcing, fournisseurs, catalogue produits',
      blocker:
        'Le devis structuré (lignes, quantités, incoterm) n’a pas de contrat public : envoyez une demande de contact, l’entreprise vous répondra avec une offre.',
    },
    education: {
      label: 'Scolarité',
      tagline: 'Suivre la scolarité de votre enfant',
      blocker:
        'Il n’existe pas d’annuaire public d’établissements : l’accès se fait avec le lien transmis par l’école.',
    },
    fuel: {
      label: 'Carburant',
      tagline: 'Stations et prix à la pompe',
      blocker:
        'Les stations-service n’ont pas encore de vitrine publique : leurs données sont réservées aux équipes de la station. Cette verticale arrive prochainement.',
    },
  },
};

const EN_COPY: PublicExpoCopy = {
  common: {
    back: 'Back',
    loading: 'Loading…',
    retry: 'Retry',
    notFound: 'Not found',
    loadError: 'Unable to load',
    sending: 'Sending…',
    unknown: 'Unknown',
    search: 'Search',
    noResults: 'No results',
    tryOtherCityOrFilter: 'Try another city or clear the filter.',
    nameLabel: 'Name',
    namePlaceholder: 'Your name',
    fullNameLabel: 'Full name',
    fullNamePlaceholder: 'First and last name',
    emailLabel: 'Email',
    emailPlaceholder: 'you@example.com',
    phoneLabel: 'Phone',
    phonePlaceholder: '+225 07 00 00 00 00',
    addressLabel: 'Address',
    cityLabel: 'City',
    notesLabel: 'Instructions',
    estimateLabel: 'Estimate',
    referenceLabel: 'Reference',
    trackingCodeLabel: 'Tracking code',
    amountLabel: 'Amount',
    statusLabel: 'Status',
    detailLabel: 'Details',
    confirmReturnHome: 'Back to home',
    trackMyRequest: 'Track my request',
    keepReferenceHint:
      'Keep these details: they allow you to track your request without an account.',
    available: 'Available',
    soon: 'Soon',
    unavailable: 'Unavailable',
    order: 'Order',
    reserve: 'Book',
    full: 'Sold out',
    toConfirm: 'To be confirmed',
    errorTimeout: 'The server took too long to respond. Check your connection.',
    errorNetwork: 'No connection. Check your network and try again.',
    errorNotFound: 'This listing is no longer available.',
    errorServer: 'The service is temporarily unavailable.',
    enterYourName: 'Please enter your name.',
    leaveEmailOrPhone: 'Please provide at least an email or phone number.',
    validationCheckFields: 'Please check the required fields.',
  },
  statuses: {
    pending: 'Pending',
    confirmed: 'Confirmed',
    paid: 'Paid',
    completed: 'Completed',
    served: 'Served',
    delivered: 'Delivered',
    cancelled: 'Cancelled',
    canceled: 'Cancelled',
    rejected: 'Rejected',
    failed: 'Failed',
    expired: 'Expired',
    draft: 'Draft',
    accepted: 'Accepted',
    in_progress: 'In progress',
    ready: 'Ready',
    preparing: 'Preparing',
    assigned: 'Driver assigned',
    arrived: 'Driver arrived',
    started: 'Ride started',
  },
  home: {
    brand: 'Leopardo',
    heroTitle: 'Everything near you',
    heroSubtitle: 'Order, book, travel — no account required.',
    exploreAccessibility: 'Explore all businesses',
    explorePlaceholder: 'Explore businesses',
    ourServices: 'Our services',
    trackTitle: 'Track an order',
    trackSubtitle: 'With your reference and code',
    trackAccessibility: 'Track an order or reservation',
    soonSuffix: 'coming soon',
  },
  explore: {
    title: 'Explore',
    subtitleCount: (count) => `${count} listing(s)`,
    searchPlaceholder: 'Name, city, specialty…',
  },
  track: {
    title: 'Track',
    subtitle: 'Without an account, using your reference',
    kinds: {
      restaurant: { label: 'Restaurant', hint: 'Restaurant slug + reference + secret' },
      stay: { label: 'Stay', hint: 'Reference + booking code' },
      ride: { label: 'Ride', hint: 'Reference + ride code' },
      market: { label: 'Shop', hint: 'Reference + tracking token' },
    },
    restaurantSlugLabel: 'Restaurant (slug)',
    restaurantSlugPlaceholder: 'e.g. le-baobab',
    referencePlaceholder: 'e.g. RST-2026-0001',
    codeLabel: 'Code',
    codePlaceholder: 'Code received on creation',
    submit: 'Check status',
    referenceRequired: 'Enter the reference you received.',
    slugRequired: 'Enter the restaurant name.',
    codeRequired: 'Enter the tracking code.',
    notFoundTitle: 'No request found',
    failedTitle: 'Tracking unavailable',
    notFoundHint: 'Verify your reference and code: they must match exactly.',
    resultSectionTitle: 'Request status',
  },
  contact: {
    title: 'Contact',
    unavailableTitle: 'Contact unavailable',
    sectionTitle: 'Your request',
    messageLabel: 'Message',
    messagePlaceholder: 'Describe what you need…',
    consentText: 'I agree for my contact details to be shared with this business.',
    privacyHint:
      'Your details are sent only to this business so they can reply to your request.',
    failedTitle: 'Request not sent',
    submit: 'Send my request',
    invalidEmail: 'A valid email is required so we can reply.',
    messageTooShort: 'Please describe your request (at least 10 characters).',
    consentRequired: 'Check consent to share your contact details.',
    consentAccepted: '✓ Consent given',
    confirmationTitle: 'Request sent',
    confirmationMessage: (targetName) =>
      `${targetName} received your request and will reply by email.`,
  },
  restaurant: {
    fallbackTitle: 'Restaurant',
    emptyMenuTitle: 'Menu not published',
    emptyMenuHint:
      'This restaurant has not published its online menu yet. You can contact them directly.',
    contactButton: 'Contact restaurant',
    menuSection: 'Menu',
    addItemA11y: (name) => `Add ${name}`,
    removeItemA11y: (name) => `Remove ${name}`,
    cartItemsCount: (count) => `${count} item(s)`,
    estimatedTotal: (formatted) => `${formatted} estimated`,
    checkoutTitle: 'Your order',
    summarySection: 'Summary',
    estimateNote: 'Final amount is calculated by the restaurant (up-to-date prices and taxes).',
    fulfillmentSection: 'Pickup or delivery',
    takeaway: 'Takeaway',
    delivery: 'Delivery',
    dineIn: 'Dine in',
    yourDetails: 'Your details',
    kitchenNoteLabel: 'Kitchen note',
    kitchenNotePlaceholder: 'No chili, allergy…',
    deliveryAddressLabel: 'Delivery address',
    deliveryAddressPlaceholder: 'Street, neighborhood, landmark…',
    deliveryAddressRequired: 'Please enter a delivery address.',
    failedTitle: 'Order not sent',
    submitOrder: 'Send order',
    confirmationTitle: 'Order sent',
    confirmationMessage: (name) =>
      `${name} received your order. It will be prepared as soon as possible.`,
  },
  shop: {
    sellersTitle: 'Shops',
    sellersCount: (count) => `${count} shop(s)`,
    productsCount: (count) => `${count} product(s)`,
    sellerA11y: (name, count) => `${name}, ${count} products`,
    noSellersTitle: 'No online shops',
    noSellersMessage: 'Partner shops have not opened their storefront yet.',
    emptyCatalogTitle: 'Empty catalog',
    emptyCatalogMessage: 'This shop has not published products yet.',
    onlyAvailableA11y: 'Show only available products',
    onlyAvailableLabel: 'Only available products',
    addProductA11y: (name) => `Add ${name}`,
    removeProductA11y: (name) => `Remove ${name}`,
    cartItemsCount: (count) => `${count} item(s)`,
    checkoutTitle: 'Order',
    cartSection: 'Cart',
    estimateNote: 'Final amount is calculated by the shop (current prices).',
    deliverySection: 'Delivery',
    addressPlaceholder: 'Street, neighborhood, landmark',
    cityPlaceholder: 'Abidjan',
    instructionsPlaceholder: 'Floor, security guard…',
    paymentSection: 'Payment',
    cashOnDelivery: 'Cash on delivery',
    payOnline: 'Online',
    onlinePayNote: 'You will receive a payment link once the order is confirmed.',
    failedTitle: 'Order not sent',
    submitOrder: 'Confirm order',
    addressRequired: 'Please enter a delivery address.',
    cityRequired: 'Please enter the city.',
    phoneRequired: 'Please enter your phone number.',
    confirmationTitle: 'Order sent',
    confirmationOnline: (seller) =>
      `${seller} received your order. Pay using the secure payment link.`,
    confirmationCash: (seller) =>
      `${seller} received your order. Payment will be collected on delivery.`,
  },
  stay: {
    fallbackTitle: 'Property',
    datesSection: 'Your dates',
    checkIn: 'Check-in',
    checkOut: 'Check-out',
    prevDay: '‹ Previous',
    nextDay: 'Next ›',
    nightsCount: (count) => `${count} night(s)`,
    roomsSection: 'Rooms',
    checkingAvailability: 'Checking availability…',
    availabilityError: 'Availability error',
    noRoomsTitle: 'No open rooms',
    noRoomsHint: 'This property has no active room types right now.',
    noAvailabilityOnDates: 'No availability for these dates.',
    roomsLeft: (count) => `${count} room(s) available`,
    perNight: (price) => `${price} / night`,
    bookButton: 'Book',
    bookTitle: 'Book',
    staySection: 'Stay',
    roomLabel: 'Room',
    guestsSection: 'Guests',
    adults: 'Adults',
    children: 'Children',
    primaryGuestSection: 'Primary guest',
    failedTitle: 'Booking not saved',
    amountConfirmHint:
      'Total amount is calculated by the property and confirmed with your booking.',
    checkoutBeforeAfterError: 'Check-out date must be after check-in date.',
    submitBooking: 'Confirm booking',
    confirmationTitle: 'Booking sent',
    confirmationMessage: (property, room) =>
      `${property} registered your booking request (${room}).`,
  },
  travel: {
    title: 'Tickets',
    subtitle: 'Intercity trips',
    emptyDirectoryTitle: 'No trips published',
    emptyDirectoryMessage: 'Partner agencies have not published trips yet.',
    departureLabel: 'Departure',
    swapA11y: 'Swap departure and destination',
    swapText: 'Swap',
    destinationLabel: 'Destination',
    dateLabel: 'Date',
    pickDifferentCities: 'Choose different departure and destination cities.',
    searching: 'Searching…',
    tripsCount: (count) => `${count} trip(s)`,
    searchError: 'Search failed',
    noTripsTitle: 'No trips on this date',
    noTripsMessage: 'Try another date or route.',
    priceToConfirm: 'Price to confirm',
    tripTitle: 'Book a ticket',
    tripNotFoundTitle: 'Trip not found',
    tripNotFoundMessage: 'This trip is no longer available.',
    arrivalLabel: 'Arrival',
    availableSeatsLabel: 'Available seats',
    agencyLabel: 'Agency',
    adultFareLabel: 'Adult fare',
    passengerSection: 'Passenger',
    failedTitle: 'Booking not saved',
    submitBooking: 'Book my seat',
    tripFullHint: 'This trip is sold out.',
    noFareError: 'No fare available for this trip.',
    seatsBadge: (seats) => `${seats} seat(s)`,
    fromPrice: (price) => `from ${price}`,
    confirmationTitle: 'Booking confirmed',
    confirmationMessage:
      'Your seat is booked. Show your reference at departure. Use it to track your trip.',
  },
  vtc: {
    title: 'VTC & taxi',
    operatorsCount: (count) => `${count} operator(s)`,
    zoneUnspecified: 'Area not specified',
    noOperatorTitle: 'No operators',
    noOperatorMessage: 'No VTC operator is open in your area right now.',
    rideTitle: 'Book a ride',
    pickupSection: 'Pickup point',
    pickupPlaceholder: 'Where are you?',
    destinationSection: 'Destination',
    dropoffPlaceholder: 'Where are you going?',
    coordsHint: 'Coordinates are required to estimate the fare and dispatch a driver.',
    latitudeLabel: 'Latitude',
    longitudeLabel: 'Longitude',
    estimateButton: 'Estimate fare',
    estimatedPriceLabel: 'Estimated price',
    operatorToConfirm: 'Price to be confirmed by operator',
    passengerSection: 'Passenger',
    failedTitle: 'Ride not requested',
    submitRide: 'Request ride',
    confirmationTitle: 'Ride requested',
    confirmationMessage: (operator) =>
      `${operator} is looking for a driver. Track your ride with your reference.`,
  },
  pharmacy: {
    title: 'Pharmacies',
    subtitleCount: (count) => `${count} pharmacy(ies)`,
    emptyTitle: 'No pharmacy published',
    emptyMessage: 'Pharmacies have not opened their public profile yet.',
    searchPlaceholder: 'Name, city, neighborhood…',
    directContactUnavailable: 'Direct contact unavailable',
  },
  trade: {
    importTag: 'Import',
    exportTag: 'Export',
    internationalFallback: 'International trade',
    catalogSection: 'Catalog',
    loadingCatalog: 'Loading catalog…',
    catalogError: 'Catalog unavailable',
    emptyCatalog: 'Catalog not published',
    emptyCatalogHint: 'This business has not published its public catalog yet.',
    unitPrefix: (unit) => `Unit: ${unit}`,
    moqPrefix: (moq) => `MOQ: ${moq}`,
    originPrefix: (country) => `Origin: ${country}`,
    indicative: 'indicative',
    quoteUnavailable: 'Online quote unavailable',
    requestContact: 'Request contact',
  },
  education: {
    title: 'Education',
    subtitle: 'Parent portal',
    heroTitle: 'Follow your child’s schooling',
    heroBody:
      'Grades, attendance, schedule, and payments: access uses the link provided by your school.',
    noDirectoryTitle: 'No public directory',
    haveLinkSection: 'I received a link',
    portalCodeLabel: 'Portal code',
    portalCodePlaceholder: 'Paste your code here',
    codeTooShort: 'The code provided by the school is at least 8 characters.',
    openPortal: 'Open my portal',
    noLinkSection: 'I have no link',
    noLinkBody:
      'Ask your school administration for the parent link that gives access to your child’s records.',
    portalDialogTitle: 'School portal',
    portalDialogBody:
      'Open the link sent by your school in your browser to view records. Keep this code private.',
  },
  fuel: {
    title: 'Fuel',
    comingSoonTitle: 'Coming soon',
    whatExistsTitle: 'What exists today',
    unavailableFallback: 'Fuel storefront is being prepared.',
  },
  verticals: {
    restaurant: { label: 'Restaurants', tagline: 'Order takeaway or delivery' },
    commerce: { label: 'Shops', tagline: 'Buy online with home delivery' },
    hospitality: { label: 'Stays', tagline: 'Hotels, residences, rentals' },
    travel: { label: 'Tickets', tagline: 'Intercity trips, booking and e-ticket' },
    mobility: { label: 'VTC & taxi', tagline: 'Book a ride and track your driver' },
    health: {
      label: 'Pharmacies',
      tagline: 'Find a nearby pharmacy',
      blocker:
        'Direct messaging is not yet open for pharmacies. Browse the directory and visit on site.',
    },
    trade: {
      label: 'Businesses',
      tagline: 'Sourcing, suppliers, product catalog',
      blocker:
        'Structured RFQs have no public endpoint: send a contact request and the business will reply with an offer.',
    },
    education: {
      label: 'Education',
      tagline: 'Follow your child’s schooling',
      blocker:
        'There is no public school directory: access uses the private link sent by the school.',
    },
    fuel: {
      label: 'Fuel',
      tagline: 'Stations and pump prices',
      blocker:
        'Fuel stations do not have a public storefront yet: their data is internal. This vertical is coming soon.',
    },
  },
};

const TR_COPY: PublicExpoCopy = {
  common: {
    back: 'Geri',
    loading: 'Yükleniyor…',
    retry: 'Tekrar dene',
    notFound: 'Bulunamadı',
    loadError: 'Yüklenemedi',
    sending: 'Gönderiliyor…',
    unknown: 'Bilinmiyor',
    search: 'Ara',
    noResults: 'Sonuç yok',
    tryOtherCityOrFilter: 'Başka bir şehir deneyin veya filtreyi temizleyin.',
    nameLabel: 'Ad',
    namePlaceholder: 'Adınız',
    fullNameLabel: 'Ad soyad',
    fullNamePlaceholder: 'Ad ve soyad',
    emailLabel: 'E-posta',
    emailPlaceholder: 'ornek@eposta.com',
    phoneLabel: 'Telefon',
    phonePlaceholder: '+90 500 000 00 00',
    addressLabel: 'Adres',
    cityLabel: 'Şehir',
    notesLabel: 'Notlar',
    estimateLabel: 'Tahmin',
    referenceLabel: 'Referans',
    trackingCodeLabel: 'Takip kodu',
    amountLabel: 'Tutar',
    statusLabel: 'Durum',
    detailLabel: 'Detay',
    confirmReturnHome: 'Ana sayfaya dön',
    trackMyRequest: 'Talebimi takip et',
    keepReferenceHint:
      'Bu bilgileri saklayın: hesap olmadan talebinizi takip etmenizi sağlar.',
    available: 'Müsait',
    soon: 'Yakında',
    unavailable: 'Mevcut değil',
    order: 'Sipariş ver',
    reserve: 'Rezervasyon yap',
    full: 'Dolu',
    toConfirm: 'Onaylanacak',
    errorTimeout: 'Sunucu çok geç yanıt verdi. Bağlantınızı kontrol edin.',
    errorNetwork: 'Bağlantı yok. Ağınızı kontrol edip tekrar deneyin.',
    errorNotFound: 'Bu kayıt artık mevcut değil.',
    errorServer: 'Hizmet geçici olarak kullanılamıyor.',
    enterYourName: 'Adınızı girin.',
    leaveEmailOrPhone: 'En az bir e-posta veya telefon girin.',
    validationCheckFields: 'Gerekli alanları kontrol edin.',
  },
  statuses: {
    pending: 'Beklemede',
    confirmed: 'Onaylandı',
    paid: 'Ödendi',
    completed: 'Tamamlandı',
    served: 'Servis edildi',
    delivered: 'Teslim edildi',
    cancelled: 'İptal edildi',
    canceled: 'İptal edildi',
    rejected: 'Reddedildi',
    failed: 'Başarısız',
    expired: 'Süresi doldu',
    draft: 'Taslak',
    accepted: 'Kabul edildi',
    in_progress: 'Devam ediyor',
    ready: 'Hazır',
    preparing: 'Hazırlanıyor',
    assigned: 'Sürücü atandı',
    arrived: 'Sürücü geldi',
    started: 'Yolculuk başladı',
  },
  home: {
    brand: 'Leopardo',
    heroTitle: 'Size en yakın her şey',
    heroSubtitle: 'Hesap açmadan sipariş verin, rezervasyon yapın, seyahat edin.',
    exploreAccessibility: 'Tüm işletmeleri keşfet',
    explorePlaceholder: 'İşletmeleri keşfet',
    ourServices: 'Hizmetlerimiz',
    trackTitle: 'Siparişi takip et',
    trackSubtitle: 'Referansınız ve kodunuzla',
    trackAccessibility: 'Sipariş veya rezervasyonu takip et',
    soonSuffix: 'yakında',
  },
  explore: {
    title: 'Keşfet',
    subtitleCount: (count) => `${count} işletme`,
    searchPlaceholder: 'Ad, şehir, kategori…',
  },
  track: {
    title: 'Takip et',
    subtitle: 'Hesapsız, referansınızla',
    kinds: {
      restaurant: { label: 'Restoran', hint: 'Restoran slug + referans + kod' },
      stay: { label: 'Konaklama', hint: 'Referans + rezervasyon kodu' },
      ride: { label: 'VTC', hint: 'Referans + yolculuk kodu' },
      market: { label: 'Mağaza', hint: 'Referans + takip belirteci' },
    },
    restaurantSlugLabel: 'Restoran (slug)',
    restaurantSlugPlaceholder: 'örn. le-baobab',
    referencePlaceholder: 'örn. RST-2026-0001',
    codeLabel: 'Kod',
    codePlaceholder: 'Oluşturma kodu',
    submit: 'Durumu kontrol et',
    referenceRequired: 'Alınan referansı girin.',
    slugRequired: 'Restoran adını girin.',
    codeRequired: 'Takip kodunu girin.',
    notFoundTitle: 'Talep bulunamadı',
    failedTitle: 'Takip yapılamadı',
    notFoundHint: 'Referansı ve kodu kontrol edin: birebir eşleşmelidir.',
    resultSectionTitle: 'Talebinizin durumu',
  },
  contact: {
    title: 'İletişim',
    unavailableTitle: 'İletişim kullanılamıyor',
    sectionTitle: 'Talebiniz',
    messageLabel: 'Mesaj',
    messagePlaceholder: 'İhtiyacınızı açıklayın…',
    consentText: 'İletişim bilgilerimin bu işletmeye iletilmesini kabul ediyorum.',
    privacyHint:
      'Bilgileriniz yalnızca talebinizi yanıtlamak için bu işletmeye iletilir.',
    failedTitle: 'Talep gönderilemedi',
    submit: 'Talebimi gönder',
    invalidEmail: 'Yanıt alabilmeniz için geçerli bir e-posta gereklidir.',
    messageTooShort: 'Talebinizi en az 10 karakterle açıklayın.',
    consentRequired: 'Bilgilerinizi iletmek için onayı işaretleyin.',
    consentAccepted: '✓ Onay verildi',
    confirmationTitle: 'Talep gönderildi',
    confirmationMessage: (targetName) =>
      `${targetName} talebinizi aldı ve size e-posta ile yanıt verecektir.`,
  },
  restaurant: {
    fallbackTitle: 'Restoran',
    emptyMenuTitle: 'Menü yayınlanmadı',
    emptyMenuHint:
      'Bu restoran menüsünü henüz çevrimiçi yayınlamadı. Doğrudan iletişime geçebilirsiniz.',
    contactButton: 'Restoranla iletişime geç',
    menuSection: 'Menü',
    addItemA11y: (name) => `${name} ekle`,
    removeItemA11y: (name) => `${name} çıkar`,
    cartItemsCount: (count) => `${count} ürün`,
    estimatedTotal: (formatted) => `${formatted} tahmini`,
    checkoutTitle: 'Siparişiniz',
    summarySection: 'Özet',
    estimateNote: 'Kesin tutar restoran tarafından hesaplanır (güncel fiyatlar ve vergiler).',
    fulfillmentSection: 'Teslim alma veya kurye',
    takeaway: 'Gel-al',
    delivery: 'Teslimat',
    dineIn: 'Restoranda',
    yourDetails: 'Bilgileriniz',
    kitchenNoteLabel: 'Mutfak notu',
    kitchenNotePlaceholder: 'Acısız, alerji…',
    deliveryAddressLabel: 'Teslimat adresi',
    deliveryAddressPlaceholder: 'Sokak, mahalle, tarif…',
    deliveryAddressRequired: 'Teslimat adresini girin.',
    failedTitle: 'Sipariş gönderilemedi',
    submitOrder: 'Siparişi gönder',
    confirmationTitle: 'Sipariş gönderildi',
    confirmationMessage: (name) =>
      `${name} siparişinizi aldı. En kısa sürede hazırlanacaktır.`,
  },
  shop: {
    sellersTitle: 'Mağazalar',
    sellersCount: (count) => `${count} mağaza`,
    productsCount: (count) => `${count} ürün`,
    sellerA11y: (name, count) => `${name}, ${count} ürün`,
    noSellersTitle: 'Çevrimiçi mağaza yok',
    noSellersMessage: 'İş ortağı mağazalar henüz vitrinini açmadı.',
    emptyCatalogTitle: 'Katalog boş',
    emptyCatalogMessage: 'Bu mağaza henüz ürün yayınlamadı.',
    onlyAvailableA11y: 'Yalnızca mevcut ürünleri göster',
    onlyAvailableLabel: 'Yalnızca mevcut ürünler',
    addProductA11y: (name) => `${name} ekle`,
    removeProductA11y: (name) => `${name} çıkar`,
    cartItemsCount: (count) => `${count} ürün`,
    checkoutTitle: 'Sipariş',
    cartSection: 'Sepet',
    estimateNote: 'Kesin tutar mağaza tarafından hesaplanır.',
    deliverySection: 'Teslimat',
    addressPlaceholder: 'Sokak, mahalle, tarif',
    cityPlaceholder: 'İstanbul',
    instructionsPlaceholder: 'Kat, görevli…',
    paymentSection: 'Ödeme',
    cashOnDelivery: 'Kapıda ödeme',
    payOnline: 'Çevrimiçi',
    onlinePayNote: 'Sipariş onaylandıktan sonra güvenli ödeme bağlantısı alacaksınız.',
    failedTitle: 'Sipariş gönderilemedi',
    submitOrder: 'Siparişi onayla',
    addressRequired: 'Teslimat adresi girin.',
    cityRequired: 'Şehri girin.',
    phoneRequired: 'Telefon numaranızı girin.',
    confirmationTitle: 'Sipariş gönderildi',
    confirmationOnline: (seller) =>
      `${seller} siparişinizi aldı. Güvenli ödeme bağlantısı ile ödeyin.`,
    confirmationCash: (seller) =>
      `${seller} siparişinizi aldı. Ödeme teslimatta yapılacaktır.`,
  },
  stay: {
    fallbackTitle: 'Tesis',
    datesSection: 'Tarihleriniz',
    checkIn: 'Giriş',
    checkOut: 'Çıkış',
    prevDay: '‹ Önceki',
    nextDay: 'Sonraki ›',
    nightsCount: (count) => `${count} gece`,
    roomsSection: 'Odalar',
    checkingAvailability: 'Müsaitlik kontrol ediliyor…',
    availabilityError: 'Müsaitlik alınamadı',
    noRoomsTitle: 'Açık oda yok',
    noRoomsHint: 'Bu tesis için şu anda aktif oda tipi yok.',
    noAvailabilityOnDates: 'Bu tarihlerde müsait oda yok.',
    roomsLeft: (count) => `${count} boş oda`,
    perNight: (price) => `${price} / gece`,
    bookButton: 'Rezervasyon',
    bookTitle: 'Rezervasyon',
    staySection: 'Konaklama',
    roomLabel: 'Oda',
    guestsSection: 'Misafirler',
    adults: 'Yetişkin',
    children: 'Çocuk',
    primaryGuestSection: 'Ana misafir',
    failedTitle: 'Rezervasyon kaydedilmedi',
    amountConfirmHint:
      'Toplam tutar tesis tarafından hesaplanır ve rezervasyonunuzla onaylanır.',
    checkoutBeforeAfterError: 'Çıkış tarihi giriş tarihinden sonra olmalıdır.',
    submitBooking: 'Rezervasyonu onayla',
    confirmationTitle: 'Rezervasyon gönderildi',
    confirmationMessage: (property, room) =>
      `${property} rezervasyon talebinizi kaydetti (${room}).`,
  },
  travel: {
    title: 'Biletler',
    subtitle: 'Şehirlerarası seferler',
    emptyDirectoryTitle: 'Yayınlanmış sefer yok',
    emptyDirectoryMessage: 'İş ortağı acenteler henüz sefer yayınlamadı.',
    departureLabel: 'Kalkış',
    swapA11y: 'Kalkış ve varışı değiştir',
    swapText: 'Değiştir',
    destinationLabel: 'Varış',
    dateLabel: 'Tarih',
    pickDifferentCities: 'Farklı bir kalkış ve varış şehri seçin.',
    searching: 'Aranıyor…',
    tripsCount: (count) => `${count} sefer`,
    searchError: 'Arama yapılamadı',
    noTripsTitle: 'Bu tarihte sefer yok',
    noTripsMessage: 'Başka bir tarih veya güzergah deneyin.',
    priceToConfirm: 'Fiyat onaylanacak',
    tripTitle: 'Bilet ayırt',
    tripNotFoundTitle: 'Sefer bulunamadı',
    tripNotFoundMessage: 'Bu sefer artık satışta değil.',
    arrivalLabel: 'Varış',
    availableSeatsLabel: 'Boş koltuk',
    agencyLabel: 'Acente',
    adultFareLabel: 'Yetişkin ücreti',
    passengerSection: 'Yolcu',
    failedTitle: 'Rezervasyon kaydedilmedi',
    submitBooking: 'Koltuğumu ayırt',
    tripFullHint: 'Bu sefer dolu.',
    noFareError: 'Bu sefer için uygun tarife yok.',
    seatsBadge: (seats) => `${seats} koltuk`,
    fromPrice: (price) => `${price}'den başlayan`,
    confirmationTitle: 'Rezervasyon onaylandı',
    confirmationMessage:
      'Koltuğunuz ayrıldı. Kalkışta referansınızı gösterin ve seferinizi takip edin.',
  },
  vtc: {
    title: 'VTC & taksi',
    operatorsCount: (count) => `${count} operatör`,
    zoneUnspecified: 'Bölge belirtilmedi',
    noOperatorTitle: 'Operatör yok',
    noOperatorMessage: 'Bölgenizde şu anda açık VTC operatörü yok.',
    rideTitle: 'Yolculuk çağır',
    pickupSection: 'Kalkış noktası',
    pickupPlaceholder: 'Neredesiniz?',
    destinationSection: 'Varış noktası',
    dropoffPlaceholder: 'Nereye gidiyorsunuz?',
    coordsHint: 'Ücret tahmini ve sürücü yönlendirmesi için koordinatlar gereklidir.',
    latitudeLabel: 'Enlem',
    longitudeLabel: 'Boylam',
    estimateButton: 'Ücret hesapla',
    estimatedPriceLabel: 'Tahmini ücret',
    operatorToConfirm: 'Ücret operatör tarafından onaylanacak',
    passengerSection: 'Yolcu',
    failedTitle: 'Yolculuk oluşturulamadı',
    submitRide: 'Yolculuk talep et',
    confirmationTitle: 'Yolculuk talep edildi',
    confirmationMessage: (operator) =>
      `${operator} sürücü arıyor. Referansınızla yolculuğu takip edin.`,
  },
  pharmacy: {
    title: 'Eczaneler',
    subtitleCount: (count) => `${count} eczane`,
    emptyTitle: 'Yayınlanmış eczane yok',
    emptyMessage: 'Eczaneler henüz herkese açık profilini açmadı.',
    searchPlaceholder: 'Ad, şehir, mahalle…',
    directContactUnavailable: 'Doğrudan iletişim mevcut değil',
  },
  trade: {
    importTag: 'İthalat',
    exportTag: 'İhracat',
    internationalFallback: 'Uluslararası ticaret',
    catalogSection: 'Katalog',
    loadingCatalog: 'Katalog yükleniyor…',
    catalogError: 'Katalog kullanılamıyor',
    emptyCatalog: 'Katalog yayınlanmadı',
    emptyCatalogHint: 'Bu firma henüz herkese açık kataloğunu yayınlamadı.',
    unitPrefix: (unit) => `Birim: ${unit}`,
    moqPrefix: (moq) => `Min. sipariş: ${moq}`,
    originPrefix: (country) => `Menşei: ${country}`,
    indicative: 'yaklaşık',
    quoteUnavailable: 'Çevrimiçi teklif kullanılamıyor',
    requestContact: 'İletişim talep et',
  },
  education: {
    title: 'Eğitim',
    subtitle: 'Veli portalı',
    heroTitle: 'Çocuğunuzun eğitimini takip edin',
    heroBody:
      'Notlar, devamsızlık, ders programı ve ödemeler: okulunuzun paylaştığı bağlantı ile erişilir.',
    noDirectoryTitle: 'Herkese açık rehber yok',
    haveLinkSection: 'Bağlantım var',
    portalCodeLabel: 'Portal kodu',
    portalCodePlaceholder: 'Alınan kodu yapıştırın',
    codeTooShort: 'Okul tarafından verilen kod en az 8 karakterdir.',
    openPortal: 'Portalımı aç',
    noLinkSection: 'Bağlantım yok',
    noLinkBody: 'Çocuğunuzun kayıtlarına erişmek için okul yönetiminden veli bağlantısı isteyin.',
    portalDialogTitle: 'Okul portalı',
    portalDialogBody:
      'Kayıtları görmek için okulun verdiği bağlantıyı tarayıcıda açın. Bu kodu paylaşmayın.',
  },
  fuel: {
    title: 'Akaryakıt',
    comingSoonTitle: 'Yakında',
    whatExistsTitle: 'Bugün mevcut olan',
    unavailableFallback: 'Akaryakıt vitrini hazırlanıyor.',
  },
  verticals: {
    restaurant: { label: 'Restoranlar', tagline: 'Gel-al veya teslimat siparişi verin' },
    commerce: { label: 'Mağazalar', tagline: 'Çevrimiçi satın alın, eve teslim' },
    hospitality: { label: 'Konaklama', tagline: 'Oteller, rezidanslar, kiralamalar' },
    travel: { label: 'Biletler', tagline: 'Şehirlerarası seferler ve e-bilet' },
    mobility: { label: 'VTC & taksi', tagline: 'Araç çağırın, sürücünüzü takip edin' },
    health: {
      label: 'Eczaneler',
      tagline: 'Size yakın bir eczane bulun',
      blocker:
        'Eczaneler için doğrudan iletişim henüz açık değil. Rehberi inceleyip doğrudan gidebilirsiniz.',
    },
    trade: {
      label: 'Şirketler',
      tagline: 'Tedarik, firmalar, ürün kataloğu',
      blocker:
        'Yapılandırılmış teklif herkese açık değildir: iletişim talebi gönderin, firma size teklifle dönüş yapacaktır.',
    },
    education: {
      label: 'Eğitim',
      tagline: 'Çocuğunuzun eğitimini takip edin',
      blocker:
        'Herkese açık okul rehberi yoktur: erişim okulun gönderdiği özel bağlantı ile sağlanır.',
    },
    fuel: {
      label: 'Akaryakıt',
      tagline: 'İstasyonlar ve pompa fiyatları',
      blocker:
        'Akaryakıt istasyonlarının henüz herkese açık vitrini yok: veriler istasyon ekiplerine özeldir. Yakında açılacak.',
    },
  },
};

const AR_COPY: PublicExpoCopy = {
  common: {
    back: 'رجوع',
    loading: 'جارٍ التحميل…',
    retry: 'إعادة المحاولة',
    notFound: 'غير موجود',
    loadError: 'تعذر التحميل',
    sending: 'جارٍ الإرسال…',
    unknown: 'غير معروف',
    search: 'بحث',
    noResults: 'لا توجد نتائج',
    tryOtherCityOrFilter: 'جرّب مدينة أخرى أو أزل الفلتر.',
    nameLabel: 'الاسم',
    namePlaceholder: 'اسمك',
    fullNameLabel: 'الاسم الكامل',
    fullNamePlaceholder: 'الاسم واللقب',
    emailLabel: 'البريد الإلكتروني',
    emailPlaceholder: 'you@example.com',
    phoneLabel: 'الهاتف',
    phonePlaceholder: '+213 55 00 00 00',
    addressLabel: 'العنوان',
    cityLabel: 'المدينة',
    notesLabel: 'تعليمات',
    estimateLabel: 'التقدير',
    referenceLabel: 'المرجع',
    trackingCodeLabel: 'رمز التتبع',
    amountLabel: 'المبلغ',
    statusLabel: 'الحالة',
    detailLabel: 'التفاصيل',
    confirmReturnHome: 'العودة إلى الرئيسية',
    trackMyRequest: 'تتبع طلبي',
    keepReferenceHint: 'احتفظ بهذه المعلومات: تتيح لك تتبع طلبك دون إنشاء حساب.',
    available: 'متاح',
    soon: 'قريباً',
    unavailable: 'غير متوفر',
    order: 'اطلب',
    reserve: 'احجز',
    full: 'مكتمل',
    toConfirm: 'للتأكيد',
    errorTimeout: 'استغرق الخادم وقتاً طويلاً للرد. تحقق من اتصالك.',
    errorNetwork: 'لا يوجد اتصال. تحقق من الشبكة وحاول مجدداً.',
    errorNotFound: 'هذا السجل لم يعد متوفراً.',
    errorServer: 'الخدمة غير متوفرة مؤقتاً.',
    enterYourName: 'أدخل اسمك.',
    leaveEmailOrPhone: 'أدخل بريداً إلكترونياً أو رقم هاتف على الأقل.',
    validationCheckFields: 'تحقق من الحقول المطلوبة.',
  },
  statuses: {
    pending: 'قيد الانتظار',
    confirmed: 'مؤكد',
    paid: 'مدفوع',
    completed: 'مكتمل',
    served: 'تم التقديم',
    delivered: 'تم التوصيل',
    cancelled: 'ملغى',
    canceled: 'ملغى',
    rejected: 'مرفوض',
    failed: 'فشل',
    expired: 'منتهي الصلاحية',
    draft: 'مسودة',
    accepted: 'مقبول',
    in_progress: 'قيد التنفيذ',
    ready: 'جاهز',
    preparing: 'قيد التحضير',
    assigned: 'تم تعيين السائق',
    arrived: 'وصل السائق',
    started: 'بدأت الرحلة',
  },
  home: {
    brand: 'Leopardo',
    heroTitle: 'كل ما تحتاجه بالقرب منك',
    heroSubtitle: 'اطلب، احجز، وسافر — دون إنشاء حساب.',
    exploreAccessibility: 'استكشف جميع المنشآت',
    explorePlaceholder: 'استكشاف المنشآت',
    ourServices: 'خدماتنا',
    trackTitle: 'تتبع طلباً',
    trackSubtitle: 'باستخدام المرجع والرمز',
    trackAccessibility: 'تتبع طلباً أو حجزاً',
    soonSuffix: 'قريباً',
  },
  explore: {
    title: 'استكشاف',
    subtitleCount: (count) => `${count} منشأة`,
    searchPlaceholder: 'الاسم، المدينة، التخصص…',
  },
  track: {
    title: 'تتبع',
    subtitle: 'دون حساب، عبر المرجع',
    kinds: {
      restaurant: { label: 'مطعم', hint: 'معرّف المطعم + المرجع + الرمز السري' },
      stay: { label: 'إقامة', hint: 'المرجع + رمز الحجز' },
      ride: { label: 'توصيل VTC', hint: 'المرجع + رمز الرحلة' },
      market: { label: 'متجر', hint: 'المرجع + رمز التتبع' },
    },
    restaurantSlugLabel: 'المطعم (المعرّف)',
    restaurantSlugPlaceholder: 'مثال: le-baobab',
    referencePlaceholder: 'مثال: RST-2026-0001',
    codeLabel: 'الرمز',
    codePlaceholder: 'الرمز المستلم عند الإنشاء',
    submit: 'تحقق من الحالة',
    referenceRequired: 'أدخل المرجع المستلم.',
    slugRequired: 'أدخل اسم المطعم.',
    codeRequired: 'أدخل رمز التتبع.',
    notFoundTitle: 'لم يتم العثور على طلب',
    failedTitle: 'تعذر التتبع',
    notFoundHint: 'تحقق من المرجع والرمز: يجب أن يتطابقا تماماً.',
    resultSectionTitle: 'حالة طلبك',
  },
  contact: {
    title: 'تواصل',
    unavailableTitle: 'التواصل غير متاح',
    sectionTitle: 'طلبك',
    messageLabel: 'الرسالة',
    messagePlaceholder: 'اشرح احتياجك…',
    consentText: 'أوافق على إرسال بيانات التواصل الخاصة بي إلى هذه المنشأة.',
    privacyHint: 'تُرسل بياناتك فقط إلى هذه المنشأة للرد على طلبك.',
    failedTitle: 'لم يُرسل الطلب',
    submit: 'إرسال طلبي',
    invalidEmail: 'البريد الإلكتروني الصالح مطلوب للرد عليك.',
    messageTooShort: 'يرجى توضيح الطلب (10 أحرف على الأقل).',
    consentRequired: 'يرجى تحديد الموافقة لإرسال بياناتك.',
    consentAccepted: '✓ تمت الموافقة',
    confirmationTitle: 'تم إرسال الطلب',
    confirmationMessage: (targetName) =>
      `استلم ${targetName} طلبك وسيرد عليك عبر البريد الإلكتروني.`,
  },
  restaurant: {
    fallbackTitle: 'مطعم',
    emptyMenuTitle: 'القائمة غير منشورة',
    emptyMenuHint: 'لم ينشر هذا المطعم قائمته عبر الإنترنت بعد. يمكنك التواصل معه مباشرة.',
    contactButton: 'التواصل مع المطعم',
    menuSection: 'القائمة',
    addItemA11y: (name) => `إضافة ${name}`,
    removeItemA11y: (name) => `إزالة ${name}`,
    cartItemsCount: (count) => `${count} عنصر`,
    estimatedTotal: (formatted) => `${formatted} تقديري`,
    checkoutTitle: 'طلبك',
    summarySection: 'الملخص',
    estimateNote: 'يتم احتساب المبلغ النهائي بواسطة المطعم وفق الأسعار والضرائب الحالية.',
    fulfillmentSection: 'الاستلام أو التوصيل',
    takeaway: 'استلام',
    delivery: 'توصيل',
    dineIn: 'في المطعم',
    yourDetails: 'بياناتك',
    kitchenNoteLabel: 'ملاحظة للمطبخ',
    kitchenNotePlaceholder: 'بدون فلفل، حساسية…',
    deliveryAddressLabel: 'عنوان التوصيل',
    deliveryAddressPlaceholder: 'الشارع، الحي، نقطة دالة…',
    deliveryAddressRequired: 'أدخل عنوان التوصيل.',
    failedTitle: 'لم يُرسل الطلب',
    submitOrder: 'إرسال الطلب',
    confirmationTitle: 'تم إرسال الطلب',
    confirmationMessage: (name) => `استلم ${name} طلبك وسيتم تحضيره في أقرب وقت.`,
  },
  shop: {
    sellersTitle: 'متاجر',
    sellersCount: (count) => `${count} متجر`,
    productsCount: (count) => `${count} منتج`,
    sellerA11y: (name, count) => `${name}، ${count} منتج`,
    noSellersTitle: 'لا توجد متاجر متاحة',
    noSellersMessage: 'لم تفتح المتاجر الشريكة واجهتها العامة بعد.',
    emptyCatalogTitle: 'الكتالوج فارغ',
    emptyCatalogMessage: 'لم ينشر هذا المتجر منتجات بعد.',
    onlyAvailableA11y: 'عرض المنتجات المتوفرة فقط',
    onlyAvailableLabel: 'المنتجات المتوفرة فقط',
    addProductA11y: (name) => `إضافة ${name}`,
    removeProductA11y: (name) => `إزالة ${name}`,
    cartItemsCount: (count) => `${count} عنصر`,
    checkoutTitle: 'الطلب',
    cartSection: 'السلة',
    estimateNote: 'يتم احتساب المبلغ النهائي بواسطة المتجر.',
    deliverySection: 'التوصيل',
    addressPlaceholder: 'الشارع، الحي، نقطة دالة',
    cityPlaceholder: 'المدينة',
    instructionsPlaceholder: 'الطابق، الحارس…',
    paymentSection: 'الدفع',
    cashOnDelivery: 'عند الاستلام',
    payOnline: 'عبر الإنترنت',
    onlinePayNote: 'ستتلقى رابط دفع آمن بعد تأكيد الطلب.',
    failedTitle: 'لم يُرسل الطلب',
    submitOrder: 'تأكيد الطلب',
    addressRequired: 'أدخل عنوان التوصيل.',
    cityRequired: 'أدخل المدينة.',
    phoneRequired: 'أدخل رقم الهاتف.',
    confirmationTitle: 'تم إرسال الطلب',
    confirmationOnline: (seller) => `استلم ${seller} طلبك. ادفع عبر رابط الدفع الآمن.`,
    confirmationCash: (seller) => `استلم ${seller} طلبك. سيتم الدفع عند الاستلام.`,
  },
  stay: {
    fallbackTitle: 'منشأة',
    datesSection: 'التواريخ',
    checkIn: 'تسجيل الدخول',
    checkOut: 'المغادرة',
    prevDay: '‹ السابق',
    nextDay: 'التالي ›',
    nightsCount: (count) => `${count} ليلة`,
    roomsSection: 'الغرف',
    checkingAvailability: 'جارٍ التحقق من التوفر…',
    availabilityError: 'تعذر جلب التوفر',
    noRoomsTitle: 'لا توجد غرف متاحة',
    noRoomsHint: 'لا تتوفر غرف نشطة في هذه المنشأة حالياً.',
    noAvailabilityOnDates: 'لا يوجد توفر في هذه التواريخ.',
    roomsLeft: (count) => `${count} غرفة متاحة`,
    perNight: (price) => `${price} / ليلة`,
    bookButton: 'حجز',
    bookTitle: 'حجز',
    staySection: 'الإقامة',
    roomLabel: 'الغرفة',
    guestsSection: 'الضيوف',
    adults: 'بالغون',
    children: 'أطفال',
    primaryGuestSection: 'الضيف الرئيسي',
    failedTitle: 'لم يُسجل الحجز',
    amountConfirmHint: 'يتم احتساب المبلغ الإجمالي بواسطة المنشأة وتأكيده مع الحجز.',
    checkoutBeforeAfterError: 'يجب أن يكون تاريخ المغادرة بعد تاريخ الوصول.',
    submitBooking: 'تأكيد الحجز',
    confirmationTitle: 'تم إرسال الحجز',
    confirmationMessage: (property, room) => `سجلت ${property} طلب الحجز الخاص بك (${room}).`,
  },
  travel: {
    title: 'التذاكر',
    subtitle: 'رحلات بين المدن',
    emptyDirectoryTitle: 'لا توجد رحلات منشورة',
    emptyDirectoryMessage: 'لم تنشر الوكالات الشريكة رحلات بعد.',
    departureLabel: 'المغادرة',
    swapA11y: 'تبديل المغادرة والوجهة',
    swapText: 'تبديل',
    destinationLabel: 'الوجهة',
    dateLabel: 'التاريخ',
    pickDifferentCities: 'اختر مدينة مغادرة ووجهة مختلفتين.',
    searching: 'جارٍ البحث…',
    tripsCount: (count) => `${count} رحلة`,
    searchError: 'تعذر البحث',
    noTripsTitle: 'لا توجد رحلات في هذا اليوم',
    noTripsMessage: 'جرّب تاريخاً أو مساراً آخر.',
    priceToConfirm: 'السعر للتأكيد',
    tripTitle: 'حجز تذكرة',
    tripNotFoundTitle: 'الرحلة غير موجودة',
    tripNotFoundMessage: 'لم تعد هذه الرحلة متاحة للبيع.',
    arrivalLabel: 'الوصول',
    availableSeatsLabel: 'المقاعد المتاحة',
    agencyLabel: 'الوكالة',
    adultFareLabel: 'سعر البالغ',
    passengerSection: 'المسافر',
    failedTitle: 'لم يُسجل الحجز',
    submitBooking: 'حجز مقعدي',
    tripFullHint: 'هذه الرحلة مكتملة.',
    noFareError: 'لا تتوفر تسعيرة لهذه الرحلة.',
    seatsBadge: (seats) => `${seats} مقعد`,
    fromPrice: (price) => `ابتداءً من ${price}`,
    confirmationTitle: 'تم تأكيد الحجز',
    confirmationMessage: 'تم حجز مقعدك. قدّم المرجع عند المغادرة لتتبع رحلتك.',
  },
  vtc: {
    title: 'نقل VTC وتاكسي',
    operatorsCount: (count) => `${count} مشغل`,
    zoneUnspecified: 'المنطقة غير محددة',
    noOperatorTitle: 'لا يوجد مشغل',
    noOperatorMessage: 'لا يوجد مشغل نقل متاح في منطقتك حالياً.',
    rideTitle: 'طلب رحلة',
    pickupSection: 'نقطة الانطلاق',
    pickupPlaceholder: 'أين أنت؟',
    destinationSection: 'الوجهة',
    dropoffPlaceholder: 'إلى أين تذهب؟',
    coordsHint: 'الإحداثيات مطلوبة لحساب التسعيرة وإرسال السائق.',
    latitudeLabel: 'خط العرض',
    longitudeLabel: 'خط الطول',
    estimateButton: 'تقدير السعر',
    estimatedPriceLabel: 'السعر التقديري',
    operatorToConfirm: 'السعر يؤكد من المشغل',
    passengerSection: 'الراكب',
    failedTitle: 'لم يُطلب المشوار',
    submitRide: 'طلب الرحلة',
    confirmationTitle: 'تم طلب الرحلة',
    confirmationMessage: (operator) => `يبحث ${operator} عن سائق. تتبع رحلتك عبر المرجع.`,
  },
  pharmacy: {
    title: 'الصيدليات',
    subtitleCount: (count) => `${count} صيدلية`,
    emptyTitle: 'لا توجد صيدليات منشورة',
    emptyMessage: 'لم تفتح الصيدليات ملفاتها العامة بعد.',
    searchPlaceholder: 'الاسم، المدينة، الحي…',
    directContactUnavailable: 'التواصل المباشر غير متاح',
  },
  trade: {
    importTag: 'استيراد',
    exportTag: 'تصدير',
    internationalFallback: 'تجارة دولية',
    catalogSection: 'الكتالوج',
    loadingCatalog: 'جارٍ تحميل الكتالوج…',
    catalogError: 'الكتالوج غير متاح',
    emptyCatalog: 'الكتالوج غير منشور',
    emptyCatalogHint: 'لم تنشر هذه الشركة كتالوجها العام بعد.',
    unitPrefix: (unit) => `الوحدة: ${unit}`,
    moqPrefix: (moq) => `الحد الأدنى للطلب: ${moq}`,
    originPrefix: (country) => `المنشأ: ${country}`,
    indicative: 'تقريبي',
    quoteUnavailable: 'طلب السعر الإلكتروني غير متاح',
    requestContact: 'طلب تواصل',
  },
  education: {
    title: 'التعليم',
    subtitle: 'بوابة الأولياء',
    heroTitle: 'تابع المسار الدراسي لطفلك',
    heroBody:
      'النتائج، الغيابات، الجدول الزمني والمدفوعات: يتم الدخول عبر الرابط المرسل من المؤسسة.',
    noDirectoryTitle: 'لا يوجد دليل عام',
    haveLinkSection: 'لدي رابط',
    portalCodeLabel: 'رمز البوابة',
    portalCodePlaceholder: 'الصق الرمز هنا',
    codeTooShort: 'الرمز المرسل من المدرسة لا يقل عن 8 أحرف.',
    openPortal: 'فتح البوابة',
    noLinkSection: 'ليس لدي رابط',
    noLinkBody: 'اطلب من إدارة المدرسة رابط ولي الأمر للوصول إلى بيانات طفلك.',
    portalDialogTitle: 'بوابة التعليم',
    portalDialogBody: 'افتح الرابط المرسل من المدرسة في متصفحك. لا تشارك هذا الرمز.',
  },
  fuel: {
    title: 'الوقود',
    comingSoonTitle: 'قريباً',
    whatExistsTitle: 'ما هو متوفر حالياً',
    unavailableFallback: 'واجهة الوقود قيد الإعداد.',
  },
  verticals: {
    restaurant: { label: 'مطاعم', tagline: 'اطلب للاستلام أو التوصيل' },
    commerce: { label: 'متاجر', tagline: 'تسوق عبر الإنترنت مع توصيل للمنزل' },
    hospitality: { label: 'إقامات', tagline: 'فنادق وإقامات سياحية' },
    travel: { label: 'تذاكر', tagline: 'رحلات بين المدن وتذاكر إلكترونية' },
    mobility: { label: 'نقل VTC وتاكسي', tagline: 'احجز رحلة وتابع السائق' },
    health: {
      label: 'صيدليات',
      tagline: 'اعثر على أقرب صيدلية',
      blocker: 'التواصل المباشر غير متاح حالياً للصيدليات. يمكنك تصفح الدليل والتوجه للمكان.',
    },
    trade: {
      label: 'شركات',
      tagline: 'التوريد، الموردون، وكتالوج المنتجات',
      blocker: 'لا يوجد عقد عام لطلب عرض أسعار مهيكل: أرسل طلب تواصل وسترد الشركة بعرض.',
    },
    education: {
      label: 'التعليم',
      tagline: 'متابعة المسار الدراسي لطفلك',
      blocker: 'لا يوجد دليل مدارس عام: الدخول يتم عبر الرابط الخاص المرسل من المدرسة.',
    },
    fuel: {
      label: 'الوقود',
      tagline: 'المحطات وأسعار الوقود',
      blocker: 'لا تملك المحطات واجهة عامة بعد: البيانات محجوزة لفرق المحطة. قريباً.',
    },
  },
};

export const PUBLIC_EXPO_CATALOG: Readonly<Record<ExpoLocale, PublicExpoCopy>> = {
  fr: FR_COPY,
  en: EN_COPY,
  tr: TR_COPY,
  ar: AR_COPY,
};

export function getPublicExpoCopy(locale: ExpoLocale = detectDeviceLocale()): PublicExpoCopy {
  return PUBLIC_EXPO_CATALOG[locale] ?? FR_COPY;
}

type I18nContextValue = {
  locale: ExpoLocale;
  setLocale: (next: ExpoLocale) => void;
  t: PublicExpoCopy;
  intlLocale: string;
  rtl: boolean;
};

const I18nContext = createContext<I18nContextValue>({
  locale: 'fr',
  setLocale: () => {},
  t: FR_COPY,
  intlLocale: INTL_TAGS.fr,
  rtl: false,
});

export function I18nProvider({
  initialLocale,
  children,
}: {
  initialLocale?: ExpoLocale;
  children?: React.ReactNode;
}) {
  const [locale, setLocale] = useState<ExpoLocale>(() => initialLocale ?? detectDeviceLocale());
  const value = useMemo<I18nContextValue>(
    () => ({
      locale,
      setLocale,
      t: getPublicExpoCopy(locale),
      intlLocale: intlTagForLocale(locale),
      rtl: isRtlLocale(locale),
    }),
    [locale],
  );

  return React.createElement(I18nContext.Provider, { value }, children);
}

export function usePublicI18n(): I18nContextValue {
  return useContext(I18nContext);
}
