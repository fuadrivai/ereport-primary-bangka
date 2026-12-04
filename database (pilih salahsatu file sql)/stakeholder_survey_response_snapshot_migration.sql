-- Apply after stakeholder_survey.sql on existing survey installations.
-- The base schema already includes this column; this patch is safe to rerun.
-- Existing responses are not backfilled: changed historical text cannot be
-- reconstructed without a backup or other history.
SET @response_snapshot_column_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'stakeholder_survey_responses'
    AND COLUMN_NAME = 'response_snapshot'
);

SET @response_snapshot_migration = IF(
  @response_snapshot_column_exists = 0,
  'ALTER TABLE stakeholder_survey_responses ADD COLUMN response_snapshot LONGTEXT NULL',
  'SELECT 1'
);

PREPARE response_snapshot_statement FROM @response_snapshot_migration;
EXECUTE response_snapshot_statement;
DEALLOCATE PREPARE response_snapshot_statement;
