$ErrorActionPreference = "Stop"
Set-StrictMode -Version Latest
Import-Module SqlServer -ErrorAction Stop

$localDb = Join-Path $env:ProgramFiles "Microsoft SQL Server\160\Tools\Binn\SqlLocalDB.exe"
if (-not (Test-Path -LiteralPath $localDb)) {
  $localDb = (Get-Command SqlLocalDB.exe -ErrorAction Stop).Source
}
$instance = "VamCityInventoryCI"
& $localDb create $instance
& $localDb start $instance
$server = "(localdb)\$instance"
try {
  $version = Invoke-Sqlcmd -ServerInstance $server -Database master -Query "SELECT CAST(SERVERPROPERTY('ProductMajorVersion') AS int) AS major_version;" -ErrorAction Stop
  if ([int]$version.major_version -lt 15) { throw "SQL Server 2019+ required; found major version $($version.major_version)." }

  Invoke-Sqlcmd -ServerInstance $server -Database master -Query "CREATE DATABASE vamcityc_inventory_ci;" -ErrorAction Stop
  $fixture = @"
CREATE SCHEMA migration_fixture;
GO
CREATE TYPE dbo.EmailAddress FROM nvarchar(255) NOT NULL;
GO
CREATE TYPE dbo.InventoryIdList AS TABLE (Id bigint NOT NULL PRIMARY KEY);
GO
CREATE SEQUENCE dbo.InventorySequence AS bigint START WITH 100 INCREMENT BY 5;
GO
CREATE TABLE dbo.InventoryCustomers (
  Id bigint IDENTITY(10,2) NOT NULL PRIMARY KEY,
  Email dbo.EmailAddress NOT NULL,
  Name nvarchar(100) NOT NULL CONSTRAINT DF_InventoryCustomers_Name DEFAULT N'unknown',
  NameLength AS LEN(Name),
  CONSTRAINT CK_InventoryCustomers_Name CHECK (LEN(Name) > 0)
);
CREATE TABLE dbo.InventoryLoans (
  Id bigint IDENTITY(1,1) NOT NULL PRIMARY KEY,
  CustomerId bigint NOT NULL,
  Amount decimal(19,4) NOT NULL,
  CONSTRAINT CK_InventoryLoans_Amount CHECK (Amount > 0),
  CONSTRAINT FK_InventoryLoans_Customers FOREIGN KEY (CustomerId) REFERENCES dbo.InventoryCustomers(Id)
);
GO
CREATE VIEW dbo.InventoryLoanView AS
  SELECT l.Id, l.Amount, c.Email FROM dbo.InventoryLoans l
  JOIN dbo.InventoryCustomers c ON c.Id=l.CustomerId;
GO
CREATE SYNONYM dbo.InventoryCustomerAlias FOR dbo.InventoryCustomers;
GO
CREATE PROCEDURE dbo.InventoryPing AS SELECT 1 AS Result;
GO
CREATE FUNCTION dbo.InventoryAmountDouble(@amount decimal(19,4))
RETURNS decimal(19,4)
AS
BEGIN
  RETURN @amount * 2;
END;
GO
CREATE TRIGGER dbo.InventoryLoansAudit ON dbo.InventoryLoans
AFTER INSERT AS
BEGIN
  SET NOCOUNT ON;
END;
GO
CREATE ROLE inventory_reader;
CREATE USER inventory_ci_user WITHOUT LOGIN;
ALTER ROLE inventory_reader ADD MEMBER inventory_ci_user;
GRANT SELECT ON dbo.InventoryCustomers TO inventory_reader;
GO
CREATE TRIGGER InventoryDatabaseDdlTrigger ON DATABASE
FOR CREATE_TABLE AS
BEGIN
  PRINT N'Inventory fixture DDL trigger';
END;
GO
EXEC sys.sp_addextendedproperty @name=N'InventoryFixture', @value=N'fixture-only';
GO
"@
  Invoke-Sqlcmd -ServerInstance $server -Database vamcityc_inventory_ci -Query $fixture -ErrorAction Stop
  Invoke-Sqlcmd -ServerInstance $server -Database vamcityc_inventory_ci -Query @"
INSERT INTO dbo.InventoryCustomers (Email,Name) VALUES (N'ci@example.test',N'CI Fixture');
INSERT INTO dbo.InventoryLoans (CustomerId,Amount)
  SELECT Id,123.4500 FROM dbo.InventoryCustomers WHERE Email=N'ci@example.test';
"@ -ErrorAction Stop
  $query = Get-Content -LiteralPath (Join-Path $PSScriptRoot "inventory.sql") -Raw
  Write-Host "Executing full inventory query on SQL Server LocalDB..."
  $result = Invoke-Sqlcmd -ServerInstance $server -Database vamcityc_inventory_ci -Query $query -QueryTimeout 60 -ConnectionTimeout 15 -MaxCharLength 2147483647 -ErrorAction Stop
  Write-Host "Inventory query completed; validating JSON..."
  $json = [string]$result.inventory_json
  if ([string]::IsNullOrWhiteSpace($json)) { throw "Inventory SQL returned empty JSON." }
  $parsed = $json | ConvertFrom-Json
  $out = Join-Path $env:RUNNER_TEMP "vamcityc_inventory_ci.inventory.json"
  [System.IO.File]::WriteAllText($out, ($parsed | ConvertTo-Json -Depth 100), [System.Text.UTF8Encoding]::new($false))
  & (Join-Path $PSScriptRoot "validate-inventory.ps1") -InventoryPath $out -ReportPath (Join-Path $env:RUNNER_TEMP "inventory-validation.json")
  $inventoryRows = [long](($parsed.tables | Measure-Object -Property row_count -Sum).Sum)
  if ($inventoryRows -ne 2) { throw "Expected two fixture rows in inventory; found $inventoryRows." }
  if (@($parsed.check_constraints).Count -lt 1 -or
      @($parsed.sequences).Count -lt 1 -or
      @($parsed.synonyms).Count -lt 1 -or
      @($parsed.user_defined_types).Count -lt 1 -or
      @($parsed.table_types).Count -lt 1 -or
      @($parsed.programmable_objects).Count -lt 3 -or
      @($parsed.database_role_memberships).Count -lt 1 -or
      @($parsed.database_permissions).Count -lt 1 -or
      @($parsed.database_triggers).Count -lt 1 -or
      @($parsed.database_scoped_configurations).Count -lt 1 -or
      @($parsed.database_files).Count -lt 1 -or
      @($parsed.filegroups).Count -lt 1 -or
      @($parsed.sql_dependencies).Count -lt 1 -or
      @($parsed.extended_property_names).Count -lt 1) {
    throw "SQL Server inventory did not capture all expected fixture object types."
  }
  Write-Host "SQL Server LocalDB inventory integration test passed."
}
finally {
  & $localDb stop $instance -k
  & $localDb delete $instance
}
