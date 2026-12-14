<?php

namespace App\Services;

/**
 * Outcome of one restore attempt.
 *
 * Replaces the old boolean return so the caller gets a message it can show
 * the user and the details worth logging, instead of guessing why it failed.
 */
final class RestoreResult
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public readonly bool $ok,
        public readonly string $message,
        public readonly array $details = [],
    ) {}

    /** @param array<string, mixed> $details */
    public static function success(string $message, array $details = []): self
    {
        return new self(true, $message, $details);
    }

    public static function failure(string $message): self
    {
        return new self(false, $message);
    }
}
