<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

final class ProductNotFoundException extends DomainException
{
    private const string MESSAGE = 'PRODUCT NOT FOUND';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
