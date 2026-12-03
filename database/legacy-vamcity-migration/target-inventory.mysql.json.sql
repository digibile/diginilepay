-- Run on the isolated DigiBilePay target database (MySQL 8+).
-- Emits exactly one JSON document containing metadata only; no row contents.
SELECT JSON_OBJECT(
  'database', DATABASE(),
  'server_version', VERSION(),
  'tables', (
    SELECT COALESCE(JSON_ARRAYAGG(JSON_OBJECT(
      'name', t.TABLE_NAME,
      'table_type', t.TABLE_TYPE,
      'engine', t.ENGINE,
      'collation', t.TABLE_COLLATION
    )), JSON_ARRAY())
    FROM information_schema.TABLES t
    WHERE t.TABLE_SCHEMA = DATABASE()
      AND t.TABLE_TYPE = 'BASE TABLE'
  ),
  'columns', (
    SELECT COALESCE(JSON_ARRAYAGG(JSON_OBJECT(
      'table', c.TABLE_NAME,
      'name', c.COLUMN_NAME,
      'ordinal', c.ORDINAL_POSITION,
      'data_type', c.DATA_TYPE,
      'column_type', c.COLUMN_TYPE,
      'nullable', c.IS_NULLABLE,
      'default_value', c.COLUMN_DEFAULT,
      'extra', c.EXTRA,
      'character_maximum_length', c.CHARACTER_MAXIMUM_LENGTH,
      'numeric_precision', c.NUMERIC_PRECISION,
      'numeric_scale', c.NUMERIC_SCALE
    )), JSON_ARRAY())
    FROM information_schema.COLUMNS c
    WHERE c.TABLE_SCHEMA = DATABASE()
  )
) AS inventory_json;
