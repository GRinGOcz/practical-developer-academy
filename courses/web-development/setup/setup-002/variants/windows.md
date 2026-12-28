Příkazy zadej do PowerShellu. Nic neinstalují ani nemění a nepotřebují správce.

**Který systém a jaký procesor**

```powershell
[System.Environment]::OSVersion.VersionString
$env:PROCESSOR_ARCHITECTURE
```

`AMD64` je běžný procesor Intel nebo AMD, `ARM64` je ARM.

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
