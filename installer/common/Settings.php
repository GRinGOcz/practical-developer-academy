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
        $value = $this->value('PDA_PORT');
        if ($value === null || preg_match('/^\d{1,5}\s*$/D', $value) !== 1) {
            return null;
        }
        $port = (int) $value;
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

    /** As in Docker Compose, the last line of a repeated key wins. */
    public function value(string $key): ?string
    {
        $contents = is_file($this->path) ? (string) file_get_contents($this->path) : '';
        $line = '/^' . preg_quote($key, '/') . "=(?:'([^'\r\n]*)'|([^\r\n]*))\r?$/m";
        if (preg_match_all($line, $contents, $matches, PREG_SET_ORDER) < 1) {
            return null;
        }
        $last = $matches[count($matches) - 1];

        return $last[2] ?? $last[1];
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
