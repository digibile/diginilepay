[CmdletBinding()]
param(
  [Parameter(Mandatory=$true)][string]$InventoryPath,
  [string]$ReportPath = ".\\vamcity-inventory-validation.json"
)
$ErrorActionPreference = "Stop"
Set-StrictMode -Version Latest

if (-not (Test-Path -LiteralPath $InventoryPath -PathType Leaf)) { throw "Inventory file not found: $InventoryPath" }
$raw = Get-Content -LiteralPath $InventoryPath -Raw -Encoding UTF8
if ([string]::IsNullOrWhiteSpace($raw)) { throw "Inventory file is empty." }
try { $db = $raw | ConvertFrom-Json } catch { throw "Inventory JSON is invalid: $($_.Exception.Message)" }

$errors = [System.Collections.Generic.List[string]]::new()
$warnings = [System.Collections.Generic.List[string]]::new()
function Get-InventoryArray {
  param([object]$Object,[string]$Name)
  $property = $Object.PSObject.Properties[$Name]
  if ($null -eq $property -or $null -eq $property.Value) { return @() }
  return @($property.Value)
}
if ([string]::IsNullOrWhiteSpace([string]$db.database)) { $errors.Add("Database name is missing.") }
if ([string]$db.database -notlike "vamcityc_inventory_*") { $errors.Add("Database name is outside the isolated inventory namespace.") }

$requiredArrays = @("schemas","tables","foreign_keys","check_constraints","views","programmable_objects","sequences","synonyms","user_defined_types","table_types","database_principals","database_role_memberships","database_permissions","database_triggers","database_scoped_configurations","database_files","filegroups","partition_functions","partition_schemes","partition_ranges","assemblies","xml_schema_collections","full_text_objects","sql_dependencies","extended_property_names")
foreach ($property in $requiredArrays) {
  if ($null -eq $db.PSObject.Properties[$property]) {
    $errors.Add("Required inventory section is missing: $property")
  } elseif ($null -eq $db.$property) {
    $errors.Add("Required inventory section is null: $property")
  }
}

$tables = @(Get-InventoryArray -Object $db -Name 'tables')
if ($tables.Count -eq 0) { $errors.Add("No tables were found in the inventory.") }
$tableKeys = @{}
$tableColumns = @{}
foreach ($table in $tables) {
  $key = "$($table.schema).$($table.name)"
  if ($tableKeys.ContainsKey($key)) { $errors.Add("Duplicate table entry: $key") }
  $tableKeys[$key] = $true
  if ($null -eq $table.row_count -or [long]$table.row_count -lt 0) { $errors.Add("Invalid row count for $key") }

  $columns = @(Get-InventoryArray -Object $table -Name 'columns')
  if ($columns.Count -eq 0) { $errors.Add("No columns captured for $key") }
  $columnNames = @{}
  foreach ($column in $columns) {
    $columnName = [string]$column.name
    if ([string]::IsNullOrWhiteSpace($columnName)) {
      $errors.Add("Unnamed column captured for $key")
      continue
    }
    if ($columnNames.ContainsKey($columnName)) { $errors.Add("Duplicate column entry: $key.$columnName") }
    $columnNames[$columnName] = $true
  }
  $tableColumns[$key] = $columnNames

  foreach ($index in (Get-InventoryArray -Object $table -Name 'indexes')) {
    foreach ($indexColumn in (Get-InventoryArray -Object $index -Name 'columns')) {
      $indexColumnName = [string]$indexColumn.name
      if (-not [string]::IsNullOrWhiteSpace($indexColumnName) -and -not $columnNames.ContainsKey($indexColumnName)) {
        $errors.Add("Index column missing from table definition: $key.$indexColumnName")
      }
    }
  }
}
foreach ($fk in (Get-InventoryArray -Object $db -Name 'foreign_keys')) {
  $from = "$($fk.from_schema).$($fk.from_table)"
  $to = "$($fk.to_schema).$($fk.to_table)"
  if (-not $tableKeys.ContainsKey($from)) {
    $errors.Add("Foreign key source table missing: $from")
  } elseif (-not $tableColumns[$from].ContainsKey([string]$fk.from_column)) {
    $errors.Add("Foreign key source column missing: $from.$($fk.from_column)")
  }
  if (-not $tableKeys.ContainsKey($to)) {
    $errors.Add("Foreign key target table missing: $to")
  } elseif (-not $tableColumns[$to].ContainsKey([string]$fk.to_column)) {
    $errors.Add("Foreign key target column missing: $to.$($fk.to_column)")
  }
}
foreach ($obj in (Get-InventoryArray -Object $db -Name 'programmable_objects')) {
  $encryptedProperty = $obj.PSObject.Properties["is_encrypted"]
  $definitionProperty = $obj.PSObject.Properties["definition"]
  $isEncrypted = ($null -ne $encryptedProperty -and $encryptedProperty.Value -eq 1)
  $definitionMissing = ($null -eq $definitionProperty -or [string]::IsNullOrWhiteSpace([string]$definitionProperty.Value))
  if ($isEncrypted -or $definitionMissing) {
    $warnings.Add("Definition unavailable (possibly encrypted): $($obj.schema).$($obj.name)")
  }
}
if ([string]::IsNullOrWhiteSpace([string]$db.sql_server_version)) { $warnings.Add("SQL Server version was not captured.") }
if (@(Get-InventoryArray -Object $db -Name 'database_principals').Count -gt 0) {
  $warnings.Add("Database principal names are metadata only; server logins and effective permissions require a separate security review.")
}

$totalRows = [long]0
foreach ($table in $tables) { $totalRows += [long]$table.row_count }
$report = [ordered]@{
  database = $db.database
  sql_server_version = $db.sql_server_version
  schema_count = @(Get-InventoryArray -Object $db -Name 'schemas').Count
  table_count = $tables.Count
  total_rows = $totalRows
  foreign_key_count = @(Get-InventoryArray -Object $db -Name 'foreign_keys').Count
  check_constraint_count = @(Get-InventoryArray -Object $db -Name 'check_constraints').Count
  view_count = @(Get-InventoryArray -Object $db -Name 'views').Count
  programmable_object_count = @(Get-InventoryArray -Object $db -Name 'programmable_objects').Count
  sequence_count = @(Get-InventoryArray -Object $db -Name 'sequences').Count
  synonym_count = @(Get-InventoryArray -Object $db -Name 'synonyms').Count
  user_defined_type_count = @(Get-InventoryArray -Object $db -Name 'user_defined_types').Count
  table_type_count = @(Get-InventoryArray -Object $db -Name 'table_types').Count
  database_principal_count = @(Get-InventoryArray -Object $db -Name 'database_principals').Count
  database_role_membership_count = @(Get-InventoryArray -Object $db -Name 'database_role_memberships').Count
  database_permission_count = @(Get-InventoryArray -Object $db -Name 'database_permissions').Count
  database_trigger_count = @(Get-InventoryArray -Object $db -Name 'database_triggers').Count
  database_scoped_configuration_count = @(Get-InventoryArray -Object $db -Name 'database_scoped_configurations').Count
  database_file_count = @(Get-InventoryArray -Object $db -Name 'database_files').Count
  filegroup_count = @(Get-InventoryArray -Object $db -Name 'filegroups').Count
  partition_function_count = @(Get-InventoryArray -Object $db -Name 'partition_functions').Count
  partition_scheme_count = @(Get-InventoryArray -Object $db -Name 'partition_schemes').Count
  assembly_count = @(Get-InventoryArray -Object $db -Name 'assemblies').Count
  xml_schema_collection_count = @(Get-InventoryArray -Object $db -Name 'xml_schema_collections').Count
  full_text_object_count = @(Get-InventoryArray -Object $db -Name 'full_text_objects').Count
  sql_dependency_count = @(Get-InventoryArray -Object $db -Name 'sql_dependencies').Count
  extended_property_name_count = @(Get-InventoryArray -Object $db -Name 'extended_property_names').Count
  errors = @($errors)
  warnings = @($warnings)
  validation_passed = ($errors.Count -eq 0)
}
$parent = Split-Path -Parent $ReportPath
if ($parent -and -not (Test-Path -LiteralPath $parent)) { New-Item -ItemType Directory -Path $parent -Force | Out-Null }
[System.IO.File]::WriteAllText(
  [System.IO.Path]::GetFullPath($ReportPath),
  ($report | ConvertTo-Json -Depth 20),
  [System.Text.UTF8Encoding]::new($false)
)
$report | Format-List
if ($errors.Count -gt 0) { throw "Inventory validation failed. See report: $([System.IO.Path]::GetFullPath($ReportPath))" }
