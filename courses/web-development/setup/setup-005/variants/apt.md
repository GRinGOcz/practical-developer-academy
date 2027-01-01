Navazuje na server z lekce 00.03. Konfigurace webu je tady v souboru `/etc/apache2/sites-available/000-default.conf`.

**1. Které moduly jsou zapnuté**

```sh
sudo apache2ctl -M
```

**2. Záloha, nová složka webu a změna nastavení**

```sh
test -e /etc/apache2/sites-available/000-default.conf.pred-dilnou || sudo cp /etc/apache2/sites-available/000-default.conf /etc/apache2/sites-available/000-default.conf.pred-dilnou
sudo install -d -o "$USER" /var/www/dilna
sudo sed -i 's#/var/www/html#/var/www/dilna#g' /etc/apache2/sites-available/000-default.conf
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

Zkopíruj do `/var/www/dilna` svůj `index.php` z pracovní složky této lekce.

**3. Kontrola a načtení nového nastavení**

```sh
sudo apache2ctl configtest
sudo systemctl restart apache2
```

Otevři <http://127.0.0.1:8008/>.

**4. Vyzkoušej si chybu**

Soubory v `/etc` patří správci, proto editor spusť se `sudo`. Když `nano` chybí, nainstaluj ho správcem balíčků.

```text
sudo nano /etc/apache2/sites-available/000-default.conf
```

Najdi řádek `DocumentRoot` (v `nano` hledá Ctrl+W), přepiš slovo na `DocumentRot` a soubor ulož. Uloží se klávesami Ctrl+O a Enter, editor zavře Ctrl+X.
Potom spusť **jen kontrolu** `sudo apache2ctl configtest`, přečti hlášku, vrať správný název a zkontroluj znovu. Server mezitím
nerestartuj.

**Návrat:** `sudo cp /etc/apache2/sites-available/000-default.conf.pred-dilnou /etc/apache2/sites-available/000-default.conf` a server restartuj.
