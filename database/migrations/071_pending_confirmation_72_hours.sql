UPDATE operator_confirmation_lifecycles lifecycle
JOIN stands stand ON stand.id = lifecycle.stand_id
SET lifecycle.delete_after = CASE
    WHEN lifecycle.reminder_sent_at IS NULL THEN lifecycle.delete_after
    ELSE GREATEST(
        COALESCE(lifecycle.delete_after, lifecycle.reminder_sent_at),
        DATE_ADD(lifecycle.reminder_sent_at, INTERVAL 48 HOUR)
    )
END
WHERE stand.submission_kind = 'self'
  AND stand.status IN ('draft', 'submitted', 'operator_confirmation_pending', 'admin_review', 'rejected')
  AND NOT EXISTS (
      SELECT 1 FROM operator_confirmations confirmed
      WHERE confirmed.stand_id = stand.id AND confirmed.confirmed_at IS NOT NULL
  );

UPDATE operator_confirmations confirmation
JOIN operator_confirmation_lifecycles lifecycle ON lifecycle.stand_id = confirmation.stand_id
JOIN stands stand ON stand.id = confirmation.stand_id
SET confirmation.expires_at = GREATEST(
    confirmation.expires_at,
    CASE
        WHEN lifecycle.reminder_sent_at IS NULL THEN DATE_ADD(stand.created_at, INTERVAL 72 HOUR)
        ELSE DATE_ADD(lifecycle.reminder_sent_at, INTERVAL 48 HOUR)
    END
)
WHERE confirmation.confirmed_at IS NULL
  AND stand.submission_kind = 'self'
  AND stand.status IN ('draft', 'submitted', 'operator_confirmation_pending', 'admin_review', 'rejected')
  AND NOT EXISTS (
      SELECT 1 FROM operator_confirmations confirmed
      WHERE confirmed.stand_id = stand.id AND confirmed.confirmed_at IS NOT NULL
  );

UPDATE duplicate_submission_cases duplicate_case
JOIN operator_confirmation_lifecycles lifecycle ON lifecycle.stand_id = duplicate_case.candidate_stand_id
JOIN stands stand ON stand.id = duplicate_case.candidate_stand_id
SET duplicate_case.expires_at = GREATEST(
    duplicate_case.expires_at,
    CASE
        WHEN lifecycle.reminder_sent_at IS NULL THEN DATE_ADD(stand.created_at, INTERVAL 72 HOUR)
        ELSE DATE_ADD(lifecycle.reminder_sent_at, INTERVAL 48 HOUR)
    END
)
WHERE duplicate_case.status = 'pending'
  AND stand.submission_kind = 'self'
  AND stand.status IN ('draft', 'submitted', 'operator_confirmation_pending', 'admin_review', 'rejected');
