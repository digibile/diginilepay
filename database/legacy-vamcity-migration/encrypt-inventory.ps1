[CmdletBinding()]
param(
  [Parameter(Mandatory=$true)][string]$InventoryPath,
  [Parameter(Mandatory=$true)][string]$ValidationPath,
  [Parameter(Mandatory=$true)][string]$RsaPublicKeyPem,
  [Parameter(Mandatory=$true)][string]$OutputPath
)
$ErrorActionPreference = "Stop"
Set-StrictMode -Version Latest
foreach ($p in @($InventoryPath,$ValidationPath)) {
  if (-not (Test-Path -LiteralPath $p -PathType Leaf)) { throw "Required inventory output missing: $p" }
}
if ([string]::IsNullOrWhiteSpace($RsaPublicKeyPem)) { throw "RSA recipient public key is missing." }

$payload = [ordered]@{
  format = "diginilepay-vamcity-inventory-bundle-v1"
  created_utc = [DateTime]::UtcNow.ToString("o")
  inventory_json = Get-Content -LiteralPath $InventoryPath -Raw -Encoding UTF8
  validation_json = Get-Content -LiteralPath $ValidationPath -Raw -Encoding UTF8
}
$plain = [Text.Encoding]::UTF8.GetBytes(($payload | ConvertTo-Json -Depth 10 -Compress))
$key = [byte[]]::new(32)
$nonce = [byte[]]::new(12)
[Security.Cryptography.RandomNumberGenerator]::Fill($key)
[Security.Cryptography.RandomNumberGenerator]::Fill($nonce)
$cipher = [byte[]]::new($plain.Length)
$tag = [byte[]]::new(16)
$aes = [Security.Cryptography.AesGcm]::new($key,16)
try { $aes.Encrypt($nonce,$plain,$cipher,$tag,[byte[]]::new(0)) } finally { $aes.Dispose() }

$rsa = [Security.Cryptography.RSA]::Create()
try {
  $rsa.ImportFromPem($RsaPublicKeyPem)
  $wrappedKey = $rsa.Encrypt($key,[Security.Cryptography.RSAEncryptionPadding]::OaepSHA256)
} finally { $rsa.Dispose(); [Array]::Clear($key,0,$key.Length) }

$envelope = [ordered]@{
  format = "diginilepay-vamcity-encrypted-inventory-v1"
  encryption = "AES-256-GCM"
  key_wrap = "RSA-OAEP-SHA256"
  wrapped_key = [Convert]::ToBase64String($wrappedKey)
  nonce = [Convert]::ToBase64String($nonce)
  tag = [Convert]::ToBase64String($tag)
  ciphertext = [Convert]::ToBase64String($cipher)
}
[IO.File]::WriteAllText([IO.Path]::GetFullPath($OutputPath),($envelope | ConvertTo-Json -Depth 5),[Text.UTF8Encoding]::new($false))
[pscustomobject]@{ encrypted_file=(Resolve-Path $OutputPath).Path; plaintext_inventory_uploaded=$false; backup_uploaded=$false } | Format-List
