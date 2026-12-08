import { afterEach, describe, expect, it, vi } from 'vitest';

import { wakeApi } from './wake.ts';

describe('wakeApi', () => {
  afterEach(() => {
    vi.unstubAllGlobals();
  });

  it('requests the wake endpoint without waiting for the answer', () => {
    const fetchMock = vi.fn(() => new Promise<Response>(() => undefined));
    vi.stubGlobal('fetch', fetchMock);

    expect(wakeApi()).toBeUndefined();
    expect(fetchMock).toHaveBeenCalledOnce();
    expect(String((fetchMock.mock.calls as unknown[][])[0]?.[0])).toMatch(/\/api\/wake$/);
  });

  it('ignores a failed request', async () => {
    const fetchMock = vi.fn(() => Promise.reject(new TypeError('Failed to fetch')));
    vi.stubGlobal('fetch', fetchMock);

    wakeApi();
    await new Promise((resolve) => setTimeout(resolve, 0));

    // An unhandled rejection would fail the run; reaching here means the failure was swallowed.
    expect(fetchMock).toHaveBeenCalledOnce();
  });
});
