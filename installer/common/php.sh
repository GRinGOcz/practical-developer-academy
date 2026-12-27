# Finds or prepares a PHP for the academy and stores its path in pda_php. POSIX sh only.
# Expects pda_root. PDA_PHP=bundled ignores the system PHP, PDA_ASSUME_YES=1 skips the question.

pda_php_works() {
    "$1" -r 'exit(PHP_VERSION_ID >= 80401 && extension_loaded("dom") && extension_loaded("mbstring") && extension_loaded("tokenizer") ? 0 : 1);' >/dev/null 2>&1
}

pda_sha256() {
    if command -v sha256sum >/dev/null 2>&1; then
        sha256sum "$1" | cut -d ' ' -f 1
    else
        shasum -a 256 "$1" | cut -d ' ' -f 1
    fi
}

pda_prepare_php() {
    case "$(uname -s)" in
        Linux) pda_os=linux ;;
        Darwin) pda_os=macos ;;
        *) echo "Tento systém instalátor nezná: $(uname -s)" >&2; return 1 ;;
    esac
    case "$(uname -m)" in
        x86_64 | amd64) pda_arch=x86_64 ;;
        aarch64 | arm64) pda_arch=aarch64 ;;
        *) echo "Pro tento procesor přibalené PHP není: $(uname -m). Nainstalujte PHP 8.4." >&2; return 1 ;;
    esac

    pda_line=$(grep "^$pda_os-$pda_arch " "$pda_root/installer/common/php-runtime.txt") || return 1
    pda_sum=$(printf '%s\n' "$pda_line" | cut -d ' ' -f 2)
    pda_url=$(printf '%s\n' "$pda_line" | cut -d ' ' -f 3)
    pda_archive="$pda_root/installer/runtime/${pda_url##*/}"

    if [ ! -f "$pda_archive" ]; then
        echo "Na tomto počítači není PHP 8.4 s potřebnými rozšířeními."
        echo "Instalátor může stáhnout samostatné PHP jen pro akademii (asi 10 MB):"
        echo "  $pda_url"
        echo "Uloží ho do složky akademie, do systému nic neinstaluje."
        if [ "${PDA_ASSUME_YES:-}" != 1 ]; then
            printf 'Stáhnout? [a/N] '
            read -r pda_answer || pda_answer=
            case "$pda_answer" in
                a | A | ano | Ano) ;;
                *) echo "Bez PHP nelze pokračovat." >&2; return 1 ;;
            esac
        fi
        mkdir -p "$pda_root/installer/runtime" || return 1
        if command -v curl >/dev/null 2>&1; then
            curl -fL --retry 2 -A generic-client -o "$pda_archive.part" "$pda_url" || return 1
        elif command -v wget >/dev/null 2>&1; then
            wget -U generic-client -O "$pda_archive.part" "$pda_url" || return 1
        else
            echo "Chybí curl i wget. Stáhněte soubor ručně a uložte ho jako $pda_archive" >&2
            return 1
        fi
        mv "$pda_archive.part" "$pda_archive" || return 1
    fi

    if [ "$(pda_sha256 "$pda_archive")" != "$pda_sum" ]; then
        echo "Kontrolní součet nesouhlasí, soubor nepoužiji: $pda_archive" >&2
        echo "Smažte ho a spusťte instalaci znovu." >&2
        return 1
    fi

    mkdir -p "$pda_root/runtime/php" && tar -xzf "$pda_archive" -C "$pda_root/runtime/php" || return 1
}

pda_find_php() {
    pda_php="$pda_root/runtime/php/php"
    if [ -x "$pda_php" ] && pda_php_works "$pda_php"; then
        return 0
    fi
    if [ "${PDA_PHP:-}" != bundled ] && command -v php >/dev/null 2>&1 && pda_php_works "$(command -v php)"; then
        pda_php=$(command -v php)
        return 0
    fi
    pda_prepare_php || return 1
    pda_php_works "$pda_php" || { echo "Stažené PHP se na tomto počítači nespustilo." >&2; return 1; }
}
