<?php

namespace Tests\Support\Fakes;

use App\Modules\Connections\Core\ValueObjects\ResolvedGoogleCredentials;
use App\Modules\Integrations\Infrastructure\Google\Forms\GoogleFormsClient;
use Google\Service\Forms as GoogleFormsService;

final class FakeGoogleFormsClient extends GoogleFormsClient
{
    /** @var array<int, array<string, mixed>> */
    public array $listResponsesCalls = [];

    /**
     * FIFO queue of pages. When non-empty each call shifts the next page;
     * otherwise nextListResponsesReturn is returned.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $listResponsesQueue = [];

    /** @var array<string, mixed> */
    public array $nextListResponsesReturn = [
        'responses' => [],
        'next_page_token' => null,
    ];

    public ?\Throwable $listThrows = null;

    /** @var array<string, mixed> */
    public array $nextGetFormReturn = [
        'form_id' => 'form-1',
        'title' => 'Contact Form',
        'description' => null,
        'questions' => [],
    ];

    /** @var array<string, mixed> */
    public array $nextGetResponseReturn = [
        'response_id' => 'r1',
        'create_time' => null,
        'last_submitted_time' => null,
        'respondent_email' => null,
        'answers' => [],
    ];

    /** @var array<string, mixed> */
    public array $nextBatchUpdateReturn = [
        'form_id' => 'form-1',
        'title' => null,
        'description' => null,
    ];

    /** @var array<int, array<string, mixed>> */
    public array $batchUpdateCalls = [];

    public function getForm(
        ResolvedGoogleCredentials $credentials,
        string $formId,
    ): array {
        return $this->nextGetFormReturn;
    }

    public function getResponse(
        ResolvedGoogleCredentials $credentials,
        string $formId,
        string $responseId,
    ): array {
        return $this->nextGetResponseReturn;
    }

    /**
     * @param  array<int, array<string, mixed>>  $requests
     */
    public function batchUpdate(
        ResolvedGoogleCredentials $credentials,
        string $formId,
        array $requests,
    ): array {
        $this->batchUpdateCalls[] = [
            'form_id' => $formId,
            'requests' => $requests,
        ];

        return $this->nextBatchUpdateReturn;
    }

    public function listResponses(
        ResolvedGoogleCredentials $credentials,
        string $formId,
        ?string $filter = null,
        int $pageSize = 50,
        ?string $pageToken = null,
    ): array {
        $this->listResponsesCalls[] = [
            'form_id' => $formId,
            'filter' => $filter,
            'page_size' => $pageSize,
            'page_token' => $pageToken,
        ];

        if ($this->listThrows !== null) {
            throw $this->listThrows;
        }

        if ($this->listResponsesQueue !== []) {
            return array_shift($this->listResponsesQueue);
        }

        return $this->nextListResponsesReturn;
    }

    protected function createService(ResolvedGoogleCredentials $credentials): GoogleFormsService
    {
        throw new \LogicException('FakeGoogleFormsClient::createService must not be called.');
    }
}
