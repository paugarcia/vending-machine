<?php

declare(strict_types=1);

namespace Tests\Architecture;

use DomainException;
use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

final class LayersTest
{
    private const string DOMAIN = 'App\Domain';
    private const string APPLICATION = 'App\Application';
    private const string INFRASTRUCTURE = 'App\Infrastructure';
    private const string UI = 'App\UI';

    public function test_every_class_belongs_to_a_layer(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App'))
            ->excluding(
                Selector::inNamespace(self::DOMAIN),
                Selector::inNamespace(self::APPLICATION),
                Selector::inNamespace(self::INFRASTRUCTURE),
                Selector::inNamespace(self::UI),
            )
            ->shouldNotExist()
            ->because('every class belongs to Domain, Application, Infrastructure or UI');
    }

    public function test_domain_depends_on_nothing_but_php(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace(self::DOMAIN))
            ->canOnlyDependOn()
            ->classes(
                Selector::inNamespace(self::DOMAIN),
                Selector::isStandardClass(),
            )
            ->because('the business rules know nothing about the outside');
    }

    public function test_application_depends_only_on_domain(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace(self::APPLICATION))
            ->canOnlyDependOn()
            ->classes(
                Selector::inNamespace(self::APPLICATION),
                Selector::inNamespace(self::DOMAIN),
                Selector::isStandardClass(),
            )
            ->because('the use cases do not depend on any framework');
    }

    public function test_infrastructure_does_not_depend_on_application_or_ui(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace(self::INFRASTRUCTURE))
            ->shouldNotDependOn()
            ->classes(
                Selector::inNamespace(self::APPLICATION),
                Selector::inNamespace(self::UI),
            )
            ->because('the adapters only implement the ports of Domain');
    }

    public function test_ui_does_not_depend_on_domain_or_infrastructure(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace(self::UI))
            ->shouldNotDependOn()
            ->classes(
                Selector::inNamespace(self::DOMAIN),
                Selector::inNamespace(self::INFRASTRUCTURE),
            )
            ->because('UI reaches the machine only through the use cases');
    }

    public function test_business_exceptions_extend_domain_exception(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace(self::DOMAIN . '\Exception'))
            ->shouldExtend()
            ->classes(Selector::classname(DomainException::class))
            ->because('UI shows their message without knowing Domain');
    }

    public function test_console_commands_end_in_console_command(): Rule
    {
        return PHPat::rule()
            ->classes(
                Selector::extends(Command::class),
                Selector::appliesAttribute(AsCommand::class),
            )
            ->shouldBeNamed('/ConsoleCommand$/', true)
            ->because('they must not be confused with the use case commands');
    }
}
