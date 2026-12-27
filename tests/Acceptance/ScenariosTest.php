<?php

declare(strict_types=1);

namespace Tests\Acceptance;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ScenariosTest extends TestCase
{
    #[DataProvider('scenarios')]
    public function test_it_answers_as_the_scenario_says(string $file): void
    {
        $scenario = file($file, FILE_IGNORE_NEW_LINES);
        self::assertIsArray($scenario);
        $expectedAnswers = array_values(array_filter($scenario, static fn(string $line): bool => str_starts_with($line, '->')));
        $console = escapeshellarg(dirname(__DIR__, 2) . '/bin/console');

        exec("grep -v '^->' " . escapeshellarg($file) . " | APP_ENV=test php {$console} vending-machine", $answers, $exitCode);

        self::assertSame(0, $exitCode);
        self::assertSame($expectedAnswers, $answers);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function scenarios(): iterable
    {
        foreach (glob(__DIR__ . '/*.txt') ?: [] as $file) {
            yield basename($file, '.txt') => [$file];
        }
    }
}
