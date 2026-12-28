Navazuje na XAMPP z lekcí 00.03 a 00.05. Příkazy zadej do PowerShellu **spuštěného jako správce**, soubor
`hosts` jinak upravit nejde.

**1. Složky dvou webů**

```powershell
New-Item -ItemType Directory -Force C:\xampp\dilna-web\public
New-Item -ItemType Directory -Force C:\xampp\kavarna-web\public
```

Do `public` patří `index.php`, o úroveň výš `firma.php`.

**2. Dva virtuální weby**

Na konec souboru `C:\xampp\apache\conf\extra\httpd-vhosts.conf` vlož:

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
Add-Content C:\xampp\php\php.ini "`ndate.timezone=Europe/Prague`ndisplay_errors=On"
Copy-Item C:\Windows\System32\drivers\etc\hosts C:\Windows\System32\drivers\etc\hosts.zaloha
Add-Content C:\Windows\System32\drivers\etc\hosts "`n127.0.0.1 dilna.test kavarna.test"
C:\xampp\apache\bin\httpd.exe -t
```

V XAMPP Control Panelu Apache zastav a spusť. Otevři <http://dilna.test:8008/> a <http://kavarna.test:8008/>.

**Návrat:** obnov `hosts` ze zálohy a přidané bloky z obou souborů smaž.
