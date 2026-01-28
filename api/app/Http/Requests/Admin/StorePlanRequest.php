<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StorePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin ?? false;
    }

    public function rules(): array
    {
        return [
            'nome' => 'required|string|max:120',
            'slug' => 'required|string|max:120|unique:plans,slug',
            'titulo_exibicao' => 'required|string|max:180',
            'descricao' => 'nullable|string',
            'preco_centavos' => 'required|integer|min:0',
            'moeda' => 'required|string|size:3',
            'tipo_cobranca' => 'required|in:DIAS,MENSAL,ANUAL,VITALICIO',
            'duracao_em_dias' => 'nullable|integer|min:1|required_if:tipo_cobranca,DIAS',
            'ativo' => 'sometimes|boolean',
            'destaque' => 'sometimes|boolean',
            'ordem' => 'sometimes|integer|min:0',
            'recursos' => 'nullable|array',
            'limites' => 'nullable|array',
            'metadata' => 'nullable|array',
        ];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => 'O slug já está em uso',
            'duracao_em_dias.required_if' => 'A duração em dias é obrigatória para cobrança por dias',
        ];
    }
}
