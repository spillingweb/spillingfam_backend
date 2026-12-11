<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class HistoryRequest extends FormRequest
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
            'title'          => 'required|string|max:255',
            'year'           => 'nullable|integer|min:0',
            'date'           => 'nullable|date',
            'content'        => 'nullable|string',
            'photos'         => 'nullable|array',
            'photos.*'       => 'file|mimes:jpeg,jpg,png,gif,webp,mp4,mov|max:51200',
            'document_ids'   => 'nullable|array',
            'document_ids.*' => 'integer|exists:documents,id',
        ];
    }
}
