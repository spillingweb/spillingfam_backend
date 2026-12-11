<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DocumentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title'         => 'required|string|max:255',
            'category'      => 'nullable|string|max:255',
            'description'   => 'nullable|string',
            'transcription_text' => 'nullable|string',
            'is_ai_transcribed' => 'sometimes|boolean',
            'year'          => 'nullable|integer|min:0',
            'date'          => 'nullable|date',
            'file'          => $this->isMethod('post')
                ? 'required|file|max:204800'
                : 'nullable|file|max:204800',
            'history_ids'   => 'nullable|array',
            'history_ids.*' => 'integer|exists:histories,id',
        ];
    }
}

