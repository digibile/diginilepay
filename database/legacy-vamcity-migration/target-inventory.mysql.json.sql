-- Run on the isolated DigiBilePay target database (MySQL 8+).
-- Emits one JSON document containing schema metadata only; never selects application row contents.
SELECT JSON_OBJECT(
  'database', DATABASE(),
  'server_version', VERSION(),
  'default_character_set', @@character_set_database,
  'default_collation', @@collation_database,
  'tables', (
    SELECT COALESCE(JSON_ARRAYAGG(JSON_OBJECT(
      'name', t.TABLE_NAME,
      'table_type', t.TABLE_TYPE,
      'engine', t.ENGINE,
      'estimated_rows', t.TABLE_ROWS,
      'collation', t.TABLE_COLLATION,
      'create_options', t.CREATE_OPTIONS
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
      'character_set', c.CHARACTER_SET_NAME,
      'collation', c.COLLATION_NAME,
      'character_maximum_length', c.CHARACTER_MAXIMUM_LENGTH,
      'numeric_precision', c.NUMERIC_PRECISION,
      'numeric_scale', c.NUMERIC_SCALE,
      'datetime_precision', c.DATETIME_PRECISION,
      'generation_expression', c.GENERATION_EXPRESSION,
      'comment', c.COLUMN_COMMENT
    )), JSON_ARRAY())
    FROM information_schema.COLUMNS c
    WHERE c.TABLE_SCHEMA = DATABASE()
  ),
  'indexes', (
    SELECT COALESCE(JSON_ARRAYAGG(JSON_OBJECT(
      'table', s.TABLE_NAME,
      'name', s.INDEX_NAME,
      'non_unique', s.NON_UNIQUE,
      'sequence', s.SEQ_IN_INDEX,
      'column', s.COLUMN_NAME,
      'collation', s.COLLATION,
      'sub_part', s.SUB_PART,
      'index_type', s.INDEX_TYPE
    )), JSON_ARRAY())
    FROM information_schema.STATISTICS s
    WHERE s.TABLE_SCHEMA = DATABASE()
  ),
  'foreign_keys', (
    SELECT COALESCE(JSON_ARRAYAGG(JSON_OBJECT(
      'table', k.TABLE_NAME,
      'constraint', k.CONSTRAINT_NAME,
      'column', k.COLUMN_NAME,
      'ordinal', k.ORDINAL_POSITION,
      'referenced_table', k.REFERENCED_TABLE_NAME,
      'referenced_column', k.REFERENCED_COLUMN_NAME,
      'on_update', r.UPDATE_RULE,
      'on_delete', r.DELETE_RULE
    )), JSON_ARRAY())
    FROM information_schema.KEY_COLUMN_USAGE k
    JOIN information_schema.REFERENTIAL_CONSTRAINTS r
      ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
     AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
     AND r.TABLE_NAME = k.TABLE_NAME
    WHERE k.TABLE_SCHEMA = DATABASE()
      AND k.REFERENCED_TABLE_NAME IS NOT NULL
  ),
  'views', (
    SELECT COALESCE(JSON_ARRAYAGG(JSON_OBJECT(
      'name', v.TABLE_NAME,
      'definition', v.VIEW_DEFINITION,
      'check_option', v.CHECK_OPTION,
      'updatable', v.IS_UPDATABLE,
      'security_type', v.SECURITY_TYPE
    )), JSON_ARRAY())
    FROM information_schema.VIEWS v
    WHERE v.TABLE_SCHEMA = DATABASE()
  ),
  'triggers', (
    SELECT COALESCE(JSON_ARRAYAGG(JSON_OBJECT(
      'name', t.TRIGGER_NAME,
      'event', t.EVENT_MANIPULATION,
      'table', t.EVENT_OBJECT_TABLE,
      'timing', t.ACTION_TIMING,
      'statement', t.ACTION_STATEMENT
    )), JSON_ARRAY())
    FROM information_schema.TRIGGERS t
    WHERE t.TRIGGER_SCHEMA = DATABASE()
  ),
  'routines', (
    SELECT COALESCE(JSON_ARRAYAGG(JSON_OBJECT(
      'name', r.ROUTINE_NAME,
      'type', r.ROUTINE_TYPE,
      'return_data_type', r.DATA_TYPE,
      'definition', r.ROUTINE_DEFINITION,
      'sql_data_access', r.SQL_DATA_ACCESS,
      'security_type', r.SECURITY_TYPE
    )), JSON_ARRAY())
    FROM information_schema.ROUTINES r
    WHERE r.ROUTINE_SCHEMA = DATABASE()
  )
) AS inventory_json;
