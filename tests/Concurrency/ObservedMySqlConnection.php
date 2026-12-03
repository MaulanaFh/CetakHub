<?php

namespace Tests\Concurrency;

use Closure;
use Illuminate\Database\MySqlConnection;
use Throwable;

final class ObservedMySqlConnection extends MySqlConnection
{
    public ?Closure $onTransactionError = null;

    protected function handleTransactionException(Throwable $e, $currentAttempt, $maxAttempts)
    {
        try {
            parent::handleTransactionException($e, $currentAttempt, $maxAttempts);
        } finally {
            if ($this->onTransactionError !== null) {
                ($this->onTransactionError)($e, $currentAttempt, $maxAttempts);
            }
        }
    }
}
