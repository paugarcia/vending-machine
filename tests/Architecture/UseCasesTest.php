<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class UseCasesTest
{
    private const string APPLICATION = 'App\Application';
    private const string COMMANDS = self::APPLICATION . '\Command';
    private const string QUERIES = self::APPLICATION . '\Query';

    public function test_every_use_case_is_a_command_or_a_query(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace(self::APPLICATION))
            ->excluding(
                Selector::inNamespace(self::COMMANDS),
                Selector::inNamespace(self::QUERIES),
            )
            ->shouldNotExist()
            ->because('a use case either changes the machine or only looks at it');
    }

    public function test_command_use_cases_contain_only_commands_handlers_and_responses(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace(self::COMMANDS))
            ->shouldBeNamed('/(Command|Handler|Response)$/', true)
            ->because('the input of a use case that changes the machine is a command');
    }

    public function test_query_use_cases_contain_only_queries_handlers_and_responses(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace(self::QUERIES))
            ->shouldBeNamed('/(Query|Handler|Response)$/', true)
            ->because('the input of a use case that only looks at the machine is a query');
    }
}
