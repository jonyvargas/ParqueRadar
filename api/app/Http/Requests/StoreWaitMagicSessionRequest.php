<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWaitMagicSessionRequest extends FormRequest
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
            'park_name' => 'required|string|max:120',
            'visit_date' => 'required|date|after_or_equal:today',
            'mode' => 'required|in:BOOK_ONCE,MODIFY_UNTIL_STOPPED',
            'max_attempts_per_hour' => 'integer|min:1|max:100|nullable',
            'run_interval_seconds' => 'integer|min:10|max:3600|nullable',
        ];
    }
}
