Navazuje na server z Homebrew z lekce 00.03.

**1. Které moduly jsou zapnuté**

```sh
"$(brew --prefix)/bin/apachectl" -M
```

**2. Záloha, nová složka webu a změna nastavení**

```sh
conf="$(brew --prefix)/etc/httpd/httpd.conf"
test -e "$conf.pred-dilnou" || cp "$conf" "$conf.pred-dilnou"
mkdir -p "$(brew --prefix)/var/dilna"
sed -i '' 's#/var/www"#/var/dilna"#g' "$conf"
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

Zkopíruj svůj `index.php` z pracovní složky této lekce do `$(brew --prefix)/var/dilna`.

**3. Kontrola a restart**

```sh
"$(brew --prefix)/bin/apachectl" configtest
brew services restart httpd
```

Otevři <http://127.0.0.1:8008/>.

**4. Vyzkoušej si chybu**

Konfigurace z Homebrew patří tobě, `sudo` nepotřebuješ. Otevři ji v editoru:

```text
nano "$(brew --prefix)/etc/httpd/httpd.conf"
```

Najdi řádek `DocumentRoot` (v `nano` hledá Ctrl+W), přepiš slovo na `DocumentRot` a soubor ulož. Uloží se klávesami Ctrl+O a Enter, editor zavře Ctrl+X.
Potom spusť **jen kontrolu** `"$(brew --prefix)/bin/apachectl" configtest`, přečti hlášku, vrať správný název a
zkontroluj znovu. Server mezitím nerestartuj.

**Návrat:** zkopíruj zálohu zpět přes `httpd.conf` a server restartuj.
