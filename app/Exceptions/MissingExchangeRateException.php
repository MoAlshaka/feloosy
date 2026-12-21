<?php

namespace App\Exceptions;

use RuntimeException;

class MissingExchangeRateException extends RuntimeException
{
    public function __construct(public readonly string $currency, public readonly string $date)
    {
        parent::__construct(__('errors.missing_rate', ['currency' => $currency, 'date' => $date]));
    }
}
