Navazuje na XAMPP z lekce 00.03. Celé nastavení je v `C:\xampp\apache\conf\httpd.conf`.

**1. Které moduly jsou zapnuté**

```powershell
C:\xampp\apache\bin\httpd.exe -M
```

**2. Záloha, nová složka webu a změna nastavení**

```powershell
if (-not (Test-Path C:\xampp\apache\conf\httpd.conf.pred-dilnou)) { Copy-Item C:\xampp\apache\conf\httpd.conf C:\xampp\apache\conf\httpd.conf.pred-dilnou }
New-Item -ItemType Directory -Force C:\xampp\dilna
(Get-Content C:\xampp\apache\conf\httpd.conf) -replace 'C:/xampp/htdocs', 'C:/xampp/dilna' | Set-Content C:\xampp\apache\conf\httpd.conf
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

Zkopíruj do `C:\xampp\dilna` svůj `index.php` z pracovní složky této lekce.

**3. Kontrola**

```powershell
C:\xampp\apache\bin\httpd.exe -t
```

V XAMPP Control Panelu Apache zastav a spusť. Otevři <http://127.0.0.1:8008/>.

**4. Vyzkoušej si chybu**

Otevři konfiguraci v Poznámkovém bloku:

```text
notepad C:\xampp\apache\conf\httpd.conf
```

Najdi řádek `DocumentRoot` (Ctrl+F), přepiš slovo na `DocumentRot` a ulož klávesami Ctrl+S. Potom spusť **jen
kontrolu** `C:\xampp\apache\bin\httpd.exe -t`, přečti hlášku, vrať správný název, ulož a zkontroluj znovu.
Apache mezitím nerestartuj. Když uložení skončí odmítnutím přístupu, spusť Poznámkový blok jako správce.

**Návrat:** zkopíruj zálohu zpět přes `httpd.conf` a Apache restartuj.
