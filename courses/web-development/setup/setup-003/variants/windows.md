Na Windows použijeme **XAMPP**: jeden instalátor s Apache i PHP.

**0. Máš už na počítači webový server?**

```powershell
Test-Path C:\xampp
Get-Service Apache*, W3SVC -ErrorAction SilentlyContinue
Get-NetTCPConnection -State Listen -LocalPort 80, 8008 -ErrorAction SilentlyContinue
```

Pokud první příkaz vypíše `True` nebo další dva něco najdou a server jsi nenainstaloval(a) kvůli tomuto postupu, **tady skonči**.
Postup mění port i nastavení serveru a návrat ho odinstaluje. Lekci přeskoč a pokračuj se cvičným serverem akademie.

**1. Stažení a instalace**

Stáhni XAMPP s **PHP 8.4 nebo novějším** z oficiální stránky <https://www.apachefriends.org/download.html>.
U každé verze je tam kontrolní součet SHA-256. Porovnej ho se staženým souborem (název si uprav):

```text
Get-FileHash .\xampp-windows-x64-8.4.29-0-VS17-installer.exe -Algorithm SHA256
```

Spusť instalátor, nech zaškrtnuté jen **Apache** a **PHP** a instaluj do `C:\xampp`.

**2. Server jen pro tento počítač, port 8008**

Bez této úpravy by Apache poslouchal na všech síťových rozhraních a viděli by ho i ostatní v síti.
Příkazy zadej do PowerShellu:

```powershell
if (-not (Test-Path C:\xampp\apache\conf\httpd.conf.zaloha)) { Copy-Item C:\xampp\apache\conf\httpd.conf C:\xampp\apache\conf\httpd.conf.zaloha }
(Get-Content C:\xampp\apache\conf\httpd.conf) -replace '^Listen 80$', 'Listen 127.0.0.1:8008' | Set-Content C:\xampp\apache\conf\httpd.conf
(Get-Content C:\xampp\apache\conf\extra\httpd-ssl.conf) -replace '^Listen 443$', 'Listen 127.0.0.1:8443' | Set-Content C:\xampp\apache\conf\extra\httpd-ssl.conf
C:\xampp\apache\bin\httpd.exe -t
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

Poslední příkaz zkontroluje konfiguraci a má odpovědět `Syntax OK`.

**3. Složka webu**

```powershell
New-Item -ItemType Directory -Force C:\xampp\htdocs\vizitka
```

Zkopíruj do ní svůj `index.php` z pracovní složky lekce 00.03.

**4. Spuštění**

Otevři **XAMPP Control Panel** a u Apache stiskni **Start**. Kdyby se Windows ptaly na přístup přes
firewall, veřejné sítě nepovoluj. Otevři <http://127.0.0.1:8008/vizitka/>.

**5. Zastavení**

V Control Panelu stiskni u Apache **Stop**.

**Návrat do původního stavu:** XAMPP, který jsi nainstaloval(a) v tomto postupu, odinstaluješ v Nastavení, v seznamu aplikací.
