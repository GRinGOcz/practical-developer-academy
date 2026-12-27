# Sourced by the Linux and macOS installers. POSIX sh only.
pda_root=$(CDPATH= cd -- "$pda_installer_dir/../.." && pwd) || exit 1

if ! command -v php >/dev/null 2>&1; then
    echo "Chybí PHP 8.4 nebo novější." >&2
    echo "Nainstalujte ho správcem balíčků svého systému (návod: https://www.php.net/manual/cs/install.php)" >&2
    echo "a spusťte instalaci znovu. Instalátor sám nic do systému neinstaluje." >&2
    exit 1
fi

if ! php -r 'exit(PHP_VERSION_ID >= 80401 ? 0 : 1);'; then
    echo "Nainstalované PHP je příliš staré, je potřeba 8.4.1 nebo novější." >&2
    exit 1
fi

exec php "$pda_root/bin/pda" install
