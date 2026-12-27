<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

final class NoExactChangeException extends DomainException
{
    private const string MESSAGE = 'NO EXACT CHANGE';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
