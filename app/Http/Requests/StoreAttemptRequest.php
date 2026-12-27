<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttemptRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->role === Role::Student || $user->isAdmin());
    }

    public function rules(): array
    {
        return [
            'module_id' => ['required', 'integer', Rule::exists('modules', 'id')->whereNull('deleted_at')],
            'assessment_id' => ['nullable', 'integer', 'exists:assessments,id'],
            'model_version' => ['required', 'string', 'max:32', 'exists:model_registry,key'],
            'started_at' => ['nullable', 'date'],
            'responses' => ['required', 'array', 'min:1', 'max:200'],
            'responses.*.sign_id' => ['required', 'integer', 'exists:signs,id'],
            'responses.*.predicted' => ['required', 'string', 'max:32'],
            'responses.*.confidence' => ['nullable', 'numeric', 'between:0,1'],
            'responses.*.landmarks' => ['nullable', 'array', 'size:126'],
            'responses.*.landmarks.*' => ['numeric'],
            'responses.*.at' => ['nullable', 'numeric', 'min:0', 'max:86400'],
            'responses.*.attempts' => ['nullable', 'integer', 'min:1', 'max:100'],
            'responses.*.first_predicted' => ['nullable', 'string', 'max:32'],
        ];
    }
}
