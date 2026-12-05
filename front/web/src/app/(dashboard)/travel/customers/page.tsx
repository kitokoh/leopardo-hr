'use client';

/**
 * TravelManager (BC-24, #10250) — espace CLIENTS.
 *
 * Le backend exposait déjà les contacts voyageurs, les comptes corporate et
 * la fidélité, mais AUCUNE page du portail gérant ne les exploitait : le
 * responsable ne pouvait ni consulter sa base clients, ni vérifier les
 * consentements RGPD, ni suivre un compte entreprise.
 *
 * Trois onglets, une seule lecture agrégée (`GET /travel/manager/customers`).
 * Règle RGPD §8.5 : un consentement est affiché tel que le serveur le
 * rapporte — cette page ne l'invente jamais et n'envoie aucune notification.
 */
import { useCallback, useEffect, useState } from 'react';
import { Wallet } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { formatMinor } from '@/lib/commerce-format';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';
import { fetchTravelCustomers, type TravelCustomers } from '@/lib/travel-manager-api';

const CURRENCY = 'XAF';

type Tab = 'travellers' | 'corporate' | 'loyalty';

function ConsentBadge({ granted, label }: { granted: boolean; label: string }) {
  return (
    <span
      className={`inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold ${
        granted ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500'
      }`}
    >
      {label}
    </span>
  );
}

export default function TravelCustomersPage() {
  const locale = getPreferredLocale();
  const [data, setData] = useState<TravelCustomers | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [tab, setTab] = useState<Tab>('travellers');
  const [search, setSearch] = useState('');
  const [appliedSearch, setAppliedSearch] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      setData(await fetchTravelCustomers({ search: appliedSearch || undefined }));
    } catch {
      setError(t(locale, 'travel.error.loadFailed', 'Impossible de charger les données.'));
    } finally {
      setLoading(false);
    }
  }, [appliedSearch, locale]);

  useEffect(() => {
    void load();
  }, [load]);

  const tabs: { key: Tab; label: string; count: number }[] = [
    {
      key: 'travellers',
      label: t(locale, 'travel.customers.tabTravellers', 'Voyageurs'),
      count: data?.contacts_total ?? 0,
    },
    {
      key: 'corporate',
      label: t(locale, 'travel.customers.tabCorporate', 'Entreprises'),
      count: data?.corporate_accounts.length ?? 0,
    },
    {
      key: 'loyalty',
      label: t(locale, 'travel.customers.tabLoyalty', 'Fidélité'),
      count: data?.loyalty_accounts.length ?? 0,
    },
  ];

  return (
    <ModulePageShell
      icon={Wallet}
      title={t(locale, 'travel.customers.title', 'Clients')}
      description={t(
        locale,
        'travel.customers.subtitle',
        'Voyageurs, consentements RGPD, comptes entreprises et fidélité.',
      )}
    >
      {error ? (
        <div className="flex items-center justify-between gap-4 rounded-lg bg-red-50 px-4 py-3">
          <p className="text-sm font-semibold text-red-700">{error}</p>
          <button
            type="button"
            onClick={() => void load()}
            className="shrink-0 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-sm font-semibold text-red-700 hover:bg-red-100"
          >
            {t(locale, 'travel.gate.retry', 'Réessayer')}
          </button>
        </div>
      ) : null}

      <section className="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <label className="flex flex-1 flex-col gap-1 text-sm">
          <span className="font-semibold text-slate-600">
            {t(locale, 'travel.customers.search', 'Rechercher un client')}
          </span>
          <input
            type="search"
            value={search}
            onChange={(event) => setSearch(event.target.value)}
            onKeyDown={(event) => {
              if (event.key === 'Enter') setAppliedSearch(search.trim());
            }}
            placeholder={t(locale, 'travel.customers.searchPlaceholder', 'Nom, e-mail ou téléphone')}
            className="rounded-lg border border-slate-300 px-3 py-1.5"
          />
        </label>
        <button
          type="button"
          onClick={() => setAppliedSearch(search.trim())}
          className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
        >
          {t(locale, 'travel.common.search', 'Rechercher')}
        </button>
      </section>

      <div className="flex flex-wrap gap-2" role="tablist">
        {tabs.map((item) => (
          <button
            key={item.key}
            type="button"
            role="tab"
            aria-selected={tab === item.key}
            onClick={() => setTab(item.key)}
            className={`rounded-full px-4 py-1.5 text-sm font-semibold transition ${
              tab === item.key
                ? 'bg-slate-900 text-white'
                : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
            }`}
          >
            {item.label}
            <span className="ml-2 text-xs opacity-70">{item.count.toLocaleString(locale)}</span>
          </button>
        ))}
      </div>

      {loading ? (
        <p className="rounded-2xl border border-slate-200 bg-white px-4 py-6 text-center text-sm text-slate-500">
          {t(locale, 'travel.loading', 'Chargement…')}
        </p>
      ) : null}

      {!loading && tab === 'travellers' ? (
        data && data.contacts.length > 0 ? (
          <div className="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table className="min-w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                  <th className="px-4 py-3">{t(locale, 'travel.customers.name', 'Client')}</th>
                  <th className="px-4 py-3">{t(locale, 'travel.customers.contact', 'Contact')}</th>
                  <th className="px-4 py-3">{t(locale, 'travel.customers.consents', 'Consentements')}</th>
                  <th className="px-4 py-3 text-right">{t(locale, 'travel.reports.sales', 'Ventes')}</th>
                  <th className="px-4 py-3 text-right">{t(locale, 'travel.home.kpiRevenue', 'Recette nette')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.contacts.map((contact) => (
                  <tr key={contact.id}>
                    <td className="px-4 py-3 font-semibold text-slate-800">{contact.name || '—'}</td>
                    <td className="px-4 py-3 text-slate-600">
                      <p>{contact.email ?? '—'}</p>
                      {contact.phone ? <p className="text-xs text-slate-500">{contact.phone}</p> : null}
                    </td>
                    <td className="px-4 py-3">
                      <div className="flex flex-wrap gap-1">
                        <ConsentBadge granted={contact.consents.email} label="E-mail" />
                        <ConsentBadge granted={contact.consents.sms} label="SMS" />
                        <ConsentBadge granted={contact.consents.whatsapp} label="WhatsApp" />
                      </div>
                    </td>
                    <td className="px-4 py-3 text-right">{contact.bookings_count.toLocaleString(locale)}</td>
                    <td className="px-4 py-3 text-right">
                      {formatMinor(locale, contact.revenue_minor, CURRENCY)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : (
          <p className="rounded-2xl border border-slate-200 bg-white px-4 py-6 text-center text-sm text-slate-500">
            {t(locale, 'travel.customers.emptyTravellers', 'Aucun voyageur ne correspond à la recherche.')}
          </p>
        )
      ) : null}

      {!loading && tab === 'corporate' ? (
        data && data.corporate_accounts.length > 0 ? (
          <div className="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table className="min-w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                  <th className="px-4 py-3">{t(locale, 'travel.customers.company', 'Entreprise')}</th>
                  <th className="px-4 py-3">{t(locale, 'travel.customers.contact', 'Contact')}</th>
                  <th className="px-4 py-3 text-right">{t(locale, 'travel.customers.creditLimit', 'Plafond')}</th>
                  <th className="px-4 py-3">{t(locale, 'travel.common.status', 'Statut')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.corporate_accounts.map((account) => (
                  <tr key={account.id}>
                    <td className="px-4 py-3 font-semibold text-slate-800">{account.name}</td>
                    <td className="px-4 py-3 text-slate-600">{account.contact_email ?? '—'}</td>
                    <td className="px-4 py-3 text-right">
                      {formatMinor(locale, account.credit_limit_minor, account.currency || CURRENCY)}
                    </td>
                    <td className="px-4 py-3">
                      <span
                        className={`inline-flex rounded-full px-2 py-0.5 text-xs font-semibold ${
                          account.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500'
                        }`}
                      >
                        {account.is_active
                          ? t(locale, 'travel.customers.active', 'Actif')
                          : t(locale, 'travel.customers.inactive', 'Inactif')}
                      </span>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : (
          <p className="rounded-2xl border border-slate-200 bg-white px-4 py-6 text-center text-sm text-slate-500">
            {t(locale, 'travel.customers.emptyCorporate', 'Aucun compte entreprise.')}
          </p>
        )
      ) : null}

      {!loading && tab === 'loyalty' ? (
        data && data.loyalty_accounts.length > 0 ? (
          <div className="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table className="min-w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                  <th className="px-4 py-3">{t(locale, 'travel.customers.contact', 'Contact')}</th>
                  <th className="px-4 py-3 text-right">{t(locale, 'travel.customers.points', 'Points')}</th>
                  <th className="px-4 py-3">{t(locale, 'travel.customers.optIn', 'Opt-in')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.loyalty_accounts.map((account) => (
                  <tr key={account.id}>
                    <td className="px-4 py-3 font-semibold text-slate-800">{account.contact_identifier}</td>
                    <td className="px-4 py-3 text-right">{account.points_balance.toLocaleString(locale)}</td>
                    <td className="px-4 py-3">
                      <ConsentBadge
                        granted={account.opt_in}
                        label={
                          account.opt_in
                            ? t(locale, 'travel.customers.optedIn', 'Opt-in')
                            : t(locale, 'travel.customers.optedOut', 'Opt-out')
                        }
                      />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : (
          <p className="rounded-2xl border border-slate-200 bg-white px-4 py-6 text-center text-sm text-slate-500">
            {t(locale, 'travel.customers.emptyLoyalty', 'Aucun compte fidélité.')}
          </p>
        )
      ) : null}
    </ModulePageShell>
  );
}
