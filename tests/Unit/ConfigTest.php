<?php

declare(strict_types=1);

namespace Pda\Tests\Unit;

use InvalidArgumentException;
use Pda\Infrastructure\Config;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    public function testDefaultsAreSafe(): void
    {
        $config = Config::fromEnvironment('/app', []);

        self::assertFalse($config->isDevelopment);
        self::assertSame('/app/storage/database/academy.sqlite', $config->databasePath);
        self::assertSame('Europe/Prague', $config->timezone->getName());
    }

    public function testRejectsUnknownEnvironment(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Config::fromEnvironment('/app', ['PDA_APP_ENV' => 'debug']);
    }

    public function testRejectsUnknownTimezone(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Config::fromEnvironment('/app', ['PDA_TIMEZONE' => 'Mars/Base']);
    }
}
