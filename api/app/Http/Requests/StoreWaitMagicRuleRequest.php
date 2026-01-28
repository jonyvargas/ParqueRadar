<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWaitMagicRuleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Usuário autenticado via middleware
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'entity_id' => 'required|string|max:120',
            'entity_name' => 'required|string|max:160',
            'priority' => 'integer|min:1|nullable',
            'target_time_start' => 'nullable|date_format:H:i:s',
            'target_time_end' => 'nullable|date_format:H:i:s|after:target_time_start',
            'allow_earlier' => 'boolean|nullable',
            'allow_later' => 'boolean|nullable',
            'min_improvement_minutes' => 'integer|min:0|nullable',
            'active' => 'boolean|nullable',
        ];
    }
}
