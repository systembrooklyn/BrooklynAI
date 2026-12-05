<?php

namespace App\Modules\Integrations\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class SendGmailEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'to' => 'required|email',
            // Comma-separated list; each address must be a valid email
            // with no CR/LF (header injection).
            'cc' => ['nullable', 'string', $this->addressListRule()],
            'bcc' => ['nullable', 'string', $this->addressListRule()],
            'subject' => ['required', 'string', 'max:255', 'not_regex:/[\r\n]/'],
            'body' => 'required|string',
            'is_html' => 'nullable|boolean',
            'connection_id' => 'nullable|integer|min:1',
        ];
    }

    private function addressListRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value)) {
                $fail("The {$attribute} must be a string.");

                return;
            }

            foreach (explode(',', $value) as $part) {
                $address = trim($part);

                if ($address === '') {
                    continue;
                }

                if (str_contains($address, "\r") || str_contains($address, "\n")) {
                    $fail("The {$attribute} must not contain line breaks.");

                    return;
                }

                if (filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
                    $fail("The {$attribute} contains an invalid email address: {$address}.");

                    return;
                }
            }
        };
    }
}
