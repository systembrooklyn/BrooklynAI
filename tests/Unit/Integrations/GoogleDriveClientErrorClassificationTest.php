<?php

namespace Tests\Unit\Integrations;

use App\Modules\Integrations\Core\Exceptions\DriveProviderException;
use App\Modules\Integrations\Infrastructure\Google\Drive\GoogleDriveClient;
use Google\Service\Exception as GoogleServiceException;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class GoogleDriveClientErrorClassificationTest extends TestCase
{
    private function translate(GoogleServiceException $e): DriveProviderException
    {
        $client = new GoogleDriveClient;
        $method = new ReflectionMethod(GoogleDriveClient::class, 'translate');

        /** @var DriveProviderException $result */
        $result = $method->invoke($client, $e);

        return $result;
    }

    public function test_403_rate_limit_exceeded_is_transient(): void
    {
        $e = new GoogleServiceException('Rate Limit Exceeded', 403, null, [
            ['domain' => 'usageLimits', 'reason' => 'rateLimitExceeded', 'message' => 'Rate Limit Exceeded'],
        ]);

        $this->assertTrue($this->translate($e)->retryable);
    }

    public function test_403_user_rate_limit_exceeded_is_transient(): void
    {
        $e = new GoogleServiceException('User Rate Limit Exceeded', 403, null, [
            ['domain' => 'usageLimits', 'reason' => 'userRateLimitExceeded', 'message' => 'User Rate Limit Exceeded'],
        ]);

        $this->assertTrue($this->translate($e)->retryable);
    }

    public function test_403_insufficient_permissions_is_permanent(): void
    {
        $e = new GoogleServiceException('Insufficient permissions', 403, null, [
            ['domain' => 'global', 'reason' => 'insufficientFilePermissions', 'message' => 'Insufficient permissions'],
        ]);

        $this->assertFalse($this->translate($e)->retryable);
    }

    public function test_403_forbidden_is_permanent(): void
    {
        $e = new GoogleServiceException('Forbidden', 403, null, [
            ['domain' => 'global', 'reason' => 'forbidden', 'message' => 'Forbidden'],
        ]);

        $this->assertFalse($this->translate($e)->retryable);
    }

    public function test_403_with_empty_error_list_is_permanent(): void
    {
        $e = new GoogleServiceException('Forbidden', 403);

        $this->assertFalse($this->translate($e)->retryable);
    }

    public function test_404_is_permanent(): void
    {
        $e = new GoogleServiceException('Not Found', 404);

        $this->assertFalse($this->translate($e)->retryable);
    }

    public function test_429_is_transient(): void
    {
        $e = new GoogleServiceException('Too Many Requests', 429);

        $this->assertTrue($this->translate($e)->retryable);
    }

    public function test_500_is_transient(): void
    {
        $e = new GoogleServiceException('Internal Server Error', 500);

        $this->assertTrue($this->translate($e)->retryable);
    }

    public function test_503_is_transient(): void
    {
        $e = new GoogleServiceException('Service Unavailable', 503);

        $this->assertTrue($this->translate($e)->retryable);
    }
}
