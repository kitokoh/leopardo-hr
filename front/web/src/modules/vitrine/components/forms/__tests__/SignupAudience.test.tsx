import React from 'react';
import { render, screen, waitFor, fireEvent } from '@testing-library/react';
import { SignupForm } from '../SignupForm';
import { submitSignupForm } from '@/modules/vitrine/lib/forms';
import {
  AUDIENCES,
  AUDIENCE_B2B,
  AUDIENCE_B2C,
  AUDIENCE_DEFAULT,
  isKnownAudience,
  normalizeAudience,
} from '@/modules/vitrine/domain/audience';

// framer-motion neutralisé (même patron que SignupForm.test.tsx) : les étapes
// doivent être montées de façon déterministe, sans animation RAF.
jest.mock('framer-motion', () => {
  const { createElement, Fragment, forwardRef } = require('react');

  const stripMotionProps = ({
    initial,
    animate,
    exit,
    transition,
    whileFocus,
    whileHover,
    whileTap,
    whileInView,
    variants,
    layout,
    ...rest
  }: any) => rest;

  return {
    AnimatePresence: ({ children }: any) => createElement(Fragment, null, children),
    MotionConfig: ({ children }: any) => createElement(Fragment, null, children),
    motion: new Proxy(
      {},
      {
        get: (_target, tag: string) => {
          const MockMotionElement = forwardRef((props: any, ref: any) =>
            createElement(tag, { ...stripMotionProps(props), ref }, props.children)
          );
          MockMotionElement.displayName = `MockMotion${String(tag)}`;

          return MockMotionElement;
        },
      }
    ),
  };
});

jest.mock('@/modules/vitrine/lib/forms', () => ({
  submitSignupForm: jest.fn(),
  submitVerifyForm: jest.fn(),
  fetchTrialStatus: jest.fn(),
  getLeadSource: () => 'signup_form',
  initialFormState: {
    isSubmitting: false,
    isSuccess: false,
    isError: false,
    message: '',
    errors: {},
  },
  createFormReducer: () => (state: any, action: any) => {
    switch (action.type) {
      case 'SUBMIT_START':
        return { ...state, isSubmitting: true };
      case 'SUBMIT_SUCCESS':
        return { ...state, isSubmitting: false, isSuccess: true, message: action.payload?.message ?? '' };
      case 'SUBMIT_ERROR':
        return { ...state, isSubmitting: false, isError: true, message: action.payload?.message ?? '' };
      case 'RESET':
        return { ...state, isSubmitting: false };
      default:
        return state;
    }
  },
}));

jest.mock('@/modules/vitrine/lib/funnel', () => ({
  trackFunnelStep: jest.fn(),
  FUNNEL_EVENTS: {
    signupView: 'signup_view',
    signupEmailSubmitted: 'signup_email_submitted',
    signupOtpSent: 'signup_otp_sent',
    signupOtpVerified: 'signup_otp_verified',
    spaceProvisioned: 'space_provisioned',
  },
}));

jest.mock('@/modules/vitrine/infrastructure/supported-countries-client', () => ({
  fetchSupportedCountries: jest.fn().mockResolvedValue([]),
}));

const mockedSubmitSignupForm = submitSignupForm as jest.Mock;

function fillField(label: RegExp, value: string) {
  const input = screen.getByLabelText(label);
  fireEvent.change(input, { target: { value } });
  return input;
}

function submitForm() {
  const form = document.querySelector('form');
  if (!form) throw new Error('form not found');
  fireEvent.submit(form);
}

beforeAll(() => {
  window.localStorage.setItem('preferred_locale', 'fr');
});

beforeEach(() => {
  sessionStorage.clear();
  window.history.replaceState({}, '', '/business/signup');
  mockedSubmitSignupForm.mockClear();
});

describe('Domaine audience (#10204)', () => {
  it('expose exactement l’allowlist serveur (b2c, b2b)', () => {
    expect([...AUDIENCES]).toEqual(['b2c', 'b2b']);
  });

  it('normalise une valeur inconnue vers le défaut b2c (fail-closed)', () => {
    expect(normalizeAudience('b2b')).toBe(AUDIENCE_B2B);
    expect(normalizeAudience('B2C')).toBe(AUDIENCE_B2C);
    expect(normalizeAudience('enterprise')).toBe(AUDIENCE_DEFAULT);
    expect(normalizeAudience(undefined)).toBe(AUDIENCE_DEFAULT);
    expect(normalizeAudience(42)).toBe(AUDIENCE_DEFAULT);
  });

  it('reconnaît uniquement les audiences de l’allowlist', () => {
    expect(isKnownAudience('b2c')).toBe(true);
    expect(isKnownAudience('b2b')).toBe(true);
    expect(isKnownAudience('b2x')).toBe(false);
  });
});

describe('Choix B2C/B2B à l’inscription (#10204)', () => {
  it('affiche le choix d’audience sur le premier écran', () => {
    render(<SignupForm />);

    expect(screen.getByRole('radiogroup', { name: /à qui vendez-vous/i })).toBeInTheDocument();
    expect(screen.getByRole('radio', { name: /particuliers \(b2c\)/i })).toBeInTheDocument();
    expect(screen.getByRole('radio', { name: /entreprises \(b2b\)/i })).toBeInTheDocument();
  });

  it('envoie l’audience B2B choisie dans le payload d’inscription', async () => {
    mockedSubmitSignupForm.mockResolvedValue({
      success: true,
      provisioned: true,
      message: 'Code de vérification envoyé.',
      data: {},
    });

    render(<SignupForm />);

    fireEvent.click(screen.getByRole('radio', { name: /entreprises \(b2b\)/i }));
    expect(screen.getByRole('radio', { name: /entreprises \(b2b\)/i })).toHaveAttribute('aria-checked', 'true');

    await fillField(/email/i, 'b2b@example.com');
    fireEvent.click(screen.getByRole('checkbox'));
    submitForm();

    await waitFor(() => expect(mockedSubmitSignupForm).toHaveBeenCalled());
    const [payload] = mockedSubmitSignupForm.mock.calls[0] as [Record<string, unknown>];
    expect(payload.audience).toBe('b2b');
  });

  it('n’impose pas le choix : sans réponse, l’inscription reste possible', async () => {
    mockedSubmitSignupForm.mockResolvedValue({
      success: true,
      provisioned: true,
      message: 'Code de vérification envoyé.',
      data: {},
    });

    render(<SignupForm />);

    await fillField(/email/i, 'nochoice@example.com');
    fireEvent.click(screen.getByRole('checkbox'));
    submitForm();

    await waitFor(() => expect(mockedSubmitSignupForm).toHaveBeenCalled());
    const [payload] = mockedSubmitSignupForm.mock.calls[0] as [Record<string, unknown>];
    // Aucune audience déclarée : le backend appliquera le défaut `b2c`.
    expect(payload.audience).toBeUndefined();
  });
});
