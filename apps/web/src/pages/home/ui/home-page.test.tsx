import { screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vitest';

import { createSession, fetchCurrentUser, SessionError } from '@/shared/api';
import { renderRoute } from '@/test/render-route.tsx';

vi.mock('@/shared/api', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@/shared/api')>()),
  fetchCurrentUser: vi.fn(),
  createSession: vi.fn(),
  deleteSession: vi.fn(),
}));

describe('HomePage', () => {
  // [utest->req~home-shows-sign-in-form-without-session~1]
  it('shows the registration form when the visitor is unauthenticated', async () => {
    vi.mocked(fetchCurrentUser).mockResolvedValue(null);

    renderRoute('/en');

    expect(await screen.findByLabelText('Email')).toBeInTheDocument();
    expect(screen.queryByText(/Hello,/)).not.toBeInTheDocument();
  });

  // [utest->req~home-greets-signed-in-user~1]
  it('shows the hello view when the visitor is authenticated', async () => {
    vi.mocked(fetchCurrentUser).mockResolvedValue({ id: 'u-1', email: 'user@example.com' });

    renderRoute('/en');

    expect(await screen.findByText('Hello, user@example.com!')).toBeInTheDocument();
    expect(screen.queryByLabelText('Email')).not.toBeInTheDocument();
  });

  // [utest->req~sign-in-form-shows-api-error~1]
  it('shows the message for the error the API returns when it rejects a sign-in', async () => {
    vi.mocked(fetchCurrentUser).mockResolvedValue(null);
    vi.mocked(createSession).mockRejectedValue(new SessionError('email.invalid'));

    renderRoute('/en');
    await userEvent.type(await screen.findByLabelText('Email'), 'user@example.com');
    await userEvent.click(screen.getByRole('button', { name: 'Continue' }));

    expect(await screen.findByRole('alert')).toHaveTextContent('Enter a valid email address.');
    expect(vi.mocked(createSession).mock.calls[0]?.[0]).toBe('user@example.com');
  });

  it('sends a visitor without a locale to the detected one', async () => {
    vi.mocked(fetchCurrentUser).mockResolvedValue(null);

    renderRoute('/');

    expect(await screen.findByLabelText('Email')).toBeInTheDocument();
  });
});
