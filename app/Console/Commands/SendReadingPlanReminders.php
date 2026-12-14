<?php

namespace App\Console\Commands;

use App\Enums\ReadingPlanStatus;
use App\Models\ReadingPlan;
use App\Notifications\ReadingPlanReminderNotification;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class SendReadingPlanReminders extends Command
{
    /**
     * コマンド名とシグネチャ
     *
     * @var string
     */
    protected $signature = 'reading-plans:remind';

    /**
     * コマンドの説明
     *
     * @var string
     */
    protected $description = '読書計画のリマインダー通知送信と期限切れステータスの自動更新を行う';

    /**
     * リマインダー通知とAuto-expireバッチを実行する
     *
     * @return int 終了ステータスコード
     */
    public function handle(): int
    {
        $today = CarbonImmutable::today();
        $threeDaysBeforePlans = ReadingPlan::with(['user', 'book'])
            ->where('status', ReadingPlanStatus::InProgress)
            ->whereDate('target_date', $today->addDays(3))
            ->get();

        foreach ($threeDaysBeforePlans as $plan) {
            $plan->user->notify(new ReadingPlanReminderNotification($plan, 'three_days_before'));
        }
        $onDueDatePlans = ReadingPlan::with(['user', 'book'])
            ->where('status', ReadingPlanStatus::InProgress)
            ->whereDate('target_date', $today)
            ->get();

        foreach ($onDueDatePlans as $plan) {
            $plan->user->notify(new ReadingPlanReminderNotification($plan, 'on_due_date'));
        }

        $threeDaysAfterPlans = ReadingPlan::with(['user', 'book'])
            ->where('status', ReadingPlanStatus::InProgress)
            ->whereDate('target_date', $today->subDays(3))
            ->get();

        foreach ($threeDaysAfterPlans as $plan) {
            $plan->user->notify(new ReadingPlanReminderNotification($plan, 'three_days_after'));
        }

        ReadingPlan::where('status', ReadingPlanStatus::InProgress)
            ->whereDate('target_date', '<', $today)
            ->update(['status' => ReadingPlanStatus::Overdue]);

        return Command::SUCCESS;
    }
}
