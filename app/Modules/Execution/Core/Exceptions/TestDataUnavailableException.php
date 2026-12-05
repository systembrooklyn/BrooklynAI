<?php

namespace App\Modules\Execution\Core\Exceptions;

use RuntimeException;

/**
 * No real trigger data exists yet for a "latest" test run (empty
 * form, empty sheet, empty folder, unsupported trigger). The UI
 * should offer sample data instead.
 */
final class TestDataUnavailableException extends RuntimeException
{
    public const ERROR_NO_DATA = 'test_data_unavailable';
    public const ERROR_UNSUPPORTED = 'test_latest_unsupported';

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

    public static function noData(string $integrationKey, string $triggerKey, string $hint): self
    {
        return new self(
            self::ERROR_NO_DATA,
            ['integration_key' => $integrationKey, 'trigger_key' => $triggerKey, 'suggested_mode' => 'sample'],
            $hint,
        );
    }

    public static function unsupported(string $integrationKey, string $triggerKey): self
    {
        return new self(
            self::ERROR_UNSUPPORTED,
            ['integration_key' => $integrationKey, 'trigger_key' => $triggerKey, 'suggested_mode' => 'sample'],
            'Fetching the latest real event is not supported for this trigger yet. Use sample data or a custom payload.',
        );
    }
}
