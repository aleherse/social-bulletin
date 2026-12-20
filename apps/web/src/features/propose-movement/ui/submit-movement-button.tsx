import { useSubmitMovement } from '@/entities/movement';
import type { Movement } from '@/entities/movement';
import { ApiError } from '@/shared/api';
import { apiErrorText, useTranslation } from '@/shared/i18n';
import type { TFunction } from '@/shared/i18n';
import { Button } from '@/shared/ui';

export function SubmitMovementButton({ movement }: { movement: Movement }) {
  const { t } = useTranslation();
  const submit = useSubmitMovement();

  // [impl->req~submit-button-only-for-drafts~1]
  if (movement.status !== 'draft') {
    return null;
  }

  const error = submitErrorMessage(t, submit.error, submit.isError);

  return (
    <div className="flex flex-col items-start gap-2">
      <Button
        disabled={submit.isPending}
        onClick={() => {
          submit.mutate(movement.id);
        }}
      >
        {t('movements.submitAction')}
      </Button>
      {error !== null && (
        <p role="alert" className="text-sm text-destructive">
          {error}
        </p>
      )}
    </div>
  );
}

function submitErrorMessage(t: TFunction, error: unknown, isError: boolean): string | null {
  if (error instanceof ApiError) {
    return apiErrorText(t, error.fieldErrors.description ?? error.message);
  }

  return isError ? t('movements.form.requestFailed') : null;
}
