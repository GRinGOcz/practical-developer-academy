<?php

declare(strict_types=1);

namespace Pda\Infrastructure;

/** Resolves relative paths from manifests without ever leaving the given root. */
final class SafePath
{
    /**
     * Returns the real path of an existing file or directory inside $root, or null when the
     * path is not acceptable. Portable ASCII names only; no links, traversal or drive letters.
     *
     * @param string $root a canonical path, as returned by realpath()
     */
    public static function resolve(string $root, mixed $relative): ?string
    {
        if (!is_string($relative) || preg_match('#^[A-Za-z0-9._-]+(/[A-Za-z0-9._-]+)*$#D', $relative) !== 1) {
            return null;
        }

        $current = $root;
        foreach (explode('/', $relative) as $segment) {
            if ($segment === '.' || $segment === '..') {
                return null;
            }
            $current .= DIRECTORY_SEPARATOR . $segment;
            if (is_link($current)) {
                return null;
            }
        }

        $real = realpath($current);

        // A Windows junction is not reported by is_link(), but realpath() resolves it elsewhere.
        return $real !== false && str_starts_with($real, $root . DIRECTORY_SEPARATOR) ? $real : null;
    }
}
