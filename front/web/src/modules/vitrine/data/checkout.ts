import type { AppLocale } from '@/lib/i18n'

/* ─────────────────────────────────────────────────────────────
   CHECKOUT i18n (issue #4185 / #4218)
   Tunnel de souscription (checkout + success) : 100 % des chaînes
   visibles sont localisées. Avant cette refonte, la page était
   codée en dur en FR pour les 4 locales de la vitrine.
   Vocabulaire aligné sur pricing.ts (#2977/#3919).
────────────────────────────────────────────────────────────── */

export type CheckoutPlanKey = 'free' | 'pilot' | 'operations' | 'enterprise'

export interface CheckoutPlanCopy {
  label: string
  employeeLimit: string
  features: string[]
}

export interface CheckoutCopy {
  meta: {
    title: string
    description: string
  }
  backToPricing: string
  back: string
  steps: {
    recap: string
    account: string
    payment: string
  }
  planChosen: string
  quote: string
  perMonth: string
  /** Unité du nombre de jours d'essai, localisée (jours/gün/أيام/days). */
  trialDaysUnit: string
  /** Libellé de la devise d'affichage des prix (EUR — devise canonique ADR-0014). */
  currencyLabel: string
  trialBadge: string // « {days} jours gratuits inclus · Aucune CB débitée avant la fin de l'essai »
  billedAnnually: string // « Facturé annuellement — économisez EUR {savings}/an »
  checkoutUnavailableTitle: string
  checkoutUnavailableCtaTrial: string
  checkoutUnavailableCtaContact: string
  monthly: string
  annual: string
  trust: {
    secure: string
    rgpd: string
    cancel: string
  }
  continueWithGoogle: string
  recap: {
    title: string
    subtitle: string
    trialNote: string // « Essai gratuit de {days} jours. Votre carte ne sera débitée… »
    wrongPlan: string
    viewAllPlans: string
    continueCta: string // « Continuer — EUR {price}/mois »
  }
  account: {
    title: string
    subtitle: string
    orEmail: string
    firstName: string
    lastName: string
    email: string
    company: string
    phone: string
    employees: string
    choose: string
    placeholders: {
      firstName: string
      lastName: string
      email: string
      company: string
      phone: string
    }
    errors: {
      firstName: string
      lastName: string
      email: string
      company: string
    }
    next: string
  }
  payment: {
    title: string
    secureNoticeTitle: string
    secureNoticeBody: string
    loginRequired: string
    loginCta: string
    annualCharge: string
    sandboxNoticeTitle: string
    sandboxNoticeBody: string
    fillTestCard: string
    filledTestCard: string
    cardLabel: string
    expiryLabel: string
    cvcLabel: string
    cardNameLabel: string
    cardNamePlaceholder: string
    testBadge: string
    planRow: string // « Plan {label} »
    freeTrialRow: string
    dueToday: string
    processing: string
    submitCta: string
    legal: {
      prefix: string
      terms: string
      and: string
      privacy: string
      suffix: string
    }
    errors: {
      fillAll: string
      // #7594 — validation carte côté client : Luhn, expiration MM/AA non
      // passée, CVC cohérent avec le réseau (4 chiffres Amex, 3 sinon).
      cardNumber: string
      expiry: string
      cvc: string
      cardName: string
      generic: string
      network: string
    }
  }
  free: {
    badge: string
    title: string
    body: string
    cta: string
    seePricing: string
  }
  success: {
    badgeSandbox: string
    badgePaid: string
    title: string
    titleAccent: string
    subtitle: string
    planFallback: string
    periodAnnual: string
    periodMonthly: string
    cardTitle: string
    cardSubtitle: string
    planRow: string
    statusRow: string
    statusComplete: string
    statusSandbox: string
    modeRow: string
    sandboxBadge: string
    sessionRow: string
    copyTitle: string
    copied: string
    emailNotice: string
    nextStepsTitle: string
    nextSteps: Array<{ title: string; desc: string; cta: string }>
    primaryCta: string
    secondaryCta: string
    helpPrefix: string
    helpLink: string
    helpSuffix: string
  }
  plans: Record<CheckoutPlanKey, CheckoutPlanCopy>
}

export const checkoutCopyByLocale: Record<AppLocale, CheckoutCopy> = {
  fr: {
    meta: {
      title: 'Souscription — Leopardo',
      description: 'Choisissez une offre et confirmez la souscription sur la page sécurisée de Stripe.',
    },
    backToPricing: 'Retour aux tarifs',
    back: 'Retour',
    steps: { recap: 'Récapitulatif', account: 'Compte', payment: 'Paiement' },
    planChosen: 'Plan choisi',
    quote: 'Sur devis',
    perMonth: '/mois',
    trialDaysUnit: 'jours',
    currencyLabel: 'EUR',
    trialBadge:
      "{days} jours gratuits inclus · Aucune CB débitée avant la fin de l'essai",
    billedAnnually: 'Facturé annuellement — économisez EUR {savings}/an',
  checkoutUnavailableTitle: 'Le paiement en ligne est temporairement indisponible.',
  checkoutUnavailableCtaTrial: 'Démarrer l’essai gratuit',
  checkoutUnavailableCtaContact: 'Contacter le support',
    monthly: 'Mensuel',
    annual: 'Annuel',
    trust: {
      secure: 'Paiement sécurisé TLS 1.3 + AES-256',
      rgpd: 'Données hébergées en Europe (UE)',
      cancel: 'Sans engagement · Résiliation en 2 clics',
    },
    continueWithGoogle: 'Continuer avec Google',
    recap: {
      title: 'Votre plan sélectionné',
      subtitle: 'Vérifiez les détails avant de créer votre compte.',
      trialNote:
        "Essai gratuit de {days} jours. Votre carte ne sera débitée qu'après la période d'essai. Annulez à tout moment depuis votre tableau de bord.",
      wrongPlan: 'Mauvais plan ?',
      viewAllPlans: 'Voir tous les plans',
      continueCta: 'Continuer — EUR {price}/mois',
    },
    account: {
      title: 'Créez votre compte',
      subtitle: 'Votre espace Leopardo sera prêt en quelques secondes.',
      orEmail: 'ou avec votre email',
      firstName: 'Prénom',
      lastName: 'Nom',
      email: 'Email professionnel',
      company: 'Société',
      phone: 'Téléphone',
      employees: 'Effectif',
      choose: 'Choisir',
      placeholders: {
        firstName: 'Marie',
        lastName: 'Dupont',
        email: 'marie@societe.com',
        company: 'Nom de votre entreprise',
        phone: '+33 6 00 00 00 00',
      },
      errors: {
        firstName: 'Prénom requis',
        lastName: 'Nom requis',
        email: 'Email professionnel valide requis',
        company: 'Nom de société requis',
      },
      next: 'Passer au paiement',
    },
    payment: {
      title: 'Informations de paiement',
      secureNoticeTitle: 'Paiement sécurisé par Stripe',
      secureNoticeBody: 'Aucune donnée de carte n’est saisie ici. En mode réel, Stripe affiche son formulaire sécurisé après confirmation.',
      loginRequired: 'Connectez-vous au compte responsable de cet espace pour continuer.',
      loginCta: 'Se connecter',
      annualCharge: 'Facturation annuelle : {amount} par an',
      sandboxNoticeTitle: 'Mode test activé — aucun paiement réel',
      sandboxNoticeBody:
        'Cette simulation ne débite aucune carte. Le paiement réel se ferait sur la page sécurisée de Stripe.',
      fillTestCard: 'Remplir avec la carte test',
      filledTestCard: '✓ Carte test remplie',
      cardLabel: 'Numéro de carte',
      expiryLabel: "Date d'expiration",
      cvcLabel: 'CVC',
      cardNameLabel: 'Nom sur la carte',
      cardNamePlaceholder: 'Marie Dupont',
      testBadge: 'TEST',
      planRow: 'Plan {label}',
      freeTrialRow: 'Essai gratuit',
      dueToday: "Dû aujourd'hui",
      processing: 'Traitement en cours...',
      submitCta: 'Continuer vers le paiement sécurisé',
      legal: {
        prefix: 'En confirmant, vous acceptez nos',
        terms: "conditions d'utilisation",
        and: 'et notre',
        privacy: 'politique de confidentialité',
        suffix: '.',
      },
      errors: {
        fillAll: 'Veuillez remplir tous les champs de paiement.',
        cardNumber: 'Numéro de carte invalide.',
        expiry: "Date d'expiration invalide ou dépassée (MM/AA).",
        cvc: 'CVC invalide pour cette carte.',
        cardName: 'Nom sur la carte requis.',
        generic: 'Erreur lors du traitement du paiement.',
        network: 'Impossible de contacter le serveur. Vérifiez votre connexion.',
      },
    },
    free: {
      badge: 'Plan Free — 0 €/mois · 5 employés',
      title: "L'essai guidé démarre ici",
      body: "Le plan Free se souscrit via une demande d'essai guidé : notre équipe configure votre entreprise et vous accompagne. Aucune carte bancaire requise.",
      cta: "Démarrer l'essai guidé",
      seePricing: 'Voir les tarifs',
    },
    success: {
      badgeSandbox: 'Simulation terminée — Mode sandbox',
      badgePaid: 'Retour de Stripe',
      title: 'Retour à votre espace',
      titleAccent: 'après le paiement',
      subtitle: 'Le parcours Stripe pour le plan {plan} ({period}) est terminé. Consultez votre espace pour vérifier l’état de l’abonnement.',
      planFallback: 'sélectionné',
      periodAnnual: 'annuel',
      periodMonthly: 'mensuel',
      cardTitle: 'État de la souscription',
      cardSubtitle: 'Le statut à jour apparaît dans votre espace.',
      planRow: 'Plan',
      statusRow: 'Statut',
      statusComplete: 'Vous êtes de retour de Stripe. Vérifiez l’activation dans votre espace.',
      statusSandbox: 'Simulation uniquement — aucun paiement ni abonnement créé.',
      modeRow: 'Mode',
      sandboxBadge: 'SANDBOX — simulation',
      sessionRow: 'Réf. session',
      copyTitle: 'Copier la référence',
      copied: 'Copié !',
      emailNotice: 'Un reçu de paiement peut être envoyé par Stripe selon votre configuration. Votre espace reste la référence pour le statut de l’abonnement.',
      nextStepsTitle: 'Prochaines étapes',
      nextSteps: [
        {
          title: 'Connectez-vous à votre espace',
          desc: 'Accédez au dashboard manager et configurez votre première équipe.',
          cta: 'Accéder au dashboard',
        },
        {
          title: 'Téléchargez les apps mobiles',
          desc: 'Apps Employee et Manager disponibles sur Android et iOS.',
          cta: 'Télécharger les apps',
        },
        {
          title: 'Invitez votre équipe',
          desc: "Envoyez les invitations depuis le dashboard — vos employés reçoivent leur accès par email.",
          cta: 'Gérer les invitations',
        },
      ],
      primaryCta: 'Accéder à mon espace',
      secondaryCta: 'Télécharger les apps',
      helpPrefix: 'Des questions ?',
      helpLink: 'Contacter le support',
      helpSuffix: '· Nous répondons sous 24h ouvrables.',
    },
    plans: {
      free: {
        label: 'Free',
        employeeLimit: "Jusqu'à 5 employés",
        features: [
          'Pointage web',
          'Absences, congés et soldes',
          'Dossiers employés et documents RH',
          'App mobile Employee incluse',
          'Support email',
        ],
      },
      pilot: {
        label: 'Pilot',
        employeeLimit: "Jusqu'à 30 employés",
        features: [
          'Pointage web & mobile',
          'Absences & congés',
          'Dossiers employés',
          'Bulletins de paie PDF',
          'Dashboard manager',
          'Apps Employee & Manager',
          'Support email 48h',
        ],
      },
      operations: {
        label: 'Operations',
        employeeLimit: "Jusqu'à 200 employés",
        features: [
          'Tout Pilot inclus',
          'Paie automatisée',
          'Biométrie ZKTeco',
          'API & Webhooks',
          'Exports comptables',
          'Support prioritaire 24h',
        ],
      },
      enterprise: {
        label: 'Enterprise',
        employeeLimit: 'Employés illimités',
        features: [
          'Tout Operations inclus',
          'Multi-pays & multi-devises',
          'SSO SAML/OIDC (bientôt disponible)',
          'Audit trail immuable',
          'Schéma PostgreSQL isolé',
          'Account manager dédié',
        ],
      },
    },
  },

  en: {
    meta: {
      title: 'Checkout — Leopardo',
      description: 'Choose a plan and confirm the subscription on Stripe’s secure checkout page.',
    },
    backToPricing: 'Back to pricing',
    back: 'Back',
    steps: { recap: 'Summary', account: 'Account', payment: 'Payment' },
    planChosen: 'Selected plan',
    quote: 'Custom quote',
    perMonth: '/month',
    trialDaysUnit: 'days',
    currencyLabel: 'EUR',
    trialBadge: '{days} free days included · No card is charged before the trial ends',
    billedAnnually: 'Billed annually — save EUR {savings}/year',
  checkoutUnavailableTitle: 'Online payment is temporarily unavailable.',
  checkoutUnavailableCtaTrial: 'Start the free trial',
  checkoutUnavailableCtaContact: 'Contact support',
    monthly: 'Monthly',
    annual: 'Annual',
    trust: {
      secure: 'Secure payment — TLS 1.3 + AES-256',
      rgpd: 'Data hosted in Europe (EU)',
      cancel: 'No commitment · Cancel in 2 clicks',
    },
    continueWithGoogle: 'Continue with Google',
    recap: {
      title: 'Your selected plan',
      subtitle: 'Review the details before creating your account.',
      trialNote:
        'Free {days}-day trial. Your card will only be charged after the trial period. Cancel anytime from your dashboard.',
      wrongPlan: 'Wrong plan?',
      viewAllPlans: 'View all plans',
      continueCta: 'Continue — EUR {price}/month',
    },
    account: {
      title: 'Create your account',
      subtitle: 'Your Leopardo workspace will be ready in seconds.',
      orEmail: 'or with your email',
      firstName: 'First name',
      lastName: 'Last name',
      email: 'Work email',
      company: 'Company',
      phone: 'Phone',
      employees: 'Team size',
      choose: 'Select',
      placeholders: {
        firstName: 'Marie',
        lastName: 'Dupont',
        email: 'marie@company.com',
        company: 'Your company name',
        phone: '+1 555 000 0000',
      },
      errors: {
        firstName: 'First name is required',
        lastName: 'Last name is required',
        email: 'A valid work email is required',
        company: 'A company name is required',
      },
      next: 'Proceed to payment',
    },
    payment: {
      title: 'Payment details',
      secureNoticeTitle: 'Secure payment with Stripe',
      secureNoticeBody: 'Card details are never entered here. In live mode, Stripe displays its secure payment form after you continue.',
      loginRequired: 'Sign in to the account that manages this workspace to continue.',
      loginCta: 'Sign in',
      annualCharge: 'Billed annually: {amount} per year',
      sandboxNoticeTitle: 'Test mode enabled — no real payment',
      sandboxNoticeBody: 'This simulation does not charge a card. Real payment would be handled on Stripe’s secure page.',
      fillTestCard: 'Fill with test card',
      filledTestCard: '✓ Test card filled',
      cardLabel: 'Card number',
      expiryLabel: 'Expiry date',
      cvcLabel: 'CVC',
      cardNameLabel: 'Name on card',
      cardNamePlaceholder: 'Marie Dupont',
      testBadge: 'TEST',
      planRow: 'Plan {label}',
      freeTrialRow: 'Free trial',
      dueToday: 'Due today',
      processing: 'Processing...',
      submitCta: 'Continue to secure payment',
      legal: {
        prefix: 'By confirming, you accept our',
        terms: 'Terms of Service',
        and: 'and our',
        privacy: 'Privacy Policy',
        suffix: '.',
      },
      errors: {
        fillAll: 'Please fill in all payment fields.',
        cardNumber: 'Invalid card number.',
        expiry: 'Invalid or past expiry date (MM/YY).',
        cvc: 'Invalid CVC for this card.',
        cardName: 'Name on card is required.',
        generic: 'An error occurred while processing the payment.',
        network: 'Unable to reach the server. Check your connection.',
      },
    },
    free: {
      badge: 'Free plan — €0/month · 5 employees',
      title: 'Your guided trial starts here',
      body: 'The Free plan is subscribed through a guided trial: our team sets up your company and supports you. No credit card required.',
      cta: 'Start the guided trial',
      seePricing: 'See pricing',
    },
    success: {
      badgeSandbox: 'Simulation complete — Sandbox mode',
      badgePaid: 'Returned from Stripe',
      title: 'Back to your workspace',
      titleAccent: 'after checkout',
      subtitle: 'The Stripe checkout for the {plan} plan ({period}) is complete. Check your workspace to confirm the subscription status.',
      planFallback: 'selected plan',
      periodAnnual: 'annual',
      periodMonthly: 'monthly',
      cardTitle: 'Subscription status',
      cardSubtitle: 'The current status appears in your workspace.',
      planRow: 'Plan',
      statusRow: 'Status',
      statusComplete: 'You are back from Stripe. Check your workspace for activation.',
      statusSandbox: 'Simulation only — no payment or subscription was created.',
      modeRow: 'Mode',
      sandboxBadge: 'SANDBOX — simulation',
      sessionRow: 'Session ref.',
      copyTitle: 'Copy reference',
      copied: 'Copied!',
      emailNotice: 'Stripe may send a payment receipt depending on your settings. Your workspace is the source of truth for subscription status.',
      nextStepsTitle: 'Next steps',
      nextSteps: [
        {
          title: 'Log in to your workspace',
          desc: 'Open the manager dashboard and set up your first team.',
          cta: 'Open the dashboard',
        },
        {
          title: 'Download the mobile apps',
          desc: 'Employee and Manager apps available on Android and iOS.',
          cta: 'Download the apps',
        },
        {
          title: 'Invite your team',
          desc: 'Send invitations from the dashboard — your employees receive access by email.',
          cta: 'Manage invitations',
        },
      ],
      primaryCta: 'Access my workspace',
      secondaryCta: 'Download the apps',
      helpPrefix: 'Questions?',
      helpLink: 'Contact support',
      helpSuffix: '· We reply within 24 business hours.',
    },
    plans: {
      free: {
        label: 'Free',
        employeeLimit: 'Up to 5 employees',
        features: [
          'Web attendance',
          'Leave, absences and balances',
          'Employee records and HR documents',
          'Employee mobile app included',
          'Email support',
        ],
      },
      pilot: {
        label: 'Pilot',
        employeeLimit: 'Up to 30 employees',
        features: [
          'Web & mobile attendance',
          'Absences & leave',
          'Employee records',
          'PDF payslips',
          'Manager dashboard',
          'Employee & Manager apps',
          'Email support within 48h',
        ],
      },
      operations: {
        label: 'Operations',
        employeeLimit: 'Up to 200 employees',
        features: [
          'Everything in Pilot',
          'Automated payroll',
          'ZKTeco biometrics',
          'API & Webhooks',
          'Accounting exports',
          'Priority support within 24h',
        ],
      },
      enterprise: {
        label: 'Enterprise',
        employeeLimit: 'Unlimited employees',
        features: [
          'Everything in Operations',
          'Multi-country & multi-currency',
          'SSO SAML/OIDC (coming soon)',
          'Immutable audit trail',
          'Isolated PostgreSQL schema',
          'Dedicated account manager',
        ],
      },
    },
  },

  tr: {
    meta: {
      title: 'Ödeme — Leopardo',
      description: 'Bir plan seçin ve aboneliği Stripe’ın güvenli ödeme sayfasında onaylayın.',
    },
    backToPricing: 'Fiyatlara dön',
    back: 'Geri',
    steps: { recap: 'Özet', account: 'Hesap', payment: 'Ödeme' },
    planChosen: 'Seçilen plan',
    quote: 'Özel teklif',
    perMonth: '/ay',
    trialDaysUnit: 'gün',
    currencyLabel: 'EUR',
    trialBadge: '{days} gün ücretsiz dahil · Deneme bitmeden karttan ücret alınmaz',
    billedAnnually: 'Yıllık faturalandırılır — yılda EUR {savings} tasarruf',
  checkoutUnavailableTitle: 'Çevrimiçi ödeme geçici olarak kullanılamıyor.',
  checkoutUnavailableCtaTrial: 'Ücretsiz denemeyi başlat',
  checkoutUnavailableCtaContact: 'Destek ile iletişime geçin',
    monthly: 'Aylık',
    annual: 'Yıllık',
    trust: {
      secure: 'Güvenli ödeme — TLS 1.3 + AES-256',
      rgpd: "Veriler Avrupa'da — KVKK/GDPR uyumlu",
      cancel: 'Taahhüt yok · 2 tıkla iptal',
    },
    continueWithGoogle: 'Google ile devam et',
    recap: {
      title: 'Seçtiğiniz plan',
      subtitle: 'Hesabınızı oluşturmadan önce ayrıntıları kontrol edin.',
      trialNote:
        '{days} gün ücretsiz deneme. Kartınıza yalnızca deneme süresi sonunda ücret yansır. Panelinizden istediğiniz zaman iptal edebilirsiniz.',
      wrongPlan: 'Yanlış plan mı?',
      viewAllPlans: 'Tüm planları gör',
      continueCta: 'Devam et — ayda EUR {price}',
    },
    account: {
      title: 'Hesabınızı oluşturun',
      subtitle: 'Leopardo alanınız saniyeler içinde hazır olacak.',
      orEmail: 'veya e-postanızla',
      firstName: 'Ad',
      lastName: 'Soyad',
      email: 'İş e-postası',
      company: 'Şirket',
      phone: 'Telefon',
      employees: 'Çalışan sayısı',
      choose: 'Seçin',
      placeholders: {
        firstName: 'Ayşe',
        lastName: 'Yılmaz',
        email: 'ayse@sirket.com',
        company: 'Şirket adınız',
        phone: '+90 555 000 0000',
      },
      errors: {
        firstName: 'Ad zorunludur',
        lastName: 'Soyad zorunludur',
        email: 'Geçerli bir iş e-postası zorunludur',
        company: 'Şirket adı zorunludur',
      },
      next: 'Ödemeye geç',
    },
    payment: {
      title: 'Ödeme bilgileri',
      secureNoticeTitle: 'Stripe ile güvenli ödeme',
      secureNoticeBody: 'Kart bilgileri bu sayfada girilmez. Gerçek modda devam ettiğinizde Stripe güvenli ödeme formunu gösterir.',
      loginRequired: 'Devam etmek için bu çalışma alanını yöneten hesaba giriş yapın.',
      loginCta: 'Giriş yap',
      annualCharge: 'Yıllık faturalandırma: yılda {amount}',
      sandboxNoticeTitle: 'Test modu etkin — gerçek ödeme yapılmaz',
      sandboxNoticeBody: 'Bu simülasyonda karttan ücret alınmaz. Gerçek ödeme Stripe’ın güvenli sayfasında yapılır.',
      fillTestCard: 'Test kartıyla doldur',
      filledTestCard: '✓ Test kartı dolduruldu',
      cardLabel: 'Kart numarası',
      expiryLabel: 'Son kullanma tarihi',
      cvcLabel: 'CVC',
      cardNameLabel: 'Kart üzerindeki ad',
      cardNamePlaceholder: 'Ayşe Yılmaz',
      testBadge: 'TEST',
      planRow: '{label} planı',
      freeTrialRow: 'Ücretsiz deneme',
      dueToday: 'Bugün ödenecek',
      processing: 'İşleniyor...',
      submitCta: 'Güvenli ödemeye devam et',
      legal: {
        prefix: 'Onaylayarak',
        terms: "Kullanım Koşulları'nı",
        and: 've',
        privacy: "Gizlilik Politikası'nı",
        suffix: 'kabul etmiş olursunuz.',
      },
      errors: {
        fillAll: 'Lütfen tüm ödeme alanlarını doldurun.',
        cardNumber: 'Geçersiz kart numarası.',
        expiry: 'Geçersiz veya geçmiş son kullanma tarihi (AA/YY).',
        cvc: 'Bu kart için geçersiz CVC.',
        cardName: 'Kart üzerindeki ad gereklidir.',
        generic: 'Ödeme işlenirken bir hata oluştu.',
        network: 'Sunucuya ulaşılamıyor. Bağlantınızı kontrol edin.',
      },
    },
    free: {
      badge: 'Free planı — 0 €/ay · 5 çalışan',
      title: 'Rehberli deneme burada başlıyor',
      body: 'Free planı rehberli deneme yoluyla alınır: ekibimiz şirketinizi yapılandırır ve size eşlik eder. Kredi kartı gerekmez.',
      cta: 'Rehberli denemeye başla',
      seePricing: 'Fiyatları gör',
    },
    success: {
      badgeSandbox: 'Simülasyon tamamlandı — Sandbox modu',
      badgePaid: 'Stripe’tan dönüş',
      title: 'Çalışma alanınıza dönün',
      titleAccent: 'ödeme sonrasında',
      subtitle: '{plan} planı ({period}) için Stripe ödeme adımı tamamlandı. Abonelik durumunu çalışma alanınızdan kontrol edin.',
      planFallback: 'seçilen plan',
      periodAnnual: 'yıllık',
      periodMonthly: 'aylık',
      cardTitle: 'Abonelik durumu',
      cardSubtitle: 'Güncel durum çalışma alanınızda görünür.',
      planRow: 'Plan',
      statusRow: 'Durum',
      statusComplete: 'Stripe’tan geri döndünüz. Etkinleştirmeyi çalışma alanınızdan kontrol edin.',
      statusSandbox: 'Yalnızca simülasyon — ödeme veya abonelik oluşturulmadı.',
      modeRow: 'Mod',
      sandboxBadge: 'SANDBOX — simülasyon',
      sessionRow: 'Oturum ref.',
      copyTitle: 'Referansı kopyala',
      copied: 'Kopyalandı!',
      emailNotice: 'Ayarlarınıza bağlı olarak Stripe ödeme makbuzu gönderebilir. Abonelik durumu için çalışma alanınızı kontrol edin.',
      nextStepsTitle: 'Sonraki adımlar',
      nextSteps: [
        {
          title: 'Alanınıza giriş yapın',
          desc: 'Yönetici paneline erişin ve ilk ekibinizi yapılandırın.',
          cta: 'Panele eriş',
        },
        {
          title: 'Mobil uygulamaları indirin',
          desc: 'Employee ve Manager uygulamaları Android ve iOS için mevcut.',
          cta: 'Uygulamaları indir',
        },
        {
          title: 'Ekibinizi davet edin',
          desc: 'Davetleri panelden gönderin — çalışanlarınız erişimi e-postayla alır.',
          cta: 'Davetleri yönet',
        },
      ],
      primaryCta: 'Alanıma eriş',
      secondaryCta: 'Uygulamaları indir',
      helpPrefix: 'Sorularınız mı var?',
      helpLink: 'Destekle iletişime geçin',
      helpSuffix: '· 24 iş saati içinde yanıtlıyoruz.',
    },
    plans: {
      free: {
        label: 'Free',
        employeeLimit: '5 çalışana kadar',
        features: [
          'Web yoklama',
          'İzin, devamsızlık ve bakiye takibi',
          'Çalışan dosyaları ve İK belgeleri',
          'Employee mobil uygulaması dahil',
          'E-posta desteği',
        ],
      },
      pilot: {
        label: 'Pilot',
        employeeLimit: '30 çalışana kadar',
        features: [
          'Web ve mobil yoklama',
          'İzin ve devamsızlık',
          'Çalışan dosyaları',
          'PDF bordro dökümü',
          'Yönetici paneli',
          'Employee ve Manager uygulamaları',
          '48 saat içinde e-posta desteği',
        ],
      },
      operations: {
        label: 'Operations',
        employeeLimit: '200 çalışana kadar',
        features: [
          "Pilot'un tamamı",
          'Otomatik bordro',
          'ZKTeco biyometri',
          "API ve Webhook'lar",
          'Muhasebe dışa aktarımları',
          '24 saat içinde öncelikli destek',
        ],
      },
      enterprise: {
        label: 'Enterprise',
        employeeLimit: 'Sınırsız çalışan',
        features: [
          "Operations'un tamamı",
          'Çok ülkeli ve çok para birimli',
          'SSO SAML/OIDC (yakında)',
          'Değiştirilemez denetim izi',
          'İzole PostgreSQL şeması',
          'Özel hesap yöneticisi',
        ],
      },
    },
  },

  ar: {
    meta: {
      title: 'إتمام الدفع — Leopardo',
      description: 'اختر باقة وأكّد الاشتراك عبر صفحة الدفع الآمنة من Stripe.',
    },
    backToPricing: 'العودة إلى الأسعار',
    back: 'رجوع',
    steps: { recap: 'الملخص', account: 'الحساب', payment: 'الدفع' },
    planChosen: 'الباقة المختارة',
    quote: 'عرض مخصص',
    perMonth: '/شهر',
    trialDaysUnit: 'أيام',
    currencyLabel: 'EUR',
    trialBadge: '{days} أيام مجانية مشمولة · لن يُخصم من بطاقتك قبل نهاية التجربة',
    billedAnnually: 'فوترة سنوية — وفّر EUR {savings} سنوياً',
  checkoutUnavailableTitle: 'الدفع عبر الإنترنت غير متاح مؤقتًا.',
  checkoutUnavailableCtaTrial: 'ابدأ النسخة التجريبية المجانية',
  checkoutUnavailableCtaContact: 'تواصل مع الدعم',
    monthly: 'شهري',
    annual: 'سنوي',
    trust: {
      secure: 'دفع آمن — TLS 1.3 + AES-256',
      rgpd: 'بياناتك مستضافة في أوروبا — متوافق مع GDPR',
      cancel: 'بدون التزام · إلغاء بنقرتين',
    },
    continueWithGoogle: 'المتابعة عبر Google',
    recap: {
      title: 'باقتك المختارة',
      subtitle: 'راجع التفاصيل قبل إنشاء حسابك.',
      trialNote:
        'تجربة مجانية لمدة {days} يوماً. لن يُخصم من بطاقتك إلا بعد انتهاء فترة التجربة. يمكنك الإلغاء في أي وقت من لوحة التحكم.',
      wrongPlan: 'الباقة خاطئة؟',
      viewAllPlans: 'عرض كل الباقات',
      continueCta: 'متابعة — EUR {price}/شهر',
    },
    account: {
      title: 'أنشئ حسابك',
      subtitle: 'ستكون مساحة Leopardo جاهزة خلال ثوانٍ.',
      orEmail: 'أو عبر بريدك الإلكتروني',
      firstName: 'الاسم الأول',
      lastName: 'اسم العائلة',
      email: 'البريد المهني',
      company: 'الشركة',
      phone: 'الهاتف',
      employees: 'عدد الموظفين',
      choose: 'اختر',
      placeholders: {
        firstName: 'مريم',
        lastName: 'بن علي',
        email: 'mariam@company.com',
        company: 'اسم شركتك',
        phone: '+216 55 000 000',
      },
      errors: {
        firstName: 'الاسم الأول مطلوب',
        lastName: 'اسم العائلة مطلوب',
        email: 'بريد مهني صالح مطلوب',
        company: 'اسم الشركة مطلوب',
      },
      next: 'المتابعة إلى الدفع',
    },
    payment: {
      title: 'معلومات الدفع',
      secureNoticeTitle: 'دفع آمن عبر Stripe',
      secureNoticeBody: 'لا تُدخل بيانات البطاقة هنا. في الوضع الفعلي، يعرض Stripe نموذج الدفع الآمن بعد المتابعة.',
      loginRequired: 'سجّل الدخول إلى الحساب المسؤول عن مساحة العمل للمتابعة.',
      loginCta: 'تسجيل الدخول',
      annualCharge: 'الفوترة السنوية: {amount} في السنة',
      sandboxNoticeTitle: 'وضع الاختبار مفعّل — لا توجد دفعة حقيقية',
      sandboxNoticeBody: 'هذه محاكاة ولا تخصم أي مبلغ من البطاقة. تتم الدفعة الحقيقية عبر صفحة Stripe الآمنة.',
      fillTestCard: 'تعبئة ببطاقة الاختبار',
      filledTestCard: '✓ تمت تعبئة بطاقة الاختبار',
      cardLabel: 'رقم البطاقة',
      expiryLabel: 'تاريخ الانتهاء',
      cvcLabel: 'CVC',
      cardNameLabel: 'الاسم على البطاقة',
      cardNamePlaceholder: 'مريم بن علي',
      testBadge: 'تجريبي',
      planRow: 'باقة {label}',
      freeTrialRow: 'تجربة مجانية',
      dueToday: 'المستحق اليوم',
      processing: 'جارٍ المعالجة...',
      submitCta: 'المتابعة إلى الدفع الآمن',
      legal: {
        prefix: 'بالتأكيد، فإنك تقبل',
        terms: 'شروط الاستخدام',
        and: 'و',
        privacy: 'سياسة الخصوصية',
        suffix: '.',
      },
      errors: {
        fillAll: 'يرجى ملء جميع حقول الدفع.',
        cardNumber: 'رقم البطاقة غير صالح.',
        expiry: 'تاريخ انتهاء الصلاحية غير صالح أو منتهٍ (شهر/سنة).',
        cvc: 'رمز CVC غير صالح لهذه البطاقة.',
        cardName: 'الاسم على البطاقة مطلوب.',
        generic: 'حدث خطأ أثناء معالجة الدفع.',
        network: 'تعذر الوصول إلى الخادم. تحقق من اتصالك.',
      },
    },
    free: {
      badge: 'الباقة المجانية — 0 €/شهر · 5 موظفين',
      title: 'تبدأ تجربتك الموجّهة هنا',
      body: 'يتم الاشتراك في الباقة المجانية عبر تجربة موجّهة: يهيّئ فريقنا شركتك ويرافقك. لا حاجة لبطاقة بنكية.',
      cta: 'ابدأ التجربة الموجّهة',
      seePricing: 'عرض الأسعار',
    },
    success: {
      badgeSandbox: 'اكتملت المحاكاة — وضع الاختبار',
      badgePaid: 'العودة من Stripe',
      title: 'العودة إلى مساحة العمل',
      titleAccent: 'بعد الدفع',
      subtitle: 'اكتملت خطوة الدفع عبر Stripe لخطة {plan} ({period}). تحقّق من حالة الاشتراك في مساحة العمل.',
      planFallback: 'المختارة',
      periodAnnual: 'سنوي',
      periodMonthly: 'شهري',
      cardTitle: 'حالة الاشتراك',
      cardSubtitle: 'ستظهر الحالة الحالية في مساحة العمل.',
      planRow: 'الباقة',
      statusRow: 'الحالة',
      statusComplete: 'عدت من Stripe. تحقّق من تفعيل الاشتراك في مساحة العمل.',
      statusSandbox: 'محاكاة فقط — لم يتم إنشاء دفعة أو اشتراك.',
      modeRow: 'الوضع',
      sandboxBadge: 'تجريبي — محاكاة',
      sessionRow: 'مرجع الجلسة',
      copyTitle: 'نسخ المرجع',
      copied: 'تم النسخ!',
      emailNotice: 'قد ترسل Stripe إيصال الدفع حسب إعداداتك. راجع مساحة العمل لمعرفة حالة الاشتراك.',
      nextStepsTitle: 'الخطوات التالية',
      nextSteps: [
        {
          title: 'سجّل الدخول إلى مساحتك',
          desc: 'افتح لوحة تحكم المدير وأعد فريقك الأول.',
          cta: 'الوصول إلى اللوحة',
        },
        {
          title: 'نزّل تطبيقات الجوال',
          desc: 'تطبيقا Employee و Manager متاحان على Android و iOS.',
          cta: 'نزّل التطبيقات',
        },
        {
          title: 'ادعُ فريقك',
          desc: 'أرسل الدعوات من لوحة التحكم — يتلقى موظفوك الوصول عبر البريد.',
          cta: 'إدارة الدعوات',
        },
      ],
      primaryCta: 'الوصول إلى مساحتي',
      secondaryCta: 'نزّل التطبيقات',
      helpPrefix: 'لديك أسئلة؟',
      helpLink: 'تواصل مع الدعم',
      helpSuffix: '· نرد خلال 24 ساعة عمل.',
    },
    plans: {
      free: {
        label: 'Free',
        employeeLimit: 'حتى 5 موظفين',
        features: [
          'تسجيل الحضور عبر الويب',
          'الإجازات والغياب والأرصدة',
          'ملفات الموظفين والمستندات',
          'تطبيق Employee للجوال مشمول',
          'دعم عبر البريد',
        ],
      },
      pilot: {
        label: 'Pilot',
        employeeLimit: 'حتى 30 موظفاً',
        features: [
          'تسجيل الحضور ويب وجوال',
          'الإجازات والغياب',
          'ملفات الموظفين',
          'قسائم رواتب PDF',
          'لوحة تحكم المدير',
          'تطبيقا Employee و Manager',
          'دعم بريدي خلال 48 ساعة',
        ],
      },
      operations: {
        label: 'Operations',
        employeeLimit: 'حتى 200 موظفاً',
        features: [
          'كل ما في Pilot',
          'رواتب آلية',
          'بصمة ZKTeco',
          'API و Webhooks',
          'تصديرات محاسبية',
          'دعم ذو أولوية خلال 24 ساعة',
        ],
      },
      enterprise: {
        label: 'Enterprise',
        employeeLimit: 'موظفون بلا حدود',
        features: [
          'كل ما في Operations',
          'متعدد البلدان والعملات',
          'SSO SAML/OIDC (قريباً)',
          'سجل تدقيق غير قابل للتغيير',
          'مخطط PostgreSQL معزول',
          'مدير حساب مخصص',
        ],
      },
    },
  },
}

/**
 * Cible du CTA « essai guidé » du plan Free, affiché sur
 * `/business/checkout?plan=free` (#3883/#4195).
 *
 * `plan=free` est conservé pour le rappel d'offre dans le formulaire et le
 * tracking campagne, mais il n'est plus OBLIGATOIRE : depuis #7488 (décision
 * #7487), `/business/signup` est accessible sans plan — le proxy ne redirige plus vers
 * `/business/pricing#plans` (règle #7238 abrogée).
 */
export const FREE_GUIDED_TRIAL_HREF = '/business/signup?plan=free&source=checkout_plan_free';

export function getCheckoutCopy(locale: AppLocale): CheckoutCopy {
  return checkoutCopyByLocale[locale] ?? checkoutCopyByLocale.en
}
