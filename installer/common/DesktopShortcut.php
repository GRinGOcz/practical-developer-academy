<?php

declare(strict_types=1);

namespace Pda\Installer;

/** Linux application menu entry (freedesktop.org Desktop Entry Specification). */
final class DesktopShortcut
{
    /** @param array<string, string> $env */
    public static function path(array $env): ?string
    {
        $base = $env['XDG_DATA_HOME'] ?? '';
        if ($base === '') {
            $home = $env['HOME'] ?? '';
            $base = $home === '' ? '' : $home . '/.local/share';
        }

        return $base === '' ? null : $base . '/applications/practical-developer-academy.desktop';
    }

    public static function contents(string $phpBinary, string $rootDir): string
    {
        return "[Desktop Entry]\nType=Application\nName=Practical Developer Academy\n"
            . 'Exec=' . self::quote($phpBinary) . ' ' . self::quote($rootDir . '/bin/pda') . " open\n"
            . "Terminal=false\nCategories=Education;\n";
    }

    /** Quoting for an Exec argument, followed by the escaping of the value as a whole. */
    private static function quote(string $argument): string
    {
        $quoted = '"' . addcslashes($argument, '"`$\\') . '"';

        return str_replace(['\\', '%'], ['\\\\', '%%'], $quoted);
    }
}
