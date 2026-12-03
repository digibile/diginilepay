[CmdletBinding()]
param(
 [Parameter(Mandatory=$true)][string]$BackupPath,
 [string]$SqlInstance = "localhost",
 [Parameter(Mandatory=$true)][string]$DataDirectory,
 [string]$OutputDirectory = ".\\vamcity-inventory",
 [Parameter(Mandatory=$true)][string]$ExpectedServerName,
 [Parameter(Mandatory=$true)][ValidateSet("I_CONFIRM_THIS_IS_AN_ISOLATED_NON_PRODUCTION_SQL_SERVER")][string]$ConfirmIsolatedInstance,
 [string]$ExpectedBackupSha256 = "c8476b9c1b9d29e707ece4b69d611758072764c2c6ed333ffb70e92e5a3b768f"
)
$ErrorActionPreference = "Stop"
Set-StrictMode -Version Latest
function QL([string]$v) { "N'" + $v.Replace("'","''") + "'" }
function QI([string]$v) { "[" + $v.Replace("]","]]") + "]" }
if (-not (Test-Path -LiteralPath $BackupPath -PathType Leaf)) { throw "Backup file not found: $BackupPath" }
if (-not (Get-Command Invoke-Sqlcmd -ErrorAction SilentlyContinue)) { throw "SqlServer PowerShell module / Invoke-Sqlcmd is required. No database was changed." }

$backup = (Resolve-Path -LiteralPath $BackupPath).Path
$actualHash = (Get-FileHash -LiteralPath $backup -Algorithm SHA256).Hash.ToLowerInvariant()
if ($actualHash -ne $ExpectedBackupSha256.ToLowerInvariant()) {
 throw "Backup SHA256 mismatch. Expected $ExpectedBackupSha256, received $actualHash. No database was changed."
}

$serverInfo = Invoke-Sqlcmd -ServerInstance $SqlInstance -Database master -Query @"
SELECT CONVERT(nvarchar(128), SERVERPROPERTY('ServerName')) AS server_name,
       CAST(SERVERPROPERTY('ProductMajorVersion') AS int) AS major_version;
"@ -ErrorAction Stop
if ([string]$serverInfo.server_name -ne $ExpectedServerName) {
 throw "SQL Server identity mismatch. Expected '$ExpectedServerName', received '$($serverInfo.server_name)'. No database was changed."
}
if ([int]$serverInfo.major_version -lt 15) {
 throw "SQL Server 2019 or newer is required for this SQL Server 2019 backup. No database was changed."
}

$backupSql = QL $backup
$header = Invoke-Sqlcmd -ServerInstance $SqlInstance -Database master -Query ("RESTORE HEADERONLY FROM DISK = " + $backupSql + ";") -QueryTimeout 0 -MaxCharLength 2147483647 -ErrorAction Stop
if (-not $header -or [string]$header[0].DatabaseName -ne "vamcityc_transferDb") {
 throw "Backup header does not identify the expected source database vamcityc_transferDb. No database was changed."
}
$verify = Invoke-Sqlcmd -ServerInstance $SqlInstance -Database master -Query ("RESTORE VERIFYONLY FROM DISK = " + $backupSql + ";") -QueryTimeout 0 -MaxCharLength 2147483647 -ErrorAction Stop

New-Item -ItemType Directory -Path $DataDirectory -Force | Out-Null
New-Item -ItemType Directory -Path $OutputDirectory -Force | Out-Null
$stamp = Get-Date -Format "yyyyMMdd_HHmmss"
$dbName = "vamcityc_inventory_$stamp"
$exists = Invoke-Sqlcmd -ServerInstance $SqlInstance -Database master -Query ("SELECT DB_ID(" + (QL $dbName) + ") AS database_id;") -ErrorAction Stop
if ($null -ne $exists.database_id) { throw "Target database already exists. Refusing overwrite: $dbName" }
$safetyGate = Join-Path $PSScriptRoot "restore-safety.sql"
if (-not (Test-Path -LiteralPath $safetyGate -PathType Leaf)) { throw "Restore safety gate is missing: $safetyGate" }
Invoke-Sqlcmd -ServerInstance $SqlInstance -Database master -InputFile $safetyGate -Variable @("DatabaseName=$dbName") -ErrorAction Stop | Out-Null
$fileRows = Invoke-Sqlcmd -ServerInstance $SqlInstance -Database master -Query ("RESTORE FILELISTONLY FROM DISK = " + $backupSql + ";") -QueryTimeout 0 -MaxCharLength 2147483647 -ErrorAction Stop
if (-not $fileRows) { throw "RESTORE FILELISTONLY returned no files." }
$moves = @()
$dataIndex = 0
$logIndex = 0
foreach ($f in $fileRows) {
 $logical = [string]$f.LogicalName
 $type = [string]$f.Type
 if ($type -eq "L") {
  $logIndex++; $dest = Join-Path $DataDirectory ("{0}_{1}.ldf" -f $dbName,$logIndex)
 } elseif ($type -in @("D","F")) {
  $dataIndex++; $ext = if ($dataIndex -eq 1) { ".mdf" } else { ".ndf" }
  $dest = Join-Path $DataDirectory ("{0}_{1}{2}" -f $dbName,$dataIndex,$ext)
 } else { throw "Unsupported backup file type '$type' for '$logical'. Refusing partial restore." }
 $moves += "MOVE $(QL $logical) TO $(QL $dest)"
}
$restore = "RESTORE DATABASE $(QI $dbName) FROM DISK = $backupSql WITH " + ($moves -join ", ") + ", RECOVERY, STATS = 5;"
Invoke-Sqlcmd -ServerInstance $SqlInstance -Database master -Query $restore -QueryTimeout 0 -MaxCharLength 2147483647 -ErrorAction Stop | Out-Null
$sql = Get-Content -LiteralPath (Join-Path $PSScriptRoot "inventory.sql") -Raw
$result = Invoke-Sqlcmd -ServerInstance $SqlInstance -Database $dbName -Query $sql -QueryTimeout 0 -MaxCharLength 2147483647 -ErrorAction Stop
$json = [string]$result.inventory_json
if ([string]::IsNullOrWhiteSpace($json)) { throw "Inventory query returned empty JSON." }
$parsed = $json | ConvertFrom-Json
$out = Join-Path $OutputDirectory "$dbName.inventory.json"
[System.IO.File]::WriteAllText($out, ($parsed | ConvertTo-Json -Depth 100), [System.Text.UTF8Encoding]::new($false))
$validator = Join-Path $PSScriptRoot "validate-inventory.ps1"
if (-not (Test-Path -LiteralPath $validator -PathType Leaf)) {
 throw "Inventory validator is missing: $validator. Database remains isolated for manual review."
}
$validation = Join-Path $OutputDirectory "$dbName.validation.json"
& $validator -InventoryPath $out -ReportPath $validation
[pscustomobject]@{
 Database=$dbName
 Server=$serverInfo.server_name
 ServerMajorVersion=$serverInfo.major_version
 BackupSha256=$actualHash
 Inventory=(Resolve-Path $out).Path
 Validation=(Resolve-Path $validation).Path
 Tables=@($parsed.tables).Count
 ForeignKeys=@($parsed.foreign_keys).Count
 Views=@($parsed.views).Count
 ProgrammableObjects=@($parsed.programmable_objects).Count
 Status="RESTORED_AND_INVENTORY_VALIDATED_IN_ISOLATION"
} | Format-List
