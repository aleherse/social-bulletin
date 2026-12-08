import { apiRequest } from './http.ts';

/** Wakes the API's database, which may be paused. Fire and forget: nothing waits for the answer, and a failure is ignored. */
export function wakeApi(): void {
  void apiRequest('/api/wake').catch(() => undefined);
}
