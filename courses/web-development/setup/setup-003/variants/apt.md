Apache po instalaci na Debianu a Ubuntu hned běží a spouští se po startu počítače. Když to nechceš, použij `sudo systemctl disable apache2`. Hned po instalaci proto udělej krok 2 a server restartuj.

**0. Máš už na počítači webový server?**

```sh
dpkg -l apache2 nginx 2>/dev/null | grep '^ii'
ss -tln | grep -E ':(80|8008) '
```

Pokud něco z toho vypíše program nebo obsazený port a server jsi nenainstaloval(a) kvůli tomuto postupu, **tady skonči**.
Postup mu mění port i nastavení a návrat ho odinstaluje. Lekci přeskoč a pokračuj se cvičným serverem akademie.

**Nabízí tvůj systém dost nové PHP?**

```sh
sudo apt update
apt-cache policy php
```

Na řádku `Candidate` (v češtině `Kandidát`) je verze, která by se nainstalovala, například `2:8.4+96`. Když za
dvojtečkou není aspoň **8.4**, **nic neinstaluj**: Ubuntu 24.04 a distribuce z něj odvozené nabízejí starší PHP.
Lekci přeskoč a pokračuj se cvičným serverem akademie.

**1. Instalace**

```sh
sudo apt install apache2 libapache2-mod-php
```

**2. Server jen pro tento počítač, port 8008**

Bez této úpravy by Apache poslouchal na všech síťových rozhraních a viděli by ho i ostatní v síti.

```sh
test -e /etc/apache2/ports.conf.zaloha || sudo cp /etc/apache2/ports.conf /etc/apache2/ports.conf.zaloha
test -e /etc/apache2/sites-available/000-default.conf.zaloha || sudo cp /etc/apache2/sites-available/000-default.conf /etc/apache2/sites-available/000-default.conf.zaloha
sudo sed -i 's/^Listen 80$/Listen 127.0.0.1:8008/' /etc/apache2/ports.conf
sudo sed -i 's/<VirtualHost \*:80>/<VirtualHost *:8008>/' /etc/apache2/sites-available/000-default.conf
sudo apache2ctl configtest
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

**3. Složka webu, do které smíš zapisovat**

```sh
sudo install -d -o "$USER" /var/www/html/vizitka
```

Zkopíruj do ní svůj `index.php` z pracovní složky lekce 00.03, třeba `cp index.php /var/www/html/vizitka/` spuštěné v pracovní složce.

**4. Spuštění**

```sh
sudo systemctl restart apache2
systemctl status apache2 --no-pager
```

Otevři <http://127.0.0.1:8008/vizitka/>.

**5. Zastavení**

```sh
sudo systemctl stop apache2
```

**Návrat do původního stavu:** `sudo apt remove apache2 libapache2-mod-php` odinstaluje programy. Udělej to jen s tím, co jsi nainstaloval(a) v tomto postupu, PHP z dřívějška z příkazu vynech. Složku `/var/www/html/vizitka` smaž, jen když v ní nic nepotřebuješ.
