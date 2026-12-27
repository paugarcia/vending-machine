<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Infrastructure\Symfony\Kernel;
use PHPUnit\Framework\TestCase;

final class ConsoleTest extends TestCase
{
    public function test_it_starts_with_the_kernel_of_the_project(): void
    {
        self::assertStringContainsString(Kernel::class, $this->describeApplication());
    }

    public function test_it_uses_the_requested_environment_when_the_env_option_is_given(): void
    {
        self::assertMatchesRegularExpression('/^\s*Environment\s+prod\s*$/m', $this->describeApplication('--env=prod'));
    }

    public function test_it_disables_debug_when_the_no_debug_option_is_given(): void
    {
        self::assertMatchesRegularExpression('/^\s*Debug\s+false\s*$/m', $this->describeApplication('--no-debug'));
    }

    private function describeApplication(string $option = ''): string
    {
        $console = escapeshellarg(dirname(__DIR__, 2) . '/bin/console');

        exec("APP_ENV=test php {$console} about {$option}", $output, $exitCode);

        self::assertSame(0, $exitCode);

        return implode("\n", $output);
    }
}
