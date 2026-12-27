<?php

declare(strict_types=1);

namespace Pda\Tests\Support;

/** A fixture proving the pilot checks can be satisfied. It lives in the tests, never in the course. */
final class PassingPage
{
    public const CODE = <<<'PHP'
        <?php
        // fixture
        $companyName = 'Alfa & Beta';
        $companyAddress = "Lipová 5";
        $companyDescription = 'Popis';
        ?>
        <!DOCTYPE html>
        <html><head><meta charset="utf-8"><title><?= htmlspecialchars($companyName) ?></title></head><body>
        <h1 id="company-name"><?= htmlspecialchars($companyName) ?></h1>
        <p id="company-address"><?= htmlspecialchars($companyAddress) ?></p>
        <p id="company-description"><?= htmlspecialchars($companyDescription) ?></p>
        </body></html>
        PHP;
}
