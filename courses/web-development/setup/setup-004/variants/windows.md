PHP je součástí XAMPP, které máš z minulé lekce. Do PATH se samo nepřidává, proto v PowerShellu
použij celou cestu:

```powershell
C:\xampp\php\php.exe -v
C:\xampp\php\php.exe --ini
C:\xampp\php\php.exe -m
```

Ve výpisu `-m` hledej `mbstring`, `PDO` a `pdo_sqlite`. Chceš-li psát jen `php`, přidej složku
`C:\xampp\php` do proměnné PATH: ve Start napiš „proměnné prostředí“, uprav proměnnou **Path** svého
účtu a otevři nový PowerShell.
