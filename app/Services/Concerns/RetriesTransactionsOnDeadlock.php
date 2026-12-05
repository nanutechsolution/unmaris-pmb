<?php

namespace App\Services\Concerns;

use Throwable;

/**
 * Runs a database transaction callback, retrying the whole operation only
 * when the database reports a deadlock or lock-wait timeout. Business
 * validation failures and constraint violations are never retried. The
 * previous attempt has always rolled back before the next attempt starts,
 * and callbacks must not perform external side effects that cannot be
 * repeated safely.
 */
trait RetriesTransactionsOnDeadlock
{
    protected function runRetryingTransactions(callable $operation): mixed
    {
        $attempt = 0;

        while (true) {
            try {
                return $operation();
            } catch (Throwable $e) {
                $attempt++;
                $message = $e->getMessage();
                $retryable = str_contains($message, 'Deadlock found')
                    || str_contains($message, 'Lock wait timeout')
                    || (string) $e->getCode() === '40001';

                if (! $retryable || $attempt >= 3) {
                    throw $e;
                }
            }
        }
    }
}
