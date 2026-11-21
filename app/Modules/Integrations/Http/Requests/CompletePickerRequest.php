<?php

namespace App\Modules\Integrations\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CompletePickerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'state' => ['required', 'string', 'min:32', 'max:128'],
            'file_id' => ['required_without:error', 'string', 'max:191'],
            'error' => ['required_without:file_id', 'string', 'in:picker_cancelled,consent_denied,picker_error'],
        ];
    }
}
