<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

final class CoinNotAcceptedException extends DomainException
{
    private const string MESSAGE = 'COIN NOT ACCEPTED';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
