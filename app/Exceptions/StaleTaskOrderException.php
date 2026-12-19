<?php

namespace App\Exceptions;

use RuntimeException;

class StaleTaskOrderException extends RuntimeException
{
    public function __construct(public readonly int $currentOrderVersion)
    {
        parent::__construct('The task order is stale. Reload the project before reordering.');
    }
}
