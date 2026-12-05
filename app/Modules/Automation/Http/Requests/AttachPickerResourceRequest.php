<?php

namespace App\Modules\Automation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AttachPickerResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'ticket' => ['required', 'string', 'min:1'],
            'workflow_id' => ['required', 'integer', 'min:1'],
            // node_id is the trigger row id for node_type=trigger, and
            // the step POSITION for node_type=action. Step positions
            // are 1-based (the first step is position 1), matching the
            // `steps.N.output` template paths.
            'node_type' => ['required', 'string', 'in:trigger,action'],
            'node_id' => ['required', 'integer', 'min:0'],
        ];
    }
}
