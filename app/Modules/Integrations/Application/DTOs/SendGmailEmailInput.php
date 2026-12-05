<?php

namespace App\Modules\Integrations\Application\DTOs;

final class SendGmailEmailInput
{
    /**
     * @param  array<int, string>  $cc  Validated CC addresses.
     * @param  array<int, string>  $bcc  Validated BCC addresses.
     */
    public function __construct(
        public readonly int $userId,
        public readonly string $fromEmail,
        public readonly string $to,
        public readonly string $subject,
        public readonly string $htmlBody,
        public readonly ?int $connectionId = null,
        public readonly array $cc = [],
        public readonly array $bcc = [],
        public readonly bool $isHtml = true,
    ) {}
}
