# Runs the Windows instructions of lesson 00.03 on a throwaway machine (CI) and checks the result.
# The XAMPP installer is run unattended; a student clicks through it instead.
$ErrorActionPreference = "Stop"
$ProgressPreference = "SilentlyContinue"
$version = "8.4.29"
$url = "https://downloads.sourceforge.net/project/xampp/XAMPP%20Windows/$version/xampp-windows-x64-$version-0-VS17-installer.exe"
$installer = Join-Path $env:RUNNER_TEMP "xampp.exe"
& curl.exe -fsSL -A generic-client -o $installer $url
if ($LASTEXITCODE -ne 0) { throw "Download failed" }
Start-Process -Wait $installer -ArgumentList "--mode", "unattended", "--unattendedmodeui", "none"

$lesson = Get-Content -Raw "courses\web-development\setup\setup-003\variants\windows.md"
foreach ($block in [regex]::Matches($lesson, '(?ms)^```powershell\r?\n(.*?)^```')) {
    foreach ($command in $block.Groups[1].Value -split "`r?`n" | Where-Object { $_ }) {
        Write-Host "> $command"
        $global:LASTEXITCODE = 0
        Invoke-Expression $command
        if ($LASTEXITCODE -ne 0) { throw "Command failed: $command" }
    }
}

Copy-Item "courses\web-development\setup\setup-003\starter\index.php" C:\xampp\htdocs\vizitka\
$apache = Start-Process -PassThru C:\xampp\apache\bin\httpd.exe
Start-Sleep 5
$page = & curl.exe -fsS http://127.0.0.1:8008/vizitka/
$open = Get-NetTCPConnection -State Listen -OwningProcess (Get-Process httpd).Id |
    Where-Object { $_.LocalAddress -ne "127.0.0.1" }
Stop-Process -Name httpd -Force
if (($page -join "`n") -notmatch "PHP 8\.") { throw "PHP did not run: $page" }
if ($open) { throw "Apache listens beyond this computer: $($open | Out-String)" }
Write-Host "ok"
