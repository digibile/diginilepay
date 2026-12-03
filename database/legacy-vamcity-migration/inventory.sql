SET NOCOUNT ON;
DECLARE
  @tables nvarchar(max), @foreignKeys nvarchar(max), @views nvarchar(max),
  @modules nvarchar(max), @schemas nvarchar(max), @checkConstraints nvarchar(max),
  @sequences nvarchar(max), @synonyms nvarchar(max), @userTypes nvarchar(max),
  @tableTypes nvarchar(max), @databasePrincipals nvarchar(max);

SELECT @tables = (
  SELECT s.name AS [schema], t.name AS [name],
    COALESCE(SUM(CASE WHEN ps.index_id IN (0,1) THEN ps.row_count ELSE 0 END),0) AS [row_count],
    t.temporal_type_desc AS [temporal_type], t.is_memory_optimized AS [is_memory_optimized],
    JSON_QUERY((
      SELECT c.column_id AS [ordinal], c.name, SCHEMA_NAME(ty.schema_id) AS [type_schema],
        ty.name AS [type], c.max_length, c.precision, c.scale, c.is_nullable,
        c.is_identity, ic.seed_value AS [identity_seed], ic.increment_value AS [identity_increment],
        c.is_computed, cc.definition AS [computed_definition],
        dc.definition AS [default_definition], c.collation_name,
        c.is_rowguidcol, c.is_sparse, c.is_column_set, c.generated_always_type_desc
      FROM sys.columns c
      JOIN sys.types ty ON ty.user_type_id = c.user_type_id
      LEFT JOIN sys.identity_columns ic ON ic.object_id=c.object_id AND ic.column_id=c.column_id
      LEFT JOIN sys.default_constraints dc ON dc.object_id=c.default_object_id
      LEFT JOIN sys.computed_columns cc ON cc.object_id=c.object_id AND cc.column_id=c.column_id
      WHERE c.object_id=t.object_id ORDER BY c.column_id FOR JSON PATH
    )) AS [columns],
    JSON_QUERY((
      SELECT i.name, i.type_desc, i.is_primary_key, i.is_unique,
        i.is_unique_constraint, i.is_disabled, i.has_filter, i.filter_definition,
        JSON_QUERY((
          SELECT c.name, ic.key_ordinal, ic.is_included_column, ic.is_descending_key
          FROM sys.index_columns ic
          JOIN sys.columns c ON c.object_id=ic.object_id AND c.column_id=ic.column_id
          WHERE ic.object_id=i.object_id AND ic.index_id=i.index_id
          ORDER BY ic.key_ordinal,ic.index_column_id FOR JSON PATH
        )) AS [columns]
      FROM sys.indexes i WHERE i.object_id=t.object_id AND i.index_id>0
      FOR JSON PATH
    )) AS [indexes]
  FROM sys.tables t
  JOIN sys.schemas s ON s.schema_id=t.schema_id
  LEFT JOIN sys.dm_db_partition_stats ps ON ps.object_id=t.object_id
  GROUP BY s.name,t.name,t.object_id,t.temporal_type_desc,t.is_memory_optimized
  ORDER BY s.name,t.name FOR JSON PATH
);

SELECT @foreignKeys = (
  SELECT fk.name, OBJECT_SCHEMA_NAME(fk.parent_object_id) AS [from_schema],
    OBJECT_NAME(fk.parent_object_id) AS [from_table], pc.name AS [from_column],
    OBJECT_SCHEMA_NAME(fk.referenced_object_id) AS [to_schema],
    OBJECT_NAME(fk.referenced_object_id) AS [to_table], rc.name AS [to_column],
    fkc.constraint_column_id AS [ordinal], fk.delete_referential_action_desc AS [on_delete],
    fk.update_referential_action_desc AS [on_update], fk.is_disabled, fk.is_not_trusted
  FROM sys.foreign_keys fk
  JOIN sys.foreign_key_columns fkc ON fkc.constraint_object_id=fk.object_id
  JOIN sys.columns pc ON pc.object_id=fkc.parent_object_id AND pc.column_id=fkc.parent_column_id
  JOIN sys.columns rc ON rc.object_id=fkc.referenced_object_id AND rc.column_id=fkc.referenced_column_id
  ORDER BY fk.name,fkc.constraint_column_id FOR JSON PATH
);

SELECT @checkConstraints = (
  SELECT s.name AS [schema], t.name AS [table], cc.name,
    cc.definition, cc.is_disabled, cc.is_not_trusted, cc.is_not_for_replication
  FROM sys.check_constraints cc
  JOIN sys.tables t ON t.object_id=cc.parent_object_id
  JOIN sys.schemas s ON s.schema_id=t.schema_id
  ORDER BY s.name,t.name,cc.name FOR JSON PATH
);

SELECT @views = (
  SELECT s.name AS [schema], v.name, OBJECT_DEFINITION(v.object_id) AS [definition],
    v.with_check_option, vsm.is_schema_bound
  FROM sys.views v
  JOIN sys.schemas s ON s.schema_id=v.schema_id
  LEFT JOIN sys.sql_modules vsm ON vsm.object_id=v.object_id
  ORDER BY s.name,v.name FOR JSON PATH
);

SELECT @modules = (
  SELECT s.name AS [schema], o.name, o.type_desc,
    OBJECT_DEFINITION(o.object_id) AS [definition],
    OBJECTPROPERTY(o.object_id,'ExecIsEncrypted') AS [is_encrypted],
    sm.uses_ansi_nulls, sm.uses_quoted_identifier
  FROM sys.objects o
  JOIN sys.schemas s ON s.schema_id=o.schema_id
  LEFT JOIN sys.sql_modules sm ON sm.object_id=o.object_id
  WHERE o.type IN ('P','FN','IF','TF','TR','AF')
  ORDER BY s.name,o.type_desc,o.name FOR JSON PATH
);

SELECT @sequences = (
  SELECT s.name AS [schema], q.name, ty.name AS [data_type],
    q.start_value, q.increment, q.minimum_value, q.maximum_value,
    q.is_cycling, q.is_cached, q.cache_size, q.current_value
  FROM sys.sequences q
  JOIN sys.schemas s ON s.schema_id=q.schema_id
  JOIN sys.types ty ON ty.user_type_id=q.user_type_id
  ORDER BY s.name,q.name FOR JSON PATH
);

SELECT @synonyms = (
  SELECT s.name AS [schema], sy.name, sy.base_object_name
  FROM sys.synonyms sy JOIN sys.schemas s ON s.schema_id=sy.schema_id
  ORDER BY s.name,sy.name FOR JSON PATH
);

SELECT @userTypes = (
  SELECT s.name AS [schema], t.name, bt.name AS [base_type],
    t.max_length,t.precision,t.scale,t.is_nullable,t.is_user_defined,t.is_assembly_type
  FROM sys.types t
  JOIN sys.schemas s ON s.schema_id=t.schema_id
  LEFT JOIN sys.types bt ON bt.user_type_id=t.system_type_id AND bt.user_type_id=bt.system_type_id
  WHERE t.is_user_defined=1 AND t.is_table_type=0
  ORDER BY s.name,t.name FOR JSON PATH
);

SELECT @tableTypes = (
  SELECT s.name AS [schema], tt.name,
    JSON_QUERY((
      SELECT c.column_id AS [ordinal],c.name,ty.name AS [type],c.max_length,c.precision,
        c.scale,c.is_nullable
      FROM sys.columns c JOIN sys.types ty ON ty.user_type_id=c.user_type_id
      WHERE c.object_id=tt.type_table_object_id ORDER BY c.column_id FOR JSON PATH
    )) AS [columns]
  FROM sys.table_types tt JOIN sys.schemas s ON s.schema_id=tt.schema_id
  ORDER BY s.name,tt.name FOR JSON PATH
);

SELECT @schemas = (
  SELECT name,schema_id,principal_id FROM sys.schemas ORDER BY name FOR JSON PATH
);

SELECT @databasePrincipals = (
  SELECT name,type_desc,authentication_type_desc,default_schema_name,
    create_date,modify_date
  FROM sys.database_principals
  WHERE principal_id>4 AND type IN ('S','U','G','E','X')
  ORDER BY name FOR JSON PATH
);

SET @schemas = COALESCE(@schemas,N'[]');
SET @tables = COALESCE(@tables,N'[]');
SET @foreignKeys = COALESCE(@foreignKeys,N'[]');
SET @checkConstraints = COALESCE(@checkConstraints,N'[]');
SET @views = COALESCE(@views,N'[]');
SET @modules = COALESCE(@modules,N'[]');
SET @sequences = COALESCE(@sequences,N'[]');
SET @synonyms = COALESCE(@synonyms,N'[]');
SET @userTypes = COALESCE(@userTypes,N'[]');
SET @tableTypes = COALESCE(@tableTypes,N'[]');
SET @databasePrincipals = COALESCE(@databasePrincipals,N'[]');

SELECT (
  SELECT DB_NAME() AS [database],
    CONVERT(varchar(128),SERVERPROPERTY('ProductVersion')) AS [sql_server_version],
    CONVERT(varchar(128),SERVERPROPERTY('Edition')) AS [sql_server_edition],
    d.collation_name,d.compatibility_level,d.recovery_model_desc,d.is_read_only,
    d.is_trustworthy_on,d.is_db_chaining_on,
    JSON_QUERY(@schemas) AS [schemas],
    JSON_QUERY(@tables) AS [tables],
    JSON_QUERY(@foreignKeys) AS [foreign_keys],
    JSON_QUERY(@checkConstraints) AS [check_constraints],
    JSON_QUERY(@views) AS [views],
    JSON_QUERY(@modules) AS [programmable_objects],
    JSON_QUERY(@sequences) AS [sequences],
    JSON_QUERY(@synonyms) AS [synonyms],
    JSON_QUERY(@userTypes) AS [user_defined_types],
    JSON_QUERY(@tableTypes) AS [table_types],
    JSON_QUERY(@databasePrincipals) AS [database_principals]
  FROM sys.databases d WHERE d.database_id=DB_ID()
  FOR JSON PATH,WITHOUT_ARRAY_WRAPPER
) AS inventory_json;
