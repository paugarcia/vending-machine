<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Infrastructure\Symfony\Kernel;
use PHPUnit\Framework\TestCase;

final class ConsoleTest extends TestCase
{
    public function test_it_starts_with_the_kernel_of_the_project(): void
    {
        $console = escapeshellarg(dirname(__DIR__, 2) . '/bin/console');

        exec("APP_ENV=test php {$console} about", $output, $exitCode);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString(Kernel::class, implode("\n", $output));
    }
}
