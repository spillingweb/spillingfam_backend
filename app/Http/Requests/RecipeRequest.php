<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RecipeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // The fields are ['title', 'author', 'category', 'description', 'prep_time', 'portions', 'ingredients', 'instructions', 'image', 'video']
            'title' => 'required|string|max:255',
            'author' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'prep_time' => 'nullable|string|max:255',
            'portions' => 'nullable|string|max:255',
            'ingredients' => 'nullable|string',
            'instructions' => 'required|string',
            'image' => 'nullable|string|max:255',
            'video' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Oppskriften må ha et navn.',
            'instructions.required' => 'Framgangsmåten er obligatorisk.',
            // Add more custom messages as needed.
        ];
    }
}
