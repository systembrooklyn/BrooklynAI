<?php

namespace App\Modules\Execution\Http\Requests;

use App\Modules\Execution\Application\Services\TestPayloadResolver;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TestRunWorkflowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'mode' => [
                'required',
                Rule::in([
                    TestPayloadResolver::MODE_LATEST,
                    TestPayloadResolver::MODE_SAMPLE,
                    TestPayloadResolver::MODE_CUSTOM,
                ]),
            ],
            'payload' => [
                'nullable',
                'array',
                'required_if:mode,'.TestPayloadResolver::MODE_CUSTOM,
                $this->payloadSizeLimit(),
            ],
        ];
    }

    private function payloadSizeLimit(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (is_array($value) && strlen((string) json_encode($value)) > 65536) {
                $fail('The test payload is too large (64 KB max).');
            }
        };
    }
}
