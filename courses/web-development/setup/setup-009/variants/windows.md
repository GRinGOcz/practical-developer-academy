**Logy serveru a PHP**

```powershell
Get-Content C:\xampp\apache\logs\error.log -Tail 20
```

Chyby PHP jsou v `C:\xampp\php\logs\php_error_log`, soubor vznikne až s první chybou.

**Kdo čeká na portech**

```powershell
Get-NetTCPConnection -State Listen | Sort-Object LocalPort | Select-Object LocalPort, OwningProcess
Get-Process httpd -ErrorAction SilentlyContinue
```

Číslo ve sloupci `OwningProcess` je číslo programu, porovnej ho se sloupcem `Id` druhého příkazu.

**Zapnutá rozšíření PHP**

```powershell
C:\xampp\php\php.exe -m
```
