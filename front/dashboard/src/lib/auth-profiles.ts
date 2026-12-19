/**
 * Profils de connexion du back-office (front/dashboard).
 *
 * Une seule page de connexion (`/auth/login`) porte tous les profils : le type
 * de profil se choisit sur cette même page, et la verticale (`?vertical=`)
 * décide des profils proposés et de l'espace d'arrivée.
 *
 * - Restaurant : Direction, Gérant, Serveur, Livreur (4 profils).
 * - Autres verticales (marché, hébergement, entreprises, voyages, pharmacie,
 *   mobilité) : un profil « Espace professionnel » qui ouvre le module de la
 *   verticale dans le back-office.
 *
 * Après authentification, le rôle renvoyé par l'API est comparé au profil
 * sélectionné : si le compte correspond à un autre profil, la connexion aboutit
 * quand même et la redirection suit le profil réel du compte.
 */
import type { StoredAuthUser } from '@/lib/auth-session';

export type AuthProfileSlug =
  | 'principal'
  | 'gerant'
  | 'serveur'
  | 'livreur'
  | 'retail'
  | 'hospitality'
  | 'trade'
  | 'travel'
  | 'pharmacy'
  | 'vtc';

export type AuthVerticalSlug =
  | 'restaurant'
  | 'retail'
  | 'hospitality'
  | 'trade'
  | 'travel'
  | 'pharmacy'
  | 'vtc';

export type AuthProfileIcon =
  | 'shield'
  | 'store'
  | 'utensils'
  | 'bike'
  | 'shopping-bag'
  | 'building'
  | 'briefcase'
  | 'plane'
  | 'pill'
  | 'car';

export type AuthProfileAccent = {
  gradient: string;
  chip: string;
  button: string;
  focus: string;
  text: string;
  soft: string;
};

export type AuthProfile = {
  slug: AuthProfileSlug;
  /** Nom court affiché dans le badge et sur les cartes. */
  badge: string;
  title: string;
  tagline: string;
  description: string;
  /** Ce que ce profil peut faire dans son espace. */
  abilities: string[];
  /** Page ouverte après une connexion réussie. */
  landing: string;
  /** Compte de recette local (rempli uniquement sur localhost). */
  demoEmail: string;
  icon: AuthProfileIcon;
  accent: AuthProfileAccent;
  /** Vérifie que le compte connecté appartient bien à ce profil. */
  accepts: (user: StoredAuthUser) => boolean;
};

export interface AuthVertical {
  slug: AuthVerticalSlug;
  label: string;
  title: string;
  tagline: string;
  description: string;
  abilities: string[];
  landing: string;
  icon: AuthProfileIcon;
  accent: AuthProfileAccent;
}

function roleOf(user: StoredAuthUser | null | undefined): string {
  return (user?.role ?? '').toLowerCase();
}

function managerRoleOf(user: StoredAuthUser | null | undefined): string {
  return (user?.manager_role ?? '').toLowerCase();
}

export const AUTH_VERTICALS: Record<AuthVerticalSlug, AuthVertical> = {
  restaurant: {
    slug: 'restaurant',
    label: 'Restaurant',
    title: 'Espace Restaurant',
    tagline: 'Pilotez votre restaurant.',
    description:
      'Le back-office du restaurant : direction, gérance, salle, caisse et livraison.',
    abilities: [
      'Tableau de bord et rapports',
      'Caisse, cuisine, livraison, stock et réservations',
      'Équipe, rôles et réglages du restaurant',
    ],
    landing: '/restaurant',
    icon: 'utensils',
    accent: {
      gradient: 'from-emerald-600 to-teal-700',
      chip: 'border-emerald-200 bg-emerald-50 text-emerald-700',
      button: 'bg-emerald-600 hover:bg-emerald-700 focus:ring-emerald-500/30',
      focus: 'focus:border-emerald-500 focus:ring-emerald-500/20',
      text: 'text-emerald-700',
      soft: 'bg-emerald-50',
    },
  },
  retail: {
    slug: 'retail',
    label: 'Marché',
    title: 'Espace Marché',
    tagline: 'Gérez votre boutique et vos ventes.',
    description: 'Le back-office du commerce : catalogue, stock, caisse et commandes.',
    abilities: [
      'Catalogue et stock',
      'Caisse et commandes',
      'Équipe et réglages de la boutique',
    ],
    landing: '/commerce',
    icon: 'shopping-bag',
    accent: {
      gradient: 'from-rose-500 to-pink-600',
      chip: 'border-rose-200 bg-rose-50 text-rose-700',
      button: 'bg-rose-600 hover:bg-rose-700 focus:ring-rose-500/30',
      focus: 'focus:border-rose-500 focus:ring-rose-500/20',
      text: 'text-rose-700',
      soft: 'bg-rose-50',
    },
  },
  hospitality: {
    slug: 'hospitality',
    label: 'Séjours',
    title: 'Espace Hébergement',
    tagline: 'Gérez vos hébergements et réservations.',
    description:
      'Le back-office de l’hébergement : établissements, disponibilités, réservations et équipe.',
    abilities: [
      'Établissements et disponibilités',
      'Réservations et clients',
      'Équipe et réglages',
    ],
    landing: '/hospitality',
    icon: 'building',
    accent: {
      gradient: 'from-sky-500 to-blue-600',
      chip: 'border-sky-200 bg-sky-50 text-sky-700',
      button: 'bg-sky-600 hover:bg-sky-700 focus:ring-sky-500/30',
      focus: 'focus:border-sky-500 focus:ring-sky-500/20',
      text: 'text-sky-700',
      soft: 'bg-sky-50',
    },
  },
  trade: {
    slug: 'trade',
    label: 'Entreprises',
    title: 'Espace Entreprises',
    tagline: 'Pilotez votre activité import-export.',
    description:
      'Le back-office du commerce international : fournisseurs, devis, commandes et documents.',
    abilities: [
      'Fournisseurs et devis',
      'Commandes et documents',
      'Équipe et réglages',
    ],
    landing: '/trade-os',
    icon: 'briefcase',
    accent: {
      gradient: 'from-slate-600 to-slate-800',
      chip: 'border-slate-200 bg-slate-50 text-slate-700',
      button: 'bg-slate-700 hover:bg-slate-800 focus:ring-slate-500/30',
      focus: 'focus:border-slate-500 focus:ring-slate-500/20',
      text: 'text-slate-700',
      soft: 'bg-slate-50',
    },
  },
  travel: {
    slug: 'travel',
    label: 'Voyages',
    title: 'Espace Voyages',
    tagline: 'Gérez vos trajets et vos billets.',
    description:
      'Le back-office du voyage : trajets, réservations, clients et rapports.',
    abilities: [
      'Trajets et horaires',
      'Réservations et billets',
      'Clients, équipe et rapports',
    ],
    landing: '/travel',
    icon: 'plane',
    accent: {
      gradient: 'from-cyan-500 to-teal-600',
      chip: 'border-cyan-200 bg-cyan-50 text-cyan-700',
      button: 'bg-cyan-600 hover:bg-cyan-700 focus:ring-cyan-500/30',
      focus: 'focus:border-cyan-500 focus:ring-cyan-500/20',
      text: 'text-cyan-700',
      soft: 'bg-cyan-50',
    },
  },
  pharmacy: {
    slug: 'pharmacy',
    label: 'Pharmax',
    title: 'Espace Pharmacie',
    tagline: 'Gérez votre officine.',
    description:
      'Le back-office de l’officine : visibilité publique, horaires, garde et équipe.',
    abilities: [
      'Visibilité publique de l’officine',
      'Horaires et garde',
      'Équipe et réglages',
    ],
    landing: '/pharmacy/publication',
    icon: 'pill',
    accent: {
      gradient: 'from-green-500 to-emerald-600',
      chip: 'border-green-200 bg-green-50 text-green-700',
      button: 'bg-green-600 hover:bg-green-700 focus:ring-green-500/30',
      focus: 'focus:border-green-500 focus:ring-green-500/20',
      text: 'text-green-700',
      soft: 'bg-green-50',
    },
  },
  vtc: {
    slug: 'vtc',
    label: 'Mobilité',
    title: 'Espace Mobilité',
    tagline: 'Pilotez votre flotte et vos courses.',
    description:
      'Le back-office de la mobilité : chauffeurs, véhicules, courses et dispatch.',
    abilities: [
      'Chauffeurs et véhicules',
      'Courses et dispatch',
      'Équipe et réglages',
    ],
    landing: '/vtc',
    icon: 'car',
    accent: {
      gradient: 'from-amber-500 to-orange-600',
      chip: 'border-amber-200 bg-amber-50 text-amber-700',
      button: 'bg-amber-600 hover:bg-amber-700 focus:ring-amber-500/30',
      focus: 'focus:border-amber-500 focus:ring-amber-500/20',
      text: 'text-amber-700',
      soft: 'bg-amber-50',
    },
  },
};

export const AUTH_VERTICAL_SLUGS = Object.keys(AUTH_VERTICALS) as AuthVerticalSlug[];

export const AUTH_PROFILES: AuthProfile[] = [
  {
    slug: 'principal',
    badge: 'Direction',
    title: 'Espace Direction',
    tagline: 'Pilotez tout le restaurant.',
    description:
      'Le compte principal voit tous les établissements, les rapports, les métriques et la configuration complète.',
    abilities: [
      'Tableau de bord et rapports de tous les établissements',
      'Caisse, cuisine, livraison, stock et réservations',
      'Équipe, rôles et réglages du restaurant',
    ],
    landing: '/restaurant',
    demoEmail: 'principal@example.com',
    icon: 'shield',
    accent: {
      gradient: 'from-emerald-600 to-teal-700',
      chip: 'border-emerald-200 bg-emerald-50 text-emerald-700',
      button: 'bg-emerald-600 hover:bg-emerald-700 focus:ring-emerald-500/30',
      focus: 'focus:border-emerald-500 focus:ring-emerald-500/20',
      text: 'text-emerald-700',
      soft: 'bg-emerald-50',
    },
    accepts: (user) => roleOf(user) === 'manager' && managerRoleOf(user) === 'principal',
  },
  {
    slug: 'gerant',
    badge: 'Gérance',
    title: 'Espace Gérant',
    tagline: 'Gérez la succursale au quotidien.',
    description:
      'Le gérant de succursale suit les opérations, les réservations, les avis et le service de son établissement.',
    abilities: [
      'Suivi de la succursale et des commandes',
      'Réservations, avis clients et service en ligne',
      'Équipe de la succursale et stock',
    ],
    landing: '/restaurant',
    demoEmail: 'gerant@example.com',
    icon: 'store',
    accent: {
      gradient: 'from-blue-600 to-indigo-700',
      chip: 'border-blue-200 bg-blue-50 text-blue-700',
      button: 'bg-blue-600 hover:bg-blue-700 focus:ring-blue-500/30',
      focus: 'focus:border-blue-500 focus:ring-blue-500/20',
      text: 'text-blue-700',
      soft: 'bg-blue-50',
    },
    accepts: (user) => roleOf(user) === 'manager' && managerRoleOf(user) !== 'principal',
  },
  {
    slug: 'serveur',
    badge: 'Salle & caisse',
    title: 'Espace Serveur',
    tagline: 'Prenez les commandes et encaissez.',
    description:
      'Le serveur ouvre sa caisse, prend les commandes, suit les tables et encaisse sur sa succursale.',
    abilities: [
      'Prise de commande et plan de salle',
      'Caisse, paiements et tickets',
      'Suivi des commandes du service',
    ],
    landing: '/restaurant/pos',
    demoEmail: 'serveur@example.com',
    icon: 'utensils',
    accent: {
      gradient: 'from-amber-500 to-orange-600',
      chip: 'border-amber-200 bg-amber-50 text-amber-700',
      button: 'bg-amber-600 hover:bg-amber-700 focus:ring-amber-500/30',
      focus: 'focus:border-amber-500 focus:ring-amber-500/20',
      text: 'text-amber-700',
      soft: 'bg-amber-50',
    },
    accepts: (user) => roleOf(user) === 'employee',
  },
  {
    slug: 'livreur',
    badge: 'Livraison',
    title: 'Espace Livreur',
    tagline: 'Suivez vos livraisons.',
    description:
      'Le livreur consulte les livraisons de sa succursale et les commandes à emporter ou à livrer.',
    abilities: [
      'Liste des livraisons de la succursale',
      'Commandes à livrer et zones de livraison',
      'Suivi de la tournée',
    ],
    landing: '/restaurant/delivery',
    demoEmail: 'livreur@example.com',
    icon: 'bike',
    accent: {
      gradient: 'from-violet-600 to-purple-700',
      chip: 'border-violet-200 bg-violet-50 text-violet-700',
      button: 'bg-violet-600 hover:bg-violet-700 focus:ring-violet-500/30',
      focus: 'focus:border-violet-500 focus:ring-violet-500/20',
      text: 'text-violet-700',
      soft: 'bg-violet-50',
    },
    accepts: (user) => roleOf(user) === 'employee',
  },
];

export const DEMO_PASSWORD = 'recette123';

function genericProfileForVertical(vertical: Exclude<AuthVerticalSlug, 'restaurant'>): AuthProfile {
  const config = AUTH_VERTICALS[vertical];

  return {
    slug: vertical,
    badge: config.label,
    title: config.title,
    tagline: config.tagline,
    description: config.description,
    abilities: config.abilities,
    landing: config.landing,
    demoEmail: '',
    icon: config.icon,
    accent: config.accent,
    accepts: (user) => roleOf(user) === 'manager' || roleOf(user) === 'employee',
  };
}

export function resolveVertical(value: string | null | undefined): AuthVerticalSlug | null {
  if (!value) {
    return null;
  }
  const slug = value.toLowerCase();
  return (AUTH_VERTICAL_SLUGS as string[]).includes(slug) ? (slug as AuthVerticalSlug) : null;
}

/** Profils proposés sur la page de connexion pour une verticale. */
export function profilesForVertical(vertical: AuthVerticalSlug): AuthProfile[] {
  if (vertical === 'restaurant') {
    return AUTH_PROFILES;
  }
  return [genericProfileForVertical(vertical)];
}

export function findAuthProfile(slug: string | undefined | null): AuthProfile | null {
  if (!slug) {
    return null;
  }
  const normalized = slug.toLowerCase();
  const restaurantProfile = AUTH_PROFILES.find((profile) => profile.slug === normalized);
  if (restaurantProfile) {
    return restaurantProfile;
  }
  const vertical = resolveVertical(normalized);
  return vertical && vertical !== 'restaurant' ? genericProfileForVertical(vertical) : null;
}

/** Profil correspondant à un utilisateur connecté (pour choisir la bonne arrivée). */
export function profileForUser(
  user: StoredAuthUser | null | undefined,
  vertical: AuthVerticalSlug = 'restaurant',
): AuthProfile | null {
  if (!user) {
    return null;
  }

  if (vertical !== 'restaurant') {
    const profile = genericProfileForVertical(vertical);
    return profile.accepts(user) ? profile : null;
  }

  return (
    AUTH_PROFILES.find((profile) => profile.slug === 'principal' && profile.accepts(user)) ??
    AUTH_PROFILES.find((profile) => profile.slug === 'gerant' && profile.accepts(user)) ??
    AUTH_PROFILES.find((profile) => profile.slug === 'serveur' && profile.accepts(user)) ??
    null
  );
}
