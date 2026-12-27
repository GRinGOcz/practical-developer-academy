<?php

declare(strict_types=1);

namespace Pda\Runner;

use RuntimeException;

/** Docker or the runner failed. Must never be reported as the student's mistake. */
final class SandboxFailure extends RuntimeException
{
}
