-- SQL Server safety gate. Invoke from a controlled restore script after RESTORE HEADERONLY.
-- This script deliberately refuses existing DB names and never drops/replaces a database.
SET NOCOUNT ON;
DECLARE @db sysname = N'$(DatabaseName)';
IF @db NOT LIKE N'vamcityc_inventory[_]%'
    THROW 51100, 'Only isolated vamcityc_inventory_* databases are allowed.', 1;
IF DB_ID(@db) IS NOT NULL
    THROW 51101, 'Target database already exists. Refusing overwrite.', 1;
PRINT N'Safety checks passed for isolated target ' + QUOTENAME(@db) + N'.';
