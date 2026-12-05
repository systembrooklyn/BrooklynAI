<?php

namespace App\Modules\Integrations\Infrastructure\Google\Forms;

use App\Modules\Connections\Core\ValueObjects\ResolvedGoogleCredentials;
use Google\Client as GoogleClient;
use Google\Service\Exception as GoogleServiceException;
use Google\Service\Forms as GoogleFormsService;
use Google\Service\Forms\BatchUpdateFormRequest;
use Google\Service\Forms\ChoiceQuestion;
use Google\Service\Forms\CreateItemRequest;
use Google\Service\Forms\DeleteItemRequest;
use Google\Service\Forms\FormResponse;
use Google\Service\Forms\Info;
use Google\Service\Forms\Item;
use Google\Service\Forms\Location;
use Google\Service\Forms\MoveItemRequest;
use Google\Service\Forms\Option;
use Google\Service\Forms\Question;
use Google\Service\Forms\QuestionItem;
use Google\Service\Forms\Request as FormsRequest;
use Google\Service\Forms\ScaleQuestion;
use Google\Service\Forms\TextQuestion;
use Google\Service\Forms\UpdateFormInfoRequest;
use Google\Service\Forms\UpdateItemRequest;

/**
 * Google Forms API v1 client using only the drive.file scope.
 *
 * Access is limited to forms created by BrooklynAI or selected by the user
 * through the existing Google Picker. Nothing here may assume Forms-wide
 * or Drive-wide access.
 *
 * STAGE 1 CONTRACT (consumed by GoogleFormsResponsePollStrategy):
 *
 *   listResponses(credentials, formId, filter, pageSize, pageToken): array{
 *       responses: array<int, array{
 *           response_id: string,
 *           create_time: ?string,
 *           last_submitted_time: ?string,
 *           respondent_email: ?string,
 *           answers: array<string, array{
 *               question_id: string,
 *               values: array<int, string>,
 *               file_upload_ids: array<int, string>,
 *           }>,
 *       }>,
 *       next_page_token: ?string,
 *   }
 *
 * Stage 2 (done): getForm()/batchUpdate()/getResponse() were added below.
 * That was additive; the listResponses() contract above did not change.
 *
 * PERMISSION NOTE — drive.file only, by explicit user instruction.
 * The Forms API normally requires forms.* scopes. These methods call it
 * with drive.file only, because a Picker-selected form is a file the user
 * opened with this app. That has NOT been verified live against Google:
 * if Google returns 401/403, the error is re-thrown as a
 * Google\Service\Exception whose message names the exact Forms API
 * operation and states that drive.file may not authorise it and that
 * adding forms.* scopes needs the user's explicit approval. No scope is
 * ever added here. A live 401/403 is the proof the user asked for before
 * any scope decision.
 *
 * EXCEPTION CONTRACT:
 * \Google\Service\Exception is deliberately allowed to bubble. It is one of
 * the four types RunWorkflowAction::runSteps() catches, so a provider failure
 * marks the step failed instead of stranding the execution in "running".
 * This class MUST NOT introduce a custom provider exception.
 *
 * CREDENTIAL CONTRACT:
 * Mirrors GoogleDriveClient::createService() exactly — config()-based client
 * id/secret, setAccessType('offline'), addScope(drive.file), setAccessToken().
 * Token refresh is NOT done here; it belongs to GoogleCredentialResolver.
 *
 * FILE-UPLOAD ANSWERS:
 * Only Drive file IDs are returned. Those files belong to the respondent's
 * upload and are not automatically drive.file-accessible to BrooklynAI.
 * No bytes are fetched and no permissions are changed.
 */
class GoogleFormsClient
{
    private const SCOPE = 'https://www.googleapis.com/auth/drive.file';

    /** Forms API responses.list upper bound for pageSize. */
    private const MAX_PAGE_SIZE = 5000;

    /**
     * List one page of form responses.
     *
     * $filter uses the Forms API timestamp syntax, e.g.
     *   "timestamp >= 2026-11-28T10:00:00Z"
     * pageToken is pagination only; it is never an incremental cursor.
     *
     * @return array{responses: array<int, array<string, mixed>>, next_page_token: ?string}
     */
    public function listResponses(
        ResolvedGoogleCredentials $credentials,
        string $formId,
        ?string $filter = null,
        int $pageSize = 50,
        ?string $pageToken = null,
    ): array {
        $service = $this->createService($credentials);

        $params = [
            'pageSize' => max(1, min($pageSize, self::MAX_PAGE_SIZE)),
        ];

        if ($filter !== null && trim($filter) !== '') {
            $params['filter'] = trim($filter);
        }

        if ($pageToken !== null && $pageToken !== '') {
            $params['pageToken'] = $pageToken;
        }

        $response = $service->forms_responses->listFormsResponses($formId, $params);

        $responses = [];
        foreach ($response->getResponses() ?? [] as $item) {
            $responses[] = $this->mapResponse($item);
        }

        $next = $response->getNextPageToken();

        return [
            'responses' => $responses,
            'next_page_token' => is_string($next) && $next !== '' ? $next : null,
        ];
    }

    /**
     * Get a form's metadata and questions.
     *
     * @return array{form_id: string, title: ?string, description: ?string, questions: array<int, array{question_id: string, title: ?string, type: string, required: bool}>}
     */
    /**
     * Get a form's metadata and questions.
     *
     * @return array{form_id: string, title: ?string, description: ?string, questions: array<int, array{question_id: string, item_id: string, title: ?string, type: string, required: bool}>}
     */
    public function getForm(
        ResolvedGoogleCredentials $credentials,
        string $formId,
    ): array {
        try {
            $form = $this->createService($credentials)->forms->get($formId);
        } catch (GoogleServiceException $e) {
            throw $this->wrapPermissionError('forms.get', $e);
        }

        // NOTE: do NOT call $form->getFormId() / $form->getInfo() here.
        // Both exist in the official SDK (Form::getFormId, Form::getInfo),
        // but some IDEs flag them when vendor/ is missing/stale.
        // form_id is already known from the argument, and info is read
        // via the public properties through Google\Model::__get().
        $info = $form->info;
        $questions = [];

        foreach ($form->getItems() ?? [] as $item) {
            $questionItem = $item->getQuestionItem();
            if ($questionItem === null) {
                continue;
            }

            $question = $questionItem->getQuestion();
            if ($question === null) {
                continue;
            }

            // Responses key answers by Question.questionId, NOT by
            // Item.itemId. question_id must be the question's ID so the
            // poll strategy can match titles to answers; item_id is kept
            // separately for item-level operations.
            $questions[] = [
                'question_id' => (string) $question->getQuestionId(),
                'item_id' => (string) $item->getItemId(),
                'title' => $this->stringOrNull($item->getTitle()),
                'type' => $this->questionType($question),
                'required' => (bool) $question->getRequired(),
            ];
        }

        return [
            'form_id' => $formId,
            'title' => $info !== null ? $this->stringOrNull($info->title) : null,
            'description' => $info !== null ? $this->stringOrNull($info->description) : null,
            'questions' => $questions,
        ];
    }

    /**
     * Get one response, normalised to the listResponses() item shape.
     *
     * @return array<string, mixed>
     */
    public function getResponse(
        ResolvedGoogleCredentials $credentials,
        string $formId,
        string $responseId,
    ): array {
        try {
            $response = $this->createService($credentials)
                ->forms_responses->get($formId, $responseId);
        } catch (GoogleServiceException $e) {
            throw $this->wrapPermissionError('forms.responses.get', $e);
        }

        return $this->mapResponse($response);
    }

    /**
     * Apply structural changes to a form (add/update questions, form info).
     *
     * $requests is an array of raw request structures in the shapes the
     * Forms handlers build:
     *   ['createItem' => ['item' => ['title', 'description'?, 'question' => [
     *       'type' => 'text'|'choice'|'scale', 'required'?, 'paragraph'?,
     *       'options'?, 'choice_type'?, 'shuffle'?, 'low'?, 'high'?,
     *       'low_label'?, 'high_label'?]], 'location' => ['index' => int]]]
     *   ['updateFormInfo' => ['info' => ['title'?, 'description'?],
     *       'updateMask' => 'title,description']]
     *   ['updateItem' => ['item' => [...same item shape plus 'itemId'],
     *       'location' => ['index' => int], 'updateMask' => string]]
     *   ['deleteItem' => ['location' => ['index' => int]]]
     *   ['moveItem' => ['originalLocation' => ['index' => int],
     *       'newLocation' => ['index' => int]]]
     *
     * @param  array<int, array<string, mixed>>  $requests
     * @return array{form_id: string, title: ?string, description: ?string}
     */
    public function batchUpdate(
        ResolvedGoogleCredentials $credentials,
        string $formId,
        array $requests,
    ): array {
        $body = new BatchUpdateFormRequest();
        $body->setRequests(array_map(
            fn(array $request) => $this->buildBatchRequest($request),
            $requests,
        ));
        $body->setIncludeFormInResponse(true);

        try {
            $form = $this->createService($credentials)
                ->forms->batchUpdate($formId, $body);
        } catch (GoogleServiceException $e) {
            throw $this->wrapPermissionError('forms.batchUpdate', $e);
        }

        $info = $form->info;

        return [
            'form_id' => $formId,
            'title' => $info !== null ? $this->stringOrNull($info->title) : null,
            'description' => $info !== null ? $this->stringOrNull($info->description) : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $request
     */
    private function buildBatchRequest(array $request): FormsRequest
    {
        $built = new FormsRequest();

        if (isset($request['createItem']) && is_array($request['createItem'])) {
            $create = new CreateItemRequest();
            $data = $request['createItem'];
            if (isset($data['item']) && is_array($data['item'])) {
                $create->setItem($this->buildFormItem($data['item']));
            }
            if (isset($data['location']) && is_array($data['location'])) {
                $create->setLocation($this->buildLocation($data['location']));
            }
            $built->setCreateItem($create);
        } elseif (isset($request['updateFormInfo']) && is_array($request['updateFormInfo'])) {
            $update = new UpdateFormInfoRequest();
            $data = $request['updateFormInfo'];
            if (isset($data['info']) && is_array($data['info'])) {
                $info = new Info();
                if (isset($data['info']['title'])) {
                    $info->setTitle((string) $data['info']['title']);
                }
                if (isset($data['info']['description'])) {
                    $info->setDescription((string) $data['info']['description']);
                }
                $update->setInfo($info);
            }
            if (isset($data['updateMask'])) {
                $update->setUpdateMask((string) $data['updateMask']);
            }
            $built->setUpdateFormInfo($update);
        } elseif (isset($request['updateItem']) && is_array($request['updateItem'])) {
            $update = new UpdateItemRequest();
            $data = $request['updateItem'];
            if (isset($data['item']) && is_array($data['item'])) {
                $update->setItem($this->buildFormItem($data['item']));
            }
            if (isset($data['location']) && is_array($data['location'])) {
                $update->setLocation($this->buildLocation($data['location']));
            }
            if (isset($data['updateMask'])) {
                $update->setUpdateMask((string) $data['updateMask']);
            }
            $built->setUpdateItem($update);
        } elseif (isset($request['deleteItem']) && is_array($request['deleteItem'])) {
            $delete = new DeleteItemRequest();
            $data = $request['deleteItem'];
            if (isset($data['location']) && is_array($data['location'])) {
                $delete->setLocation($this->buildLocation($data['location']));
            }
            $built->setDeleteItem($delete);
        } elseif (isset($request['moveItem']) && is_array($request['moveItem'])) {
            $move = new MoveItemRequest();
            $data = $request['moveItem'];
            if (isset($data['originalLocation']) && is_array($data['originalLocation'])) {
                $move->setOriginalLocation($this->buildLocation($data['originalLocation']));
            }
            if (isset($data['newLocation']) && is_array($data['newLocation'])) {
                $move->setNewLocation($this->buildLocation($data['newLocation']));
            }
            $built->setMoveItem($move);
        } else {
            throw new \InvalidArgumentException('Unsupported Forms batchUpdate request shape.');
        }

        return $built;
    }

    /**
     * Builds a Forms API Item (Google\Service\Forms\Item).
     *
     * There is NO `FormItem` class in google/apiclient-services — the
     * previous code used that name and would fatal with "Class not
     * found" the first time batchUpdate built a question. `Item` is the
     * class Form::$items, CreateItemRequest::setItem() and
     * UpdateItemRequest::setItem() all expect.
     *
     * @param  array<string, mixed>  $data
     */
    private function buildFormItem(array $data): Item
    {
        $item = new Item();

        if (isset($data['itemId'])) {
            $item->setItemId((string) $data['itemId']);
        }
        if (isset($data['title'])) {
            $item->setTitle((string) $data['title']);
        }
        if (isset($data['description'])) {
            $item->setDescription((string) $data['description']);
        }
        if (isset($data['question']) && is_array($data['question'])) {
            $item->setQuestionItem($this->buildQuestionItem($data['question']));
        }

        return $item;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function buildQuestionItem(array $data): QuestionItem
    {
        $question = new Question();
        $question->setRequired((bool) ($data['required'] ?? false));

        $type = (string) ($data['type'] ?? 'text');
        if ($type === 'choice') {
            $choice = new ChoiceQuestion();
            $choice->setType((string) ($data['choice_type'] ?? 'RADIO'));
            $options = [];
            foreach ((array) ($data['options'] ?? []) as $option) {
                $opt = new Option();
                $opt->setValue((string) (is_array($option) ? ($option['value'] ?? '') : $option));
                $options[] = $opt;
            }
            $choice->setOptions($options);
            if (isset($data['shuffle'])) {
                $choice->setShuffle((bool) $data['shuffle']);
            }
            $question->setChoiceQuestion($choice);
        } elseif ($type === 'scale') {
            $scale = new ScaleQuestion();
            $scale->setLow((int) ($data['low'] ?? 1));
            $scale->setHigh((int) ($data['high'] ?? 5));
            if (isset($data['low_label'])) {
                $scale->setLowLabel((string) $data['low_label']);
            }
            if (isset($data['high_label'])) {
                $scale->setHighLabel((string) $data['high_label']);
            }
            $question->setScaleQuestion($scale);
        } else {
            $text = new TextQuestion();
            $text->setParagraph((bool) ($data['paragraph'] ?? false));
            $question->setTextQuestion($text);
        }

        $questionItem = new QuestionItem();
        $questionItem->setQuestion($question);

        return $questionItem;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function buildLocation(array $data): Location
    {
        $location = new Location();
        $location->setIndex((int) ($data['index'] ?? 0));

        return $location;
    }

    private function questionType(Question $question): string
    {
        if ($question->getTextQuestion() !== null) {
            return 'text';
        }
        if ($question->getChoiceQuestion() !== null) {
            return 'choice';
        }
        if ($question->getScaleQuestion() !== null) {
            return 'scale';
        }
        if ($question->getDateQuestion() !== null) {
            return 'date';
        }
        if ($question->getTimeQuestion() !== null) {
            return 'time';
        }
        if ($question->getFileUploadQuestion() !== null) {
            return 'file_upload';
        }

        return 'unknown';
    }

    /**
     * Re-throw 401/403 from the Forms API as a GoogleServiceException whose
     * message names the operation and states the drive.file limitation.
     * Anything else is re-thrown unchanged. The exception type is
     * deliberately still GoogleServiceException so RunWorkflowAction's
     * provider-failure handling marks the step failed instead of
     * stranding the execution.
     */
    private function wrapPermissionError(string $operation, GoogleServiceException $e): GoogleServiceException
    {
        $code = (int) $e->getCode();

        if ($code !== 401 && $code !== 403) {
            return $e;
        }

        return new GoogleServiceException(
            sprintf(
                'Google Forms API operation %s failed with HTTP %d under the drive.file scope. '
                    . 'drive.file may not authorise this Forms API operation; adding a forms.* '
                    . 'scope (for example forms.body.readonly or forms.responses.readonly) '
                    . 'requires the user\'s explicit approval and was not added. '
                    . 'Original error: %s',
                $operation,
                $code,
                $e->getMessage(),
            ),
            $code,
        );
    }

    /**
     * Whitelisted projection of a single FormResponse.
     *
     * Protected so test doubles can bypass the SDK entirely, and so any
     * SDK-shape correction is localised to this one method.
     *
     * @return array<string, mixed>
     */
    protected function mapResponse(FormResponse $response): array
    {
        $answers = [];

        foreach ($response->getAnswers() ?? [] as $questionId => $answer) {
            $values = [];
            $textAnswers = $answer->getTextAnswers();
            if ($textAnswers !== null) {
                foreach ($textAnswers->getAnswers() ?? [] as $textAnswer) {
                    $value = $textAnswer->getValue();
                    if (is_string($value)) {
                        $values[] = $value;
                    }
                }
            }

            $fileUploadIds = [];
            $fileUploadAnswers = $answer->getFileUploadAnswers();
            if ($fileUploadAnswers !== null) {
                foreach ($fileUploadAnswers->getAnswers() ?? [] as $fileAnswer) {
                    $fileId = $fileAnswer->getFileId();
                    if (is_string($fileId) && $fileId !== '') {
                        $fileUploadIds[] = $fileId;
                    }
                }
            }

            $key = (string) $questionId;
            $answers[$key] = [
                'question_id' => $key,
                'values' => $values,
                'file_upload_ids' => $fileUploadIds,
            ];
        }

        return [
            'response_id' => (string) $response->getResponseId(),
            'create_time' => $this->stringOrNull($response->getCreateTime()),
            'last_submitted_time' => $this->stringOrNull($response->getLastSubmittedTime()),
            'respondent_email' => $this->stringOrNull($response->getRespondentEmail()),
            'answers' => $answers,
        ];
    }

    protected function createService(ResolvedGoogleCredentials $credentials): GoogleFormsService
    {
        $client = new GoogleClient;
        $client->setClientId((string) config('services.google.client_id'));
        $client->setClientSecret((string) config('services.google.client_secret'));
        $client->setAccessType('offline');
        $client->addScope(self::SCOPE);

        $expiresIn = 3600;
        if ($credentials->expiresAt !== null) {
            $expiresIn = max(0, $credentials->expiresAt->getTimestamp() - time());
        }

        $client->setAccessToken([
            'access_token' => $credentials->accessToken,
            'refresh_token' => $credentials->refreshToken,
            'expires_in' => $expiresIn,
        ]);

        return new GoogleFormsService($client);
    }

    private function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
