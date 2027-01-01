Navazuje na XAMPP z lekcí 00.03 a 00.05. Příkazy zadej do PowerShellu **spuštěného jako správce**, soubor
`hosts` jinak upravit nejde.

**1. Složky dvou webů**

```powershell
New-Item -ItemType Directory -Force C:\xampp\dilna-web\public
New-Item -ItemType Directory -Force C:\xampp\kavarna-web\public
```

Do `public` patří `index.php`, o úroveň výš `firma.php`.

**2. Dva virtuální weby**

Soubor nejdřív zálohuj:

```powershell
if (-not (Test-Path C:\xampp\apache\conf\extra\httpd-vhosts.conf.zaloha)) { Copy-Item C:\xampp\apache\conf\extra\httpd-vhosts.conf C:\xampp\apache\conf\extra\httpd-vhosts.conf.zaloha }
```

Na jeho konec, tedy na konec `C:\xampp\apache\conf\extra\httpd-vhosts.conf`, vlož:

```apache
<VirtualHost *:8008>
    ServerName dilna.test
    DocumentRoot C:/xampp/dilna-web/public
    SetEnv APP_ENV development
    <Directory C:/xampp/dilna-web/public>
        Require all granted
    </Directory>
</VirtualHost>
<VirtualHost *:8008>
    ServerName kavarna.test
    DocumentRoot C:/xampp/kavarna-web/public
    SetEnv APP_ENV development
    <Directory C:/xampp/kavarna-web/public>
        Require all granted
    </Directory>
</VirtualHost>
```

**3. Nastavení PHP, vymyšlené domény a kontrola**

```powershell
if (-not (Test-Path C:\xampp\php\php.ini.zaloha)) { Copy-Item C:\xampp\php\php.ini C:\xampp\php\php.ini.zaloha }
if (-not (Select-String -Quiet '^date\.timezone=Europe/Prague' C:\xampp\php\php.ini)) { Add-Content C:\xampp\php\php.ini "`ndate.timezone=Europe/Prague`ndisplay_errors=On" }
if (-not (Test-Path C:\Windows\System32\drivers\etc\hosts.zaloha)) { Copy-Item C:\Windows\System32\drivers\etc\hosts C:\Windows\System32\drivers\etc\hosts.zaloha }
if (-not (Select-String -Quiet 'dilna\.test' C:\Windows\System32\drivers\etc\hosts)) { Add-Content C:\Windows\System32\drivers\etc\hosts "`n127.0.0.1 dilna.test kavarna.test" }
C:\xampp\apache\bin\httpd.exe -t
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

V XAMPP Control Panelu Apache zastav a spusť. Otevři <http://dilna.test:8008/> a <http://kavarna.test:8008/>.

**Návrat:** ze souboru `hosts` smaž jen řádek `127.0.0.1 dilna.test kavarna.test` (obnova ze zálohy by zahodila i pozdější záznamy)
a přidané bloky z `httpd-vhosts.conf` smaž.
