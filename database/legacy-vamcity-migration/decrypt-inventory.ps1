[CmdletBinding()]
param(
  [Parameter(Mandatory=$true)][string]$EncryptedBundlePath,
  [Parameter(Mandatory=$true)][string]$RsaPrivateKeyPemPath,
  [string]$OutputDirectory = ".\\decrypted-vamcity-inventory"
)
$ErrorActionPreference = "Stop"
Set-StrictMode -Version Latest
if (-not (Test-Path -LiteralPath $EncryptedBundlePath -PathType Leaf)) { throw "Encrypted bundle not found." }
if (-not (Test-Path -LiteralPath $RsaPrivateKeyPemPath -PathType Leaf)) { throw "RSA private key file not found." }
$envlp = Get-Content -LiteralPath $EncryptedBundlePath -Raw -Encoding UTF8 | ConvertFrom-Json
if ($envlp.format -ne "diginilepay-vamcity-encrypted-inventory-v1" -or
    $envlp.encryption -ne "AES-256-GCM" -or $envlp.key_wrap -ne "RSA-OAEP-SHA256") {
  throw "Unsupported encrypted inventory envelope."
}
$pem = Get-Content -LiteralPath $RsaPrivateKeyPemPath -Raw -Encoding UTF8
$rsa = [Security.Cryptography.RSA]::Create()
try {
  $rsa.ImportFromPem($pem)
  $key = $rsa.Decrypt([Convert]::FromBase64String($envlp.wrapped_key),[Security.Cryptography.RSAEncryptionPadding]::OaepSHA256)
} finally { $rsa.Dispose() }
$nonce = [Convert]::FromBase64String($envlp.nonce)
$tag = [Convert]::FromBase64String($envlp.tag)
$cipher = [Convert]::FromBase64String($envlp.ciphertext)
$plain = [byte[]]::new($cipher.Length)
$aes = [Security.Cryptography.AesGcm]::new($key,16)
try { $aes.Decrypt($nonce,$cipher,$tag,$plain,[byte[]]::new(0)) } finally { $aes.Dispose(); [Array]::Clear($key,0,$key.Length) }
$payload = [Text.Encoding]::UTF8.GetString($plain) | ConvertFrom-Json
if ($payload.format -ne "diginilepay-vamcity-inventory-bundle-v1") { throw "Decrypted payload format mismatch." }
New-Item -ItemType Directory -Path $OutputDirectory -Force | Out-Null
$inventory = Join-Path $OutputDirectory "vamcity-source-inventory.json"
$validation = Join-Path $OutputDirectory "vamcity-inventory-validation.json"
[IO.File]::WriteAllText([IO.Path]::GetFullPath($inventory),[string]$payload.inventory_json,[Text.UTF8Encoding]::new($false))
[IO.File]::WriteAllText([IO.Path]::GetFullPath($validation),[string]$payload.validation_json,[Text.UTF8Encoding]::new($false))
[pscustomobject]@{ inventory=$inventory; validation=$validation; note="Inventory metadata only; no source table rows were exported." } | Format-List
