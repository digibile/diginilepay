[CmdletBinding()]
param(
  [string]$OutputDirectory = ".\\vamcity-recipient-key",
  [string]$KeyName = "vamcity-inventory-recipient"
)
$ErrorActionPreference = "Stop"
Set-StrictMode -Version Latest
if ($KeyName -notmatch '^[a-zA-Z0-9_-]{1,48}$') { throw "KeyName may contain only letters, digits, underscore and hyphen." }
New-Item -ItemType Directory -Path $OutputDirectory -Force | Out-Null
$privatePath = Join-Path $OutputDirectory "$KeyName.private.pem"
$publicPath = Join-Path $OutputDirectory "$KeyName.public.pem"
if ((Test-Path -LiteralPath $privatePath) -or (Test-Path -LiteralPath $publicPath)) {
  throw "Refusing to overwrite an existing key. Choose a new directory or key name."
}
$rsa = [Security.Cryptography.RSA]::Create(3072)
try {
  $privatePem = $rsa.ExportPkcs8PrivateKeyPem()
  $publicPem = $rsa.ExportSubjectPublicKeyInfoPem()
  [IO.File]::WriteAllText([IO.Path]::GetFullPath($privatePath),$privatePem,[Text.UTF8Encoding]::new($false))
  [IO.File]::WriteAllText([IO.Path]::GetFullPath($publicPath),$publicPem,[Text.UTF8Encoding]::new($false))
} finally { $rsa.Dispose() }
if ($IsWindows) {
  $acl = Get-Acl -LiteralPath $privatePath
  $acl.SetAccessRuleProtection($true,$false)
  $identity = [Security.Principal.WindowsIdentity]::GetCurrent().Name
  $rule = [Security.AccessControl.FileSystemAccessRule]::new($identity,"FullControl","Allow")
  $acl.SetAccessRule($rule)
  Set-Acl -LiteralPath $privatePath -AclObject $acl
} elseif ($IsLinux -or $IsMacOS) {
  chmod 600 $privatePath
}
[pscustomobject]@{
  private_key_path=(Resolve-Path $privatePath).Path
  public_key_path=(Resolve-Path $publicPath).Path
  private_key_uploaded=$false
  public_key_bits=3072
} | Format-List
Write-Host "Keep the PRIVATE key only on your own device. Never add it to GitHub, the repository, or the Actions variable."
Write-Host "Set repository variable VAMCITY_INVENTORY_RSA_PUBLIC_KEY_B64 to the Base64-encoded contents of the PUBLIC PEM file."
