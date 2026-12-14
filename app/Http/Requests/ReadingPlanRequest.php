<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Enums\ReadingPlanStatus;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadingPlanRequest extends FormRequest
{

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $planId = $this->route('reading_plan') ?? $this->route('id');

        return [
            'book_id'     => ['sometimes','required', 'integer', 'exists:books,id',
                Rule::unique('reading_plans', 'book_id')->where(function ($query) {
                        return $query->where('user_id', $this->user()->id)
                                     ->where('status', ReadingPlanStatus::InProgress->value);
                                        })->ignore($planId),],
            'target_date' => ['required', 'date', 'date_format:Y-m-d', 'after_or_equal:today'],
            'status' => ['sometimes', Rule::enum(ReadingPlanStatus::class)],
        ];
    }

    public function attributes(): array
    {
        return [
            'book_id' => '書籍',
            'target_date' => '期限',
            'status' => '状態',
        ];
    }

    public function messages(): array
    {
        return [
            'book_id.required' => '書籍を選択してください。',
            'book_id.unique' => 'この書籍はすでに登録されています。',
            'target_date.required' => '期日は必須です。',
            'target_date.after' => '期日は今日以降の日付を指定してください。',
            'target_date.date_format' => '期日は有効な日付形式で入力してください。',
        ];
    }
}
