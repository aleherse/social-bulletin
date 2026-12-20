import { useCreateMovement } from '@/entities/movement';
import { MovementForm } from '@/features/propose-movement';
import { ApiError } from '@/shared/api';
import { apiErrorText, useTranslation } from '@/shared/i18n';
import type { TFunction } from '@/shared/i18n';
import { Link, useNavigate } from '@/shared/routing';

export function NewMovement() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const createMovement = useCreateMovement();

  const apiError = createMovement.error instanceof ApiError ? createMovement.error : null;
  const serverError = formServerError(t, apiError, createMovement.isError);

  return (
    <>
      <header className="flex items-center justify-between">
        <h1 className="text-xl font-semibold">{t('movements.form.createTitle')}</h1>
        <Link className="text-sm underline" to="/movements">
          {t('movements.backToList')}
        </Link>
      </header>
      <MovementForm
        pending={createMovement.isPending}
        serverError={serverError}
        fieldErrors={apiError?.fieldErrors ?? {}}
        onSubmit={(input) => {
          createMovement.mutate(input, {
            onSuccess: () => {
              navigate('/movements');
            },
          });
        }}
      />
    </>
  );
}

/** The form owns field-level errors, so a server message is shown only when there are none. */
function formServerError(t: TFunction, apiError: ApiError | null, isError: boolean): string | null {
  if (!isError) {
    return null;
  }

  if (apiError !== null && Object.keys(apiError.fieldErrors).length > 0) {
    return null;
  }

  return apiError !== null ? apiErrorText(t, apiError.message) : t('movements.form.requestFailed');
}
