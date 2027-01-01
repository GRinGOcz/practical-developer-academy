Příkaz `a2enmod` zapíná modul Apache, tady modul, který vykonává PHP.

**0. Máš už na počítači webový server?**

```sh
rpm -qa apache2 nginx
ss -tln | grep -E ':(80|8008) '
```

Pokud něco z toho vypíše program nebo obsazený port a server jsi nenainstaloval(a) kvůli tomuto postupu, **tady skonči**.
Postup mu mění port i nastavení a návrat ho odinstaluje. Lekci přeskoč a pokračuj se cvičným serverem akademie.

**1. Instalace**

```sh
sudo zypper install apache2 apache2-mod_php8 php8
```

**2. Server jen pro tento počítač, port 8008**

Bez této úpravy by Apache poslouchal na všech síťových rozhraních a viděli by ho i ostatní v síti.

```sh
test -e /etc/apache2/listen.conf.zaloha || sudo cp /etc/apache2/listen.conf /etc/apache2/listen.conf.zaloha
sudo a2enmod php8
sudo sed -i 's/^Listen 80$/Listen 127.0.0.1:8008/' /etc/apache2/listen.conf
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

**3. Složka webu, do které smíš zapisovat**

```sh
sudo install -d -o "$USER" /srv/www/htdocs/vizitka
```

Zkopíruj do ní svůj `index.php` z pracovní složky lekce 00.03, třeba `cp index.php /srv/www/htdocs/vizitka/` spuštěné v pracovní složce.

**4. Spuštění**

```sh
sudo start_apache2 -t
sudo systemctl start apache2
systemctl status apache2 --no-pager
```

Otevři <http://127.0.0.1:8008/vizitka/>.

**5. Zastavení**

```sh
sudo systemctl stop apache2
```

**Návrat do původního stavu:** `sudo zypper remove apache2 apache2-mod_php8 php8` odinstaluje programy. Udělej to jen s tím, co jsi nainstaloval(a) v tomto postupu, PHP z dřívějška z příkazu vynech. Složku `/srv/www/htdocs/vizitka` smaž, jen když v ní nic nepotřebuješ.
