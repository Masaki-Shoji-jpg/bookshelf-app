<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Enums\ReadingPlanStatus;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadingPlanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'book_id'     => ['sometimes','required', 'integer', 'exists:books,id'],
            'target_date' => ['required', 'date', 'after:today'],
            'status'      => ['sometimes', Rule::enum(ReadingPlanStatus::class)],
        ];
    }

    public function attributes(): array
    {
        return [
            'book_id'     => '書籍',
            'target_date' => '期限',
            'status'      => '状態',
        ];
    }

    public function messages(): array
    {
        return [
            'book_id.required' => '書籍を選択してください。',
            'target_date.required' => '期日は必須です。',
            'target_date.after' => '期日は明日以降の日付を指定してください。',
            'target_date.date' => '期日は有効な日付形式で入力してください。',
        ];
    }
}
