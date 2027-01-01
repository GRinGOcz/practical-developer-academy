Příkazy zadej do PowerShellu. Nic neinstalují ani nemění a nepotřebují správce.

**Který systém a jaký procesor**

```powershell
(Get-CimInstance Win32_OperatingSystem).Caption
$env:PROCESSOR_ARCHITECTURE
```

První příkaz vypíše název, například `Microsoft Windows 11 Pro`. `AMD64` je běžný procesor Intel nebo AMD, `ARM64` je ARM.

**Je PHP nainstalované?**

```powershell
Get-Command php -ErrorAction SilentlyContinue
```

Ukáže, kde PHP leží. Když nevypíše nic, v PATH žádné PHP není. To je v pořádku.

**Správce balíčků**

```powershell
winget --version
```

Správce balíčků Windows se jmenuje `winget`. Příkaz vypíše jeho verzi.

**Které porty někdo používá**

```powershell
Get-NetTCPConnection -State Listen | Sort-Object LocalPort | Select-Object LocalAddress, LocalPort
```

Číslo portu je ve sloupci `LocalPort`.
