<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\ServiceResult;
use App\Traits\Auditable;
use App\Traits\HandlesTransactions;

abstract class BaseService
{
    use Auditable;
    use HandlesTransactions;

    protected function ok(string $message = 'Operation completed successfully.', mixed $data = null, int $statusCode = 200): ServiceResult
    {
        return ServiceResult::ok($message, $data, $statusCode);
    }

    /**
     * @param  array<string, mixed>  $errors
     */
    protected function fail(string $message, array $errors = [], int $statusCode = 422, mixed $data = null): ServiceResult
    {
        return ServiceResult::fail($message, $errors, $statusCode, $data);
    }
}
