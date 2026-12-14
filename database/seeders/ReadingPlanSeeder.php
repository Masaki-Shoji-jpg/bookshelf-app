<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
class ReadingPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::first();
        $books = Book::limit(6)->get();

        $plans = [
            [
                'book_id' => $books[0]->id,
                'target_date' => Carbon::today()->addDays(3),
                'status' => ReadingPlanStatus::InProgress,
                'completed_at' => null,
            ],
            [
                'book_id' => $books[1]->id,
                'target_date' => Carbon::today(),
                'status' => ReadingPlanStatus::InProgress,
                'completed_at' => null,
            ],
            [
                'book_id' => $books[2]->id,
                'target_date' => Carbon::today()->subDays(3),
                'status' => ReadingPlanStatus::InProgress,
                'completed_at' => null,
            ],
            [
                'book_id' => $books[3]->id,
                'target_date' => Carbon::today()->addDays(7),
                'status' => ReadingPlanStatus::InProgress,
                'completed_at' => null,
            ],
            [
                'book_id' => $books[4]->id,
                'target_date' => Carbon::today()->subDays(10),
                'status' => ReadingPlanStatus::Completed,
                'completed_at' => Carbon::today()->subDays(5),
            ],
        ];

        foreach ($plans as $plan) {
            ReadingPlan::create([
                'user_id' => $user->id,
                'book_id' => $plan['book_id'],
                'target_date' => $plan['target_date'],
                'status' => $plan['status'],
                'completed_at' => $plan['completed_at'],
            ]);
        }

        $user = User::findOrFail(2);
        ReadingPlan::create([
            'user_id' => $user->id,
            'book_id' => $books[5]->id,
            'target_date' => Carbon::today()->subDays(5),
            'status' => 'in_progress',
            'completed_at' => null,
        ]);

        Artisan::call('reading-plans:remind');
    }
}
