<?php

declare(strict_types=1);

namespace Pda\Http;

use Pda\Infrastructure\Directory;
use RuntimeException;

/**
 * Protects every state-changing request. The token is a secret of this installation that
 * another web site cannot read; the Origin header, when sent, must match as well.
 * No cookie is used: every local port would share it.
 */
final class Csrf
{
    private ?string $token = null;

    public function __construct(private readonly string $keyFile)
    {
    }

    public function token(): string
    {
        if ($this->token !== null) {
            return $this->token;
        }
        if (!is_file($this->keyFile)) {
            Directory::ensure(dirname($this->keyFile));
            // "x" mode: when two requests race, only one of them creates the key.
            $handle = @fopen($this->keyFile, 'x');
            if ($handle !== false) {
                fwrite($handle, bin2hex(random_bytes(32)));
                fclose($handle);
                chmod($this->keyFile, 0o600);
            }
        }
        $token = is_file($this->keyFile) ? trim((string) file_get_contents($this->keyFile)) : '';
        if (strlen($token) !== 64) {
            throw new RuntimeException('Nelze vytvořit nebo přečíst klíč pro ochranu formulářů.');
        }

        return $this->token = $token;
    }

    public function verify(Request $request): void
    {
        $token = $request->post['token'] ?? null;
        $sameOrigin = $request->origin === null || $request->origin === 'http://' . $request->host;
        if (!$sameOrigin || !is_string($token) || !hash_equals($this->token(), $token)) {
            throw new HttpError(403);
        }
    }
}
