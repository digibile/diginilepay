[CmdletBinding()]
param(
  [Parameter(Mandatory=$true)][string]$InventoryPath,
  [string]$ReportPath = ".\vamcity-inventory-validation.json"
)
$ErrorActionPreference = "Stop"
Set-StrictMode -Version Latest

if (-not (Test-Path -LiteralPath $InventoryPath -PathType Leaf)) {
  throw "Inventory file not found: $InventoryPath"
}
$raw = Get-Content -LiteralPath $InventoryPath -Raw -Encoding UTF8
if ([string]::IsNullOrWhiteSpace($raw)) { throw "Inventory file is empty." }
try { $db = $raw | ConvertFrom-Json } catch { throw "Inventory JSON is invalid: $($_.Exception.Message)" }

$errors = [System.Collections.Generic.List[string]]::new()
$warnings = [System.Collections.Generic.List[string]]::new()
if ([string]::IsNullOrWhiteSpace([string]$db.database)) { $errors.Add("Database name is missing.") }
if ([string]$db.database -notlike "vamcityc_inventory_*") {
  $errors.Add("Database name is outside the isolated inventory namespace.")
}
$tables = @($db.tables)
if ($tables.Count -eq 0) { $errors.Add("No tables were found in the inventory.") }

$tableKeys = @{}
foreach ($table in $tables) {
  $key = "$($table.schema).$($table.name)"
  if ($tableKeys.ContainsKey($key)) { $errors.Add("Duplicate table entry: $key") }
  $tableKeys[$key] = $true
  if ($null -eq $table.row_count -or [long]$table.row_count -lt 0) {
    $errors.Add("Invalid row count for $key")
  }
  if (@($table.columns).Count -eq 0) { $errors.Add("No columns captured for $key") }
}
foreach ($fk in @($db.foreign_keys)) {
  $from = "$($fk.from_schema).$($fk.from_table)"
  $to = "$($fk.to_schema).$($fk.to_table)"
  if (-not $tableKeys.ContainsKey($from)) { $errors.Add("Foreign key source table missing: $from") }
  if (-not $tableKeys.ContainsKey($to)) { $errors.Add("Foreign key target table missing: $to") }
}
foreach ($obj in @($db.programmable_objects)) {
  if ($obj.is_encrypted -eq 1 -or [string]::IsNullOrWhiteSpace([string]$obj.definition)) {
    $warnings.Add("Definition unavailable (possibly encrypted): $($obj.schema).$($obj.name)")
  }
}
if ([string]::IsNullOrWhiteSpace([string]$db.sql_server_version)) {
  $warnings.Add("SQL Server version was not captured.")
}

$totalRows = [long]0
foreach ($table in $tables) { $totalRows += [long]$table.row_count }
$report = [ordered]@{
  database = $db.database
  sql_server_version = $db.sql_server_version
  table_count = $tables.Count
  total_rows = $totalRows
  foreign_key_count = @($db.foreign_keys).Count
  view_count = @($db.views).Count
  programmable_object_count = @($db.programmable_objects).Count
  errors = @($errors)
  warnings = @($warnings)
  validation_passed = ($errors.Count -eq 0)
}
$parent = Split-Path -Parent $ReportPath
if ($parent -and -not (Test-Path -LiteralPath $parent)) {
  New-Item -ItemType Directory -Path $parent -Force | Out-Null
}
[System.IO.File]::WriteAllText(
  [System.IO.Path]::GetFullPath($ReportPath),
  ($report | ConvertTo-Json -Depth 20),
  [System.Text.UTF8Encoding]::new($false)
)
$report | Format-List
if ($errors.Count -gt 0) { throw "Inventory validation failed. See report: $([System.IO.Path]::GetFullPath($ReportPath))" }
