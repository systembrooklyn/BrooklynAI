<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers;

use App\Models\User;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Application\Actions\SendGmailEmailAction;
use App\Modules\Integrations\Application\DTOs\SendGmailEmailInput;

final class GmailSendEmailHandler implements ActionHandler
{
    public function __construct(
        private readonly SendGmailEmailAction $action,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        // Config arrives already template-resolved by the workflow engine
        // (e.g. '{{ trigger.email }}' is a plain address by this point).
        $to = $resolvedConfig['to'] ?? null;
        $subject = $resolvedConfig['subject'] ?? null;
        $body = $resolvedConfig['body'] ?? null;

        if (! is_string($to) || $to === '') {
            throw ActionInvocationFailed::forInvalidConfig('to');
        }

        if (! $this->isValidEmail($to)) {
            throw ActionInvocationFailed::forInvalidConfig('to');
        }

        if (! is_string($subject) || $subject === '') {
            throw ActionInvocationFailed::forInvalidConfig('subject');
        }

        if ($this->containsLineBreak($subject)) {
            throw ActionInvocationFailed::forInvalidConfig('subject');
        }

        if (! is_string($body)) {
            throw ActionInvocationFailed::forInvalidConfig('body');
        }

        $cc = $this->parseAddressList($resolvedConfig['cc'] ?? null, 'cc');
        $bcc = $this->parseAddressList($resolvedConfig['bcc'] ?? null, 'bcc');
        $isHtml = $this->parseIsHtml($resolvedConfig['is_html'] ?? true);

        $user = User::query()->find($userId);

        if ($user === null) {
            throw ActionInvocationFailed::forMissingUser($userId);
        }

        // Known Phase 6 limitation:
        // `fromEmail` is always the platform user's email, even when an
        // explicit connection is supplied. This matches Phase 5 behavior
        // of SendGmailEmailAction. A future dedicated batch may align
        // `fromEmail` with the connection's own email address. It is NOT
        // a credential-resolution shortcut and does NOT fall back to
        // legacy `users.google_*` tokens.
        $result = $this->action->execute(new SendGmailEmailInput(
            userId: $userId,
            fromEmail: (string) $user->email,
            to: trim($to),
            subject: $subject,
            htmlBody: $body,
            connectionId: $connectionId,
            cc: $cc,
            bcc: $bcc,
            isHtml: $isHtml,
        ));

        return [
            'sent' => $result->sent,
            'message_id' => $result->messageId,
        ];
    }

    /**
     * Accepts a comma-separated string ('a@x.com, b@x.com'), an array of
     * addresses, or null. Every non-empty address must be a valid email
     * with no CR/LF, otherwise the step fails before anything is sent.
     *
     * @return array<int, string>
     */
    private function parseAddressList(mixed $value, string $key): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_string($value)) {
            $parts = explode(',', $value);
        } elseif (is_array($value)) {
            $parts = $value;
        } else {
            throw ActionInvocationFailed::forInvalidConfig($key);
        }

        $addresses = [];

        foreach ($parts as $part) {
            if (! is_string($part)) {
                throw ActionInvocationFailed::forInvalidConfig($key);
            }

            $address = trim($part);

            if ($address === '') {
                continue;
            }

            if (! $this->isValidEmail($address)) {
                throw ActionInvocationFailed::forInvalidConfig($key);
            }

            $addresses[] = $address;
        }

        return array_values(array_unique($addresses));
    }

    private function parseIsHtml(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value !== 0;
        }

        if (is_string($value)) {
            $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            return $parsed ?? true;
        }

        return true;
    }

    private function isValidEmail(string $address): bool
    {
        if ($this->containsLineBreak($address)) {
            return false;
        }

        return filter_var(trim($address), FILTER_VALIDATE_EMAIL) !== false;
    }

    private function containsLineBreak(string $value): bool
    {
        return str_contains($value, "\r") || str_contains($value, "\n");
    }
}
