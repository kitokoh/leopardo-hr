import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { apiFetch } from '@/lib/api-client';
import type { StoredAuthUser } from '@/lib/i18n';
import { SetupInterview, hasKnownVertical, knownAudience, shouldShowSetupInterview } from '../SetupInterview';

/**
 * #7493 — entretien de préparation conversationnel.
 *
 * Verrouille : une seule question visible à la fois, « Passer » par question,
 * « Terminer plus tard » persisté côté SERVEUR (POST dismiss), l'ordre
 * adaptatif (solo → pas de questions d'équipe), la reprise depuis le brouillon
 * serveur, et la clôture qui affiche le récapitulatif humain des activations.
 */
jest.mock('@/lib/api-client', () => ({
  apiFetch: jest.fn(),
}));

// framer-motion : rendu synchrone en test (pas d'animations).
jest.mock('framer-motion', () => ({
  AnimatePresence: ({ children }: { children: React.ReactNode }) => <>{children}</>,
  motion: new Proxy(
    {},
    {
      get: (_target, element) => {
        const Component = ({ children, ...props }: Record<string, unknown> & { children?: React.ReactNode }) => {
          const { initial, animate, exit, transition, ...rest } = props;
          void initial; void animate; void exit; void transition;
          const Tag = String(element) as 'div';
          return <Tag {...(rest as object)}>{children}</Tag>;
        };
        return Component;
      },
    },
  ),
}));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

const principal: StoredAuthUser = {
  role: 'manager',
  manager_role: 'principal',
  company: { id: 'company-1', metadata: {} },
};

function jsonResponse(data: unknown, ok = true, status = 200) {
  return { ok, status, json: async () => ({ data }) } as unknown as Response;
}

function mockInitialState(state: Record<string, unknown> = { status: 'not_started', answers: {} }) {
  mockedApiFetch.mockImplementation(async (path: string) => {
    if (path === '/setup-interview') {
      return jsonResponse(state);
    }
    if (path === '/setup-interview/complete') {
      return jsonResponse({
        status: 'completed',
        activated: { solutions: ['restaurant'], tools: ['employees', 'attendance'] },
      });
    }
    return jsonResponse({});
  });
}

beforeEach(() => {
  jest.clearAllMocks();
});

describe('shouldShowSetupInterview (#7493)', () => {
  it('propose l’entretien à un responsable dont l’espace n’est pas configuré', () => {
    expect(shouldShowSetupInterview(principal)).toBe(true);
  });

  it('miroir de la garde serveur : ni employé, ni session sans société', () => {
    expect(shouldShowSetupInterview(null)).toBe(false);
    expect(shouldShowSetupInterview({ ...principal, role: 'employee', manager_role: null })).toBe(false);
    expect(shouldShowSetupInterview({ role: 'manager', manager_role: 'principal' })).toBe(false);
  });

  it('ne redéclenche rien après complétion, report ou onboarding terminé', () => {
    expect(
      shouldShowSetupInterview({
        ...principal,
        company: { metadata: { setup_interview: { status: 'completed' } } },
      }),
    ).toBe(false);
    expect(
      shouldShowSetupInterview({
        ...principal,
        company: { metadata: { setup_interview: { status: 'dismissed' } } },
      }),
    ).toBe(false);
    expect(
      shouldShowSetupInterview({
        ...principal,
        company: { metadata: { onboarding_completed: true } },
      }),
    ).toBe(false);
  });
});

describe('SetupInterview (#7493)', () => {
  it('affiche UNE seule question à la fois, avec Passer et Terminer plus tard', async () => {
    mockInitialState();
    render(<SetupInterview locale="fr" onClose={jest.fn()} />);

    await waitFor(() => expect(screen.getByTestId('interview-question')).toBeInTheDocument());
    // Une seule question rendue. #7853 : le nom d'entreprise (texte libre)
    // ouvre l'entretien — il n'est plus demandé à l'inscription.
    expect(screen.getAllByTestId('interview-question')).toHaveLength(1);
    expect(screen.getByText('Quel est le nom de votre entreprise ?')).toBeInTheDocument();
    expect(screen.getByTestId('interview-freetext-input')).toBeInTheDocument();
    expect(screen.getByTestId('interview-skip')).toBeInTheDocument();
    expect(screen.getByTestId('interview-later')).toBeInTheDocument();
  });

  // #7853 — la question du nom d'entreprise est en texte libre, optionnelle.
  it('company_name : la saisie est persistée puis la question suivante s’affiche', async () => {
    mockInitialState();
    render(<SetupInterview locale="fr" onClose={jest.fn()} />);

    await waitFor(() => expect(screen.getByTestId('interview-freetext-input')).toBeInTheDocument());
    await userEvent.type(screen.getByTestId('interview-freetext-input'), 'Boulangerie El Amel');
    await userEvent.click(screen.getByTestId('interview-freetext-continue'));

    await waitFor(() =>
      expect(mockedApiFetch).toHaveBeenCalledWith('/setup-interview/answers', {
        method: 'PATCH',
        body: JSON.stringify({ answers: { company_name: 'Boulangerie El Amel' } }),
      }),
    );
    expect(screen.getByText('Travaillez-vous seul(e) ou avec une équipe ?')).toBeInTheDocument();
  });

  it('company_name : une saisie trop courte vaut question sautée (null)', async () => {
    mockInitialState();
    render(<SetupInterview locale="fr" onClose={jest.fn()} />);

    await waitFor(() => expect(screen.getByTestId('interview-freetext-input')).toBeInTheDocument());
    await userEvent.type(screen.getByTestId('interview-freetext-input'), 'A');
    await userEvent.click(screen.getByTestId('interview-freetext-continue'));

    await waitFor(() =>
      expect(mockedApiFetch).toHaveBeenCalledWith('/setup-interview/answers', {
        method: 'PATCH',
        body: JSON.stringify({ answers: { company_name: null } }),
      }),
    );
  });

  it('enregistre chaque réponse en brouillon SERVEUR et avance', async () => {
    // #7853 — company_name déjà répondu : l'entretien reprend au profil.
    mockInitialState({ status: 'in_progress', answers: { company_name: 'Acme' } });
    render(<SetupInterview locale="fr" onClose={jest.fn()} />);

    await waitFor(() => expect(screen.getByTestId('interview-option-team')).toBeInTheDocument());
    await userEvent.click(screen.getByTestId('interview-option-team'));

    await waitFor(() =>
      expect(mockedApiFetch).toHaveBeenCalledWith('/setup-interview/answers', {
        method: 'PATCH',
        body: JSON.stringify({ answers: { company_type: 'team' } }),
      }),
    );
    // Question suivante (taille d'équipe) affichée.
    expect(screen.getByText('Combien de personnes travaillent avec vous ?')).toBeInTheDocument();
  });

  it('ordre adaptatif : un(e) solo ne voit jamais les questions d’équipe', async () => {
    mockInitialState({ status: 'in_progress', answers: { company_name: null } });
    render(<SetupInterview locale="fr" onClose={jest.fn()} />);

    await waitFor(() => expect(screen.getByTestId('interview-option-solo')).toBeInTheDocument());
    await userEvent.click(screen.getByTestId('interview-option-solo'));

    // La question de taille d'équipe est court-circuitée → activité directe.
    await waitFor(() =>
      expect(screen.getByText('Quelle est votre activité ?')).toBeInTheDocument(),
    );
    expect(screen.queryByText('Combien de personnes travaillent avec vous ?')).not.toBeInTheDocument();
  });

  it('« Terminer plus tard » persiste le report côté serveur puis ferme', async () => {
    mockInitialState();
    const onClose = jest.fn();
    render(<SetupInterview locale="fr" onClose={onClose} />);

    await waitFor(() => expect(screen.getByTestId('interview-later')).toBeInTheDocument());
    await userEvent.click(screen.getByTestId('interview-later'));

    await waitFor(() =>
      expect(mockedApiFetch).toHaveBeenCalledWith('/setup-interview/dismiss', { method: 'POST' }),
    );
    expect(onClose).toHaveBeenCalledWith('dismissed');
  });

  it('reprend depuis le brouillon serveur (reprise sur un autre appareil)', async () => {
    mockInitialState({
      status: 'in_progress',
      answers: { company_name: 'Acme', company_type: 'team', team_size: '11-50' },
    });
    render(<SetupInterview locale="fr" onClose={jest.fn()} />);

    // Les deux premières questions sont déjà répondues → activité.
    await waitFor(() =>
      expect(screen.getByText('Quelle est votre activité ?')).toBeInTheDocument(),
    );
  });

  it('à la fin du parcours, complete est appelé et le récapitulatif humain s’affiche', async () => {
    // Solo : parcours court (type, activité, lieux, priorités).
    mockInitialState({
      status: 'in_progress',
      answers: { company_name: null, company_type: 'solo', sector: 'restaurant', premises: 'single' },
    });
    const onClose = jest.fn();
    render(<SetupInterview locale="fr" onClose={onClose} />);

    // Dernière question visible : les priorités (multi-choix).
    await waitFor(() =>
      expect(screen.getByTestId('interview-multi-continue')).toBeInTheDocument(),
    );
    await userEvent.click(screen.getByTestId('interview-option-showcase'));
    await userEvent.click(screen.getByTestId('interview-multi-continue'));

    await waitFor(() =>
      expect(mockedApiFetch).toHaveBeenCalledWith('/setup-interview/complete', { method: 'POST' }),
    );
    await waitFor(() => expect(screen.getByTestId('interview-recap')).toBeInTheDocument());
    // Récapitulatif lisible — aucun jargon technique, des noms humains.
    expect(screen.getByText('Moteur restaurant')).toBeInTheDocument();
    expect(screen.getByText('Gestion des employés')).toBeInTheDocument();

    await userEvent.click(screen.getByTestId('interview-recap-cta'));
    expect(onClose).toHaveBeenCalledWith('completed');
  });

  it('un entretien déjà clôturé côté serveur ferme immédiatement le parcours', async () => {
    mockInitialState({ status: 'completed', answers: {} });
    const onClose = jest.fn();
    render(<SetupInterview locale="fr" onClose={onClose} />);

    await waitFor(() => expect(onClose).toHaveBeenCalledWith('closed'));
  });
});

describe('SetupInterview — métier présélectionné (#8454)', () => {
  beforeEach(() => {
    window.sessionStorage.clear();
  });

  it('un secteur capturé au signup est pré-répondu : la question n’est pas reposée', async () => {
    window.sessionStorage.setItem('leopardo_signup_sector', 'restaurant');
    // company_name déjà répondu → l'entretien reprend au profil.
    mockInitialState({ status: 'in_progress', answers: { company_name: 'Acme' } });
    render(<SetupInterview locale="fr" onClose={jest.fn()} />);

    // La pré-réponse est persistée par l'endpoint de brouillon existant…
    await waitFor(() =>
      expect(mockedApiFetch).toHaveBeenCalledWith('/setup-interview/answers', {
        method: 'PATCH',
        body: JSON.stringify({ answers: { sector: 'restaurant' } }),
      }),
    );
    // …puis consommée (jamais ré-appliquée deux fois).
    expect(window.sessionStorage.getItem('leopardo_signup_sector')).toBeNull();

    // Parcours : profil → taille d'équipe → la question posée ensuite est
    // les lieux physiques, JAMAIS « Quelle est votre activité ? ».
    await waitFor(() => expect(screen.getByTestId('interview-option-team')).toBeInTheDocument());
    await userEvent.click(screen.getByTestId('interview-option-team'));
    await waitFor(() => expect(screen.getByText('Combien de personnes travaillent avec vous ?')).toBeInTheDocument());
    await userEvent.click(screen.getByTestId('interview-option-1-10'));

    await waitFor(() => expect(screen.getByText('Avez-vous un ou plusieurs lieux physiques ?')).toBeInTheDocument());
    expect(screen.queryByText('Quelle est votre activité ?')).not.toBeInTheDocument();
  });

  it('sans présélection valide, la question secteur est posée normalement', async () => {
    window.sessionStorage.setItem('leopardo_signup_sector', 'not-a-sector');
    mockInitialState({ status: 'in_progress', answers: { company_name: 'Acme' } });
    render(<SetupInterview locale="fr" onClose={jest.fn()} />);

    // Aucune pré-réponse forgée ne part au serveur.
    await waitFor(() => expect(screen.getByTestId('interview-option-team')).toBeInTheDocument());
    expect(mockedApiFetch).not.toHaveBeenCalledWith(
      '/setup-interview/answers',
      expect.objectContaining({ body: expect.stringContaining('not-a-sector') }),
    );

    await userEvent.click(screen.getByTestId('interview-option-team'));
    await waitFor(() => expect(screen.getByText('Combien de personnes travaillent avec vous ?')).toBeInTheDocument());
    await userEvent.click(screen.getByTestId('interview-option-1-10'));

    await waitFor(() => expect(screen.getByText('Quelle est votre activité ?')).toBeInTheDocument());
  });

  it('un brouillon déjà secteur renseigné prime : la présélection n’écrase rien', async () => {
    window.sessionStorage.setItem('leopardo_signup_sector', 'fuel_station');
    mockInitialState({ status: 'in_progress', answers: { company_name: 'Acme', sector: 'commerce' } });
    render(<SetupInterview locale="fr" onClose={jest.fn()} />);

    await waitFor(() => expect(screen.getByTestId('interview-option-team')).toBeInTheDocument());
    expect(mockedApiFetch).not.toHaveBeenCalledWith(
      '/setup-interview/answers',
      expect.objectContaining({ body: expect.stringContaining('fuel_station') }),
    );
    // La présélection reste intacte pour un éventuel autre compte.
    expect(window.sessionStorage.getItem('leopardo_signup_sector')).toBe('fuel_station');
  });

  // -------------------------------------------------------------------
  // #10205 — entretien adapté au segment (B2C / B2B)
  // -------------------------------------------------------------------

  it('audience B2C : les questions d’équipe ne sont jamais posées', async () => {
    mockInitialState({ status: 'in_progress', answers: { company_name: 'Acme' } });
    render(<SetupInterview locale="fr" onClose={jest.fn()} audience="b2c" />);

    // company_name est déjà répondu → la question suivante est company_type.
    await waitFor(() => expect(screen.getByTestId('interview-option-team')).toBeInTheDocument());
    await userEvent.click(screen.getByTestId('interview-option-team'));

    // Même en déclarant une équipe, l'audience B2C court-circuite team_size :
    // on passe directement à l'activité.
    await waitFor(() => expect(screen.getByText('Quelle est votre activité ?')).toBeInTheDocument());
    expect(screen.queryByText('Combien de personnes travaillent avec vous ?')).not.toBeInTheDocument();
  });

  it('audience B2B : la question d’équipe est conservée', async () => {
    mockInitialState({ status: 'in_progress', answers: { company_name: 'Acme' } });
    render(<SetupInterview locale="fr" onClose={jest.fn()} audience="b2b" />);

    await waitFor(() => expect(screen.getByTestId('interview-option-team')).toBeInTheDocument());
    await userEvent.click(screen.getByTestId('interview-option-team'));

    await waitFor(() => expect(screen.getByText('Combien de personnes travaillent avec vous ?')).toBeInTheDocument());
  });

  it('sans audience connue, le parcours est strictement inchangé', async () => {
    mockInitialState({ status: 'in_progress', answers: { company_name: 'Acme' } });
    render(<SetupInterview locale="fr" onClose={jest.fn()} />);

    await waitFor(() => expect(screen.getByTestId('interview-option-team')).toBeInTheDocument());
    await userEvent.click(screen.getByTestId('interview-option-team'));

    await waitFor(() => expect(screen.getByText('Combien de personnes travaillent avec vous ?')).toBeInTheDocument());
  });

  it('knownAudience lit companies.metadata.audience et ignore le reste', () => {
    expect(knownAudience({ ...principal, company: { metadata: { audience: 'b2b' } } })).toBe('b2b');
    expect(knownAudience({ ...principal, company: { metadata: { audience: 'B2C' } } })).toBe('b2c');
    expect(knownAudience({ ...principal, company: { metadata: { audience: 'enterprise' } } })).toBeNull();
    expect(knownAudience({ ...principal, company: { metadata: {} } })).toBeNull();
    expect(knownAudience(null)).toBeNull();
  });
});
