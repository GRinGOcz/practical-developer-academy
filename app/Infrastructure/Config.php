<?php

declare(strict_types=1);

namespace Pda\Infrastructure;

use DateTimeZone;
use InvalidArgumentException;

final readonly class Config
{
    private function __construct(
        public string $rootDir,
        public bool $isDevelopment,
        public string $databasePath,
        public string $cacheDir,
        public string $logPath,
        public DateTimeZone $timezone,
        public string $workspaceDir,
        public string $workspaceDisplayDir,
        public ?string $runnerToken,
    ) {
    }

    /** @param array<string, string> $env */
    public static function fromEnvironment(string $rootDir, array $env): self
    {
        $value = static fn (string $key, string $default): string
            => isset($env[$key]) && $env[$key] !== '' ? $env[$key] : $default;

        $appEnv = $value('PDA_APP_ENV', 'production');
        if (!in_array($appEnv, ['production', 'development'], true)) {
            throw new InvalidArgumentException('PDA_APP_ENV musí být "production" nebo "development".');
        }

        $timezoneName = $value('PDA_TIMEZONE', 'Europe/Prague');
        if (!in_array($timezoneName, DateTimeZone::listIdentifiers(), true)) {
            throw new InvalidArgumentException('PDA_TIMEZONE není platná časová zóna.');
        }

        $storageDir = $value('PDA_STORAGE_DIR', $rootDir . '/storage');

        $workspaceDir = $value('PDA_WORKSPACE_DIR', $rootDir . '/workspace');

        return new self(
            $rootDir,
            $appEnv === 'development',
            $value('PDA_DB_PATH', $storageDir . '/database/academy.sqlite'),
            $value('PDA_CACHE_DIR', $storageDir . '/cache'),
            $value('PDA_LOG_PATH', $storageDir . '/logs/app.log'),
            new DateTimeZone($timezoneName),
            $workspaceDir,
            // In a container the folder is mounted from the host; the student needs the host path.
            $value('PDA_WORKSPACE_HOST_PATH', $workspaceDir),
            // Without a long enough token the runner API stays closed.
            strlen($value('PDA_RUNNER_TOKEN', '')) >= 32 ? $value('PDA_RUNNER_TOKEN', '') : null,
        );
    }
}
