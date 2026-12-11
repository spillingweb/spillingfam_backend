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
            'title'                    => 'required|string|max:255',
            'category'                 => 'nullable|string|max:255',
            'description'              => 'nullable|string',
            'prep_time'                => 'nullable|string|max:255',
            'portions'                 => 'nullable|string|max:255',
            'ingredients'              => 'nullable|string',
            'instructions'             => 'required|string',
            'display_image'            => 'nullable|file|image|max:20480',
            'remove_display_image'     => 'sometimes|boolean',
            'images'                   => 'nullable|array',
            'images.*'                 => 'file|image|max:20480',
            'videos'                   => 'nullable|array',
            'videos.*'                 => 'file|mimes:mp4,mov,webm|max:204800',
            'media_ids_to_delete'      => 'nullable|array',
            'media_ids_to_delete.*'    => 'integer|exists:recipe_media,id',
        ];
    }
}
