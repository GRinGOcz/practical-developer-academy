# Practical Developer Academy - instalace na Windows.
# Spusteni: powershell -ExecutionPolicy Bypass -File installer\windows\install.ps1
# PDA_PHP=bundled ignoruje systemove PHP, PDA_ASSUME_YES=1 preskoci dotaz.
$ErrorActionPreference = "Stop"
$root = Split-Path -Parent (Split-Path -Parent $PSScriptRoot)
$check = 'exit(PHP_VERSION_ID >= 80401 && extension_loaded(\"dom\") && extension_loaded(\"mbstring\") && extension_loaded(\"tokenizer\") ? 0 : 1);'

function Test-Php($path) {
    try { & $path -r $check *> $null } catch { return $false }
    return $LASTEXITCODE -eq 0
}

function Install-BundledPhp {
    $line = Get-Content (Join-Path $root "installer\common\php-runtime.txt") |
        Where-Object { $_ -like "windows-x64 *" }
    $parts = $line -split " "
    $sum = $parts[1]
    $urls = $parts[2..($parts.Length - 1)]
    $cache = Join-Path $root "installer\runtime"
    $archive = Join-Path $cache ($urls[0] -split "/")[-1]

    if (-not (Test-Path $archive)) {
        Write-Host "Na tomto pocitaci neni PHP 8.4 s potrebnymi rozsirenimi."
        Write-Host "Instalator muze stahnout samostatne PHP jen pro akademii (asi 35 MB):"
        Write-Host "  $($urls[0])"
        Write-Host "Ulozi ho do slozky akademie, do systemu nic neinstaluje."
        if ($env:PDA_ASSUME_YES -ne "1" -and (Read-Host "Stahnout? [a/N]") -notmatch '^(a|ano)$') {
            throw "Bez PHP nelze pokracovat."
        }
        New-Item -ItemType Directory -Force $cache | Out-Null
        [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
        $ProgressPreference = "SilentlyContinue"
        foreach ($url in $urls) {
            try {
                Invoke-WebRequest -UseBasicParsing -UserAgent "generic-client" -Uri $url -OutFile "$archive.part"
                Move-Item -Force "$archive.part" $archive
                break
            } catch {
                Write-Host "Stazeni se nepodarilo: $url"
            }
        }
        if (-not (Test-Path $archive)) { throw "PHP se nepodarilo stahnout. Ulozte ho rucne jako $archive" }
    }

    if ((Get-FileHash -Algorithm SHA256 $archive).Hash -ne $sum) {
        throw "Kontrolni soucet nesouhlasi. Smazte soubor a spustte instalaci znovu: $archive"
    }

    $target = Join-Path $root "runtime\php"
    Expand-Archive -Force -Path $archive -DestinationPath $target
    Set-Content -Encoding ascii (Join-Path $target "php.ini") "extension_dir=`"ext`"`r`nextension=mbstring"
}

$bundled = Join-Path $root "runtime\php\php.exe"
$system = Get-Command php -ErrorAction SilentlyContinue

if ((Test-Path $bundled) -and (Test-Php $bundled)) {
    $php = $bundled
} elseif ($env:PDA_PHP -ne "bundled" -and $system -and (Test-Php $system.Source)) {
    $php = $system.Source
} else {
    Install-BundledPhp
    $php = $bundled
    if (-not (Test-Php $php)) {
        Write-Host "Stazene PHP se nespustilo. Obvykle chybi Microsoft Visual C++ Redistributable."
        Write-Host "Nainstalujte ho (vyzaduje spravce) z https://aka.ms/vs/17/release/vc_redist.x64.exe"
        Write-Host "a spustte instalaci znovu."
        exit 1
    }
}

# Pouziva CI ke kontrole pripravy PHP tam, kde nebezi linuxove kontejnery.
if ($env:PDA_BOOTSTRAP_ONLY -eq "1") {
    & $php -r 'echo PHP_VERSION, \" \", PHP_BINARY, PHP_EOL;'
    exit $LASTEXITCODE
}

& $php (Join-Path $root "bin\pda") install
exit $LASTEXITCODE
