<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

final class NoCoinInsertedException extends DomainException
{
    private const string MESSAGE = 'NO COIN INSERTED';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
