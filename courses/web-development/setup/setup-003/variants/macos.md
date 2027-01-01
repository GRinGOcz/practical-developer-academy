Na macOS použijeme **Homebrew**, správce balíčků, který není součástí systému. Pokud příkaz
`command -v brew` z lekce 00.02 nic nevypsal, nainstaluj ho nejdřív: ze stránky posledního vydání
<https://github.com/Homebrew/brew/releases/latest> stáhni soubor s koncovkou `.pkg` a spusť ho poklepáním.
Web <https://brew.sh> nabízí i příkaz, který stáhne skript a rovnou ho spustí. Lekce 00.02 před takovými
příkazy varuje, proto používáme instalační balíček. Po instalaci otevři nové okno terminálu; když příkaz
`brew` pořád chybí, proveď řádky, které vypsal instalátor nebo které jsou v části *Next steps* na
<https://docs.brew.sh/Installation>.
Příkazy zadávej bez `sudo`.

**0. Máš už na počítači webový server?**

```sh
brew list --versions httpd nginx || true
lsof -nP -iTCP -sTCP:LISTEN | grep -E ':(80|8008|8080) ' || true
```

Pokud něco z toho vypíše program nebo obsazený port a server jsi nenainstaloval(a) kvůli tomuto postupu, **tady skonči**.
Postup mu mění port i nastavení a návrat ho odinstaluje. Lekci přeskoč a pokračuj se cvičným serverem akademie.

**1. Instalace**

```sh
brew install php httpd
```

**2. Server jen pro tento počítač, port 8008, a zapnutí PHP**

Uprav konfiguraci jen jednou. Nejdřív se uloží záloha. Celý blok zadej do stejného okna terminálu.

```sh
conf="$(brew --prefix)/etc/httpd/httpd.conf"
test -e "$conf.zaloha" || cp "$conf" "$conf.zaloha"
sed -i '' 's/^Listen 8080$/Listen 127.0.0.1:8008/' "$conf"
grep -q '^LoadModule php_module' "$conf" || printf 'LoadModule php_module %s/opt/php/lib/httpd/modules/libphp.so\n<FilesMatch \\.php$>\n    SetHandler application/x-httpd-php\n</FilesMatch>\nDirectoryIndex index.php index.html\n' "$(brew --prefix)" >> "$conf"
"$(brew --prefix)/bin/apachectl" configtest
```

Záloha vznikne jen napoprvé, při opakování bloku se nepřepíše.

Poslední příkaz má odpovědět `Syntax OK`. Celá cesta je tu proto, že macOS má i vlastní Apache.

**3. Složka webu**

```sh
mkdir -p "$(brew --prefix)/var/www/vizitka"
```

Zkopíruj do ní svůj `index.php`, například `cp index.php "$(brew --prefix)/var/www/vizitka/"` spuštěné
v pracovní složce.

**4. Spuštění**

```sh
brew services start httpd
```

Otevři <http://127.0.0.1:8008/vizitka/>.

**5. Zastavení**

```sh
brew services stop httpd
```

**Návrat do původního stavu:** `brew uninstall httpd php`. Odinstaluj jen to, co jsi nainstaloval(a) v tomto postupu, PHP z dřívějška z příkazu vynech.
