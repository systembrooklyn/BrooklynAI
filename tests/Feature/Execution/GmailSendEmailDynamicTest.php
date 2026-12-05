<?php

namespace Tests\Feature\Execution;

use App\Models\User;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Connections\Core\ValueObjects\ResolvedGoogleCredentials;
use App\Modules\Execution\Core\Contracts\ActionInvoker;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\GmailSendEmailHandler;
use App\Modules\Integrations\Application\Actions\SendGmailEmailAction;
use App\Modules\Integrations\Infrastructure\Google\Gmail\GmailEmailSender;
use Google\Service\Gmail as GoogleGmailService;
use Google\Service\Gmail\Message as GoogleGmailMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Fakes\FakeActionInvoker;
use Tests\TestCase;

/**
 * Gmail send_email: dynamic CC/BCC/subject/body, email validation and
 * header-injection safety.
 *
 * Template syntax is the existing one: `{{ trigger.<path> }}` walks the
 * trigger payload (see RegexTemplateResolver / ExecutionContext). The
 * end-to-end test below drives the real workflow engine with a
 * Forms-shaped payload (email / name / phone / answers) and asserts the
 * resolved config the handler receives.
 */
class GmailSendEmailDynamicTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // Handler: dynamic values pass through
    // ------------------------------------------------------------------

    public function test_handler_passes_dynamic_cc_bcc_and_html_flag_through(): void
    {
        $user = User::factory()->create(['email' => 'from@example.com']);
        $sender = $this->fakeSender();
        $handler = $this->makeHandler($sender);

        // Values as the engine delivers them after resolving templates
        // such as {{ trigger.email }} / {{ trigger.cc }}.
        $result = $handler->handle((int) $user->id, null, [
            'to' => 'respondent@example.com',
            'cc' => 'manager@example.com, support@example.com',
            'bcc' => 'audit@example.com',
            'subject' => 'Thank you, Alice',
            'body' => '<p>Hello Alice, we received your submission.</p>',
            'is_html' => true,
        ]);

        $this->assertSame(['sent' => true, 'message_id' => 'fake-message-id'], $result);
        $this->assertCount(1, $sender->calls);
        $this->assertSame('respondent@example.com', $sender->calls[0]['to']);
        $this->assertSame(['manager@example.com', 'support@example.com'], $sender->calls[0]['cc']);
        $this->assertSame(['audit@example.com'], $sender->calls[0]['bcc']);
        $this->assertSame('Thank you, Alice', $sender->calls[0]['subject']);
        $this->assertTrue($sender->calls[0]['isHtml']);
    }

    public function test_handler_defaults_to_html_with_no_cc_or_bcc(): void
    {
        $user = User::factory()->create(['email' => 'from@example.com']);
        $sender = $this->fakeSender();

        $this->makeHandler($sender)->handle((int) $user->id, null, [
            'to' => 'r@example.com',
            'subject' => 'S',
            'body' => 'B',
        ]);

        $this->assertSame([], $sender->calls[0]['cc']);
        $this->assertSame([], $sender->calls[0]['bcc']);
        $this->assertTrue($sender->calls[0]['isHtml']);
    }

    public function test_handler_accepts_plain_text_flag(): void
    {
        $user = User::factory()->create(['email' => 'from@example.com']);
        $sender = $this->fakeSender();

        $this->makeHandler($sender)->handle((int) $user->id, null, [
            'to' => 'r@example.com',
            'subject' => 'S',
            'body' => 'Plain body',
            'is_html' => false,
        ]);

        $this->assertFalse($sender->calls[0]['isHtml']);
    }

    public function test_handler_normalises_string_is_html_false(): void
    {
        $user = User::factory()->create(['email' => 'from@example.com']);
        $sender = $this->fakeSender();

        $this->makeHandler($sender)->handle((int) $user->id, null, [
            'to' => 'r@example.com',
            'subject' => 'S',
            'body' => 'B',
            'is_html' => 'false',
        ]);

        $this->assertFalse($sender->calls[0]['isHtml']);
    }

    // ------------------------------------------------------------------
    // Handler: validation
    // ------------------------------------------------------------------

    public function test_handler_rejects_invalid_to_address(): void
    {
        $user = User::factory()->create();

        $this->expectException(ActionInvocationFailed::class);
        $this->expectExceptionMessage('to');

        $this->makeHandler()->handle((int) $user->id, null, [
            'to' => 'not-an-email',
            'subject' => 'S',
            'body' => 'B',
        ]);
    }

    public function test_handler_rejects_invalid_cc_address(): void
    {
        $user = User::factory()->create();

        $this->expectException(ActionInvocationFailed::class);
        $this->expectExceptionMessage('cc');

        $this->makeHandler()->handle((int) $user->id, null, [
            'to' => 'r@example.com',
            'cc' => 'good@example.com, not-an-email',
            'subject' => 'S',
            'body' => 'B',
        ]);
    }

    public function test_handler_rejects_invalid_bcc_address(): void
    {
        $user = User::factory()->create();

        $this->expectException(ActionInvocationFailed::class);
        $this->expectExceptionMessage('bcc');

        $this->makeHandler()->handle((int) $user->id, null, [
            'to' => 'r@example.com',
            'bcc' => 'bad-address',
            'subject' => 'S',
            'body' => 'B',
        ]);
    }

    public function test_handler_rejects_crlf_in_subject(): void
    {
        $user = User::factory()->create();

        $this->expectException(ActionInvocationFailed::class);
        $this->expectExceptionMessage('subject');

        $this->makeHandler()->handle((int) $user->id, null, [
            'to' => 'r@example.com',
            'subject' => "Hello\r\nBcc: evil@example.com",
            'body' => 'B',
        ]);
    }

    public function test_handler_rejects_crlf_in_to_address(): void
    {
        $user = User::factory()->create();

        $this->expectException(ActionInvocationFailed::class);
        $this->expectExceptionMessage('to');

        $this->makeHandler()->handle((int) $user->id, null, [
            'to' => "r@example.com\r\nBcc: evil@example.com",
            'subject' => 'S',
            'body' => 'B',
        ]);
    }

    public function test_handler_rejects_crlf_in_cc_address(): void
    {
        $user = User::factory()->create();

        $this->expectException(ActionInvocationFailed::class);
        $this->expectExceptionMessage('cc');

        $this->makeHandler()->handle((int) $user->id, null, [
            'to' => 'r@example.com',
            'cc' => "good@example.com\r\nBcc: evil@example.com",
            'subject' => 'S',
            'body' => 'B',
        ]);
    }

    // ------------------------------------------------------------------
    // End-to-end: template resolution through the real workflow engine
    // ------------------------------------------------------------------

    public function test_workflow_resolves_trigger_fields_into_to_cc_subject_and_body(): void
    {
        $user = User::factory()->create();
        $id = $this->activeWorkflow($user, [
            ['integration_key' => 'google.gmail', 'action_key' => 'send_email',
                'config' => [
                    'to' => '{{ trigger.email }}',
                    'cc' => '{{ trigger.cc }}',
                    'bcc' => '{{ trigger.bcc }}',
                    'subject' => 'Thank you, {{ trigger.name }}',
                    'body' => 'Hello {{ trigger.name }}, we received your form submission. Phone: {{ trigger.phone }}. Answer: {{ trigger.answers.q1 }}',
                ]],
        ]);

        $fake = new FakeActionInvoker;
        $fake->onInvoke = fn () => ['sent' => true, 'message_id' => 'm-1'];
        $this->app->instance(ActionInvoker::class, $fake);

        $this->postJson('/api/workflows/'.$id.'/execute', [
            'trigger_payload' => [
                'email' => 'respondent@example.com',
                'name' => 'Alice',
                'phone' => '+201234567890',
                'cc' => 'manager@example.com',
                'bcc' => 'audit@example.com',
                'answers' => ['q1' => 'Yes'],
            ],
        ]);

        $this->assertCount(1, $fake->invocations);
        $config = $fake->invocations[0]['config'];
        $this->assertSame('respondent@example.com', $config['to']);
        $this->assertSame('manager@example.com', $config['cc']);
        $this->assertSame('audit@example.com', $config['bcc']);
        $this->assertSame('Thank you, Alice', $config['subject']);
        $this->assertSame(
            'Hello Alice, we received your form submission. Phone: +201234567890. Answer: Yes',
            $config['body'],
        );
    }

    // ------------------------------------------------------------------
    // Sender: MIME output (no network — dispatch is captured)
    // ------------------------------------------------------------------

    public function test_sender_html_message_includes_cc_and_bcc_headers(): void
    {
        $sent = [];
        $sender = $this->capturingSender($sent);

        $sender->send(
            credentials: $this->credentials(),
            fromEmail: 'from@example.com',
            to: 'respondent@example.com',
            subject: 'Thank you, Alice',
            htmlBody: '<p>Hello Alice</p>',
            cc: ['manager@example.com'],
            bcc: ['audit@example.com'],
            isHtml: true,
        );

        $raw = $this->decodeRaw($sent[0]);
        $this->assertStringContainsString("\r\nTo: respondent@example.com\r\n", $raw);
        $this->assertStringContainsString("\r\nCc: manager@example.com\r\n", $raw);
        $this->assertStringContainsString("\r\nBcc: audit@example.com\r\n", $raw);
        $this->assertStringContainsString('Content-Type: text/html; charset=utf-8', $raw);
        $this->assertStringContainsString('Hello Alice', $raw);
    }

    public function test_sender_plain_text_message_uses_text_plain_and_keeps_cc(): void
    {
        $sent = [];
        $sender = $this->capturingSender($sent);

        $sender->send(
            credentials: $this->credentials(),
            fromEmail: 'from@example.com',
            to: 'respondent@example.com',
            subject: 'Thank you',
            htmlBody: 'Hello, plain text body.',
            cc: ['manager@example.com'],
            bcc: [],
            isHtml: false,
        );

        $raw = $this->decodeRaw($sent[0]);
        $this->assertStringContainsString('Content-Type: text/plain; charset=UTF-8', $raw);
        $this->assertStringNotContainsString('text/html', $raw);
        $this->assertStringContainsString("\r\nCc: manager@example.com\r\n", $raw);
        $this->assertStringContainsString('Hello, plain text body.', $raw);
    }

    public function test_sender_folds_crlf_in_subject_instead_of_injecting_a_header(): void
    {
        $sent = [];
        $sender = $this->capturingSender($sent);

        // Defence-in-depth: the handler rejects CR/LF, but the sender
        // must never emit an injected header even if called directly.
        $sender->send(
            credentials: $this->credentials(),
            fromEmail: 'from@example.com',
            to: 'r@example.com',
            subject: "Hello\r\nBcc: evil@example.com",
            htmlBody: '<p>Body</p>',
        );

        $raw = $this->decodeRaw($sent[0]);
        $this->assertStringNotContainsString("\r\nBcc: evil@example.com\r\n", $raw);
        $this->assertStringContainsString('Subject: Hello Bcc: evil@example.com', $raw);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function activeWorkflow(User $user, array $steps): int
    {
        Sanctum::actingAs($user);

        $id = (int) $this->postJson('/api/workflows', ['name' => 'F'])->json('data.id');

        $this->putJson('/api/workflows/'.$id.'/trigger', [
            'integration_key' => 'google.gmail',
            'trigger_key' => 'new_email_received',
        ]);

        foreach ($steps as $step) {
            $this->postJson('/api/workflows/'.$id.'/steps', $step);
        }

        $this->postJson('/api/workflows/'.$id.'/activate');

        return $id;
    }

    private function makeHandler(mixed $sender = null): GmailSendEmailHandler
    {
        return new GmailSendEmailHandler(new SendGmailEmailAction(
            $this->fakeResolver(),
            $sender ?? $this->fakeSender(),
        ));
    }

    /**
     * @return object{ calls: array<int, array<string, mixed>> } & GoogleCredentialsResolver
     */
    private function fakeResolver(): GoogleCredentialsResolver
    {
        return new class implements GoogleCredentialsResolver
        {
            public array $calls = [];

            public function resolve(int $userId, ?int $connectionId = null): ResolvedGoogleCredentials
            {
                $this->calls[] = ['userId' => $userId, 'connectionId' => $connectionId];

                return new ResolvedGoogleCredentials(
                    accessToken: 'access-token',
                    refreshToken: 'refresh-token',
                    expiresAt: null,
                );
            }
        };
    }

    /**
     * @return object{ calls: array<int, array<string, mixed>> } & GmailEmailSender
     */
    private function fakeSender(): GmailEmailSender
    {
        return new class extends GmailEmailSender
        {
            public array $calls = [];

            public function send(
                ResolvedGoogleCredentials $credentials,
                string $fromEmail,
                string $to,
                string $subject,
                string $htmlBody,
                array $cc = [],
                array $bcc = [],
                bool $isHtml = true,
            ): ?string {
                $this->calls[] = [
                    'fromEmail' => $fromEmail,
                    'to' => $to,
                    'subject' => $subject,
                    'htmlBody' => $htmlBody,
                    'cc' => $cc,
                    'bcc' => $bcc,
                    'isHtml' => $isHtml,
                ];

                return 'fake-message-id';
            }
        };
    }

    /**
     * @param  array<int, GoogleGmailMessage>  $sent
     */
    private function capturingSender(array &$sent): GmailEmailSender
    {
        return new class($sent) extends GmailEmailSender
        {
            /** @var array<int, GoogleGmailMessage> */
            private array $sent;

            public function __construct(array &$sent)
            {
                $this->sent = &$sent;
            }

            protected function createService(ResolvedGoogleCredentials $credentials): GoogleGmailService
            {
                return new GoogleGmailService(new \Google\Client);
            }

            protected function dispatch(
                GoogleGmailService $service,
                GoogleGmailMessage $message,
            ): ?GoogleGmailMessage {
                $this->sent[] = $message;

                $sent = new GoogleGmailMessage;
                $sent->setId('sent-message-id');

                return $sent;
            }
        };
    }

    private function decodeRaw(GoogleGmailMessage $message): string
    {
        $raw = (string) $message->getRaw();
        $decoded = base64_decode(strtr($raw, '-_', '+/'), true);

        return $decoded === false ? '' : $decoded;
    }

    private function credentials(): ResolvedGoogleCredentials
    {
        return new ResolvedGoogleCredentials(
            accessToken: 'access-token',
            refreshToken: 'refresh-token',
            expiresAt: null,
        );
    }
}
