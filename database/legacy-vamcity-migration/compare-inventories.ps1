[CmdletBinding()]
param(
  [Parameter(Mandatory=$true)][string]$SourceInventoryPath,
  [Parameter(Mandatory=$true)][string]$TargetInventoryPath,
  [string]$ReportPath = ".\\vamcity-target-structure-comparison.json"
)
$ErrorActionPreference = "Stop"
Set-StrictMode -Version Latest

function Read-JsonFile([string]$Path,[string]$Label) {
  if (-not (Test-Path -LiteralPath $Path -PathType Leaf)) { throw "$Label file not found: $Path" }
  $raw = Get-Content -LiteralPath $Path -Raw -Encoding UTF8
  if ([string]::IsNullOrWhiteSpace($raw)) { throw "$Label file is empty." }
  try { return ($raw | ConvertFrom-Json) } catch { throw "$Label JSON is invalid: $($_.Exception.Message)" }
}
function Get-Array([object]$Object,[string]$Name) {
  $p = $Object.PSObject.Properties[$Name]
  if ($null -eq $p -or $null -eq $p.Value) { return @() }
  return @($p.Value)
}

$source = Read-JsonFile $SourceInventoryPath "Source SQL Server inventory"
$target = Read-JsonFile $TargetInventoryPath "Target MySQL inventory"
if ([string]$source.database -notlike "vamcityc_inventory_*") {
  throw "Source database is not in the isolated vamcityc_inventory_* namespace."
}
if ([string]::IsNullOrWhiteSpace([string]$target.database)) {
  throw "Target inventory does not identify its database."
}
$sourceTables = @(Get-Array $source "tables")
$targetTables = @(Get-Array $target "tables")
$targetColumns = @(Get-Array $target "columns")
if ($sourceTables.Count -eq 0) { throw "Source inventory has no tables." }
if ($targetTables.Count -eq 0) { throw "Target inventory has no tables." }

$targetTableNames = @{}
foreach ($t in $targetTables) {
  $name = ([string]$t.name).ToLowerInvariant()
  if (-not $targetTableNames.ContainsKey($name)) { $targetTableNames[$name] = $t }
}
$comparisons = [System.Collections.Generic.List[object]]::new()
$exactTableMatches = 0
$exactColumnMatches = 0
$unmatchedTables = 0

foreach ($st in $sourceTables) {
  $sourceName = [string]$st.name
  $key = $sourceName.ToLowerInvariant()
  $targetTable = $null
  if ($targetTableNames.ContainsKey($key)) {
    $targetTable = $targetTableNames[$key]
    $exactTableMatches++
  } else {
    $unmatchedTables++
  }

  $sourceColumnNames = @((Get-Array $st "columns") | ForEach-Object { [string]$_.name })
  $matchedColumns = @()
  $unmatchedColumns = @($sourceColumnNames)
  if ($null -ne $targetTable) {
    $targetForTable = @($targetColumns | Where-Object { ([string]$_.table).Equals($sourceName,[System.StringComparison]::OrdinalIgnoreCase) })
    $targetColumnNames = @($targetForTable | ForEach-Object { [string]$_.name })
    $matchedColumns = @($sourceColumnNames | Where-Object { $targetColumnNames -contains $_ })
    $unmatchedColumns = @($sourceColumnNames | Where-Object { $targetColumnNames -notcontains $_ })
    $exactColumnMatches += $matchedColumns.Count
  }

  $comparisons.Add([pscustomobject]@{
    source_schema = [string]$st.schema
    source_table = $sourceName
    source_row_count = [long]$st.row_count
    target_table_exact_name_match = if ($null -ne $targetTable) { [string]$targetTable.name } else { $null }
    table_status = if ($null -ne $targetTable) { "EXACT_NAME_CANDIDATE_REQUIRES_REVIEW" } else { "NO_EXACT_NAME_MATCH" }
    source_columns = $sourceColumnNames
    exact_column_name_candidates = $matchedColumns
    unmatched_source_columns = $unmatchedColumns
    mapping_approved = $false
  })
}

$report = [ordered]@{
  source_database = [string]$source.database
  target_database = [string]$target.database
  source_sql_server_version = [string]$source.sql_server_version
  target_mysql_version = [string]$target.server_version
  source_table_count = $sourceTables.Count
  target_table_count = $targetTables.Count
  exact_table_name_candidate_count = $exactTableMatches
  exact_column_name_candidate_count = $exactColumnMatches
  unmatched_source_table_count = $unmatchedTables
  automatic_mappings_created = 0
  approval_required = $true
  comparisons = @($comparisons)
  safety_note = "Name matches are candidates only. No schema mapping, data conversion, or data transfer was performed."
}
$parent = Split-Path -Parent $ReportPath
if ($parent -and -not (Test-Path -LiteralPath $parent)) { New-Item -ItemType Directory -Path $parent -Force | Out-Null }
[System.IO.File]::WriteAllText(
  [System.IO.Path]::GetFullPath($ReportPath),
  ($report | ConvertTo-Json -Depth 30),
  [System.Text.UTF8Encoding]::new($false)
)
$report | Format-List
