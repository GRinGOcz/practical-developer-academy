# Sourced by the Linux and macOS installers. POSIX sh only.
pda_root=$(CDPATH= cd -- "$pda_installer_dir/../.." && pwd) || exit 1
. "$pda_root/installer/common/php.sh"

pda_find_php || exit 1

# Used by CI to check the PHP preparation on machines without a Linux container engine.
if [ "${PDA_BOOTSTRAP_ONLY:-}" = 1 ]; then
    exec "$pda_php" -r 'echo PHP_VERSION, " ", PHP_BINARY, PHP_EOL;'
fi

exec "$pda_php" "$pda_root/bin/pda" install
