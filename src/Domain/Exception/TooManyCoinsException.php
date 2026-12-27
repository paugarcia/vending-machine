<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

final class TooManyCoinsException extends DomainException
{
    private const string MESSAGE = 'TOO MANY COINS';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
