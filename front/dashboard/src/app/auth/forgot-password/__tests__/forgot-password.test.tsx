import { fireEvent, render, screen, waitFor } from '@testing-library/react';

import { apiFetch } from '@/lib/api-client';
import { ForgotPasswordForm } from '../ForgotPasswordForm';

jest.mock('@/lib/api-client', () => ({ apiFetch: jest.fn() }));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

beforeEach(() => {
  jest.clearAllMocks();
});

describe('tenant password recovery', () => {
  it('rejects an invalid address without sending a request', async () => {
    render(<ForgotPasswordForm />);
    fireEvent.change(screen.getByLabelText('Adresse e-mail'), { target: { value: 'invalid' } });
    fireEvent.click(screen.getByRole('button', { name: 'Envoyer le lien' }));

    expect(await screen.findByRole('alert')).toHaveTextContent('adresse e-mail valide');
    expect(mockedApiFetch).not.toHaveBeenCalled();
  });

  it('uses the anti-enumeration endpoint and shows the same confirmation', async () => {
    mockedApiFetch.mockResolvedValue({} as Response);
    render(<ForgotPasswordForm />);
    fireEvent.change(screen.getByLabelText('Adresse e-mail'), { target: { value: '  admin@acme.dz  ' } });
    fireEvent.click(screen.getByRole('button', { name: 'Envoyer le lien' }));

    await waitFor(() => expect(mockedApiFetch).toHaveBeenCalledWith('/auth/forgot-password', {
      method: 'POST',
      body: JSON.stringify({ email: 'admin@acme.dz' }),
    }));
    expect(await screen.findByRole('status')).toHaveTextContent('Si un compte correspond à cette adresse');
  });
});
