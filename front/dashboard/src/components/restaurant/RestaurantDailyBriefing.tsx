'use client';

/**
 * #10167 — Carte « Briefing du jour » de la page d'accueil restaurant.
 *
 * Un seul appel (`GET /restaurant/dashboard/briefing`) : réservations du jour,
 * commandes en cours, alertes de stock, session de caisse, CA du jour.
 * Dégradation gracieuse : si l'appel échoue, la carte affiche un message et
 * le reste de la page reste utilisable.
 */
import { useCallback, useEffect, useState } from 'react';
import { AlertTriangle, CalendarDays, ChefHat, Receipt, Wallet } from 'lucide-react';
import { apiFetch } from '@/lib/api-client';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';

interface Briefing {
  date: string;
  reservations: { total: number; pending: number; confirmed: number; seated: number; expected_covers: number };
  orders: { open: number; in_preparation: number; ready: number; total_active: number };
  stock: { count: number };
  pos_session: { is_open: boolean; opening_cash_minor: number };
  revenue: { revenue_minor: number; orders_count: number; avg_basket_minor: number };
}

export default function RestaurantDailyBriefing() {
  const locale = getPreferredLocale();
  const [data, setData] = useState<Briefing | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const res = await apiFetch('/restaurant/dashboard/briefing');
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const payload = (await res.json()) as { data?: Briefing };
      setData(payload.data ?? null);
    } catch {
      setError(t(locale, 'restaurant.briefing.loadError', 'Briefing indisponible pour le moment.'));
    } finally {
      setLoading(false);
    }
  }, [locale]);

  useEffect(() => {
    void load();
  }, [load]);

  if (loading) {
    return (
      <div data-testid="restaurant-briefing" className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p className="py-6 text-center text-slate-500">{t(locale, 'restaurant.briefing.loading', 'Chargement...')}</p>
      </div>
    );
  }

  if (error || !data) {
    return (
      <div data-testid="restaurant-briefing" className="rounded-2xl border border-amber-200 bg-amber-50 p-5">
        <p className="text-sm font-semibold text-amber-800">
          {error || t(locale, 'restaurant.briefing.loadError', 'Briefing indisponible pour le moment.')}
        </p>
      </div>
    );
  }

  const cards = [
    {
      key: 'reservations',
      icon: CalendarDays,
      label: t(locale, 'restaurant.briefing.reservations', 'Réservations du jour'),
      value: data.reservations.total,
      hint: `${data.reservations.pending} ${t(locale, 'restaurant.briefing.pending', 'en attente')} · ${data.reservations.expected_covers} ${t(locale, 'restaurant.briefing.covers', 'couverts')}`,
    },
    {
      key: 'orders',
      icon: ChefHat,
      label: t(locale, 'restaurant.briefing.orders', 'Commandes en cours'),
      value: data.orders.total_active,
      hint: `${data.orders.in_preparation} ${t(locale, 'restaurant.briefing.inPrep', 'en préparation')} · ${data.orders.ready} ${t(locale, 'restaurant.briefing.ready', 'prêtes')}`,
    },
    {
      key: 'stock',
      icon: AlertTriangle,
      label: t(locale, 'restaurant.briefing.stock', 'Alertes de stock'),
      value: data.stock.count,
      hint: data.stock.count > 0 ? t(locale, 'restaurant.briefing.stockAction', 'à réapprovisionner') : t(locale, 'restaurant.briefing.stockOk', 'tout est au niveau'),
    },
    {
      key: 'pos',
      icon: Wallet,
      label: t(locale, 'restaurant.briefing.pos', 'Caisse'),
      value: data.pos_session.is_open ? t(locale, 'restaurant.briefing.posOpen', 'Ouverte') : t(locale, 'restaurant.briefing.posClosed', 'Fermée'),
      hint: data.pos_session.is_open
        ? `${(data.pos_session.opening_cash_minor / 100).toLocaleString()} ${t(locale, 'restaurant.briefing.fund', 'de fonds')}`
        : t(locale, 'restaurant.briefing.posHint', 'aucune session ouverte'),
    },
    {
      key: 'revenue',
      icon: Receipt,
      label: t(locale, 'restaurant.briefing.revenue', "Chiffre d'affaires du jour"),
      value: (data.revenue.revenue_minor / 100).toLocaleString(),
      hint: `${data.revenue.orders_count} ${t(locale, 'restaurant.briefing.ordersCount', 'commandes')}`,
    },
  ];

  return (
    <section data-testid="restaurant-briefing" className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
      <h2 className="text-base font-bold text-slate-900">{t(locale, 'restaurant.briefing.title', 'Briefing du jour')}</h2>
      <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
        {cards.map((card) => {
          const Icon = card.icon;
          return (
            <div key={card.key} className="rounded-xl bg-slate-50 p-4">
              <div className="flex items-center gap-2 text-slate-500">
                <Icon className="h-4 w-4" aria-hidden="true" />
                <span className="text-xs font-semibold uppercase tracking-wide">{card.label}</span>
              </div>
              <p className="mt-2 text-2xl font-black text-slate-900">{card.value}</p>
              <p className="mt-1 text-xs text-slate-500">{card.hint}</p>
            </div>
          );
        })}
      </div>
    </section>
  );
}
