<?php

namespace App\Notifications;

use App\Models\ReadingPlan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReadingPlanReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        public ReadingPlan $readingPlan,
        public string $timing // 'three_days_before', 'on_due_date', 'three_days_after'
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $bookTitle = $this->readingPlan->book->title;
        $dueDate   = $this->readingPlan->target_date->format('Y年m月d日');

        [$title, $body] = match ($this->timing) {
            'three_days_before' => [
                '読書期限の3日前です',
                "{$bookTitle}の読書期限（{$dueDate}）まであと3日です。",
            ],
            'on_due_date' => [
                '本日が読書期限です',
                "本日（{$dueDate}）が{$bookTitle}の読書期限です。",
            ],
            'three_days_after' => [
                '読書期限から3日が経過しました',
                "{$bookTitle}の読書期限（{$dueDate}）から3日が経過しています。",
            ],
        };

        return [
            'reading_plan_id' => $this->readingPlan->id,
            'timing'          => $this->timing,
            'title'           => $title,
            'body'            => $body,
        ];
    }
}
