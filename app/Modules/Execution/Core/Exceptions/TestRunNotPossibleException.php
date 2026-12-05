<?php

namespace App\Modules\Execution\Core\Exceptions;

use RuntimeException;

/**
 * The workflow itself cannot be test-run yet (no trigger configured,
 * no steps, trigger config incomplete).
 */
final class TestRunNotPossibleException extends RuntimeException
{
    public const ERROR_NO_TRIGGER = 'test_requires_trigger';
    public const ERROR_NO_STEPS = 'test_requires_steps';
    public const ERROR_TRIGGER_INCOMPLETE = 'test_trigger_incomplete';

    /**
     * @param  array<string, mixed>  $context
     */
    private function __construct(
        private readonly string $errorCode,
        private readonly array $context,
        string $message,
    ) {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return $this->context;
    }

    public static function noTrigger(): self
    {
        return new self(self::ERROR_NO_TRIGGER, [], 'Add a trigger before running a test.');
    }

    public static function noSteps(): self
    {
        return new self(self::ERROR_NO_STEPS, [], 'Add at least one action step before running a test.');
    }

    public static function triggerIncomplete(string $field): self
    {
        return new self(
            self::ERROR_TRIGGER_INCOMPLETE,
            ['field' => $field],
            'The trigger is missing its '.$field.'. Pick it first, then run the test.',
        );
    }
}
