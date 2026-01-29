<?php

declare(strict_types=1);

namespace Insurance\Exceptions;

final class ValidationException extends \RuntimeException
{
    private array $errors = [];

    public function __construct(array $errors = [], string $message = '')
    {
        $this->errors = $errors;
        if (empty($message) && !empty($errors)) {
            $message = 'Validation failed: ' . implode(', ', $errors);
        }
        parent::__construct($message);
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
