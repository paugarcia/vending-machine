<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

final class ProductSoldOutException extends DomainException
{
    private const string MESSAGE = 'PRODUCT SOLD OUT';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
