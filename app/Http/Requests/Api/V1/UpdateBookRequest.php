<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title'          => ['sometimes', 'required', 'string', 'max:255'],
            'author'         => ['sometimes', 'required', 'string', 'max:255'],
            'isbn'           => [
                'sometimes',
                'required',
                'string',
                'size:13',
                Rule::unique('books', 'isbn')->ignore($this->book),
            ],
            'image_url'      => ['nullable', 'url'],
            'published_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'description'    => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title'          => 'タイトル',
            'author'         => '著者',
            'isbn'           => 'ISBN',
            'image_url'      => '画像URL',
            'published_date' => '出版日',
            'description'    => '説明',
        ];
    }

    public function messages(): array
    {
        return [
            'required'    => ':attributeは必須です。',
            'string'      => ':attributeは文字列で入力してください。',
            'max'         => ':attributeは:max文字以内で入力してください。',
            'size'        => ':attributeは:size桁で入力してください。',
            'unique'      => 'この:attributeはすでに登録されています。',
            'url'         => ':attributeは有効なURL形式で入力してください。',
            'date_format' => ':attributeはYYYY-MM-DD形式で入力してください。',
        ];
    }
}
