<?php

declare(strict_types=1);

use Pda\Infrastructure\Config;

return Config::fromEnvironment(dirname(__DIR__), getenv());
