$ErrorActionPreference = 'Stop'
$php = Get-Command php -CommandType Application -ErrorAction SilentlyContinue
if ($php) {
    $phpPath = $php.Source
} else {
    $phpPath = 'C:\xampp\php\php.exe'
}

$securePassword = Read-Host 'Contrasena local para jimmyferc10@gmail.com' -AsSecureString
$passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePassword)
$previousPassword = [Environment]::GetEnvironmentVariable('ADMIN_INITIAL_PASSWORD', 'Process')
try {
    $env:ADMIN_INITIAL_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
    & $phpPath (Join-Path $PSScriptRoot 'bootstrap-admin.php')
    $result = $LASTEXITCODE
} finally {
    [Environment]::SetEnvironmentVariable('ADMIN_INITIAL_PASSWORD', $previousPassword, 'Process')
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
    $securePassword.Dispose()
}
exit $result
