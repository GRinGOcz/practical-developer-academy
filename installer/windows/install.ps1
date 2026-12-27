# Practical Developer Academy - instalace na Windows (vyvojarska varianta).
# Spusteni: powershell -ExecutionPolicy Bypass -File installer\windows\install.ps1
$ErrorActionPreference = "Stop"
$root = Split-Path -Parent (Split-Path -Parent $PSScriptRoot)

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    Write-Host "Chybi PHP 8.4 nebo novejsi: https://windows.php.net/download/"
    Write-Host "Po instalaci pridejte PHP do PATH a spustte instalaci znovu."
    exit 1
}

& php (Join-Path $root "bin\pda") install
exit $LASTEXITCODE
