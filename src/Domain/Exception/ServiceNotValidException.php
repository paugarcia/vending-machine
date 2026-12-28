<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

final class ServiceNotValidException extends DomainException
{
    private const string MESSAGE = 'SERVICE NOT VALID';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
