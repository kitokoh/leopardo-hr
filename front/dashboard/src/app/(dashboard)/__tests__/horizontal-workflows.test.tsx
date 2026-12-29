import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { Blob as NodeBlob } from 'node:buffer';
import { apiFetch, ApiError } from '@/lib/api-client';
import { getCopy } from '@/lib/i18n';
import { pdfBlob } from '@/lib/module-responses';
import { publishShowcase, issueShowcasePreviewToken } from '@/lib/showcase';
import Attendance from '../attendance/page';
import Contracts from '../contracts/page';
import Training from '../training/page';
import Payroll from '../payroll/page';
import Accounting from '../accounting/page';
import Pipeline from '../crm/pipeline/page';
import Social from '../(marketing)/social-marketing/page';
import Reports from '../reports/page';

jest.mock('@/lib/api-client', () => ({
  apiFetch: jest.fn(),
  ApiError: class extends Error {
    constructor(message: string, public status: number) { super(message); }
  },
}));
jest.mock('next/navigation', () => ({
  useRouter: () => ({ push: jest.fn(), replace: jest.fn() }),
  usePathname: () => '/modules',
  useSearchParams: () => new URLSearchParams(),
}));

const request = jest.mocked(apiFetch);
const json = (body: unknown) => ({ ok: true, status: 200, json: async () => body }) as Response;
beforeEach(() => {
  window.scrollTo = jest.fn();
  localStorage.clear();
  localStorage.setItem('preferred_locale', 'fr');
  localStorage.setItem('auth_user', JSON.stringify({ role: 'manager', manager_role: 'principal' }));
  request.mockReset().mockResolvedValue(json({ data: [] }));
});

it('pagine les pointages et conserve le total du serveur', async () => {
  request.mockImplementation(async path => json({ data: {
    mode: 'collection',
    meta: { total: 2, per_page: 1 },
    items: [{ employee_id: 1, name: path.endsWith('page=2') ? 'Deuxième' : 'Premier' }],
  } }));
  render(<Attendance />);
  await screen.findByText('Premier');
  await userEvent.click(screen.getByText('Suivant'));
  await waitFor(() => expect(screen.getByText('Deuxième')).toBeVisible());
  expect(screen.getByText('Suivant')).toBeDisabled();
  expect(screen.getByText('2')).toBeInTheDocument();
});

it('ne fabrique pas de pointage individuel pour une collection invalide', async () => {
  request.mockResolvedValue(json({ data: { mode: 'collection', items: null } }));
  render(<Attendance />);
  await screen.findByRole('alert');
  expect(screen.queryByText('Mon pointage')).toBeNull();
});

it('distingue un contrat inaccessible d’un répertoire vide', async () => {
  request.mockRejectedValueOnce(new Error('offline'))
    .mockResolvedValueOnce(json({ data: [], meta: { current_page: 1, last_page: 1, total: 0 } }));
  render(<Contracts />);
  await screen.findByRole('alert');
  expect(screen.queryByText('Aucun contrat trouvé.')).toBeNull();
  await userEvent.click(screen.getByText('Réessayer'));
  expect(await screen.findByText('Aucun contrat trouvé.')).toBeInTheDocument();
});

it('signale une collection de contrats sans métadonnées au lieu de montrer une liste vide', async () => {
  request.mockResolvedValue(json({ data: [] }));
  render(<Contracts />);
  await screen.findByRole('alert');
  expect(screen.queryByText('Aucun contrat trouvé.')).toBeNull();
});

it('permet de réessayer une lecture des sessions après une panne', async () => {
  request.mockResolvedValueOnce(json({
    data: [{ id: 5, title: 'Secourisme', type: 'internal' }],
    meta: { current_page: 1, last_page: 1, total: 1 },
  }))
    .mockRejectedValueOnce(new Error('offline'))
    .mockResolvedValueOnce(json({ data: [], meta: { current_page: 1, last_page: 1, total: 0 } }));
  render(<Training />);
  await userEvent.click(await screen.findByText('Secourisme'));
  await screen.findByRole('alert');
  expect(screen.queryByText('Aucune session pour cette formation.')).toBeNull();
  await userEvent.click(screen.getByText('Réessayer'));
  expect(await screen.findByText('Aucune session pour cette formation.')).toBeInTheDocument();
});

it('relit une seule fois le statut comptable et affiche une panne', async () => {
  request.mockRejectedValue(new Error('offline'));
  render(<Accounting />);
  await screen.findByRole('alert');
  expect(request).toHaveBeenCalledTimes(1);
});

it('reconnaît le refus CRM levé par le client API', async () => {
  request.mockRejectedValue(new ApiError('forbidden', 403));
  render(<Pipeline />);
  expect(await screen.findByText(/Accès refusé/)).toBeInTheDocument();
});

it('ne confond pas une panne du fil social et zéro publication', async () => {
  request.mockImplementation(async path => {
    if (path === '/marketing/social-account') return json({ data: { display_name: 'Compte test', status: 'active' } });
    if (path === '/marketing/reports/weekly') return json({ data: [] });
    throw new Error('offline');
  });
  render(<Social />);
  await screen.findByText(/Impossible de charger les publications/);
  expect(await screen.findByTestId('weekly-report-error')).toBeInTheDocument();
  expect(screen.queryByText('Aucune publication pour le moment.')).toBeNull();
});

it.each([false, true])('ne confirme un barème provisoire qu’après accord explicite (%s)', async placeholder => {
  const labels = getCopy('fr').payrollPage;
  request.mockImplementation(async path => {
    if (path === '/payroll-runs') return json({ data: [{
      id: 8, period: '2026-10', country_code: 'XX', status: 'calculated', total_net: 90, total_gross: 100, employee_count: 1,
    }] });
    if (path === '/supported-countries') {
      if (!placeholder) throw new Error('offline');
      return json({ data: [{ country: 'XX', compliance: { level: 'placeholder', warning: 'À vérifier' } }] });
    }
    return json({ data: [] });
  });
  render(<Payroll />);
  await userEvent.click(await screen.findByText(labels.tabRuns));
  await userEvent.click(await screen.findByText(labels.runValidate));
  const posted = () => request.mock.calls.filter(([path]) => path.endsWith('/validate'));
  if (placeholder) {
    expect(posted()).toHaveLength(0);
    await userEvent.click(await screen.findByText(labels.runConfirmValidateCta));
  }
  await waitFor(() => expect(posted()).toHaveLength(1));
  expect(posted()[0][1]?.body).toBe(placeholder ? JSON.stringify({ confirm_placeholder: true }) : undefined);
});

it('refuse une publication restée en brouillon et un jeton absent', async () => {
  request.mockResolvedValue(json({ data: { status: 'draft' } }));
  await expect(publishShowcase()).rejects.toThrow();
  await expect(issueShowcasePreviewToken()).rejects.toThrow();
  request.mockResolvedValue(json({ data: { status: 'published' } }));
  await expect(publishShowcase()).resolves.toMatchObject({ status: 'published' });
});

it('rejette les faux exports PDF même avec HTTP 200', async () => {
  const response = (value: string) => ({ blob: async () => new NodeBlob([value]) }) as unknown as Response;
  for (const body of ['', '%PDF-1.7 truncated', '<html>login</html>', '{"error":"denied"}']) {
    await expect(pdfBlob(response(body))).rejects.toThrow();
  }
  await expect(pdfBlob(response('%PDF-1.7\n%%EOF'))).resolves.toBeDefined();
});

it('utilise la devise du bulletin même sans nom ou période', async () => {
  localStorage.setItem('auth_user', JSON.stringify({ company: { currency: 'TRY' } }));
  request.mockImplementation(async path => json({ data: path === '/pay-slips'
    ? [{ id: 3, currency: 'DZD', gross_salary: 1500, net_salary: 1200, status: 'draft', created_at: '2026-02-01' }]
    : [] }));
  render(<Payroll />);
  expect(await screen.findAllByText(/DZD/)).toHaveLength(2);
  expect(screen.queryAllByText(/€/)).toHaveLength(0);
});

it('affiche la devise et la date contractuelles du CRM, puis la deuxième page', async () => {
  request.mockResolvedValueOnce(json({ data: [{
    id: 5, stage: 'proposal', name: 'Projet A', amount: 42, currency: 'TRY', expected_close_date: '2027-01-09',
  }], meta: { last_page: 2 } }));
  render(<Pipeline />);
  expect(await screen.findByText(/TRY/)).toBeInTheDocument();
  expect(screen.getByText('09/01/2027')).toBeInTheDocument();
  await userEvent.click(screen.getByText('Suivant'));
  await waitFor(() => expect(request).toHaveBeenCalledWith('/crm/opportunities?per_page=100&page=2'));
});

it('charge les cycles suivants et impose le motif du déverrouillage', async () => {
  const labels = getCopy('fr').payrollPage;
  request.mockImplementation(async path => {
    if (path === '/payroll-runs') return json({ data: [{ id: 1, period: '2026-11', status: 'draft' }], meta: { last_page: 2 } });
    if (path === '/payroll-runs?page=2') return json({ data: [{
      id: 2, period_start: '2026-10-01', period_end: '2026-10-31', status: 'locked',
    }], meta: { current_page: 2, last_page: 2 } });
    return json({ data: [] });
  });
  render(<Payroll />);
  await userEvent.click(await screen.findByText(labels.tabRuns));
  await userEvent.click(await screen.findByText('Charger la suite'));
  expect(await screen.findByText('2026-10-01 – 2026-10-31')).toBeInTheDocument();
  await userEvent.click(screen.getByText(labels.runUnlock));
  const modal = within(await screen.findByRole('dialog'));
  const action = modal.getByRole('button', { name: labels.runUnlock });
  expect(action).toBeDisabled();
  await userEvent.type(modal.getByLabelText('Motif du déverrouillage'), '  Correction  ');
  await userEvent.click(action);
  expect(request).toHaveBeenCalledWith('/payroll-runs/2/unlock', { method: 'POST', body: JSON.stringify({ reason: 'Correction' }) });
});

it('la préparation RH ne propose pas de valider ou déverrouiller un cycle', async () => {
  localStorage.setItem('auth_user', JSON.stringify({ role: 'manager', manager_role: 'rh' }));
  const labels = getCopy('fr').payrollPage;
  request.mockImplementation(async path => json({ data: path === '/payroll-runs'
    ? [{ id: 1, status: 'calculated', period: '2026-10' }, { id: 2, status: 'locked', period: '2026-11' }] : [] }));
  render(<Payroll />);
  await userEvent.click(await screen.findByText(labels.tabRuns));
  await screen.findByText('2026-10');
  expect(screen.queryByText(labels.runValidate)).toBeNull();
  expect(screen.queryByText(labels.runUnlock)).toBeNull();
});

it('lit le salarié imbriqué et conserve les contrats chargés après un échec de pagination', async () => {
  const contract = { id: 1, employee_id: 7, employee: { first_name: 'Awa', last_name: 'Diallo' }, type: 'CDD', status: 'active' };
  request.mockResolvedValueOnce(json({ data: [contract], meta: { current_page: 1, last_page: 2 } }))
    .mockRejectedValueOnce(new Error('offline'))
    .mockResolvedValueOnce(json({ data: [contract, { ...contract, id: 2, employee: { first_name: 'Ece' } }], meta: { current_page: 2, last_page: 2 } }));
  render(<Contracts />);
  await screen.findByText('Awa Diallo');
  await userEvent.click(screen.getByText('Charger la suite'));
  expect(await screen.findByRole('alert')).toBeInTheDocument();
  expect(screen.getByText('Awa Diallo')).toBeInTheDocument();
  await userEvent.click(screen.getByText('Réessayer'));
  await screen.findByText('Ece');
  expect(screen.getAllByText('Awa Diallo')).toHaveLength(1);
  await userEvent.type(screen.getByRole('textbox'), 'diallo');
  expect(screen.queryByText('Ece')).toBeNull();
  expect(request).toHaveBeenLastCalledWith('/contracts?page=2');
});

it('parcourt les cours et les sessions sans inventer un nombre d’inscrits', async () => {
  request.mockResolvedValueOnce(json({ data: [{ id: 1, title: 'Secourisme' }], meta: { current_page: 1, last_page: 2, total: 2 } }))
    .mockResolvedValueOnce(json({ data: [{ id: 2, title: 'Prévention' }], meta: { current_page: 2, last_page: 2, total: 2 } }))
    .mockResolvedValueOnce(json({ data: [{ id: 3, location: 'Bureau', status: 'planned' }], meta: { current_page: 1, last_page: 2 } }))
    .mockResolvedValueOnce(json({ data: [{ id: 4, location: 'Atelier', status: 'planned', enrollments_count: 7 }], meta: { current_page: 2, last_page: 2 } }));
  render(<Training />);
  await userEvent.click(await screen.findByText('Charger la suite'));
  await userEvent.click(await screen.findByText('Prévention'));
  await screen.findByText('Bureau');
  expect(screen.queryByText('0 inscrits')).toBeNull();
  await userEvent.click(screen.getByText('Charger la suite'));
  expect(await screen.findByText('7 inscrits')).toBeInTheDocument();
  expect(screen.getByText('Bureau')).toBeInTheDocument();
  expect(request).toHaveBeenLastCalledWith('/training/courses/2/sessions?page=2');
});

it('parcourt toutes les pages de contrats expirants avant de lancer le rapport', async () => {
  request.mockResolvedValueOnce(json({
    data: [{ id: 3, employee_id: 7, employee: { first_name: 'Awa' }, type: 'CDD', end_date: '2027-01-05', status: 'active' }],
    meta: { current_page: 1, last_page: 2, total: 2 },
  })).mockResolvedValueOnce(json({
    data: [{ id: 4, employee_id: 8, employee: { first_name: 'Ece' }, type: 'CDD', end_date: '2027-01-10', status: 'active' }],
    meta: { current_page: 2, last_page: 2, total: 2 },
  }));

  const originalCreate = Object.getOwnPropertyDescriptor(URL, 'createObjectURL');
  Object.defineProperty(URL, 'createObjectURL', { configurable: true, value: jest.fn(() => 'blob:contracts') });
  const anchorClick = jest.spyOn(HTMLAnchorElement.prototype, 'click').mockImplementation(() => {});

  try {
    render(<Reports />);
    const heading = screen.getByRole('heading', { name: 'Échéances Contrats' });
    const card = heading.parentElement?.parentElement?.parentElement;
    expect(card).not.toBeNull();
    await userEvent.click(within(card as HTMLElement).getByRole('button', { name: 'Générer' }));
    await screen.findByRole('status');

    expect(request).toHaveBeenNthCalledWith(1, '/contracts/expiring?page=1&per_page=100', { _cacheBust: true });
    expect(request).toHaveBeenNthCalledWith(2, '/contracts/expiring?page=2&per_page=100', { _cacheBust: true });
    expect(request).toHaveBeenCalledTimes(2);
  } finally {
    anchorClick.mockRestore();
    if (originalCreate) Object.defineProperty(URL, 'createObjectURL', originalCreate);
    else Reflect.deleteProperty(URL, 'createObjectURL');
  }
});
