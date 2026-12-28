<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

final class CoinsNotReturnedException extends DomainException
{
    private const string MESSAGE = 'RETURN COINS FIRST';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
