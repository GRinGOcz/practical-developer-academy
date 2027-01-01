Volba `-Syu` nejdřív aktualizuje celý systém. Na Archu a příbuzných se balíčky bez aktualizace neinstalují. Úpravy konfigurace proveď jen jednou, proto si nejdřív děláme zálohu.

**0. Máš už na počítači webový server?**

```sh
pacman -Qq apache nginx 2>/dev/null
ss -tln | grep -E ':(80|8008) '
```

Pokud něco z toho vypíše program nebo obsazený port a server jsi nenainstaloval(a) kvůli tomuto postupu, **tady skonči**.
Postup mu mění port i nastavení a návrat ho odinstaluje. Lekci přeskoč a pokračuj se cvičným serverem akademie.

**1. Instalace**

```sh
sudo pacman -Syu --needed apache php php-apache
```

**2. Server jen pro tento počítač, port 8008**

Bez této úpravy by Apache poslouchal na všech síťových rozhraních a viděli by ho i ostatní v síti.

```sh
test -e /etc/httpd/conf/httpd.conf.zaloha || sudo cp /etc/httpd/conf/httpd.conf /etc/httpd/conf/httpd.conf.zaloha
sudo sed -i 's/^Listen 80$/Listen 127.0.0.1:8008/' /etc/httpd/conf/httpd.conf
sudo sed -i 's/^LoadModule mpm_event_module/#LoadModule mpm_event_module/' /etc/httpd/conf/httpd.conf
sudo sed -i 's/^#LoadModule mpm_prefork_module/LoadModule mpm_prefork_module/' /etc/httpd/conf/httpd.conf
grep -q '^LoadModule php_module' /etc/httpd/conf/httpd.conf || printf 'LoadModule php_module modules/libphp.so\nInclude conf/extra/php_module.conf\n' | sudo tee -a /etc/httpd/conf/httpd.conf
sudo apachectl configtest
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

**3. Složka webu, do které smíš zapisovat**

```sh
sudo install -d -o "$USER" /srv/http/vizitka
```

Zkopíruj do ní svůj `index.php` z pracovní složky lekce 00.03, třeba `cp index.php /srv/http/vizitka/` spuštěné v pracovní složce.

**4. Spuštění**

```sh
sudo systemctl start httpd
systemctl status httpd --no-pager
```

Otevři <http://127.0.0.1:8008/vizitka/>.

**5. Zastavení**

```sh
sudo systemctl stop httpd
```

**Návrat do původního stavu:** `sudo pacman -Rs apache php-apache` odinstaluje programy. Udělej to jen s tím, co jsi nainstaloval(a) v tomto postupu, PHP z dřívějška z příkazu vynech. Složku `/srv/http/vizitka` smaž, jen když v ní nic nepotřebuješ.
