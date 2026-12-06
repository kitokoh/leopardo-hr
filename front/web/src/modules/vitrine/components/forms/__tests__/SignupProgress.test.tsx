import { render, screen } from '@testing-library/react';
import { SignupProgress, milestoneState, type SignupStep } from '../SignupProgress';

const LABELS = { account: 'Compte', verify: 'Vérification', ready: 'Espace prêt' };
const ARIA = "Progression de l'inscription";

/**
 * #10206 — indicateur d'étapes du tunnel d'inscription.
 *
 * Verrouille : 3 jalons lisibles, le jalon courant porte `aria-current="step"`,
 * les jalons passés sont cochés, et l'écran de provisioning (`tracking`) ne
 * prétend JAMAIS que l'espace est prêt.
 */
describe('milestoneState (#10206)', () => {
  it('mappe les 5 états internes sur 3 jalons', () => {
    expect(milestoneState('form', 'account')).toBe('current');
    expect(milestoneState('form', 'verify')).toBe('upcoming');

    expect(milestoneState('otp', 'account')).toBe('done');
    expect(milestoneState('otp', 'verify')).toBe('current');

    expect(milestoneState('pending', 'verify')).toBe('current');

    expect(milestoneState('tracking', 'verify')).toBe('done');
    expect(milestoneState('tracking', 'ready')).toBe('current');

    expect(milestoneState('success', 'ready')).toBe('current');
  });
});

describe('SignupProgress (#10206)', () => {
  const steps: SignupStep[] = ['form', 'otp', 'pending', 'tracking', 'success'];

  it('affiche les trois jalons sur chacun des cinq états', () => {
    for (const step of steps) {
      const { unmount } = render(<SignupProgress step={step} labels={LABELS} ariaLabel={ARIA} />);
      expect(screen.getByTestId('signup-progress')).toBeInTheDocument();
      expect(screen.getByText('Compte')).toBeInTheDocument();
      expect(screen.getByText('Vérification')).toBeInTheDocument();
      expect(screen.getByText('Espace prêt')).toBeInTheDocument();
      unmount();
    }
  });

  it('marque le jalon courant avec aria-current="step"', () => {
    render(<SignupProgress step="otp" labels={LABELS} ariaLabel={ARIA} />);
    const current = screen.getByText('Vérification').closest('li');
    expect(current).toHaveAttribute('aria-current', 'step');
    expect(screen.getByText('Compte').closest('li')).not.toHaveAttribute('aria-current');
  });

  it('ne prétend pas que l’espace est prêt pendant le provisioning', () => {
    render(<SignupProgress step="tracking" labels={LABELS} ariaLabel={ARIA} />);
    const ready = screen.getByText('Espace prêt').closest('li');
    expect(ready).toHaveAttribute('data-state', 'current');
    expect(ready).not.toHaveAttribute('data-state', 'done');
  });

  it('accepte des libellés localisés', () => {
    render(
      <SignupProgress
        step="form"
        ariaLabel="Signup progress"
        labels={{ account: 'Account', verify: 'Verification', ready: 'Workspace ready' }}
      />,
    );
    expect(screen.getByText('Account')).toBeInTheDocument();
    expect(screen.getByText('Workspace ready')).toBeInTheDocument();
  });
});
