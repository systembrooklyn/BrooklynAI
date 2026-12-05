<?php

namespace App\Modules\Execution\Application\Services;

/**
 * Builds the Google Forms trigger payload in BOTH shapes so both
 * template conventions resolve through the existing resolver:
 *
 *   flat:   trigger.form_id, trigger.response_id,
 *           trigger.respondent_email, trigger.answers (rich map
 *           keyed by question_id)
 *   output: trigger.output.email, trigger.output.name,
 *           trigger.output.phone, trigger.output.answers
 *           (flat values keyed by question_id AND by question title)
 *
 * Shared by the poll strategy and test-run payload providers so a
 * test payload can never drift from a production payload.
 */
final class FormsTriggerPayloadBuilder
{
    /**
     * @param  array<int, array<string, mixed>>  $questions  GoogleFormsClient::getForm() questions
     * @return array<string, string> question_id => title
     */
    public function titlesFromQuestions(array $questions): array
    {
        $titles = [];

        foreach ($questions as $question) {
            $questionId = $question['question_id'] ?? null;
            $title = $question['title'] ?? null;

            if (is_string($questionId) && $questionId !== '' && is_string($title) && trim($title) !== '') {
                $titles[$questionId] = trim($title);
            }
        }

        return $titles;
    }

    /**
     * @param  array<string, mixed>  $response
     * @param  array<string, string>  $questionTitles question_id => title
     * @return array<string, mixed>
     */
    public function build(string $formId, array $response, array $questionTitles = []): array
    {
        $responseId = (string) $response['response_id'];
        $createTime = $this->stringOrNull($response['create_time'] ?? null);
        $submittedTime = $this->stringOrNull($response['last_submitted_time'] ?? null);
        $email = $this->stringOrNull($response['respondent_email'] ?? null);
        $answers = is_array($response['answers'] ?? null) ? $response['answers'] : [];

        // Flat values per question_id: single string for one value,
        // the value list for several, null when unanswered.
        $byId = [];
        foreach ($answers as $questionId => $answer) {
            $values = is_array($answer) && is_array($answer['values'] ?? null)
                ? array_values(array_filter($answer['values'], 'is_string'))
                : [];
            $byId[(string) $questionId] = count($values) === 1 ? $values[0] : $values;
        }

        // Same flat values keyed by question title, where known.
        $byTitle = [];
        foreach ($byId as $questionId => $value) {
            $title = $questionTitles[$questionId] ?? null;
            if (is_string($title) && trim($title) !== '') {
                $byTitle[trim($title)] = $value;
            }
        }

        $name = $this->matchAnswer($byTitle, $byId, ['name', 'full name']);
        $phone = $this->matchAnswer($byTitle, $byId, ['phone', 'phone number', 'mobile', 'tel', 'telephone']);
        if ($email === null) {
            $email = $this->matchAnswer($byTitle, $byId, ['email', 'e-mail', 'email address']);
        }

        $outputAnswers = array_merge($byId, $byTitle);

        return [
            'form_id' => $formId,
            'response_id' => $responseId,
            'create_time' => $createTime,
            'last_submitted_time' => $submittedTime,
            'respondent_email' => $email,
            'response' => [
                'response_id' => $responseId,
                'create_time' => $createTime,
                'last_submitted_time' => $submittedTime,
                'respondent_email' => $email,
                'email' => $email,
            ],
            'answers' => $answers,
            'output' => [
                'form_id' => $formId,
                'response_id' => $responseId,
                'respondent_email' => $email,
                'email' => $email,
                'name' => $name,
                'phone' => $phone,
                'answers' => $outputAnswers,
            ],
        ];
    }

    /**
     * Find an answer value by question title (case-insensitive) or, when
     * titles are unknown, by a question_id that literally matches one of
     * the given names (e.g. a form whose question ids are 'name'/'phone').
     *
     * @param  array<string, mixed>  $byTitle
     * @param  array<string, mixed>  $byId
     * @param  array<int, string>  $names
     */
    private function matchAnswer(array $byTitle, array $byId, array $names): ?string
    {
        foreach ($byTitle as $title => $value) {
            if (in_array(strtolower(trim((string) $title)), $names, true)) {
                return $this->firstString($value);
            }
        }

        foreach ($byId as $questionId => $value) {
            $key = strtolower(str_replace(['_', '-'], ' ', (string) $questionId));
            if (in_array($key, $names, true)) {
                return $this->firstString($value);
            }
        }

        return null;
    }

    private function firstString(mixed $value): ?string
    {
        if (is_string($value) && $value !== '') {
            return $value;
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                if (is_string($item) && $item !== '') {
                    return $item;
                }
            }
        }

        return null;
    }

    private function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
