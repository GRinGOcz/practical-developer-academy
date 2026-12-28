# Runs the Windows instructions of lessons 00.03 to 00.09 (without the database ones) on a throwaway machine (CI) and checks the result.
# The XAMPP installer is run unattended; a student clicks through it instead.
$ErrorActionPreference = "Stop"
$ProgressPreference = "SilentlyContinue"
$version = "8.4.29"
$url = "https://downloads.sourceforge.net/project/xampp/XAMPP%20Windows/$version/xampp-windows-x64-$version-0-VS17-installer.exe"
$installer = Join-Path $env:RUNNER_TEMP "xampp.exe"
& curl.exe -fsSL -A generic-client -o $installer $url
if ($LASTEXITCODE -ne 0) { throw "Download failed" }
Start-Process -Wait $installer -ArgumentList "--mode", "unattended", "--unattendedmodeui", "none"

function Invoke-Lesson($id) {
    $lesson = Get-Content -Raw "courses\web-development\setup\$id\variants\windows.md"
    foreach ($block in [regex]::Matches($lesson, '(?ms)^```powershell\r?\n(.*?)^```')) {
        foreach ($command in $block.Groups[1].Value -split "`r?`n" | Where-Object { $_ }) {
            Write-Host "$id > $command"
            $global:LASTEXITCODE = 0
            Invoke-Expression $command
            if ($LASTEXITCODE -ne 0) { throw "$id command failed: $command" }
        }
    }
}

Invoke-Lesson "setup-003"

Copy-Item "courses\web-development\setup\setup-003\starter\index.php" C:\xampp\htdocs\vizitka\
$apache = Start-Process -PassThru C:\xampp\apache\bin\httpd.exe
Start-Sleep 5
$page = & curl.exe -fsS http://127.0.0.1:8008/vizitka/
$open = Get-NetTCPConnection -State Listen -OwningProcess (Get-Process httpd).Id |
    Where-Object { $_.LocalAddress -ne "127.0.0.1" }
Stop-Process -Name httpd -Force
if (($page -join "`n") -notmatch "PHP 8\.") { throw "PHP did not run: $page" }
if ($open) { throw "Apache listens beyond this computer: $($open | Out-String)" }
Invoke-Lesson "setup-004"
Invoke-Lesson "setup-005"
Set-Content C:\xampp\dilna\index.php '<?php echo "dilna ", PHP_VERSION;'
$apache = Start-Process -PassThru C:\xampp\apache\bin\httpd.exe
Start-Sleep 5
$page = & curl.exe -fsS http://127.0.0.1:8008/
Stop-Process -Name httpd -Force
if (($page -join "`n") -notmatch "dilna 8\.") { throw "Lesson 00.05 page wrong: $page" }
# 00.08: the virtual hosts are an Apache block the student pastes into a file.
$text = Get-Content -Raw "courses\web-development\setup\setup-008\variants\windows.md"
$vhosts = [regex]::Match($text, '(?ms)^```apache\r?\n(.*?)^```').Groups[1].Value
Add-Content C:\xampp\apache\conf\extra\httpd-vhosts.conf $vhosts
Invoke-Lesson "setup-008"
Set-Content C:\xampp\dilna-web\public\index.php '<?php echo ini_get("date.timezone"), " ", getenv("APP_ENV");'
Set-Content C:\xampp\kavarna-web\public\index.php '<?php echo "kavarna";'
$apache = Start-Process -PassThru C:\xampp\apache\bin\httpd.exe
Start-Sleep 5
$dilna = & curl.exe -fsS http://dilna.test:8008/
$kavarna = & curl.exe -fsS http://kavarna.test:8008/
Invoke-Lesson "setup-009"
Stop-Process -Name httpd -Force
if ("$dilna" -ne "Europe/Prague development" -or "$kavarna" -ne "kavarna") { throw "Lesson 00.08 wrong: $dilna / $kavarna" }
Write-Host "ok"
