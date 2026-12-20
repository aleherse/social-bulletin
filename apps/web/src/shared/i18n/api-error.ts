import type { TFunction } from 'i18next';

/**
 * Translates a translation key the API sent as an error title or detail.
 * Keys without a message in `apiErrors` read as a generic failure, never as the raw key.
 */
export function apiErrorText(t: TFunction, key: string): string {
  return t(`apiErrors.${key}`, { defaultValue: t('apiErrors.unknown') });
}
