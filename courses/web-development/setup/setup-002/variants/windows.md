Příkazy zadej do PowerShellu. Nic neinstalují ani nemění a nepotřebují správce.

**Který systém a jaký procesor**

```powershell
[System.Environment]::OSVersion.VersionString
$env:PROCESSOR_ARCHITECTURE
```

**Je PHP nainstalované?**

```powershell
Get-Command php -ErrorAction SilentlyContinue
```

**Správce balíčků**

```powershell
winget --version
```

**Které porty někdo používá**

```powershell
Get-NetTCPConnection -State Listen | Sort-Object LocalPort | Select-Object LocalAddress, LocalPort
```
