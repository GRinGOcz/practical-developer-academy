Navazuje na server z lekce 00.03. Konfigurace webu je tady v souboru `/etc/apache2/default-server.conf`.

**1. Které moduly jsou zapnuté**

```sh
sudo start_apache2 -M
```

**2. Záloha, nová složka webu a změna nastavení**

```sh
test -e /etc/apache2/default-server.conf.pred-dilnou || sudo cp /etc/apache2/default-server.conf /etc/apache2/default-server.conf.pred-dilnou
sudo install -d -o "$USER" /srv/www/dilna
sudo sed -i 's#/srv/www/htdocs#/srv/www/dilna#g' /etc/apache2/default-server.conf
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

Zkopíruj do `/srv/www/dilna` svůj `index.php` z pracovní složky této lekce.

**3. Kontrola a načtení nového nastavení**

```sh
sudo start_apache2 -t
sudo systemctl restart apache2
```

Otevři <http://127.0.0.1:8008/>.

**4. Vyzkoušej si chybu**

Soubory v `/etc` patří správci, proto editor spusť se `sudo`. Když `nano` chybí, nainstaluj ho správcem balíčků.

```text
sudo nano /etc/apache2/default-server.conf
```

Najdi řádek `DocumentRoot` (v `nano` hledá Ctrl+W), přepiš slovo na `DocumentRot` a soubor ulož. Uloží se klávesami Ctrl+O a Enter, editor zavře Ctrl+X.
Potom spusť **jen kontrolu** `sudo start_apache2 -t`, přečti hlášku, vrať správný název a zkontroluj znovu. Server mezitím
nerestartuj.

**Návrat:** `sudo cp /etc/apache2/default-server.conf.pred-dilnou /etc/apache2/default-server.conf` a server restartuj.
