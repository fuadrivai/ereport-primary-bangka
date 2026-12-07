-- Add optional free-text comments to RADIO answers on existing installations.
-- This migration is additive and safe to rerun.
SET @radio_comment_column_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'stakeholder_survey_answers'
    AND COLUMN_NAME = 'comment'
);

SET @radio_comment_migration = IF(
  @radio_comment_column_exists = 0,
  'ALTER TABLE stakeholder_survey_answers ADD COLUMN comment TEXT NULL AFTER answer',
  'SELECT 1'
);

PREPARE radio_comment_statement FROM @radio_comment_migration;
EXECUTE radio_comment_statement;
DEALLOCATE PREPARE radio_comment_statement;
