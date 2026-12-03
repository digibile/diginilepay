SET NOCOUNT ON;
DECLARE @tables nvarchar(max), @foreignKeys nvarchar(max), @views nvarchar(max), @modules nvarchar(max), @schemas nvarchar(max);

SELECT @tables = (
  SELECT
    s.name AS [schema],
    t.name AS [name],
    SUM(CASE WHEN ps.index_id IN (0,1) THEN ps.row_count ELSE 0 END) AS [row_count],
    t.temporal_type_desc AS [temporal_type],
    t.is_memory_optimized AS [is_memory_optimized],
    JSON_QUERY((
      SELECT c.column_id AS [ordinal], c.name, ty.name AS [type],
             c.max_length, c.precision, c.scale, c.is_nullable,
             c.is_identity, c.is_computed,
             dc.definition AS [default_definition],
             cc.definition AS [computed_definition], c.collation_name
      FROM sys.columns c
      JOIN sys.types ty ON ty.user_type_id = c.user_type_id
      LEFT JOIN sys.default_constraints dc ON dc.object_id = c.default_object_id
      LEFT JOIN sys.computed_columns cc
        ON cc.object_id = c.object_id AND cc.column_id = c.column_id
      WHERE c.object_id = t.object_id
      ORDER BY c.column_id
      FOR JSON PATH
    )) AS [columns],
    JSON_QUERY((
      SELECT i.name, i.type_desc, i.is_primary_key, i.is_unique,
             i.is_unique_constraint, i.is_disabled,
             JSON_QUERY((
               SELECT c.name, ic.key_ordinal, ic.is_included_column
               FROM sys.index_columns ic
               JOIN sys.columns c
                 ON c.object_id = ic.object_id AND c.column_id = ic.column_id
               WHERE ic.object_id = i.object_id AND ic.index_id = i.index_id
               ORDER BY ic.key_ordinal, ic.index_column_id
               FOR JSON PATH
             )) AS [columns]
      FROM sys.indexes i
      WHERE i.object_id = t.object_id AND i.index_id > 0
      FOR JSON PATH
    )) AS [indexes]
  FROM sys.tables t
  JOIN sys.schemas s ON s.schema_id = t.schema_id
  LEFT JOIN sys.dm_db_partition_stats ps ON ps.object_id = t.object_id
  GROUP BY s.name, t.name, t.object_id, t.temporal_type_desc, t.is_memory_optimized
  ORDER BY s.name, t.name
  FOR JSON PATH
);

SELECT @foreignKeys = (
  SELECT fk.name,
         OBJECT_SCHEMA_NAME(fk.parent_object_id) AS [from_schema],
         OBJECT_NAME(fk.parent_object_id) AS [from_table],
         pc.name AS [from_column],
         OBJECT_SCHEMA_NAME(fk.referenced_object_id) AS [to_schema],
         OBJECT_NAME(fk.referenced_object_id) AS [to_table],
         rc.name AS [to_column],
         fkc.constraint_column_id AS [ordinal],
         fk.delete_referential_action_desc AS [on_delete],
         fk.update_referential_action_desc AS [on_update],
         fk.is_disabled, fk.is_not_trusted
  FROM sys.foreign_keys fk
  JOIN sys.foreign_key_columns fkc ON fkc.constraint_object_id = fk.object_id
  JOIN sys.columns pc
    ON pc.object_id = fkc.parent_object_id AND pc.column_id = fkc.parent_column_id
  JOIN sys.columns rc
    ON rc.object_id = fkc.referenced_object_id AND rc.column_id = fkc.referenced_column_id
  ORDER BY fk.name, fkc.constraint_column_id
  FOR JSON PATH
);

SELECT @views = (
  SELECT s.name AS [schema], v.name,
         OBJECT_DEFINITION(v.object_id) AS [definition], v.with_check_option
  FROM sys.views v
  JOIN sys.schemas s ON s.schema_id = v.schema_id
  ORDER BY s.name, v.name
  FOR JSON PATH
);

SELECT @modules = (
  SELECT s.name AS [schema], o.name, o.type_desc,
         OBJECT_DEFINITION(o.object_id) AS [definition],
         OBJECTPROPERTY(o.object_id, 'ExecIsEncrypted') AS [is_encrypted]
  FROM sys.objects o
  JOIN sys.schemas s ON s.schema_id = o.schema_id
  WHERE o.type IN ('P','FN','IF','TF','TR','AF')
  ORDER BY s.name, o.type_desc, o.name
  FOR JSON PATH
);

SELECT @schemas = (
  SELECT name, schema_id, principal_id
  FROM sys.schemas
  ORDER BY name
  FOR JSON PATH
);

SELECT (
  SELECT DB_NAME() AS [database],
         CONVERT(varchar(128), SERVERPROPERTY('ProductVersion')) AS [sql_server_version],
         CONVERT(varchar(128), SERVERPROPERTY('Edition')) AS [sql_server_edition],
         d.collation_name, d.compatibility_level, d.recovery_model_desc,
         d.is_read_only,
         JSON_QUERY(@schemas) AS [schemas],
         JSON_QUERY(@tables) AS [tables],
         JSON_QUERY(@foreignKeys) AS [foreign_keys],
         JSON_QUERY(@views) AS [views],
         JSON_QUERY(@modules) AS [programmable_objects]
  FROM sys.databases d
  WHERE d.database_id = DB_ID()
  FOR JSON PATH, WITHOUT_ARRAY_WRAPPER
) AS inventory_json;
