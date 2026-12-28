<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

final class NotEnoughMoneyException extends DomainException
{
    private const string MESSAGE = 'NOT ENOUGH MONEY';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
