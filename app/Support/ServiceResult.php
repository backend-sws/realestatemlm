<?php

declare(strict_types=1);

namespace App\Support;

final readonly class ServiceResult
{
    /**
     * @param  array<string, mixed>  $errors
     */
    public function __construct(
        public bool $success,
        public string $message,
        public mixed $data = null,
        public array $errors = [],
        public int $statusCode = 200,
    ) {}

    public static function ok(string $message = 'Operation completed successfully.', mixed $data = null, int $statusCode = 200): self
    {
        return new self(
            success: true,
            message: $message,
            data: $data,
            errors: [],
            statusCode: $statusCode,
        );
    }

    /**
     * @param  array<string, mixed>  $errors
     */
    public static function fail(string $message, array $errors = [], int $statusCode = 422, mixed $data = null): self
    {
        return new self(
            success: false,
            message: $message,
            data: $data,
            errors: $errors,
            statusCode: $statusCode,
        );
    }
}
