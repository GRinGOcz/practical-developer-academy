<?php

declare(strict_types=1);

namespace Pda\Installer;

use RuntimeException;

/** The .env file read by Docker Compose. Existing lines are never rewritten. */
final readonly class Settings
{
    public const DEFAULT_PORT = 8080;

    public function __construct(private string $path)
    {
    }

    public function port(): ?int
    {
        $contents = is_file($this->path) ? (string) file_get_contents($this->path) : '';
        if (preg_match('/^PDA_PORT=(\d{1,5})\s*$/m', $contents, $matches) !== 1) {
            return null;
        }
        $port = (int) $matches[1];
        if ($port < 1024 || $port > 65535) {
            throw new RuntimeException('PDA_PORT v souboru .env musí být číslo od 1024 do 65535.');
        }

        return $port;
    }

    public function savePort(int $port): void
    {
        $this->append('PDA_PORT', (string) $port);
    }

    public function has(string $key): bool
    {
        return $this->value($key) !== null;
    }

    public function value(string $key): ?string
    {
        $contents = is_file($this->path) ? (string) file_get_contents($this->path) : '';
        if (preg_match('/^' . preg_quote($key, '/') . "=(?:'([^'\r\n]*)'|([^\r\n]*))\r?$/m", $contents, $m) !== 1) {
            return null;
        }

        return $m[2] ?? $m[1];
    }

    /** Adds a new line. Single quotes keep spaces, "#" and "$" in paths literal. */
    public function append(string $key, string $value): void
    {
        if (preg_match('/[\'\r\n]/', $value) === 1) {
            throw new RuntimeException("Hodnotu $key nelze zapsat do .env: obsahuje apostrof nebo nový řádek.");
        }
        if (preg_match('/^[A-Za-z0-9]*$/D', $value) !== 1) {
            $value = "'$value'";
        }
        $contents = is_file($this->path) ? (string) file_get_contents($this->path) : '';
        if ($contents !== '' && !str_ends_with($contents, "\n")) {
            $contents .= "\n";
        }
        if (!is_file($this->path)) {
            // The token must never be readable by others, not even for a moment.
            touch($this->path);
            $this->restrict();
        }
        if (file_put_contents($this->path, $contents . "$key=$value\n") === false) {
            throw new RuntimeException('Nelze zapsat soubor .env. Zkontrolujte oprávnění k adresáři aplikace.');
        }
    }

    /** Only the owner may read the file: it holds the runner token. Windows keeps its own rights. */
    public function restrict(): void
    {
        if (is_file($this->path)) {
            @chmod($this->path, 0o600);
        }
    }
}
