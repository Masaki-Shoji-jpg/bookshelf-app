<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookRequest extends FormRequest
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
            'title' => 'required|max:255|string',
            'author' => 'required|max:255|string',
            'genres' => 'required|array',
            'image_url' =>'nullable|url',
            'description' =>'nullable|string',
            'published_date' => 'nullable|date_format:Y-m-d',
            'isbn' => [
                'required','digits:13',
                Rule::unique('books', 'isbn')->ignore($this->route('book') ?? $this->route('id')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'タイトルは必須です。',
            'author.max' => 'タイトルは255文字以内で入力してください。',

            'author.required' => '著者名は必須です。',
            'author.max' => '著者名は255文字以内で入力してください。',

            'isbn.required' => 'ISBNは必須です。',
            'isbn.unique' => 'そのISBNは登録されています。',
            'isbn.digits' => 'ISBNは13桁で入力してください。',

            'image_url.url'         => '画像URLは有効なURL形式で入力してください。',

            'genres.required' => 'ジャンルを1つ以上選択してください。',

            'published_date.required'    => '出版日は必須です。',
            'published_date.date_format' => '出版日は有効な日付形式を入力してください。'
        ];
    }
}
